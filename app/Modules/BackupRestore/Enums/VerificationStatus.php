<?php

namespace App\Modules\BackupRestore\Enums;

enum VerificationStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Belum Diverifikasi',
            self::Verified => 'Terverifikasi',
            self::Failed => 'Gagal Verifikasi',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'secondary',
            self::Verified => 'success',
            self::Failed => 'danger',
        };
    }
}
