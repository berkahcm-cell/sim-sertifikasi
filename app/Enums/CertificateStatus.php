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
    case Replaced = 'replaced';

    public function label(): string
    {
        return match ($this) {
            self::NotIssued => 'Belum Diterbitkan',
            self::Issued => 'Diterbitkan',
            self::Active => 'Aktif',
            self::Expired => 'Kedaluwarsa',
            self::Suspended => 'Ditangguhkan',
            self::Revoked => 'Dicabut',
            self::Replaced => 'Digantikan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::NotIssued => 'secondary',
            self::Issued => 'info',
            self::Active => 'success',
            self::Expired => 'dark',
            self::Suspended => 'warning',
            self::Revoked => 'danger',
            self::Replaced => 'secondary',
        };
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
