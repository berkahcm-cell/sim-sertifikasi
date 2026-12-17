<?php

namespace App\Enums;

/**
 * Status hasil pemeriksaan kelayakan keputusan (Sprint 19).
 */
enum DecisionEligibilityStatus: string
{
    case Valid = 'valid';
    case Invalid = 'invalid';
    case Incomplete = 'incomplete';
    case NotApplicable = 'not_applicable';

    public function label(): string
    {
        return match ($this) {
            self::Valid => 'Valid',
            self::Invalid => 'Tidak Valid',
            self::Incomplete => 'Belum Lengkap',
            self::NotApplicable => 'Tidak Berlaku',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Valid => 'success',
            self::Invalid => 'danger',
            self::Incomplete => 'warning',
            self::NotApplicable => 'secondary',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
