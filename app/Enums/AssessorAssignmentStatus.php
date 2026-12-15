<?php

namespace App\Enums;

/**
 * Status penugasan asesor pada satu jadwal asesmen.
 *
 * Penugasan yang diganti atau dibatalkan tetap disimpan agar riwayat dan
 * audit penugasan tidak hilang.
 */
enum AssessorAssignmentStatus: string
{
    case Pending = 'pending';
    case Offered = 'offered';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Confirmed = 'confirmed';
    case Replaced = 'replaced';
    case Cancelled = 'cancelled';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu',
            self::Offered => 'Ditawarkan',
            self::Accepted => 'Diterima Asesor',
            self::Rejected => 'Ditolak Asesor',
            self::Confirmed => 'Dikonfirmasi',
            self::Replaced => 'Diganti',
            self::Cancelled => 'Dibatalkan',
            self::Completed => 'Selesai',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'secondary',
            self::Offered => 'info',
            self::Accepted => 'primary',
            self::Rejected => 'danger',
            self::Confirmed => 'success',
            self::Replaced => 'warning',
            self::Cancelled => 'dark',
            self::Completed => 'success',
        };
    }

    /**
     * Status yang masih menempati slot asesor pada jadwal.
     *
     * @return list<string>
     */
    public static function activeValues(): array
    {
        return [
            self::Pending->value,
            self::Offered->value,
            self::Accepted->value,
            self::Confirmed->value,
        ];
    }

    /**
     * Status yang dihitung sebagai kesiapan pelaksanaan asesmen.
     *
     * @return list<string>
     */
    public static function readyValues(): array
    {
        return [
            self::Accepted->value,
            self::Confirmed->value,
        ];
    }

    public function isActive(): bool
    {
        return in_array($this->value, self::activeValues(), true);
    }

    public function isReady(): bool
    {
        return in_array($this->value, self::readyValues(), true);
    }

    public function isRespondable(): bool
    {
        return in_array($this, [self::Pending, self::Offered], true);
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
