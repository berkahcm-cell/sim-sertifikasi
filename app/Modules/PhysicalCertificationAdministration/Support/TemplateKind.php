<?php

namespace App\Modules\PhysicalCertificationAdministration\Support;

enum TemplateKind: string
{
    case OfficialBnsp = 'official_bnsp';
    case InternalLsp = 'internal_lsp';

    public function label(): string
    {
        return match ($this) {
            self::OfficialBnsp => 'Resmi BNSP (sumber wajib jelas)',
            self::InternalLsp => 'Internal LSP KOMSINDO',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return [
            self::OfficialBnsp->value => self::OfficialBnsp->label(),
            self::InternalLsp->value => self::InternalLsp->label(),
        ];
    }
}
