<?php

namespace App\Enums;

/**
 * Jenis instrumen asesmen.
 *
 * Jenis instrumen tidak wajib digunakan semua skema. Konfigurasi ditentukan
 * oleh LSP melalui master instrumen per skema/versi skema.
 */
enum AssessmentInstrumentType: string
{
    case Mapa01 = 'mapa_01';
    case Mapa02 = 'mapa_02';
    case Observation = 'observation';
    case Interview = 'interview';
    case Demonstration = 'demonstration';
    case WrittenTest = 'written_test';
    case Portfolio = 'portfolio';
    case ProductReview = 'product_review';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Mapa01 => 'MAPA 01',
            self::Mapa02 => 'MAPA 02',
            self::Observation => 'Observasi',
            self::Interview => 'Wawancara',
            self::Demonstration => 'Demonstrasi',
            self::WrittenTest => 'Tes Tertulis',
            self::Portfolio => 'Portofolio',
            self::ProductReview => 'Pemeriksaan Produk',
            self::Other => 'Lainnya',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Mapa01, self::Mapa02 => 'primary',
            self::Observation => 'info',
            self::Interview => 'success',
            self::Demonstration => 'warning',
            self::WrittenTest => 'secondary',
            self::Portfolio => 'dark',
            self::ProductReview => 'primary',
            self::Other => 'secondary',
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
