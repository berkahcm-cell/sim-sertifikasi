<?php

namespace App\Modules\PhysicalCertificationAdministration\Support;

enum TemplateCategory: string
{
    case OfficialBnsp = 'official_bnsp';
    case InternalLsp = 'internal_lsp';
    case Letter = 'letter';
    case Attendance = 'attendance';
    case Minutes = 'minutes';
    case Recap = 'recap';
    case Report = 'report';

    public function label(): string
    {
        return match ($this) {
            self::OfficialBnsp => 'Resmi BNSP',
            self::InternalLsp => 'Internal LSP',
            self::Letter => 'Surat',
            self::Attendance => 'Daftar Hadir',
            self::Minutes => 'Berita Acara',
            self::Recap => 'Rekap',
            self::Report => 'Laporan',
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
        return [
            self::OfficialBnsp->value => self::OfficialBnsp->label(),
            self::InternalLsp->value => self::InternalLsp->label(),
            self::Letter->value => self::Letter->label(),
            self::Attendance->value => self::Attendance->label(),
            self::Minutes->value => self::Minutes->label(),
            self::Recap->value => self::Recap->label(),
            self::Report->value => self::Report->label(),
        ];
    }
}
