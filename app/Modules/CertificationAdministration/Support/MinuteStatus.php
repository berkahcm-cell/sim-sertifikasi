<?php

namespace App\Modules\CertificationAdministration\Support;

enum MinuteStatus: string
{
    case Draft = 'draft';
    case Reviewed = 'reviewed';
    case Final = 'final';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Reviewed => 'Sudah Direview',
            self::Final => 'Final',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::Reviewed => 'info',
            self::Final => 'success',
        };
    }

    public function registryStatus(): DocumentStatus
    {
        return match ($this) {
            self::Draft => DocumentStatus::Draft,
            self::Reviewed => DocumentStatus::Reviewed,
            self::Final => DocumentStatus::Final,
        };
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
