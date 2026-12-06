<?php

namespace App\Enums;

enum CompetencyResult: string
{
    case Competent = 'competent';
    case NotYetCompetent = 'not_yet_competent';

    public function label(): string
    {
        return match ($this) {
            self::Competent => 'Kompeten',
            self::NotYetCompetent => 'Belum Kompeten',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
