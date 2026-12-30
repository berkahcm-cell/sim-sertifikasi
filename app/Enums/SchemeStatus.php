<?php

namespace App\Enums;

/**
 * Status siklus hidup skema sertifikasi.
 *
 * Nilai disimpan dalam bahasa Indonesia agar selaras dengan alur verifikasi
 * LSP dan dipisahkan dari EntityStatus milik entitas lain. Status tidak
 * berubah otomatis hanya karena data dibuat atau diperbarui; setiap transisi
 * harus melalui aksi resmi dengan permission, validasi, dan audit.
 */
enum SchemeStatus: string
{
    case Draft = 'draft';
    case PendingVerification = 'menunggu_verifikasi';
    case Active = 'aktif';
    case NeedsRevision = 'perlu_perbaikan';
    case Suspended = 'ditangguhkan';
    case Inactive = 'nonaktif';
    case Expired = 'kedaluwarsa';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::PendingVerification => 'Menunggu Verifikasi',
            self::Active => 'Aktif',
            self::NeedsRevision => 'Perlu Perbaikan',
            self::Suspended => 'Ditangguhkan',
            self::Inactive => 'Nonaktif',
            self::Expired => 'Kedaluwarsa',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::PendingVerification => 'warning',
            self::Active => 'success',
            self::NeedsRevision => 'info',
            self::Suspended => 'danger',
            self::Inactive => 'dark',
            self::Expired => 'danger',
        };
    }

    /**
     * Hanya status aktif yang dianggap operasional/published untuk pendaftaran.
     */
    public function isOperational(): bool
    {
        return $this === self::Active;
    }

    /**
     * Status tujuan yang diizinkan. Superadmin mendapat jalur pintas
     * `draft` -> `aktif` tanpa melewati `menunggu_verifikasi`.
     *
     * @return list<self>
     */
    public function allowedTransitions(bool $superadminBypass = false): array
    {
        return match ($this) {
            self::Draft => $superadminBypass
                ? [self::PendingVerification, self::Active]
                : [self::PendingVerification],
            self::PendingVerification => [self::Active, self::NeedsRevision],
            self::NeedsRevision => [self::PendingVerification],
            self::Active => [self::Suspended, self::Inactive, self::Expired],
            self::Suspended => [self::Active, self::Inactive],
            self::Expired => [self::Active, self::Inactive],
            self::Inactive => [self::PendingVerification],
        };
    }

    public function canTransitionTo(self $target, bool $superadminBypass = false): bool
    {
        return in_array($target, $this->allowedTransitions($superadminBypass), true);
    }

    public function requiresReason(): bool
    {
        return in_array($this, [
            self::NeedsRevision,
            self::Suspended,
            self::Inactive,
            self::Expired,
        ], true);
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
