<?php

namespace App\Enums;

/**
 * Status kerja sama mitra.
 *
 * Nilai disimpan dalam bahasa Indonesia agar sesuai dengan alur verifikasi
 * operasional LSP dan tidak dicampur dengan EntityStatus milik entitas lain.
 */
enum MitraStatus: string
{
    case Draft = 'draft';
    case PendingVerification = 'menunggu_verifikasi';
    case Active = 'aktif';
    case Suspended = 'ditangguhkan';
    case Inactive = 'nonaktif';
    case Rejected = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::PendingVerification => 'Menunggu Verifikasi',
            self::Active => 'Aktif',
            self::Suspended => 'Ditangguhkan',
            self::Inactive => 'Nonaktif',
            self::Rejected => 'Ditolak',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::PendingVerification => 'warning',
            self::Active => 'success',
            self::Suspended => 'danger',
            self::Inactive => 'dark',
            self::Rejected => 'danger',
        };
    }

    public function isOperational(): bool
    {
        return $this === self::Active;
    }

    /**
     * Transisi status yang diizinkan. Transisi di luar daftar ini ditolak
     * oleh service dan tidak dapat dipaksa melalui request.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::PendingVerification],
            self::PendingVerification => [self::Active, self::Rejected],
            self::Active => [self::Suspended, self::Inactive],
            self::Suspended => [self::Active, self::Inactive],
            self::Inactive => [],
            self::Rejected => [self::Draft],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function requiresReason(): bool
    {
        return in_array($this, [self::Suspended, self::Rejected, self::Inactive], true);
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
