<?php

namespace App\Enums;

/**
 * Jenis dokumen mitra. Nilai disimpan pada kolom category di file_attachments
 * agar tidak perlu membuat tabel dokumen baru.
 */
enum MitraDocumentType: string
{
    case Legalitas = 'legalitas';
    case PermohonanKerjasama = 'permohonan_kerjasama';
    case Mou = 'mou';
    case Penetapan = 'penetapan';
    case Pendukung = 'pendukung';

    public function label(): string
    {
        return match ($this) {
            self::Legalitas => 'Dokumen Legalitas Lembaga',
            self::PermohonanKerjasama => 'Surat Permohonan Kerja Sama',
            self::Mou => 'Perjanjian / MOU',
            self::Penetapan => 'Dokumen Penetapan / Penunjukan',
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
        return self::tryFrom((string) $value)?->label() ?? 'Dokumen';
    }
}
