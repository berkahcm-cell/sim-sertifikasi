<?php

namespace App\Enums;

/**
 * Kondisi fisik fasilitas TUK.
 */
enum TukFacilityStatus: string
{
    case Good = 'baik';
    case MinorDamage = 'rusak_ringan';
    case MajorDamage = 'rusak_berat';
    case Unavailable = 'tidak_tersedia';

    public function label(): string
    {
        return match ($this) {
            self::Good => 'Baik',
            self::MinorDamage => 'Rusak Ringan',
            self::MajorDamage => 'Rusak Berat',
            self::Unavailable => 'Tidak Tersedia',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Good => 'success',
            self::MinorDamage => 'warning',
            self::MajorDamage => 'danger',
            self::Unavailable => 'secondary',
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
