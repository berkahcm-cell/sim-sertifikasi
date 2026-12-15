<?php

namespace App\Enums;

enum AssessmentStatus: string
{
    case NotStarted = 'not_started';
    case Preparation = 'preparation';
    case InProgress = 'in_progress';
    case Documentation = 'documentation';
    case Submitted = 'submitted';
    case ReturnedForCorrection = 'returned_for_correction';
    case Reviewed = 'reviewed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::NotStarted => 'Belum Dimulai',
            self::Preparation => 'Persiapan',
            self::InProgress => 'Sedang Berlangsung',
            self::Documentation => 'Pendokumentasian',
            self::Submitted => 'Dikirim',
            self::ReturnedForCorrection => 'Dikembalikan untuk Perbaikan',
            self::Reviewed => 'Ditinjau',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
            self::Closed => 'Ditutup',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::NotStarted => 'secondary',
            self::Preparation => 'info',
            self::InProgress => 'primary',
            self::Documentation => 'info',
            self::Submitted => 'primary',
            self::ReturnedForCorrection => 'warning',
            self::Reviewed => 'info',
            self::Completed => 'success',
            self::Cancelled => 'danger',
            self::Closed => 'dark',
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
