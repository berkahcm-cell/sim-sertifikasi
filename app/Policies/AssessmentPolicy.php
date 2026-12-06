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

        if (! $user->hasRole(UserRole::Asesor->value)) {
            return false;
        }

        $assessorId = $user->assessor?->getKey();

        if (! $assessorId) {
            return false;
        }

        return (int) $assessment->assessor_id === (int) $assessorId
            || $assessment->schedule?->scheduleAssessors()
                ->where('assessor_id', $assessorId)
                ->exists();
    }

    public function submitResult(User $user, Assessment $assessment): bool
    {
        return $user->can('assessment_results.submit') && $this->manage($user, $assessment);
    }
}
