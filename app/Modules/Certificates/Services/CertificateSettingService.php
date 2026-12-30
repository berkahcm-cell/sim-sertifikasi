<?php

namespace App\Modules\Certificates\Services;

use App\Enums\CertificateNumberResetPolicy;
use App\Models\User;
use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use App\Modules\Certification\Models\CertificateSetting;
use App\Modules\Certification\Models\CertificateTemplate;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pengaturan tunggal sertifikat digital (identitas organisasi, masa berlaku,
 * template default, penomoran, dan pemberitahuan verifikasi publik).
 */
class CertificateSettingService
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly CertificateNumberGenerator $numbers,
        private readonly ApplicationSettingsService $appSettings,
    ) {}

    public function current(): CertificateSetting
    {
        $setting = CertificateSetting::query()->orderBy('id')->first();

        if ($setting) {
            return $setting;
        }

        $defaultTemplateId = CertificateTemplate::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->value('id');

        return CertificateSetting::create(array_merge($this->defaults(), [
            'default_template_id' => $defaultTemplateId,
        ]));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateSettings(
        CertificateSetting $setting,
        array $data,
        User $actor,
        Request $request,
    ): CertificateSetting {
        return DB::transaction(function () use ($setting, $data, $actor, $request): CertificateSetting {
            $locked = CertificateSetting::query()->whereKey($setting->getKey())->lockForUpdate()->firstOrFail();
            $old = $this->auditSnapshot($locked);
            $templateId = array_key_exists('default_template_id', $data)
                ? (($data['default_template_id'] !== null && $data['default_template_id'] !== '') ? (int) $data['default_template_id'] : null)
                : ((int) $locked->default_template_id ?: null);

            $template = null;

            if ($templateId !== null) {
                $template = CertificateTemplate::query()
                    ->whereKey($templateId)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();

                if (! $template) {
                    throw ValidationException::withMessages([
                        'default_template_id' => 'Template default harus berupa template aktif.',
                    ]);
                }
            }

            $locked->forceFill([
                'organization_name' => trim((string) ($data['organization_name'] ?? $locked->organization_name)),
                'organization_address' => $this->nullableString($data['organization_address'] ?? $locked->organization_address),
                'organization_contact' => $this->nullableString($data['organization_contact'] ?? $locked->organization_contact),
                'organization_website' => $this->nullableString($data['organization_website'] ?? $locked->organization_website),
                'default_validity_years' => (int) ($data['default_validity_years'] ?? $locked->default_validity_years),
                'verification_notice' => $this->nullableString($data['verification_notice'] ?? $locked->verification_notice),
                'default_template_id' => $templateId,
                'updated_by' => $actor->getKey(),
            ])->save();

            if (array_key_exists('default_template_id', $data)) {
                CertificateTemplate::query()
                    ->where('is_default', true)
                    ->update(['is_default' => false, 'updated_by' => $actor->getKey(), 'updated_at' => now()]);

                if ($template) {
                    $template->forceFill([
                        'is_default' => true,
                        'updated_by' => $actor->getKey(),
                    ])->save();
                }
            }

            $new = $this->auditSnapshot($locked->refresh());

            $this->audit->record(
                $actor,
                'certificate.settings.updated',
                $locked,
                $old,
                $new,
                'Memperbarui pengaturan sertifikat digital.',
                $request,
            );

            return $locked->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateNumbering(
        CertificateSetting $setting,
        array $data,
        User $actor,
        Request $request,
    ): CertificateSetting {
        return DB::transaction(function () use ($setting, $data, $actor, $request): CertificateSetting {
            $locked = CertificateSetting::query()->whereKey($setting->getKey())->lockForUpdate()->firstOrFail();
            $format = trim((string) ($data['number_format'] ?? $locked->number_format));
            $formatError = $this->numbers->formatError($format);

            if ($formatError !== null) {
                throw ValidationException::withMessages(['number_format' => $formatError]);
            }

            $length = (int) ($data['number_sequence_length'] ?? $locked->number_sequence_length);

            if ($length < 3 || $length > 12) {
                throw ValidationException::withMessages([
                    'number_sequence_length' => 'Panjang urutan nomor harus antara 3 sampai 12 digit.',
                ]);
            }

            $policyValue = $data['number_reset_policy'] ?? $locked->number_reset_policy;
            $policyValue = $policyValue instanceof CertificateNumberResetPolicy ? $policyValue->value : (string) $policyValue;
            $policy = CertificateNumberResetPolicy::tryFrom($policyValue);

            if (! $policy instanceof CertificateNumberResetPolicy) {
                throw ValidationException::withMessages([
                    'number_reset_policy' => 'Kebijakan reset penomoran tidak valid.',
                ]);
            }

            $orgCode = trim((string) ($data['organization_code'] ?? $locked->organization_code));

            if ($orgCode === '' || ! preg_match('/^[A-Za-z0-9._-]+$/', $orgCode)) {
                throw ValidationException::withMessages([
                    'organization_code' => 'Kode organisasi hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.',
                ]);
            }

            $old = $this->numberingSnapshot($locked);

            $locked->forceFill([
                'organization_code' => $orgCode,
                'number_format' => $format,
                'number_sequence_length' => $length,
                'number_reset_policy' => $policy,
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->audit->record(
                $actor,
                'certificate.numbering.updated',
                $locked,
                $old,
                $this->numberingSnapshot($locked->refresh()),
                'Memperbarui konfigurasi penomoran sertifikat.',
                $request,
            );

            return $locked->refresh();
        });
    }

    public function resetNumbering(User $actor, Request $request): int
    {
        return $this->numbers->reset($actor, $request, $this->current());
    }

    /**
     * @return array<string, mixed>
     */
    private function defaults(): array
    {
        $identity = $this->appSettings->identity();

        return [
            'organization_name' => (string) ($identity['lsp_name'] ?: config('sim_serti.certificate_organization_name', 'LSP Komsindo')),
            'organization_address' => (string) ($identity['lsp_address'] ?: config('sim_serti.certificate_organization_address', 'Alamat LSP belum diatur.')),
            'organization_contact' => (string) ($identity['lsp_contact'] ?: config('sim_serti.certificate_organization_contact', 'Kontak LSP belum diatur.')),
            'organization_website' => (string) ($identity['lsp_website'] ?: config('sim_serti.certificate_organization_website', '')),
            'organization_code' => (string) ($identity['lsp_code'] ?: config('sim_serti.certificate_organization_code', 'KOMSINDO')),
            'default_validity_years' => (int) config('sim_serti.certificate_default_validity_years', 3),
            'number_format' => (string) config('sim_serti.certificate_number_format', 'KOMSINDO/{scheme}/{year}/{sequence}'),
            'number_sequence_length' => (int) config('sim_serti.certificate_number_sequence_length', 6),
            'number_reset_policy' => (string) config('sim_serti.certificate_number_reset_policy', 'yearly'),
            'verification_notice' => (string) config('sim_serti.certificate_verification_notice', 'Halaman verifikasi hanya menampilkan ringkasan status sertifikat.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function auditSnapshot(CertificateSetting $setting): array
    {
        return [
            'organization_name' => $setting->organization_name,
            'organization_address' => $setting->organization_address,
            'organization_contact' => $setting->organization_contact,
            'organization_website' => $setting->organization_website,
            'default_validity_years' => $setting->default_validity_years,
            'verification_notice' => $setting->verification_notice,
            'default_template_id' => $setting->default_template_id,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function numberingSnapshot(CertificateSetting $setting): array
    {
        return [
            'organization_code' => $setting->organization_code,
            'number_format' => $setting->number_format,
            'number_sequence_length' => $setting->number_sequence_length,
            'number_reset_policy' => $setting->number_reset_policy instanceof CertificateNumberResetPolicy
                ? $setting->number_reset_policy->value
                : (string) $setting->number_reset_policy,
        ];
    }

    private function nullableString(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
