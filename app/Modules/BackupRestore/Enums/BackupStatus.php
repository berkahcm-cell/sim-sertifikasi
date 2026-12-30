<?php

namespace App\Modules\BackupRestore\Enums;

enum BackupStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Verifying = 'verifying';
    case Completed = 'completed';
    case Verified = 'verified';
    case Failed = 'failed';
    case Corrupted = 'corrupted';
    case Expired = 'expired';
    case Deleted = 'deleted';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Running => 'Berjalan',
            self::Verifying => 'Sedang Diverifikasi',
            self::Completed => 'Selesai',
            self::Verified => 'Terverifikasi',
            self::Failed => 'Gagal',
            self::Corrupted => 'Rusak',
            self::Expired => 'Kedaluwarsa',
            self::Deleted => 'Dihapus',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'secondary',
            self::Running, self::Verifying => 'info',
            self::Completed => 'primary',
            self::Verified => 'success',
            self::Failed, self::Corrupted => 'danger',
            self::Expired => 'warning',
            self::Deleted => 'dark',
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
