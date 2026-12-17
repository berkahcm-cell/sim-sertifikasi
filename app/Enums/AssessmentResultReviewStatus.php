<?php

namespace App\Enums;

/**
 * Status pemeriksaan administratif laporan hasil asesmen.
 *
 * Reviewer tidak mengubah penilaian K/BK; review hanya menilai kelengkapan
 * dokumentasi dan kepatuhan administratif.
 */
enum AssessmentResultReviewStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Returned = 'returned';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Pemeriksaan',
            self::Accepted => 'Diterima Administratif',
            self::Returned => 'Dikembalikan',
            self::Closed => 'Ditutup',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'secondary',
            self::Accepted => 'success',
            self::Returned => 'warning',
            self::Closed => 'dark',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
