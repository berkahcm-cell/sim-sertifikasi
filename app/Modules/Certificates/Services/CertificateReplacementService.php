<?php

namespace App\Modules\Certificates\Services;

use App\Enums\CertificateReplacementStatus;
use App\Enums\CertificateStatus;
use App\Models\User;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificateHistory;
use App\Modules\Certification\Models\CertificateReplacement;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\CertificationDecisions\Services\CertificateIssuanceQueryService;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alur penggantian sertifikat (misalnya karena data/koreksi atau kerusakan).
 *
 * Sertifikat lama ditandai `replaced` (tetap tersimpan sebagai riwayat),
 * kemudian sertifikat baru diterbitkan melalui alur penerbitan normal yang
 * tetap memerlukan keputusan final `competent` aktif. Permintaan penggantian
 * yang masih menunggu dibatasi satu per sertifikat oleh partial unique index.
 */
class CertificateReplacementService
{
    /** @var list<CertificateStatus> */
    private const REPLACEABLE_STATUSES = [
        CertificateStatus::Issued,
        CertificateStatus::Active,
        CertificateStatus::Suspended,
        CertificateStatus::Expired,
    ];

    public function __construct(
        private readonly CertificateIssuanceService $issuance,
        private readonly CertificateIssuanceQueryService $decisions,
        private readonly AuditLogService $audit,
    ) {}

