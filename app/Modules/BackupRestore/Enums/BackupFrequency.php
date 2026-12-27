<?php

namespace App\Modules\BackupRestore\Enums;

enum BackupFrequency: string
{
    case Manual = 'manual';
    case Daily = 'daily';
    case Weekly = 'weekly';
    case Monthly = 'monthly';

    public function label(): string
    {
        return match ($this) {
            self::Manual => 'Manual',
            self::Daily => 'Harian',
            self::Weekly => 'Mingguan',
            self::Monthly => 'Bulanan',
        };
    }

    /** @return array<string, string> */
    public static function scheduleOptions(): array
    {
        return [
            self::Daily->value => self::Daily->label(),
            self::Weekly->value => self::Weekly->label(),
            self::Monthly->value => self::Monthly->label(),
        ];
    }
}
