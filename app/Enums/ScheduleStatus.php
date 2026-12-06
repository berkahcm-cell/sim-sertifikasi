<?php

namespace App\Enums;

enum ScheduleStatus: string
{
    case Unscheduled = 'unscheduled';
    case Scheduled = 'scheduled';
    case Rescheduled = 'rescheduled';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Unscheduled => 'Belum Dijadwalkan',
            self::Scheduled => 'Terjadwal',
            self::Rescheduled => 'Dijadwalkan Ulang',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