    public function request(
        Certificate $certificate,
        User $actor,
        Request $request,
        string $reason,
    ): CertificateReplacement {
        $reason = $this->assertReason($reason, 'reason', 'Alasan penggantian minimal 10 karakter.');

        return DB::transaction(function () use ($certificate, $actor, $request, $reason): CertificateReplacement {
            /** @var Certificate $locked */
            $locked = Certificate::query()
                ->whereKey($certificate->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, self::REPLACEABLE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'status' => "Sertifikat berstatus {$locked->status->label()} tidak dapat dimintakan penggantian.",
                ]);
            }

            /** @var CertificationDecision|null $decision */
            $decision = $this->decisions->currentDecisionFor($locked->registration_id ?? 0);

            if (! $decision) {
                throw ValidationException::withMessages([
                    'eligibility' => 'Penggantian memerlukan keputusan final Kompeten yang sedang berlaku untuk pendaftaran ini.',
                ]);
            }

            $pending = CertificateReplacement::query()
                ->where('certificate_id', $locked->getKey())
                ->where('status', CertificateReplacementStatus::Pending->value)
                ->exists();

            if ($pending) {
                throw ValidationException::withMessages([
                    'replacement' => 'Masih ada permintaan penggantian yang menunggu persetujuan untuk sertifikat ini.',
                ]);
            }

            $replacement = CertificateReplacement::create([
                'certificate_id' => $locked->getKey(),
                'requested_by' => $actor->getKey(),
                'reason' => $reason,
                'status' => CertificateReplacementStatus::Pending,
                'metadata' => [
                    'certificate_number' => $locked->certificate_number,
                    'current_decision_id' => $decision->getKey(),
                    'requested_at' => now('Asia/Jakarta')->toIso8601String(),
                ],
            ]);

            $this->recordHistory(
                $locked,
                'replacement_requested',
                $locked->status,
                $locked->status,
                $actor,
                $reason,
                ['replacement_id' => $replacement->getKey()],
            );

            $this->audit->record(
                $actor,
                'certificate.replacement_requested',
                $locked,
                null,
                [
                    'replacement_id' => $replacement->getKey(),
                    'reason' => $reason,
                    'status' => CertificateReplacementStatus::Pending->value,
                ],
                'Mengajukan permintaan penggantian sertifikat.',
                $request,
            );

            return $replacement->refresh();
        });
    }

    public function approve(
        CertificateReplacement $replacement,
        User $actor,
        Request $request,
        ?string $notes = null,
    ): CertificateReplacement {
        return DB::transaction(function () use ($replacement, $actor, $request, $notes): CertificateReplacement {
            /** @var CertificateReplacement $locked */
            $locked = CertificateReplacement::query()
                ->whereKey($replacement->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== CertificateReplacementStatus::Pending) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya permintaan penggantian yang menunggu yang dapat disetujui.',
                ]);
            }

            /** @var Certificate $old */
            $old = Certificate::query()
                ->whereKey($locked->certificate_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($old->status, self::REPLACEABLE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'status' => "Sertifikat berstatus {$old->status->label()} tidak dapat digantikan.",
                ]);
            }

            $fromStatus = $old->status;
            $oldMetadata = (array) ($old->metadata ?? []);
            $notes = trim((string) $notes) ?: null;

            // 1. Tandai sertifikat lama digantikan agar partial unique index
            //    mengizinkan sertifikat baru untuk keputusan yang sama.
            $old->status = CertificateStatus::Replaced;
            $old->replaced_at = now('Asia/Jakarta');
            $old->metadata = array_merge($oldMetadata, [
                'is_superseded' => true,
                'replacement_request_id' => $locked->getKey(),
            ]);
            $old->save();

            $this->recordHistory(
                $old,
                'replaced',
                $fromStatus,
                CertificateStatus::Replaced,
                $actor,
                $locked->reason,
                ['replacement_id' => $locked->getKey()],
            );

            // 2. Terbitkan sertifikat baru melalui 12 pemeriksaan kelayakan
            //    dan alur PDF/QR standar. Bila gagal, seluruh transaksi batal.
            $new = $this->issuance->issue(
                $old->registration_id,
                $actor,
                $request,
                $old->certificate_template_id ? (int) $old->certificate_template_id : null,
                [
                    'replacement_of_certificate_id' => $old->getKey(),
                    'replacement_request_id' => $locked->getKey(),
                    'reason' => 'Sertifikat pengganti untuk '.$old->certificate_number.'.',
                    'metadata' => [
                        'replacement_reason' => $locked->reason,
                    ],
                ],
            );

            // 3. Simpan relasi ke sertifikat baru. Perubahan metadata inilah
            //    yang memicu notifikasi certificate.replaced melalui observer.
            $old->refresh();
            $old->metadata = array_merge((array) ($old->metadata ?? []), [
                'replacement_certificate_id' => $new->getKey(),
                'replaced_by' => $new->certificate_number,
            ]);
            $old->save();

            $this->recordHistory(
                $new,
                'replacement_issued',
                $new->status,
                $new->status,
                $actor,
                $locked->reason,
                [
                    'replacement_id' => $locked->getKey(),
                    'replaced_certificate_id' => $old->getKey(),
                    'replaced_certificate_number' => $old->certificate_number,
                ],
            );

            // 4. Selesaikan permintaan penggantian.
            $locked->forceFill([
                'replacement_certificate_id' => $new->getKey(),
                'status' => CertificateReplacementStatus::Completed,
                'reviewed_by' => $actor->getKey(),
                'reviewed_at' => now('Asia/Jakarta'),
                'review_notes' => $notes,
                'completed_at' => now('Asia/Jakarta'),
                'metadata' => array_merge((array) ($locked->metadata ?? []), [
                    'replacement_certificate_number' => $new->certificate_number,
                    'reviewed_by_name' => $actor->name,
                ]),
            ])->save();

            $this->audit->record(
                $actor,
                'certificate.replaced',
                $old,
                ['status' => $fromStatus->value, 'certificate_number' => $old->certificate_number],
                [
                    'status' => CertificateStatus::Replaced->value,
                    'replacement_certificate_id' => $new->getKey(),
                    'replacement_certificate_number' => $new->certificate_number,
                    'replacement_request_id' => $locked->getKey(),
                ],
                'Menandai sertifikat lama sebagai digantikan.',
                $request,
            );

            $this->audit->record(
                $actor,
                'certificate.replacement_completed',
                $locked,
                ['status' => CertificateReplacementStatus::Pending->value],
                [
                    'status' => CertificateReplacementStatus::Completed->value,
                    'replacement_certificate_id' => $new->getKey(),
                    'review_notes' => $notes,
                ],
                'Menyetujui dan menyelesaikan penggantian sertifikat.',
                $request,
            );

            return $locked->refresh()->load('replacementCertificate');
        });
    }

    public function reject(
        CertificateReplacement $replacement,
        User $actor,
        Request $request,
        string $reason,
    ): CertificateReplacement {
        $reason = $this->assertReason($reason, 'review_notes', 'Catatan penolakan minimal 10 karakter.');

        return DB::transaction(function () use ($replacement, $actor, $request, $reason): CertificateReplacement {
            /** @var CertificateReplacement $locked */
            $locked = CertificateReplacement::query()
                ->whereKey($replacement->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== CertificateReplacementStatus::Pending) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya permintaan penggantian yang menunggu yang dapat ditolak.',
                ]);
            }

            /** @var Certificate $certificate */
            $certificate = Certificate::query()
                ->whereKey($locked->certificate_id)
                ->lockForUpdate()
                ->firstOrFail();

            $locked->forceFill([
                'status' => CertificateReplacementStatus::Rejected,
                'reviewed_by' => $actor->getKey(),
                'reviewed_at' => now('Asia/Jakarta'),
                'review_notes' => $reason,
                'metadata' => array_merge((array) ($locked->metadata ?? []), [
                    'reviewed_by_name' => $actor->name,
                ]),
            ])->save();

            $this->recordHistory(
                $certificate,
                'replacement_rejected',
                $certificate->status,
                $certificate->status,
                $actor,
                $reason,
                ['replacement_id' => $locked->getKey()],
            );

            $this->audit->record(
                $actor,
                'certificate.replacement_rejected',
                $locked,
                ['status' => CertificateReplacementStatus::Pending->value],
                [
                    'status' => CertificateReplacementStatus::Rejected->value,
                    'review_notes' => $reason,
                ],
                'Menolak permintaan penggantian sertifikat.',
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
        CertificateStatus $from,
        CertificateStatus $to,
        User $actor,
        ?string $reason,
        ?array $metadata = null,
    ): void {
        CertificateHistory::create([
            'certificate_id' => $certificate->getKey(),
            'action' => $action,
            'from_status' => $from,
            'to_status' => $to,
            'reason' => $reason,
            'actor_id' => $actor->getKey(),
            'metadata' => $metadata,
            'occurred_at' => now('Asia/Jakarta'),
        ]);
    }
}
