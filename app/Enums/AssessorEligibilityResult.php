<?php

namespace App\Enums;

enum AssessorEligibilityResult: string
{
    case Eligible = 'eligible';
    case Ineligible = 'ineligible';
    case NeedsReview = 'needs_review';

    public function label(): string
    {
        return match ($this) {
            self::Eligible => 'Memenuhi Syarat',
            self::Ineligible => 'Tidak Memenuhi Syarat',
            self::NeedsReview => 'Perlu Pemeriksaan Manual',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Eligible => 'success',
            self::Ineligible => 'danger',
            self::NeedsReview => 'warning',
        };
    }

    public function isEligible(): bool
    {
        return $this === self::Eligible;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
