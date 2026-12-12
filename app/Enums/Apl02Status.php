<?php

namespace App\Enums;

/**
 * Status formulir APL-02 (asesmen mandiri).
 *
 * Status ini terpisah dari status pendaftaran, APL-01, asesmen, keputusan,
 * dan sertifikat. "Accepted" hanya berarti formulir diterima secara
 * administratif dan bukan keputusan kompetensi final.
 */
enum Apl02Status: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case Revision = 'revision';
    case Resubmitted = 'resubmitted';
    case Accepted = 'accepted';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Diajukan',
            self::UnderReview => 'Dalam Peninjauan',
            self::Revision => 'Perlu Revisi',
            self::Resubmitted => 'Diajukan Ulang',
            self::Accepted => 'Diterima Administratif',
            self::Rejected => 'Ditolak',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::Submitted => 'info',
            self::UnderReview => 'primary',
            self::Revision => 'warning',
            self::Resubmitted => 'info',
            self::Accepted => 'success',
            self::Rejected => 'danger',
        };
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Submitted],
            self::Submitted => [self::UnderReview, self::Revision, self::Accepted, self::Rejected],
            self::UnderReview => [self::Revision, self::Accepted, self::Rejected],
            self::Revision => [self::Resubmitted],
            self::Resubmitted => [self::UnderReview, self::Revision, self::Accepted, self::Rejected],
            self::Accepted, self::Rejected => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function isEditableByApplicant(): bool
    {
        return in_array($this, [self::Draft, self::Revision], true);
    }

    public function requiresReason(): bool
    {
        return in_array($this, [self::Revision, self::Rejected], true);
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::Accepted, self::Rejected], true);
    }

    public function isAccepted(): bool
    {
        return $this === self::Accepted;
    }

    public function isSubmitted(): bool
    {
        return in_array($this, [self::Submitted, self::UnderReview, self::Resubmitted], true);
    }

    /** @return array<string, string> */
    public static function workflowOptions(): array
    {
        return self::options();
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
