<?php

namespace App\Enums;

/**
 * Jenis dokumen TUK. Nilai disimpan pada kolom category di file_attachments
 * agar tidak membuat tabel dokumen baru.
 */
enum TukDocumentType: string
{
    case Pengajuan = 'tuk_pengajuan';
    case Penetapan = 'tuk_penetapan';
    case Fasilitas = 'tuk_fasilitas';
    case FotoFasilitas = 'tuk_foto_fasilitas';
    case Legalitas = 'tuk_legalitas';
    case Pendukung = 'tuk_pendukung';

    public function label(): string
    {
        return match ($this) {
            self::Pengajuan => 'Dokumen Pengajuan TUK',
            self::Penetapan => 'Dokumen Penetapan / Penunjukan TUK',
            self::Fasilitas => 'Dokumen Fasilitas',
            self::FotoFasilitas => 'Foto Fasilitas',
            self::Legalitas => 'Dokumen Legalitas / Kerja Sama',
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
        return self::tryFrom((string) $value)?->label() ?? 'Dokumen TUK';
    }
}
