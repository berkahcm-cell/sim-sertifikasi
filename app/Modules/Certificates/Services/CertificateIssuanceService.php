<?php

namespace App\Modules\Certificates\Services;

use App\Enums\CertificateStatus;
use App\Models\User;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificateHistory;
use App\Modules\Certification\Models\CertificateSetting;
use App\Modules\Certification\Models\CertificateTemplate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\Registration\Models\Registration;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alur penerbitan sertifikat digital.
 *
 * Penerbitan hanya terjadi setelah 12 pemeriksaan kelayakan lulus, termasuk
 * keputusan final `competent` yang sedang berlaku dan terotorisasi. Nomor
 * unik dibuat dalam transaksi terkunci, lalu snapshot, QR, dan PDF immutable
 * dibentuk dari data yang sama.
 */
class CertificateIssuanceService
{
    public function __construct(
        private readonly CertificateEligibilityService $eligibility,
        private readonly CertificateSettingService $settings,
        private readonly CertificateNumberGenerator $numbers,
        private readonly CertificateSnapshotService $snapshots,
        private readonly CertificateQrService $qr,
        private readonly CertificatePdfService $pdf,
    ) {}

    /**
     * @param  array<string, mixed>  $options
     */
    public function issue(
        Registration|int $registration,
        User $actor,
        Request $request,
        ?int $templateId = null,
        array $options = [],
    ): Certificate {
        return DB::transaction(function () use ($registration, $actor, $request, $templateId, $options): Certificate {
            $registrationId = $registration instanceof Registration ? $registration->getKey() : $registration;
            /** @var Registration|null $locked */
            $locked = Registration::query()
                ->whereKey($registrationId)
                ->lockForUpdate()
                ->first();

            if (! $locked) {
                throw ValidationException::withMessages([
                    'registration_id' => 'Pendaftaran tidak ditemukan.',
                ]);
            }

            $evaluation = $this->eligibility->evaluate($locked, $templateId);

            if (! $evaluation->eligible) {
                throw ValidationException::withMessages([
                    'eligibility' => $evaluation->reasons,
                ]);
            }

            $decision = $this->currentDecisionFor($locked);

            if (! $decision) {
                throw ValidationException::withMessages([
                    'eligibility' => ['Keputusan final Kompeten aktif tidak ditemukan.'],
                ]);
            }

            $settings = $this->settings->current();
            $template = $this->resolveTemplate($settings, $templateId);

            if (! $template) {
                throw ValidationException::withMessages([
                    'template_id' => 'Template sertifikat aktif tidak tersedia.',
                ]);
            }

            $now = now('Asia/Jakarta');
            $validFrom = $this->parseDate($options['valid_from'] ?? null) ?? $now->copy()->startOfDay();
            $validUntil = $this->parseDate($options['valid_until'] ?? null)
                ?? $validFrom->copy()->addYears((int) $settings->default_validity_years);

            if ($validUntil->lt($validFrom)) {
                throw ValidationException::withMessages([
                    'valid_until' => 'Tanggal akhir masa berlaku tidak boleh sebelum tanggal mulai berlaku.',
                ]);
            }

            $schemeCode = (string) ($decision->scheme?->code ?? $locked->scheme?->code ?? 'SKEMA');
            $number = $this->numbers->generate($settings, $schemeCode, $actor, $request);
            $token = bin2hex(random_bytes(24));
            $verificationUrl = url('/verify/'.$token);
            $replacementOfId = isset($options['replacement_of_certificate_id'])
                ? (int) $options['replacement_of_certificate_id']
                : null;

            $certificate = Certificate::create([
                'certificate_number' => $number['certificate_number'],
                'certification_decision_id' => $decision->getKey(),
                'registration_id' => $locked->getKey(),
                'applicant_id' => $locked->applicant_id,
                'scheme_id' => $locked->scheme_id,
                'certificate_template_id' => $template->getKey(),
                'template_version' => $template->version,
                'status' => CertificateStatus::Issued,
                'issued_at' => $now,
                'valid_from' => $validFrom->toDateString(),
                'valid_until' => $validUntil->toDateString(),
                'verification_token' => $token,
                'verification_url' => $verificationUrl,
                'issued_by' => $actor->getKey(),
                'replacement_of_certificate_id' => $replacementOfId,
                'metadata' => array_merge([
                    'source' => 'sprint20_issuance',
                    'scheme_code' => strtoupper((string) preg_replace('/[^A-Za-z0-9_-]/', '', $schemeCode)),
                    'number_sequence' => $number['sequence'],
                    'number_period' => $number['period'],
                    'replacement_request_id' => $options['replacement_request_id'] ?? null,
                ], is_array($options['metadata'] ?? null) ? $options['metadata'] : []),
            ]);

            $certificate->load([
                'applicant',
                'scheme',
                'registration.schemeVersion',
                'decision.decider',
                'decision.applicant',
                'decision.scheme',
                'decision.schemeVersion',
                'decision.mitra',
                'decision.tuk',
                'template',
                'issuer',
                'replacementOf',
            ]);

            $snapshot = $this->snapshots->build($certificate, $template, $settings);
            $certificate->forceFill(['snapshot' => $snapshot])->save();

            $qrPath = $this->qr->store($certificate, $verificationUrl);
            $certificate->forceFill(['qr_code_path' => $qrPath])->save();

            $this->recordHistory(
                $certificate,
                'issued',
                null,
                CertificateStatus::Issued,
                $actor,
                $options['reason'] ?? 'Sertifikat digital diterbitkan dari keputusan final Kompeten.',
                [
                    'certificate_number' => $certificate->certificate_number,
                    'template_id' => $template->getKey(),
                    'template_version' => $template->version,
                    'replacement_of_certificate_id' => $replacementOfId,
                ],
            );

            $this->audit(
                $actor,
                'certificate.issued',
                $certificate,
                null,
                [
                    'certificate_number' => $certificate->certificate_number,
                    'certification_decision_id' => $decision->getKey(),
                    'registration_id' => $locked->getKey(),
                    'certificate_template_id' => $template->getKey(),
                    'template_version' => $template->version,
                    'valid_from' => $validFrom->toDateString(),
                    'valid_until' => $validUntil->toDateString(),
                    'replacement_of_certificate_id' => $replacementOfId,
                ],
                'Menerbitkan sertifikat digital.',
                $request,
            );

            // PDF dibentuk dari snapshot yang baru saja dibekukan. Bila gagal,
            // seluruh transaksi penerbitan dibatalkan.
            return $this->pdf->generate($certificate->refresh(), $actor, $request);
        });
    }

