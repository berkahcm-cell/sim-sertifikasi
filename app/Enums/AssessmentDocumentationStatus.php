<?php

namespace App\Enums;

/**
 * Status kelengkapan dokumentasi pelaksanaan asesmen.
 *
 * Status ini tidak menyatakan kompeten/belum kompeten. Keputusan kompetensi
 * berada pada Sprint 18.
 */
enum AssessmentDocumentationStatus: string
{
    case Draft = 'draft';
    case Incomplete = 'incomplete';
    case Ready = 'ready';
    case Submitted = 'submitted';
    case Returned = 'returned';
    case Accepted = 'accepted';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Incomplete => 'Belum Lengkap',
            self::Ready => 'Siap Diserahkan',
            self::Submitted => 'Telah Diserahkan',
            self::Returned => 'Dikembalikan',
            self::Accepted => 'Diterima Administratif',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::Incomplete => 'warning',
            self::Ready => 'info',
            self::Submitted => 'primary',
            self::Returned => 'danger',
            self::Accepted => 'success',
        };
    }

    public function isLocked(): bool
    {
        return in_array($this, [self::Submitted, self::Accepted], true);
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
