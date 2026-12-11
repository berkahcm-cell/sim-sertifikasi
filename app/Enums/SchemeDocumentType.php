<?php

namespace App\Enums;

/**
 * Jenis dokumen skema. Nilai disimpan pada kolom category di file_attachments
 * agar tidak membuat tabel dokumen baru dan tetap memakai mekanisme unggah
 * privat yang sudah dipakai Mitra, TUK, dan Asesor.
 */
enum SchemeDocumentType: string
{
    case Skema = 'scheme_skema';
    case Penetapan = 'scheme_penetapan';
    case Pendukung = 'scheme_pendukung';
    case Revisi = 'scheme_revisi';

    public function label(): string
    {
        return match ($this) {
            self::Skema => 'Dokumen Skema Sertifikasi',
            self::Penetapan => 'Dokumen Penetapan / Pengesahan',
            self::Pendukung => 'Dokumen Pendukung',
            self::Revisi => 'Dokumen Revisi / Versi Sebelumnya',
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
        return self::tryFrom((string) $value)?->label() ?? 'Dokumen Skema';
    }
}
