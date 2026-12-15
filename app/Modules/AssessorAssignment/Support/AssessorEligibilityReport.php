<?php

namespace App\Modules\AssessorAssignment\Support;

use App\Enums\AssessorEligibilityResult;

final class AssessorEligibilityReport
{
    /**
     * @param  list<string>  $reasons
     * @param  array<string, bool>  $checks
     */
    public function __construct(
        public readonly AssessorEligibilityResult $status,
        public readonly array $reasons = [],
        public readonly array $checks = [],
    ) {}

    public static function eligible(array $checks = []): self
    {
        return new self(AssessorEligibilityResult::Eligible, [], $checks);
    }

    /**
     * @param  list<string>  $reasons
     */
    public static function ineligible(array $reasons, array $checks = []): self
    {
        return new self(AssessorEligibilityResult::Ineligible, array_values($reasons), $checks);
    }

    /**
     * @param  list<string>  $reasons
     */
    public static function needsReview(array $reasons, array $checks = []): self
    {
        return new self(AssessorEligibilityResult::NeedsReview, array_values($reasons), $checks);
    }

    public function isEligible(): bool
    {
        return $this->status->isEligible();
    }

    public function label(): string
    {
        return $this->status->label();
    }

    public function badgeClass(): string
    {
        return $this->status->badgeClass();
    }

    /**
     * @return array{status: string, label: string, reasons: list<string>}
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status->value,
            'label' => $this->status->label(),
            'reasons' => $this->reasons,
        ];
    }
}
