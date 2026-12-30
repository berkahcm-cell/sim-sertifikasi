<?php

namespace App\Modules\WhatsAppNotification\Enums;

enum WhatsAppMessageStatus: string
{
    case Draft = 'draft';
    case Prepared = 'prepared';
    case Opened = 'opened';
    case ConfirmedSent = 'confirmed_sent';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Prepared => 'Disiapkan',
            self::Opened => 'WhatsApp Dibuka',
            self::ConfirmedSent => 'Konfirmasi Manual',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::Prepared => 'info',
            self::Opened => 'primary',
            self::ConfirmedSent => 'success',
            self::Cancelled => 'dark',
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

    public function isOpenable(): bool
    {
        return in_array($this, [self::Prepared, self::Opened], true);
    }

    public function isConfirmable(): bool
    {
        return in_array($this, [self::Prepared, self::Opened], true);
    }

    public function isCancellable(): bool
    {
        return in_array($this, [self::Draft, self::Prepared, self::Opened], true);
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Draft, self::Prepared], true);
    }
}
