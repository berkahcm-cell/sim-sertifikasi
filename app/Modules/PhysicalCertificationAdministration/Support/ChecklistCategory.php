<?php

namespace App\Modules\PhysicalCertificationAdministration\Support;

enum ChecklistCategory: string
{
    case Before = 'before';
    case During = 'during';
    case After = 'after';

    public function label(): string
    {
        return match ($this) {
            self::Before => 'Sebelum Kegiatan',
            self::During => 'Saat Kegiatan',
            self::After => 'Setelah Kegiatan',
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
        return [
            self::Before->value => self::Before->label(),
            self::During->value => self::During->label(),
            self::After->value => self::After->label(),
        ];
    }
}
