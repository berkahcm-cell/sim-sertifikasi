<?php

namespace App\Enums;

/**
 * Status operasional unit kompetensi. Unit yang nonaktif tetap tersimpan
 * beserta elemen dan KUK agar rekaman asesmen lama tidak kehilangan referensi.
 */
enum CompetencyUnitStatus: string
{
    case Active = 'aktif';
    case Inactive = 'nonaktif';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Inactive => 'Nonaktif',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Inactive => 'secondary',
        };
    }

    public function isOperational(): bool
    {
        return $this === self::Active;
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
