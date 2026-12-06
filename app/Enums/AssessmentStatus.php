<?php

namespace App\Enums;

enum AssessmentStatus: string
{
    case NotStarted = 'not_started';
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case Reviewed = 'reviewed';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::NotStarted => 'Belum Dimulai',
            self::InProgress => 'Sedang Berlangsung',
            self::Submitted => 'Dikirim',
            self::Reviewed => 'Ditinjau',
            self::Closed => 'Ditutup',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
