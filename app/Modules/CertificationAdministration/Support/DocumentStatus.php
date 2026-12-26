<?php

namespace App\Modules\CertificationAdministration\Support;

enum DocumentStatus: string
{
    case Draft = 'draft';
    case UnderReview = 'under_review';
    case Reviewed = 'reviewed';
    case Final = 'final';
    case Archived = 'archived';
    case Superseded = 'superseded';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::UnderReview => 'Menunggu Review',
            self::Reviewed => 'Sudah Direview',
            self::Final => 'Final',
            self::Archived => 'Diarsipkan',
            self::Superseded => 'Digantikan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::UnderReview => 'warning',
            self::Reviewed => 'info',
            self::Final => 'success',
            self::Archived => 'dark',
            self::Superseded => 'secondary',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Final, self::Archived], true);
    }

    public function isWaitingReview(): bool
    {
        return in_array($this, [self::Draft, self::UnderReview], true);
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

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
