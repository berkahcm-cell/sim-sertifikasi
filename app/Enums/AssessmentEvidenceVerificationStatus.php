<?php

namespace App\Enums;

/**
 * Status pemeriksaan dokumentasi bukti, bukan keputusan kompetensi.
 */
enum AssessmentEvidenceVerificationStatus: string
{
    case Pending = 'pending';
    case Reviewed = 'reviewed';
    case NeedsRevision = 'needs_revision';
    case AcceptedForReview = 'accepted_for_review';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Pemeriksaan',
            self::Reviewed => 'Sudah Diperiksa',
            self::NeedsRevision => 'Perlu Revisi',
            self::AcceptedForReview => 'Diterima untuk Ditinjau',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'secondary',
            self::Reviewed => 'info',
            self::NeedsRevision => 'warning',
            self::AcceptedForReview => 'success',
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
