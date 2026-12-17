<?php

namespace App\Policies;

use App\Enums\AssessmentResultStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Support\Rbac\DataScope;

class AssessmentResultPolicy
{
    public function __construct(private readonly DataScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('assessment-result.view')
            || $user->can('assessment-result.view-all')
            || $user->can('assessment-result.view-assigned');
    }

    public function view(User $user, AssessmentResult $result): bool
    {
        return $this->viewAny($user) && $this->inScope($user, $result);
    }

    public function update(User $user, AssessmentResult $result): bool
    {
        return $user->can('assessment-result.update')
            && $this->inScope($user, $result)
            && $this->isAssignedAssessor($user, $result)
            && ($result->result_status?->isAssessorEditable() ?? false);
    }

    public function submit(User $user, AssessmentResult $result): bool
    {
        return $user->can('assessment-result.submit')
            && $this->inScope($user, $result)
            && $this->isAssignedAssessor($user, $result)
            && ($result->result_status?->isAssessorEditable() ?? false);
    }

    public function linkEvidence(User $user, AssessmentResult $result): bool
    {
        return $user->can('assessment-result.link-evidence')
            && $this->inScope($user, $result)
            && $this->isAssignedAssessor($user, $result)
            && ($result->result_status?->isAssessorEditable() ?? false);
    }

    public function review(User $user, AssessmentResult $result): bool
    {
        return $user->can('assessment-result-review.review')
            && $this->inScope($user, $result)
            && ($result->result_status?->awaitsReview() ?? false);
    }

    public function returnResult(User $user, AssessmentResult $result): bool
    {
        return $user->can('assessment-result-review.return')
            && $this->inScope($user, $result)
            && ($result->result_status?->awaitsReview() ?? false);
    }

    public function close(User $user, AssessmentResult $result): bool
    {
        return $user->can('assessment-result-review.close')
            && $this->inScope($user, $result)
            && $result->result_status === AssessmentResultStatus::Reviewed;
    }

    public function print(User $user, AssessmentResult $result): bool
    {
        return ($user->can('assessment-result.print') || $user->can('assessment-result.view-all'))
            && $this->inScope($user, $result);
    }

    public function viewHistory(User $user, AssessmentResult $result): bool
    {
        return $user->can('assessment-result.view-history')
            && $this->inScope($user, $result);
    }

    public function viewInternalNotes(User $user, AssessmentResult $result): bool
    {
        return $user->can('assessment-result.view-internal-notes')
            && $this->inScope($user, $result)
            && ! $user->hasRole(UserRole::Asesi->value);
    }

    private function inScope(User $user, AssessmentResult $result): bool
    {
        return $this->scope->assessmentResults($user)
            ->whereKey($result->getKey())
            ->exists();
    }

    private function isAssignedAssessor(User $user, AssessmentResult $result): bool
    {
        if ($user->hasRole(UserRole::Superadmin->value)) {
            return true;
        }

        if (! $user->hasRole(UserRole::Asesor->value)) {
            return false;
        }

        $assessorId = $user->assessor?->getKey();

        if (! $assessorId) {
            return false;
        }

        /** @var Assessment|null $execution */
        $execution = $result->execution ?? $result->assessment;

        if (! $execution) {
            return false;
        }

        return (int) $execution->assessor_id === (int) $assessorId
            || (int) $execution->lead_assessor_id === (int) $assessorId
            || $execution->executionAssessors()->where('assessor_id', $assessorId)->exists()
            || $execution->schedule?->scheduleAssessors()->where('assessor_id', $assessorId)->exists();
    }
}
