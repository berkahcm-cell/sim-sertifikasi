<?php

namespace App\Enums;

enum CompetencyResult: string
{
    case Competent = 'competent';
    case NotYetCompetent = 'not_yet_competent';
    case NotAssessed = 'not_assessed';

    public function label(): string
    {
        return match ($this) {
            self::Competent => 'Kompeten',
            self::NotYetCompetent => 'Belum Kompeten',
            self::NotAssessed => 'Belum Dinilai',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Competent => 'success',
            self::NotYetCompetent => 'danger',
            self::NotAssessed => 'secondary',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Competent => 'K',
            self::NotYetCompetent => 'BK',
            self::NotAssessed => '-',
        };
    }

    public function isAssessed(): bool
    {
        return $this !== self::NotAssessed;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
