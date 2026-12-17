<?php

namespace App\Enums;

/**
 * Status keputusan sertifikasi (Sprint 19).
 *
 * Berbeda dari hasil asesmen K/BK dan rekomendasi asesor. Nilai `issued`
 * sengaja tidak digunakan; penerbitan sertifikat adalah tanggung jawab
 * Sprint 20 dan memiliki entitas serta statusnya sendiri.
 */
enum CertificationDecisionStatus: string
{
    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case UnderReview = 'under_review';
    case Returned = 'returned';
    case Deferred = 'deferred';
    case Competent = 'competent';
    case NotYetCompetent = 'not_yet_competent';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::PendingReview => 'Menunggu Review',
            self::UnderReview => 'Sedang Direview',
            self::Returned => 'Dikembalikan',
            self::Deferred => 'Ditunda',
            self::Competent => 'Kompeten',
            self::NotYetCompetent => 'Belum Kompeten',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::PendingReview => 'warning',
            self::UnderReview => 'info',
            self::Returned => 'warning',
            self::Deferred => 'secondary',
            self::Competent => 'success',
            self::NotYetCompetent => 'danger',
            self::Cancelled => 'dark',
        };
    }

    /** Status final yang telah ditetapkan dan tidak boleh diedit langsung. */
    public function isFinal(): bool
    {
        return in_array($this, [self::Competent, self::NotYetCompetent, self::Cancelled], true);
    }

    /** Status yang dapat dikoreksi melalui versi baru. */
    public function canBeCorrected(): bool
    {
        return in_array($this, [self::Competent, self::NotYetCompetent, self::Cancelled], true);
    }

    /** Status yang masih dalam proses sebelum penetapan final. */
    public function isInProcess(): bool
    {
        return in_array($this, [
            self::Draft,
            self::PendingReview,
            self::UnderReview,
            self::Returned,
            self::Deferred,
        ], true);
    }

    /** Status yang boleh menghasilkan sertifikat kompeten pada Sprint 20. */
    public function allowsCertificateIssuance(): bool
    {
        return $this === self::Competent;
    }

    /** Status yang boleh ditugaskan ke pengambil keputusan. */
    public function acceptsAssignment(): bool
    {
        return in_array($this, [self::Draft, self::PendingReview, self::Returned, self::Deferred], true);
    }

    /** Status yang dapat direview/diputuskan oleh pengambil keputusan. */
    public function awaitsDecision(): bool
    {
        return in_array($this, [self::PendingReview, self::UnderReview], true);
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

    /** @return array<string, string> */
    public static function finalOptions(): array
    {
        return [
            self::Competent->value => self::Competent->label(),
            self::NotYetCompetent->value => self::NotYetCompetent->label(),
        ];
    }

    /** Dipakai untuk menyinkronkan kolom warisan `certification_decisions.status`. */
    public function legacyStatus(): DecisionStatus
    {
        return match ($this) {
            self::Draft, self::PendingReview, self::UnderReview, self::Returned, self::Deferred => DecisionStatus::Pending,
            self::Competent => DecisionStatus::Competent,
            self::NotYetCompetent => DecisionStatus::NotYetCompetent,
            self::Cancelled => DecisionStatus::Cancelled,
        };
    }
}
