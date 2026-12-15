<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Support\Rbac\DataScope;

class AssessmentPolicy
{
    public function __construct(private readonly DataScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('assessments.view');
    }

    public function view(User $user, Assessment $assessment): bool
    {
        return $user->can('assessments.view')
            && $this->scope->assessments($user)->whereKey($assessment->getKey())->exists();
    }

    public function manage(User $user, Assessment $assessment): bool
    {
        if (! $user->can('assessments.manage') || ! $this->view($user, $assessment)) {
            return false;
        }

        if ($user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value])) {
            return true;
        }

        return $this->isAssignedAssessor($user, $assessment);
    }

    public function submitResult(User $user, Assessment $assessment): bool
    {
        return $user->can('assessment_results.submit') && $this->manage($user, $assessment);
    }

    // ---- Sprint 17: execution abilities -----------------------------------

    public function viewExecution(User $user, Assessment $assessment): bool
    {
        $canView = $user->can('assessment-execution.view')
            || $user->can('assessment-execution.view-all')
            || $user->can('assessment-execution.view-assigned');

        return $canView
            && $this->scope->assessments($user)->whereKey($assessment->getKey())->exists();
    }

    public function startExecution(User $user, Assessment $assessment): bool
    {
        return $user->can('assessment-execution.start')
            && $this->viewExecution($user, $assessment)
            && $this->isAssignedAssessor($user, $assessment);
    }

    public function updateExecution(User $user, Assessment $assessment): bool
    {
        return $user->can('assessment-execution.update')
            && $this->viewExecution($user, $assessment)
            && $this->isAssignedAssessor($user, $assessment);
    }

    public function submitDocumentation(User $user, Assessment $assessment): bool
    {
        return $user->can('assessment-execution.submit')
            && $this->viewExecution($user, $assessment)
            && $this->isAssignedAssessor($user, $assessment);
    }

    public function reviewDocumentation(User $user, Assessment $assessment): bool
    {
        return $user->can('assessment-execution.review-documentation')
            && $this->viewExecution($user, $assessment);
    }

    public function returnDocumentation(User $user, Assessment $assessment): bool
    {
        return $user->can('assessment-execution.return-documentation')
            && $this->viewExecution($user, $assessment);
    }

    public function viewHistory(User $user, Assessment $assessment): bool
    {
        return $user->can('assessment-execution.view-history')
            && $this->viewExecution($user, $assessment);
    }

    public function viewInstrument(User $user, Assessment $assessment): bool
    {
        return $user->can('assessment-instrument.view')
            && $this->viewExecution($user, $assessment);
    }

    public function fillInstrument(User $user, Assessment $assessment): bool
    {
        return $user->can('assessment-instrument.fill')
            && $this->viewExecution($user, $assessment)
            && $this->isAssignedAssessor($user, $assessment);
    }

    public function manageInstrument(User $user): bool
    {
        return $user->can('assessment-instrument.manage');
    }

    public function createEvidence(User $user, Assessment $assessment): bool
    {
        return $user->can('assessment-evidence.create')
            && $this->viewExecution($user, $assessment)
            && $this->isAssignedAssessor($user, $assessment);
    }

    public function updateEvidence(User $user, Assessment $assessment): bool
    {
        return $user->can('assessment-evidence.update')
            && $this->viewExecution($user, $assessment)
            && $this->isAssignedAssessor($user, $assessment);
    }

    public function viewEvidence(User $user, Assessment $assessment): bool
    {
        return $user->can('assessment-evidence.view')
            && $this->viewExecution($user, $assessment);
    }

    public function downloadEvidence(User $user, Assessment $assessment): bool
    {
        return $user->can('assessment-evidence.download')
            && $this->viewExecution($user, $assessment);
    }

    public function verifyEvidence(User $user, Assessment $assessment): bool
    {
        return $user->can('assessment-evidence.verify')
            && $this->viewExecution($user, $assessment);
    }

    public function createObservation(User $user, Assessment $assessment): bool
    {
        return $user->can('assessment-observation.create')
            && $this->viewExecution($user, $assessment)
            && $this->isAssignedAssessor($user, $assessment);
    }

    public function updateObservation(User $user, Assessment $assessment): bool
    {
        return $user->can('assessment-observation.update')
            && $this->viewExecution($user, $assessment)
            && $this->isAssignedAssessor($user, $assessment);
    }

    public function viewObservation(User $user, Assessment $assessment): bool
    {
        return $user->can('assessment-observation.view')
            && $this->viewExecution($user, $assessment);
    }

    private function isAssignedAssessor(User $user, Assessment $assessment): bool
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

        return (int) $assessment->assessor_id === (int) $assessorId
            || (int) $assessment->lead_assessor_id === (int) $assessorId
            || $assessment->executionAssessors()
                ->where('assessor_id', $assessorId)
                ->exists()
            || $assessment->schedule?->scheduleAssessors()
                ->where('assessor_id', $assessorId)
                ->exists();
    }
}
