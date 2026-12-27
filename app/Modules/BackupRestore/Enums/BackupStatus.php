<?php

namespace App\Modules\BackupRestore\Enums;

enum BackupStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';
    case Verified = 'verified';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Running => 'Running',
            self::Completed => 'Completed',
            self::Failed => 'Failed',
            self::Verified => 'Verified',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'secondary',
            self::Running => 'info',
            self::Completed => 'primary',
            self::Failed => 'danger',
            self::Verified => 'success',
        };
    }

    public function isUsable(): bool
    {
        return in_array($this, [self::Completed, self::Verified], true);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
