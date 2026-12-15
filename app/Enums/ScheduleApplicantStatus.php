<?php

namespace App\Enums;

/**
 * Status keikutsertaan Asesi pada satu jadwal asesmen.
 *
 * Status lama (scheduled/attended/absent) dipertahankan untuk kompatibilitas
 * data historis. Status baru mengikuti alur Sprint 15.
 */
enum ScheduleApplicantStatus: string
{
    case Registered = 'registered';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';
    case Transferred = 'transferred';
    case Completed = 'completed';

    // Nilai lama.
    case Scheduled = 'scheduled';
    case Attended = 'attended';
    case Absent = 'absent';

    public function label(): string
    {
        return match ($this) {
            self::Registered => 'Terdaftar',
            self::Confirmed => 'Terkonfirmasi',
            self::Cancelled => 'Dibatalkan',
            self::Transferred => 'Dipindahkan',
            self::Completed => 'Selesai',
            self::Scheduled => 'Terjadwal',
            self::Attended => 'Hadir',
            self::Absent => 'Tidak Hadir',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Registered, self::Scheduled => 'info',
            self::Confirmed, self::Attended => 'success',
            self::Cancelled, self::Absent => 'danger',
            self::Transferred => 'warning',
            self::Completed => 'primary',
        };
    }

    /**
     * Peserta yang menempati kapasitas jadwal.
     */
    public function occupiesCapacity(): bool
    {
        return in_array($this, [
            self::Registered,
            self::Confirmed,
            self::Scheduled,
            self::Attended,
            self::Absent,
        ], true);
    }

    /**
     * Peserta yang masih aktif mengikuti jadwal.
     */
    public function isActive(): bool
    {
        return $this->occupiesCapacity();
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return [
            self::Registered->value => self::Registered->label(),
            self::Confirmed->value => self::Confirmed->label(),
            self::Cancelled->value => self::Cancelled->label(),
            self::Transferred->value => self::Transferred->label(),
            self::Completed->value => self::Completed->label(),
        ];
    }

    /**
     * @return list<string>
     */
    public static function occupyingValues(): array
    {
        return array_values(array_map(
            fn (self $status): string => $status->value,
            array_filter(self::cases(), fn (self $status): bool => $status->occupiesCapacity()),
        ));
    }
}
