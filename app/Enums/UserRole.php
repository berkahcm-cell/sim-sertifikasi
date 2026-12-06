<?php

namespace App\Enums;

enum UserRole: string
{
    case Superadmin = 'superadmin';
    case AdminLsp = 'admin_lsp';
    case Direktur = 'direktur';
    case AdminMitra = 'admin_mitra';
    case AdminTuk = 'admin_tuk';
    case Asesor = 'asesor';
    case Asesi = 'asesi';

    public function label(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadmin',
            self::AdminLsp => 'Admin LSP',
            self::Direktur => 'Direktur',
            self::AdminMitra => 'Admin Mitra',
            self::AdminTuk => 'Admin TUK',
            self::Asesor => 'Asesor',
            self::Asesi => 'Asesi',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Superadmin => 'Mengelola konfigurasi dan akun sistem.',
            self::AdminLsp => 'Mengelola administrasi operasional LSP.',
            self::Direktur => 'Memantau dan mengelola kewenangan pimpinan.',
            self::AdminMitra => 'Mengelola pengguna dan asesi pada mitra sendiri.',
            self::AdminTuk => 'Mengelola operasional TUK.',
            self::Asesor => 'Mengakses tugas dan proses asesmen.',
            self::Asesi => 'Mengakses pendaftaran dan sertifikasi.',
        };
    }

    public function requiresMitra(): bool
    {
        return $this === self::AdminMitra;
    }

    public function requiresTuk(): bool
    {
        return $this === self::AdminTuk;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
