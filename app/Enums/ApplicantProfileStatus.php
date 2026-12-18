<?php

namespace App\Enums;

enum ApplicantProfileStatus: string
{
    case Draft = 'draft';
    case Incomplete = 'incomplete';
    case Complete = 'complete';
    case Verified = 'verified';
    case NeedsRevision = 'needs_revision';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Incomplete => 'Belum Lengkap',
            self::Complete => 'Lengkap',
            self::Verified => 'Terverifikasi',
            self::NeedsRevision => 'Perlu Revisi',
            self::Inactive => 'Tidak Aktif',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::Incomplete => 'warning',
            self::Complete => 'info',
            self::Verified => 'success',
            self::NeedsRevision => 'danger',
            self::Inactive => 'dark',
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
