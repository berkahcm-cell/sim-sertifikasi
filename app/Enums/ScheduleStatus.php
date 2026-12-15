<?php

namespace App\Enums;

/**
 * Status jadwal asesmen.
 *
 * Nilai lama (unscheduled/scheduled) dipertahankan agar data dan pengujian
 * sprint sebelumnya tidak rusak. Jadwal baru memakai status alur Sprint 15.
 */
enum ScheduleStatus: string
{
    // Status alur Sprint 15.
    case Draft = 'draft';
    case Open = 'open';
    case Full = 'full';
    case Confirmed = 'confirmed';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Rescheduled = 'rescheduled';
    case Cancelled = 'cancelled';

    // Nilai lama yang masih dapat muncul pada data historis.
    case Unscheduled = 'unscheduled';
    case Scheduled = 'scheduled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Open => 'Dibuka',
            self::Full => 'Penuh',
            self::Confirmed => 'Terkonfirmasi',
            self::InProgress => 'Berlangsung',
            self::Completed => 'Selesai',
            self::Rescheduled => 'Dijadwalkan Ulang',
            self::Cancelled => 'Dibatalkan',
            self::Unscheduled => 'Belum Dijadwalkan',
            self::Scheduled => 'Terjadwal',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::Open, self::Scheduled => 'info',
            self::Full => 'warning',
            self::Confirmed => 'primary',
            self::InProgress => 'primary',
            self::Completed => 'success',
            self::Rescheduled => 'warning',
            self::Cancelled => 'danger',
            self::Unscheduled => 'secondary',
        };
    }

    /**
     * Jadwal yang masih dianggap aktif untuk konflik TUK dan peserta.
     */
    public function isActive(): bool
    {
        return in_array($this, [
            self::Draft,
            self::Open,
            self::Full,
            self::Confirmed,
            self::InProgress,
            self::Scheduled,
        ], true);
    }

    /**
     * Status yang boleh terlihat sebagai jadwal resmi oleh Asesi.
     */
    public function isVisibleToApplicant(): bool
    {
        return in_array($this, [
            self::Open,
            self::Full,
            self::Confirmed,
            self::InProgress,
            self::Completed,
            self::Rescheduled,
            self::Cancelled,
            self::Scheduled,
        ], true);
    }

    public function isClosed(): bool
    {
        return in_array($this, [self::Completed, self::Cancelled], true);
    }

    /**
     * Status sumber memungkinkan peserta ditambahkan.
     */
    public function allowsParticipantChanges(): bool
    {
        return in_array($this, [self::Draft, self::Open, self::Full, self::Scheduled], true);
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Open, self::Cancelled],
            self::Open => [self::Full, self::Confirmed, self::Cancelled, self::Rescheduled],
            self::Full => [self::Open, self::Confirmed, self::Cancelled, self::Rescheduled],
            self::Confirmed => [self::InProgress, self::Completed, self::Cancelled, self::Rescheduled],
            self::InProgress => [self::Completed],
            self::Scheduled => [self::Open, self::Full, self::Confirmed, self::InProgress, self::Completed, self::Cancelled, self::Rescheduled],
            self::Unscheduled => [self::Draft, self::Cancelled],
            self::Completed, self::Rescheduled, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Opsi status utama untuk form dan filter Sprint 15.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::Draft->value => self::Draft->label(),
            self::Open->value => self::Open->label(),
            self::Full->value => self::Full->label(),
            self::Confirmed->value => self::Confirmed->label(),
            self::InProgress->value => self::InProgress->label(),
            self::Completed->value => self::Completed->label(),
            self::Rescheduled->value => self::Rescheduled->label(),
            self::Cancelled->value => self::Cancelled->label(),
        ];
    }

    /**
     * @return list<string>
     */
    public static function activeValues(): array
    {
        return array_values(array_map(
            fn (self $status): string => $status->value,
            array_filter(self::cases(), fn (self $status): bool => $status->isActive()),
        ));
    }
}
