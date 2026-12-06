<?php

namespace App\Enums;

enum LoginStatus: string
{
    case Success = 'success';
    case Failed = 'failed';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Success => 'Berhasil',
            self::Failed => 'Gagal',
            self::Inactive => 'Akun Tidak Aktif',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Success => 'success',
            self::Failed => 'danger',
            self::Inactive => 'warning',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
