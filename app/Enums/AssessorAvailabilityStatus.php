<?php

namespace App\Enums;

enum AssessorAvailabilityStatus: string
{
    case Available = 'available';
    case Unavailable = 'unavailable';
    case Leave = 'leave';
    case Blocked = 'blocked';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Tersedia',
            self::Unavailable => 'Tidak Tersedia',
            self::Leave => 'Cuti',
            self::Blocked => 'Diblokir',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Unavailable => 'warning',
            self::Leave => 'info',
            self::Blocked => 'danger',
        };
    }

    public function blocksAssignment(): bool
    {
        return $this !== self::Available;
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Status yang menghalangi penugasan.
     *
     * @return list<string>
     */
    public static function blockingValues(): array
    {
        return array_values(array_map(
            fn (self $status): string => $status->value,
            array_filter(self::cases(), fn (self $status): bool => $status->blocksAssignment()),
        ));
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
