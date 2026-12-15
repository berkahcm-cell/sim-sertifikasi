<?php

namespace App\Enums;

enum AssessmentEvidenceType: string
{
    case Observation = 'observation';
    case OralQuestioning = 'oral_questioning';
    case WrittenTest = 'written_test';
    case Demonstration = 'demonstration';
    case Portfolio = 'portfolio';
    case Product = 'product';
    case ThirdPartyReport = 'third_party_report';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Observation => 'Observasi',
            self::OralQuestioning => 'Wawancara Lisan',
            self::WrittenTest => 'Tes Tertulis',
            self::Demonstration => 'Demonstrasi',
            self::Portfolio => 'Portofolio',
            self::Product => 'Produk/Hasil Kerja',
            self::ThirdPartyReport => 'Laporan Pihak Ketiga',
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
