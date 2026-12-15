<?php

namespace App\Enums;

/**
 * Peran asesor dalam tim penugasan.
 *
 * Nilai `lead` dan `member` dipertahankan untuk data pivot lama pada tabel
 * schedule_assessors yang sudah ada sebelum Sprint 16.
 */
enum AssessorAssignmentRole: string
{
    case LeadAssessor = 'lead_assessor';
    case MemberAssessor = 'member_assessor';
    case Observer = 'observer';
    case LegacyLead = 'lead';
    case LegacyMember = 'member';

    public function label(): string
    {
        return match ($this) {
            self::LeadAssessor => 'Asesor Utama',
            self::MemberAssessor => 'Anggota Tim',
            self::Observer => 'Pengamat',
            self::LegacyLead => 'Asesor Utama',
            self::LegacyMember => 'Anggota',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::LeadAssessor, self::LegacyLead => 'primary',
            self::MemberAssessor => 'info',
            self::Observer, self::LegacyMember => 'secondary',
        };
    }

    public function isLead(): bool
    {
        return in_array($this, [self::LeadAssessor, self::LegacyLead], true);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Opsi peran yang dapat dipilih Admin LSP pada form penugasan.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::LeadAssessor->value => self::LeadAssessor->label(),
            self::MemberAssessor->value => self::MemberAssessor->label(),
            self::Observer->value => self::Observer->label(),
        ];
    }
}
