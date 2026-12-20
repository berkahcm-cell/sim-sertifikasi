<?php

namespace App\Enums;

/**
 * Status hasil pemeriksaan kelayakan penerbitan sertifikat (Sprint 20).
 */
enum CertificateEligibilityStatus: string
{
    case Valid = 'valid';
    case Invalid = 'invalid';
    case Incomplete = 'incomplete';

    public function label(): string
    {
        return match ($this) {
            self::Valid => 'Valid',
            self::Invalid => 'Tidak Valid',
            self::Incomplete => 'Belum Lengkap',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Valid => 'success',
            self::Invalid => 'danger',
            self::Incomplete => 'warning',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
