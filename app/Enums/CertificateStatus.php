<?php

namespace App\Enums;

enum CertificateStatus: string
{
    case NotIssued = 'not_issued';
    case Issued = 'issued';
    case Active = 'active';
    case Expired = 'expired';
    case Suspended = 'suspended';
    case Revoked = 'revoked';

    public function label(): string
    {
        return match ($this) {
            self::NotIssued => 'Belum Diterbitkan',
            self::Issued => 'Diterbitkan',
            self::Active => 'Aktif',
            self::Expired => 'Kedaluwarsa',
            self::Suspended => 'Ditangguhkan',
            self::Revoked => 'Dicabut',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
