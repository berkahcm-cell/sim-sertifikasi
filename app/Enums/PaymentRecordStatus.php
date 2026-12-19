<?php

namespace App\Enums;

/**
 * Status transaksi pembayaran Sprint 21.
 *
 * Terpisah dari enum warisan PaymentStatus yang disinkronkan pada kolom
 * `payments.status` agar modul lama tetap kompatibel.
 */
enum PaymentRecordStatus: string
{
    case Pending = 'pending';
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case Verified = 'verified';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Pembayaran',
            self::Submitted => 'Diajukan',
            self::UnderReview => 'Sedang Diverifikasi',
            self::Verified => 'Terverifikasi',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
            self::Refunded => 'Dikembalikan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'secondary',
            self::Submitted => 'info',
            self::UnderReview => 'warning',
            self::Verified => 'success',
            self::Rejected => 'danger',
            self::Cancelled => 'dark',
            self::Refunded => 'primary',
        };
    }

    public function isVerified(): bool
    {
        return $this === self::Verified;
    }

    public function countsAsReceipt(): bool
    {
        return $this === self::Verified;
    }

    public function isOpen(): bool
    {
        return in_array($this, [self::Pending, self::Submitted, self::UnderReview, self::Rejected], true);
    }

    public function canBeReviewed(): bool
    {
        return in_array($this, [self::Submitted, self::UnderReview], true);
    }

    public function legacyStatus(): PaymentStatus
    {
        return match ($this) {
            self::Verified => PaymentStatus::Paid,
            self::Cancelled => PaymentStatus::Cancelled,
            self::Refunded => PaymentStatus::Refunded,
            self::Rejected => PaymentStatus::Failed,
            default => PaymentStatus::Pending,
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
        return collect(self::cases())->mapWithKeys(fn (self $case): array => [$case->value => $case->label()])->all();
    }
}
