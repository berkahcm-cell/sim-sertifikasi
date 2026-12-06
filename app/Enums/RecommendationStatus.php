<?php

namespace App\Enums;

enum RecommendationStatus: string
{
    case Pending = 'pending';
    case Competent = 'competent';
    case NotYetCompetent = 'not_yet_competent';
    case ReturnedForCorrection = 'returned_for_correction';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Competent => 'Kompeten (K)',
            self::NotYetCompetent => 'Belum Kompeten (BK)',
            self::ReturnedForCorrection => 'Dikembalikan untuk Perbaikan',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
