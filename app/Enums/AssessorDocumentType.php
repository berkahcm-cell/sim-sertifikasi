<?php

namespace App\Enums;

/**
 * Jenis dokumen asesor. Nilai disimpan pada kolom category di
 * file_attachments agar tidak membuat tabel dokumen baru.
 */
enum AssessorDocumentType: string
{
    case Sertifikat = 'assessor_sertifikat';
    case Kualifikasi = 'assessor_kualifikasi';
    case Identitas = 'assessor_identitas';
    case CurriculumVitae = 'assessor_cv';
    case Pendukung = 'assessor_pendukung';

    public function label(): string
    {
        return match ($this) {
            self::Sertifikat => 'Sertifikat Asesor',
            self::Kualifikasi => 'Dokumen Kualifikasi / Kompetensi',
            self::Identitas => 'Dokumen Identitas',
            self::CurriculumVitae => 'Curriculum Vitae',
            self::Pendukung => 'Dokumen Pendukung Lainnya',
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

    public static function labelFor(?string $value): string
    {
        return self::tryFrom((string) $value)?->label() ?? 'Dokumen Asesor';
    }
}
