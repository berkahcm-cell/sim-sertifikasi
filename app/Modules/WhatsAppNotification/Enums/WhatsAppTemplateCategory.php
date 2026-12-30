<?php

namespace App\Modules\WhatsAppNotification\Enums;

enum WhatsAppTemplateCategory: string
{
    case Pendaftaran = 'pendaftaran';
    case Apl01 = 'apl_01';
    case Apl02 = 'apl_02';
    case Administrasi = 'administrasi';
    case Penjadwalan = 'penjadwalan';
    case Asesmen = 'asesmen';
    case Keputusan = 'keputusan';
    case Sertifikat = 'sertifikat';

    public function label(): string
    {
        return match ($this) {
            self::Pendaftaran => 'Pendaftaran',
            self::Apl01 => 'APL-01',
            self::Apl02 => 'APL-02',
            self::Administrasi => 'Administrasi',
            self::Penjadwalan => 'Penjadwalan',
            self::Asesmen => 'Asesmen',
            self::Keputusan => 'Keputusan Sertifikasi',
            self::Sertifikat => 'Sertifikat',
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
        if ($value === null) {
            return '-';
        }

        return self::tryFrom($value)?->label() ?? $value;
    }
}
