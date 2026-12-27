<?php

namespace App\Modules\BackupRestore\Enums;

enum BackupType: string
{
    case Database = 'database';
    case File = 'file';
    case Full = 'full';

    public function label(): string
    {
        return match ($this) {
            self::Database => 'Backup Database',
            self::File => 'Backup File',
            self::Full => 'Full Backup',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Database => 'Mencadangkan seluruh database PostgreSQL dalam format custom pg_dump.',
            self::File => 'Mencadangkan file aplikasi pada storage privat dan publik aplikasi.',
            self::Full => 'Mencadangkan database dan file aplikasi dalam satu paket konsisten.',
        };
    }

    public function includesDatabase(): bool
    {
        return $this !== self::File;
    }

    public function includesFiles(): bool
    {
        return $this !== self::Database;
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
