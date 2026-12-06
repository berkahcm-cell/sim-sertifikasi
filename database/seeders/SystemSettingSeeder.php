<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'key' => 'app_name',
                'value' => 'SIM-SERTI KOMSINDO',
                'type' => 'string',
                'group' => 'identity',
                'description' => 'Nama aplikasi.',
                'is_public' => true,
            ],
            [
                'key' => 'lsp_name',
                'value' => 'LSP Komsindo',
                'type' => 'string',
                'group' => 'identity',
                'description' => 'Nama lembaga sertifikasi profesi.',
                'is_public' => true,
            ],
            [
                'key' => 'default_currency',
                'value' => 'IDR',
                'type' => 'string',
                'group' => 'locale',
                'description' => 'Mata uang default aplikasi.',
                'is_public' => true,
            ],
            [
                'key' => 'default_timezone',
                'value' => 'Asia/Jakarta',
                'type' => 'string',
                'group' => 'locale',
                'description' => 'Zona waktu default aplikasi.',
                'is_public' => true,
            ],
            [
                'key' => 'default_locale',
                'value' => 'id',
                'type' => 'string',
                'group' => 'locale',
                'description' => 'Bahasa default aplikasi.',
                'is_public' => true,
            ],
            [
                'key' => 'registration_number_prefix',
                'value' => 'REG',
                'type' => 'string',
                'group' => 'numbering',
                'description' => 'Prefiks nomor registrasi.',
                'is_public' => false,
            ],
            [
                'key' => 'certificate_number_prefix',
                'value' => 'CERT',
                'type' => 'string',
                'group' => 'numbering',
                'description' => 'Prefiks nomor sertifikat.',
                'is_public' => false,
            ],
        ];

        foreach ($settings as $setting) {
            SystemSetting::updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
