<?php

namespace App\Enums;

/**
 * Rekomendasi asesor pada laporan hasil asesmen (Sprint 18).
 *
 * Berbeda dari keputusan sertifikasi final (Sprint 19) dan dari enum
 * RecommendationStatus lama yang juga menyimpan status pengembalian.
 */
enum AssessorRecommendationStatus: string
{
    case Pending = 'pending';
    case Competent = 'competent';
    case NotYetCompetent = 'not_yet_competent';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum Ditetapkan',
            self::Competent => 'Kompeten (K)',
            self::NotYetCompetent => 'Belum Kompeten (BK)',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'secondary',
            self::Competent => 'success',
            self::NotYetCompetent => 'danger',
        };
    }

    public function isDecided(): bool
    {
        return $this !== self::Pending;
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
