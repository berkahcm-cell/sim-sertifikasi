<?php

namespace App\Modules\Certificates\Services;

use App\Enums\CertificateEligibilityStatus;
use App\Enums\CertificateNumberResetPolicy;
use App\Enums\CertificateStatus;
use App\Enums\CertificationDecisionApprovalStatus;
use App\Enums\CertificationDecisionStatus;
use App\Enums\DecisionStatus;
use App\Enums\RegistrationStatus;
use App\Models\User;
use App\Modules\Certificates\DTO\CertificateEligibilityResult;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificateTemplate;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\Registration\Models\Registration;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Writer;
use Dompdf\Dompdf;
use Throwable;

/**
 * Dua belas pemeriksaan kelayakan sebelum sertifikat digital diterbitkan.
 *
 * Penerbitan hanya mungkin dari keputusan sertifikasi final `competent` yang
 * sedang berlaku dan telah diotorisasi. Layanan ini tidak pernah membuat
 * keputusan atau menafsirkan ulang K/BK.
 */
class CertificateEligibilityService
{
    public const TOTAL_CHECKS = 12;

    public function __construct(
        private readonly CertificateSettingService $settings,
        private readonly CertificateNumberGenerator $numbers,
    ) {}

    public function evaluate(Registration|int $registration, ?int $templateId = null): CertificateEligibilityResult
    {
        $registrationId = $registration instanceof Registration ? $registration->getKey() : $registration;
        $registration = $registration instanceof Registration
            ? $registration
            : Registration::query()->find($registrationId);

        if (! $registration instanceof Registration) {
            return new CertificateEligibilityResult(
                eligible: false,
                passed: 0,
                total: self::TOTAL_CHECKS,
                checks: [],
                reasons: ['Pendaftaran tidak ditemukan.'],
            );
        }

        $registration->loadMissing(['applicant', 'scheme', 'schemeVersion']);

        $settings = $this->settings->current();
        $currentDecisions = CertificationDecision::query()
            ->where('registration_id', $registration->getKey())
            ->where('is_current', true)
            ->where('decision_status', '!=', CertificationDecisionStatus::Cancelled->value)
            ->get();

        /** @var CertificationDecision|null $decision */
        $decision = $currentDecisions->first(
            static fn (CertificationDecision $item): bool => $item->decision_status === CertificationDecisionStatus::Competent
                && $item->status === DecisionStatus::Competent
        );

        $selectedTemplate = $this->resolveTemplate($settings->default_template_id, $templateId);

        $checks = [];

        // 1. Keputusan final Kompeten dan aktif tersedia.
        $checks[] = $this->check(
            'final_competent_current_decision',
            'Keputusan final Kompeten aktif tersedia',
            $decision !== null,
            'Belum ada keputusan sertifikasi final berstatus Kompeten yang aktif untuk pendaftaran ini.',
            CertificateEligibilityStatus::Invalid,
        );

        // 2. Pengambil keputusan berwenang dan independen sesuai kebijakan.
        $decider = $decision?->decided_by
            ? User::query()->find($decision->decided_by)
            : null;
        $deciderRoles = (array) config('sim_serti.certification_decision_decider_roles', ['direktur']);
        $requiresApproval = (bool) config('sim_serti.certification_decision_require_second_approval', false);
        $approved = false;

        if ($decision) {
            $approved = ! $requiresApproval || $decision->approvals()
                ->where('approval_status', CertificationDecisionApprovalStatus::Approved->value)
                ->exists();
        }

        $deciderAuthorized = $decision !== null
            && $decider !== null
            && (bool) $decider->is_active
            && $decider->hasAnyRole($deciderRoles)
            && $decider->can('certification-decision.decide')
            && (int) $decision->assigned_decider_id === (int) $decision->decided_by
            && $decision->decided_at !== null
            && $approved;

        $checks[] = $this->check(
            'decision_authorized',
            'Keputusan diotorisasi pengambil keputusan berwenang',
            $deciderAuthorized,
            'Keputusan belum diotorisasi oleh pengambil keputusan aktif yang berwenang, ditugaskan, dan disetujui sesuai kebijakan.',
            CertificateEligibilityStatus::Invalid,
        );

        // 3. Pendaftaran terverifikasi.
        $verified = $registration->status === RegistrationStatus::Verified
            && $registration->verified_at !== null;
        $checks[] = $this->check(
            'registration_verified',
            'Pendaftaran terverifikasi',
            $verified,
            'Pendaftaran belum berstatus terverifikasi.',
            CertificateEligibilityStatus::Incomplete,
        );

        // 4. Profil asesi lengkap pada field identitas dan kontak wajib.
        $applicant = $registration->applicant;
        $missingProfile = [];

        foreach ([
            'name' => 'Nama lengkap',
            'nik' => 'NIK',
            'email' => 'Email',
            'phone' => 'Nomor telepon',
            'address' => 'Alamat',
            'birth_place' => 'Tempat lahir',
            'birth_date' => 'Tanggal lahir',
            'gender' => 'Jenis kelamin',
        ] as $field => $label) {
            if (! $applicant || blank($applicant->{$field})) {
                $missingProfile[] = $label;
            }
        }

        $checks[] = $this->check(
            'applicant_profile_complete',
            'Profil asesi lengkap',
            $applicant !== null && $missingProfile === [],
            $applicant === null
                ? 'Data asesi tidak ditemukan.'
                : 'Profil asesi belum lengkap: '.implode(', ', $missingProfile).'.',
            CertificateEligibilityStatus::Incomplete,
        );

        // 5. Data skema dan versi skema aktif lengkap.
        $scheme = $registration->scheme;
        $version = $registration->schemeVersion;
        $schemeComplete = $scheme !== null
            && filled($scheme->name)
            && filled($scheme->code)
            && $version !== null
            && (int) $version->scheme_id === (int) $scheme->getKey()
            && filled($version->version)
            && (bool) $version->is_current;
        $checks[] = $this->check(
            'scheme_data_complete',
            'Data skema dan versi aktif lengkap',
            $schemeComplete,
            'Nama/kode skema atau versi skema aktif yang terkait pendaftaran tidak lengkap.',
            CertificateEligibilityStatus::Incomplete,
        );

        // 6. Keputusan konsisten dengan pendaftaran dan bukan duplikat konflik.
        $decisionConsistent = $decision !== null
            && (int) $decision->registration_id === (int) $registration->getKey()
            && (int) $decision->applicant_id === (int) $registration->applicant_id
            && (int) $decision->scheme_id === (int) $registration->scheme_id
            && (int) $decision->scheme_version_id === (int) $registration->scheme_version_id
            && $decision->status === DecisionStatus::Competent
            && $decision->decision_status === CertificationDecisionStatus::Competent
            && (bool) $decision->is_current
            && $currentDecisions->count() === 1;
        $checks[] = $this->check(
            'decision_registration_consistent',
            'Keputusan konsisten dengan pendaftaran',
            $decisionConsistent,
            'Keputusan final tidak konsisten dengan asesi, skema, versi skema, atau status current pendaftaran.',
            CertificateEligibilityStatus::Invalid,
        );

        // 7. Belum ada sertifikat aktif untuk keputusan yang sama.
        $activeStatuses = [
            CertificateStatus::Issued->value,
            CertificateStatus::Active->value,
            CertificateStatus::Suspended->value,
            CertificateStatus::Expired->value,
        ];
        $hasActiveCertificate = $decision !== null && Certificate::query()
            ->where('certification_decision_id', $decision->getKey())
            ->whereIn('status', $activeStatuses)
            ->exists();
        $checks[] = $this->check(
            'no_active_certificate',
            'Belum ada sertifikat aktif untuk keputusan ini',
            ! $hasActiveCertificate,
            'Keputusan ini sudah memiliki sertifikat aktif/terbit/ditangguhkan/kedaluwarsa. Gunakan alur penggantian.',
            CertificateEligibilityStatus::Invalid,
        );

        // 8. Template aktif tersedia.
        $checks[] = $this->check(
            'active_template_available',
            'Template aktif tersedia',
            $selectedTemplate !== null,
            $templateId !== null
                ? 'Template yang dipilih tidak ditemukan atau tidak aktif.'
                : 'Belum ada template sertifikat aktif. Tetapkan template default terlebih dahulu.',
            CertificateEligibilityStatus::Incomplete,
        );

        // 9. Konfigurasi masa berlaku valid.
        $validityYears = (int) $settings->default_validity_years;
        $checks[] = $this->check(
            'validity_configuration',
            'Konfigurasi masa berlaku valid',
            $validityYears >= 1 && $validityYears <= 50,
            'Masa berlaku default sertifikat harus antara 1 sampai 50 tahun.',
            CertificateEligibilityStatus::Invalid,
        );

        // 10. Konfigurasi penomoran valid.
        try {
            $storedPolicy = $settings->number_reset_policy;
        } catch (Throwable) {
            $storedPolicy = null;
        }

        $policy = $storedPolicy instanceof CertificateNumberResetPolicy
            ? $storedPolicy
            : CertificateNumberResetPolicy::tryFrom((string) $storedPolicy);
        $sequenceLength = (int) $settings->number_sequence_length;
        $orgCode = trim((string) $settings->organization_code);
        $formatError = $this->numbers->formatError($settings->number_format);
        $numberingValid = $formatError === null
            && $sequenceLength >= 3
            && $sequenceLength <= 12
            && $policy instanceof CertificateNumberResetPolicy
            && $orgCode !== ''
            && preg_match('/^[A-Za-z0-9._-]+$/', $orgCode) === 1;
        $checks[] = $this->check(
            'numbering_configuration',
            'Konfigurasi penomoran valid',
            $numberingValid,
            $formatError
                ?? 'Konfigurasi penomoran tidak valid: periksa panjang urutan, kebijakan reset, dan kode organisasi.',
            CertificateEligibilityStatus::Invalid,
        );

        // 11. Identitas organisasi dan label template tersedia.
        $organizationIdentity = filled($settings->organization_name)
            && $selectedTemplate !== null
            && filled($selectedTemplate->label);
        $checks[] = $this->check(
            'organization_identity',
            'Identitas organisasi dan label template tersedia',
            $organizationIdentity,
            'Nama organisasi atau label template sertifikat belum diisi.',
            CertificateEligibilityStatus::Invalid,
        );

        // 12. Runtime PDF dan QR tersedia.
        $runtimeReady = class_exists(Dompdf::class)
            && class_exists(Writer::class)
            && class_exists(SvgImageBackEnd::class);
        $checks[] = $this->check(
            'pdf_qr_runtime',
            'Runtime PDF dan QR tersedia',
            $runtimeReady,
            'Pustaka pembuatan PDF atau QR Code belum tersedia pada runtime.',
            CertificateEligibilityStatus::Invalid,
        );

        $reasons = collect($checks)
            ->filter(static fn (array $item): bool => $item['status'] !== CertificateEligibilityStatus::Valid)
            ->map(static fn (array $item): string => $item['message'])
            ->values()
            ->all();

        $passed = collect($checks)
            ->filter(static fn (array $item): bool => $item['status'] === CertificateEligibilityStatus::Valid)
            ->count();

        return new CertificateEligibilityResult(
            eligible: $reasons === [],
            passed: $passed,
            total: self::TOTAL_CHECKS,
            checks: $checks,
            reasons: $reasons,
        );
    }

    private function resolveTemplate(?int $defaultTemplateId, ?int $requestedTemplateId): ?CertificateTemplate
    {
        if ($requestedTemplateId !== null) {
            return CertificateTemplate::query()
                ->whereKey($requestedTemplateId)
                ->where('is_active', true)
                ->first();
        }

        if ($defaultTemplateId !== null) {
            $default = CertificateTemplate::query()
                ->whereKey($defaultTemplateId)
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

    /**
     * @return array{key: string, label: string, status: CertificateEligibilityStatus, message: string}
     */
    private function check(
        string $key,
        string $label,
        bool $passes,
        string $failMessage,
        CertificateEligibilityStatus $failStatus,
    ): array {
        return [
            'key' => $key,
            'label' => $label,
            'status' => $passes ? CertificateEligibilityStatus::Valid : $failStatus,
            'message' => $passes ? 'Sesuai.' : $failMessage,
        ];
    }
}
