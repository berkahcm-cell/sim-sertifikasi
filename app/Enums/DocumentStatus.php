<?php

namespace App\Enums;

enum DocumentStatus: string
{
    case Pending = 'pending';
    case Valid = 'valid';
    case Invalid = 'invalid';
    case NeedsRevision = 'needs_revision';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Verifikasi',
            self::Valid => 'Valid',
            self::Invalid => 'Tidak Valid',
            self::NeedsRevision => 'Perlu Perbaikan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Valid => 'success',
            self::Invalid => 'danger',
            self::NeedsRevision => 'info',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
