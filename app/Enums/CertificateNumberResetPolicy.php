<?php

namespace App\Enums;

/**
 * Kebijakan reset urutan penomoran sertifikat (Sprint 20).
 */
enum CertificateNumberResetPolicy: string
{
    case Yearly = 'yearly';
    case Monthly = 'monthly';
    case Never = 'never';

    public function label(): string
    {
        return match ($this) {
            self::Yearly => 'Reset Tahunan',
            self::Monthly => 'Reset Bulanan',
            self::Never => 'Tidak Pernah Reset',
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
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
