<?php

namespace App\Enums;

enum DecisionStatus: string
{
    case Pending = 'pending';
    case Competent = 'competent';
    case NotYetCompetent = 'not_yet_competent';
    case Deferred = 'deferred';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Keputusan',
            self::Competent => 'Kompeten',
            self::NotYetCompetent => 'Belum Kompeten',
            self::Deferred => 'Ditunda',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