    public function currentDecisionFor(Registration $registration): ?CertificationDecision
    {
        return CertificationDecision::query()
            ->where('registration_id', $registration->getKey())
            ->where('is_current', true)
            ->where('decision_status', '!=', 'cancelled')
            ->where('decision_status', 'competent')
            ->where('status', 'competent')
            ->with(['scheme', 'schemeVersion', 'applicant', 'mitra', 'tuk', 'decider'])
            ->first();
    }

    private function resolveTemplate(CertificateSetting $settings, ?int $templateId): ?CertificateTemplate
    {
        if ($templateId !== null) {
            return CertificateTemplate::query()
                ->whereKey($templateId)
                ->where('is_active', true)
                ->first();
        }

        if ($settings->default_template_id) {
            $default = CertificateTemplate::query()
                ->whereKey($settings->default_template_id)
                ->where('is_active', true)
                ->first();

            if ($default) {
                return $default;
            }
        }

        return CertificateTemplate::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->first();
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        try {
            return Carbon::parse((string) $value, 'Asia/Jakarta')->startOfDay();
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                'validity' => 'Format tanggal masa berlaku tidak valid.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function recordHistory(
        Certificate $certificate,
        string $action,
        ?CertificateStatus $from,
        ?CertificateStatus $to,
        ?User $actor,
        ?string $reason,
        array $metadata = [],
    ): CertificateHistory {
        return CertificateHistory::create([
            'certificate_id' => $certificate->getKey(),
            'action' => $action,
            'from_status' => $from,
            'to_status' => $to,
            'reason' => $reason,
            'actor_id' => $actor?->getKey(),
            'metadata' => $metadata === [] ? null : $metadata,
            'occurred_at' => now('Asia/Jakarta'),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    private function audit(
        ?User $actor,
        string $action,
        Certificate $certificate,
        ?array $old,
        ?array $new,
        string $summary,
        ?Request $request,
    ): void {
        app(AuditLogService::class)->record(
            $actor,
            $action,
            $certificate,
            $old,
            $new,
            $summary,
            $request,
        );
    }
}
