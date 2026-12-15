<?php

namespace App\Enums;

/**
 * Status pendokumentasian per kriteria unjuk kerja (KUK).
 *
 * Bukan hasil kompetensi final.
 */
enum AssessmentCriterionStatus: string
{
    case NotAssessed = 'not_assessed';
    case InProgress = 'in_progress';
    case Documented = 'documented';
    case NeedsFollowUp = 'needs_follow_up';

    public function label(): string
    {
        return match ($this) {
            self::NotAssessed => 'Belum Didokumentasikan',
            self::InProgress => 'Sedang Didokumentasikan',
            self::Documented => 'Sudah Didokumentasikan',
            self::NeedsFollowUp => 'Perlu Tindak Lanjut',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::NotAssessed => 'secondary',
            self::InProgress => 'info',
            self::Documented => 'success',
            self::NeedsFollowUp => 'warning',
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
