<?php

namespace App\Enums;

enum ScheduleApplicantStatus: string
{
    case Scheduled = 'scheduled';
    case Attended = 'attended';
    case Absent = 'absent';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Terjadwal',
            self::Attended => 'Hadir',
            self::Absent => 'Tidak Hadir',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
