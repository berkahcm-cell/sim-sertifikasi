<?php

namespace App\Modules\Certificates\Services;

use App\Enums\CertificateStatus;
use App\Models\User;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificateHistory;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Siklus hidup sertifikat: aktivasi, penangguhan, pengaktifan kembali,
 * pencabutan, dan kedaluwarsa otomatis. Setiap transisi tercatat di riwayat
 * immutable dan audit log.
 */
class CertificateStatusService
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function activate(Certificate $certificate, User $actor, Request $request): Certificate
    {
        return $this->transition(
            $certificate,
            $actor,
            $request,
            action: 'activated',
            allowedFrom: [CertificateStatus::Issued],
            target: CertificateStatus::Active,
            reason: 'Sertifikat diaktifkan.',
            summary: 'Mengaktifkan sertifikat digital.',
            auditAction: 'certificate.activated',
            apply: function (Certificate $locked): void {
                $locked->activated_at = now('Asia/Jakarta');
            },
        );
    }

    public function suspend(Certificate $certificate, User $actor, Request $request, string $reason): Certificate
    {
        $reason = $this->assertReason($reason, 'reason', 'Alasan penangguhan minimal 10 karakter.');

        return $this->transition(
            $certificate,
            $actor,
            $request,
            action: 'suspended',
            allowedFrom: [CertificateStatus::Active],
            target: CertificateStatus::Suspended,
            reason: $reason,
            summary: 'Menangguhkan sertifikat digital.',
            auditAction: 'certificate.suspended',
            apply: function (Certificate $locked) use ($actor, $reason): void {
                $locked->suspension_reason = $reason;
                $locked->suspended_at = now('Asia/Jakarta');
                $locked->suspended_by = $actor->getKey();
            },
        );
    }

    public function reactivate(Certificate $certificate, User $actor, Request $request, ?string $reason = null): Certificate
    {
        $reason = trim((string) $reason);

        return $this->transition(
            $certificate,
            $actor,
            $request,
            action: 'reactivated',
            allowedFrom: [CertificateStatus::Suspended],
            target: CertificateStatus::Active,
            reason: $reason !== '' ? $reason : 'Sertifikat diaktifkan kembali.',
            summary: 'Mengaktifkan kembali sertifikat digital.',
            auditAction: 'certificate.reactivated',
            apply: function (Certificate $locked): void {
                $locked->suspension_reason = null;
                $locked->suspended_at = null;
                $locked->suspended_by = null;
            },
        );
    }

    public function revoke(Certificate $certificate, User $actor, Request $request, string $reason): Certificate
    {
        $reason = $this->assertReason($reason, 'reason', 'Alasan pencabutan minimal 10 karakter.');

        return $this->transition(
            $certificate,
            $actor,
            $request,
            action: 'revoked',
            allowedFrom: [
                CertificateStatus::Issued,
                CertificateStatus::Active,
                CertificateStatus::Suspended,
            ],
            target: CertificateStatus::Revoked,
            reason: $reason,
            summary: 'Mencabut sertifikat digital.',
            auditAction: 'certificate.revoked',
            apply: function (Certificate $locked) use ($actor, $reason): void {
                $locked->revoked_at = now('Asia/Jakarta');
                $locked->revoked_by = $actor->getKey();
                $locked->revocation_reason = $reason;
            },
        );
    }

    /**
     * Tandai sertifikat issued/active yang sudah melewati valid_until sebagai
     * kedaluwarsa. Mengembalikan jumlah sertifikat yang diperbarui.
     */
    public function expireDue(?User $actor = null, ?Request $request = null): int
    {
        $today = now('Asia/Jakarta')->toDateString();
        $expired = 0;

        Certificate::query()
            ->whereIn('status', [
                CertificateStatus::Issued->value,
                CertificateStatus::Active->value,
            ])
            ->whereNotNull('valid_until')
            ->whereDate('valid_until', '<', $today)
            ->orderBy('id')
            ->chunkById(100, function (Collection $certificates) use ($actor, $request, $today, &$expired): void {
                foreach ($certificates as $certificate) {
                    $updated = DB::transaction(function () use ($certificate, $actor, $request, $today): bool {
                        /** @var Certificate|null $locked */
                        $locked = Certificate::query()
                            ->whereKey($certificate->getKey())
                            ->lockForUpdate()
                            ->first();

                        if (! $locked || ! in_array($locked->status, [CertificateStatus::Issued, CertificateStatus::Active], true)) {
                            return false;
                        }

                        if ($locked->valid_until === null || $locked->valid_until->toDateString() >= $today) {
                            return false;
                        }

                        $from = $locked->status;
                        $reason = 'Masa berlaku sertifikat telah berakhir.';

                        $locked->status = CertificateStatus::Expired;
                        $locked->expired_at = now('Asia/Jakarta');
                        $old = ['status' => $from->value];
                        $locked->save();

                        $this->recordHistory($locked, 'expired', $from, CertificateStatus::Expired, $actor, $reason, [
                            'valid_until' => $locked->valid_until->toDateString(),
                        ]);
                        $this->audit->record(
                            $actor,
                            'certificate.expired',
                            $locked,
                            $old,
                            [
                                'status' => CertificateStatus::Expired->value,
                                'valid_until' => $locked->valid_until->toDateString(),
                            ],
                            'Menandai sertifikat kedaluwarsa otomatis.',
                            $request,
                        );

                        return true;
                    });

                    if ($updated) {
                        $expired++;
                    }
                }
            });

        return $expired;
    }

    /**
     * @param  list<CertificateStatus>  $allowedFrom
     * @param  callable(Certificate): void  $apply
     */
    private function transition(
        Certificate $certificate,
        User $actor,
        Request $request,
        string $action,
        array $allowedFrom,
        CertificateStatus $target,
        string $reason,
        string $summary,
        string $auditAction,
        callable $apply,
    ): Certificate {
        return DB::transaction(function () use (
            $certificate,
            $actor,
            $request,
            $action,
            $allowedFrom,
            $target,
            $reason,
            $summary,
            $auditAction,
            $apply,
        ): Certificate {
            /** @var Certificate $locked */
            $locked = Certificate::query()
                ->whereKey($certificate->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, $allowedFrom, true)) {
                $allowedLabels = implode(', ', array_map(static fn (CertificateStatus $status): string => $status->label(), $allowedFrom));

                throw ValidationException::withMessages([
                    'status' => "Status sertifikat saat ini {$locked->status->label()} tidak dapat diubah menjadi {$target->label()}. Status yang diizinkan: {$allowedLabels}.",
                ]);
            }

            $from = $locked->status;
            $old = [
                'status' => $from->value,
                'suspension_reason' => $locked->suspension_reason,
                'revocation_reason' => $locked->revocation_reason,
            ];

            $locked->status = $target;
            $apply($locked);
            $locked->save();

            $this->recordHistory($locked, $action, $from, $target, $actor, $reason);
            $this->audit->record(
                $actor,
                $auditAction,
                $locked,
                $old,
                [
                    'status' => $target->value,
                    'reason' => $reason,
                ],
                $summary,
                $request,
            );

            return $locked->refresh();
        });
    }

    private function assertReason(string $reason, string $key, string $message): string
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 10) {
            throw ValidationException::withMessages([$key => $message]);
        }

        return $reason;
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     */
    private function recordHistory(
        Certificate $certificate,
        string $action,
        ?CertificateStatus $from,
        ?CertificateStatus $to,
        ?User $actor,
        ?string $reason,
        ?array $metadata = null,
    ): void {
        CertificateHistory::create([
            'certificate_id' => $certificate->getKey(),
            'action' => $action,
            'from_status' => $from,
            'to_status' => $to,
            'reason' => $reason,
            'actor_id' => $actor?->getKey(),
            'metadata' => $metadata,
            'occurred_at' => now('Asia/Jakarta'),
        ]);
    }
}
