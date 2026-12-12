<?php

namespace App\Enums;

/**
 * Status pendaftaran asesi.
 *
 * Status ini khusus siklus administrasi pendaftaran dan tidak boleh dipakai
 * untuk jadwal, asesmen, rekomendasi asesor, keputusan sertifikasi, atau
 * sertifikat. Setiap transisi harus melalui service resmi dan tercatat pada
 * registration_status_histories.
 */
enum RegistrationStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case Revision = 'revision';
    case Verified = 'verified';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Diajukan',
            self::UnderReview => 'Dalam Peninjauan',
            self::Revision => 'Perlu Revisi',
            self::Verified => 'Terverifikasi',
            self::Rejected => 'Ditolak',
            self::Withdrawn => 'Ditarik',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::Submitted => 'info',
            self::UnderReview => 'primary',
            self::Revision => 'warning',
            self::Verified => 'success',
            self::Rejected => 'danger',
            self::Withdrawn => 'dark',
        };
    }

    /**
     * Transisi status yang diizinkan oleh alur Sprint 11.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Submitted, self::Withdrawn],
            self::Submitted => [self::UnderReview, self::Revision, self::Verified, self::Rejected, self::Withdrawn],
            self::UnderReview => [self::Revision, self::Verified, self::Rejected, self::Withdrawn],
            self::Revision => [self::Submitted, self::Withdrawn],
            self::Verified, self::Rejected, self::Withdrawn => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /**
     * Status yang masih boleh diubah oleh asesi (termasuk mengirim ulang).
     */
    public function isEditableByApplicant(): bool
    {
        return in_array($this, [self::Draft, self::Revision], true);
    }

    public function requiresReason(): bool
    {
        return in_array($this, [self::Revision, self::Rejected, self::Withdrawn], true);
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Verified, self::Rejected, self::Withdrawn], true);
    }

    public function isInProcess(): bool
    {
        return in_array($this, [self::Submitted, self::UnderReview, self::Revision], true);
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
