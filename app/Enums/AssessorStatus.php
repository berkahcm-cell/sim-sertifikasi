<?php

namespace App\Enums;

/**
 * Status keaktifan asesor.
 *
 * Nilai lama pada kolom `assessors.status` memakai EntityStatus. Enum ini
 * mempertahankan nilai yang sudah ada agar data historis tetap valid, sambil
 * menambahkan aturan transisi dan tampilan badge khusus asesor.
 */
enum AssessorStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Inactive = 'inactive';
    case Expired = 'expired';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Suspended => 'Ditangguhkan',
            self::Inactive => 'Tidak Aktif',
            self::Expired => 'Kedaluwarsa',
            self::Archived => 'Diarsipkan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Suspended => 'warning',
            self::Inactive => 'secondary',
            self::Expired => 'danger',
            self::Archived => 'dark',
        };
    }

    public function isOperational(): bool
    {
        return $this === self::Active;
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Active => [self::Suspended, self::Inactive, self::Expired, self::Archived],
            self::Suspended => [self::Active, self::Inactive, self::Archived],
            self::Inactive => [self::Active, self::Archived],
            self::Expired => [self::Active, self::Archived],
            self::Archived => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function requiresReason(): bool
    {
        return in_array($this, [self::Suspended, self::Inactive, self::Expired, self::Archived], true);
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
