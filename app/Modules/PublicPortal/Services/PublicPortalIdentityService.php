<?php

namespace App\Modules\PublicPortal\Services;

use App\Models\SystemSetting;
use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use Illuminate\Support\Facades\Route;

/**
 * Sumber identitas visual portal publik. Memakai Application Settings bila
 * modul tersebut tersedia; jika belum, memakai konfigurasi aplikasi yang aman
 * sebagai fallback.
 */
class PublicPortalIdentityService
{
    /** @return array<string, mixed> */
    public function identity(): array
    {
        $identity = null;

        if (class_exists(ApplicationSettingsService::class)) {
            try {
                $identity = app(ApplicationSettingsService::class)->identity();
            } catch (\Throwable) {
                $identity = null;
            }
        }

        if (! is_array($identity)) {
            $settings = [];

            try {
                $settings = SystemSetting::query()->pluck('value', 'key')->all();
            } catch (\Throwable) {
                $settings = [];
            }

            $value = static function (string $key, mixed $default = null) use ($settings): mixed {
                $setting = $settings[$key] ?? null;

                return $setting === null || $setting === '' ? $default : $setting;
            };

            $identity = [
                'app_name' => (string) $value('app_name', config('app.name', 'SIM-SERTI KOMSINDO')),
                'lsp_name' => (string) $value('lsp_name', $value('certificate_organization_name', config('sim_serti.organization', 'LSP Komsindo'))),
                'lsp_code' => (string) $value('lsp_code', config('sim_serti.certificate_organization_code', 'KOMSINDO')),
                'lsp_address' => (string) $value('lsp_address', config('sim_serti.certificate_organization_address', 'Alamat LSP belum diatur.')),
                'lsp_contact' => (string) $value('lsp_contact', config('sim_serti.certificate_organization_contact', 'Kontak LSP belum diatur.')),
                'lsp_email' => (string) $value('lsp_email', config('mail.from.address', '')),
                'lsp_website' => (string) $value('lsp_website', config('sim_serti.certificate_organization_website', '')),
                'lsp_logo_path' => $value('lsp_logo_path'),
                'app_footer_text' => (string) $value('app_footer_text', 'Sistem Informasi Manajemen Sertifikasi Kompetensi'),
            ];
        }

        $identity['logo_url'] = $this->logoUrl($identity['lsp_logo_path'] ?? null);

        return $identity;
    }

    private function logoUrl(?string $path): ?string
    {
        if (! is_string($path) || $path === '') {
            return null;
        }

        if (class_exists(ApplicationSettingsService::class) && Route::has('app.logo')) {
            try {
                return route('app.logo').'?v='.substr(md5($path), 0, 8);
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }
}
