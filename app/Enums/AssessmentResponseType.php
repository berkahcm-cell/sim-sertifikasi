<?php

namespace App\Enums;

/**
 * Tipe jawaban/response yang diizinkan pada item instrumen.
 */
enum AssessmentResponseType: string
{
    case Text = 'text';
    case Textarea = 'textarea';
    case YesNo = 'yes_no';
    case SingleChoice = 'single_choice';
    case MultipleChoice = 'multiple_choice';
    case Date = 'date';
    case Number = 'number';
    case File = 'file';
    case Rating = 'rating';
    case ObservationNote = 'observation_note';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Teks Pendek',
            self::Textarea => 'Teks Panjang',
            self::YesNo => 'Ya / Tidak',
            self::SingleChoice => 'Pilihan Tunggal',
            self::MultipleChoice => 'Pilihan Ganda',
            self::Date => 'Tanggal',
            self::Number => 'Angka',
            self::File => 'Berkas',
            self::Rating => 'Skala Penilaian',
            self::ObservationNote => 'Catatan Observasi',
        };
    }

    public function usesOptions(): bool
    {
        return in_array($this, [self::YesNo, self::SingleChoice, self::MultipleChoice], true);
    }

    public function isMultiValue(): bool
    {
        return $this === self::MultipleChoice;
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
