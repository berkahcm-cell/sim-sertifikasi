<?php

namespace App\Enums;

enum AssessmentObservationMethod: string
{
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
            self::Observation => 'Observasi',
            self::Interview => 'Wawancara',
            self::Demonstration => 'Demonstrasi',
            self::WrittenTest => 'Tes Tertulis',
            self::Portfolio => 'Portofolio',
            self::ProductReview => 'Pemeriksaan Produk',
            self::Other => 'Lainnya',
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
