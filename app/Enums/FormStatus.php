<?php

namespace App\Enums;

enum FormStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case Revision = 'revision';
    /** @deprecated Gunakan Verified untuk alur APL-01 Sprint 12. */
    case Approved = 'approved';
    case Verified = 'verified';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Diajukan',
            self::UnderReview => 'Dalam Peninjauan',
            self::Revision => 'Perlu Revisi',
            self::Approved, self::Verified => 'Terverifikasi',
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
            self::Approved, self::Verified => 'success',
            self::Rejected => 'danger',
        };
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Submitted],
            self::Submitted => [self::UnderReview, self::Revision, self::Verified, self::Rejected],
            self::UnderReview => [self::Revision, self::Verified, self::Rejected],
            self::Revision => [self::Submitted],
            self::Approved, self::Verified, self::Rejected => [],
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
        return in_array($this, [self::Approved, self::Verified, self::Rejected], true);
    }

    public function isVerified(): bool
    {
        return in_array($this, [self::Approved, self::Verified], true);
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
    public static function workflowOptions(): array
    {
        return [
            self::Draft->value => self::Draft->label(),
            self::Submitted->value => self::Submitted->label(),
            self::UnderReview->value => self::UnderReview->label(),
            self::Revision->value => self::Revision->label(),
            self::Verified->value => self::Verified->label(),
            self::Rejected->value => self::Rejected->label(),
        ];
    }
}
