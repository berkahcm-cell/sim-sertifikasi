<?php

namespace App\Modules\PhysicalCertificationAdministration\Support;

enum DocumentStatus: string
{
    case Draft = 'draft';
    case UnderReview = 'under_review';
    case NeedRevision = 'need_revision';
    case Approved = 'approved';
    case Final = 'final';
    case Printed = 'printed';
    case Archived = 'archived';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::UnderReview => 'Menunggu Pemeriksaan',
            self::NeedRevision => 'Perlu Revisi',
            self::Approved => 'Disetujui',
            self::Final => 'Final',
            self::Printed => 'Dicetak',
            self::Archived => 'Diarsipkan',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft, self::Cancelled => 'secondary',
            self::UnderReview => 'warning',
            self::NeedRevision => 'danger',
            self::Approved => 'info',
            self::Final, self::Printed => 'success',
            self::Archived => 'dark',
        };
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Final, self::Printed, self::Archived], true);
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::NeedRevision], true);
    }

    public function isImmutableContent(): bool
    {
        return $this->isFinal();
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

    /** @return list<string> */
    public static function finalValues(): array
    {
        return [self::Final->value, self::Printed->value, self::Archived->value];
    }
}
