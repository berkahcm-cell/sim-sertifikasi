<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Support\Rbac\DataScope;

class ScheduleAssessorPolicy
{
    public function __construct(private readonly DataScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('assessor-assignment.view')
            || $user->can('assessor-assignment.view-own');
    }

    public function view(User $user, ScheduleAssessor $assignment): bool
    {
        if ($user->can('assessor-assignment.view')
            && $this->scope->scheduleAssignments($user)->whereKey($assignment->getKey())->exists()) {
            return true;
        }

        return $this->isOwner($user, $assignment);
    }

    public function create(User $user): bool
    {
        return $this->isManager($user) && $user->can('assessor-assignment.create');
    }

    public function confirm(User $user, ScheduleAssessor $assignment): bool
    {
        return $this->isManager($user)
            && $user->can('assessor-assignment.confirm')
            && $this->view($user, $assignment);
    }

    public function replace(User $user, ScheduleAssessor $assignment): bool
    {
        return $this->isManager($user)
            && $user->can('assessor-assignment.replace')
            && $this->view($user, $assignment);
    }

    public function cancel(User $user, ScheduleAssessor $assignment): bool
    {
        return $this->isManager($user)
            && $user->can('assessor-assignment.cancel')
            && $this->view($user, $assignment);
    }

    public function respond(User $user, ScheduleAssessor $assignment): bool
    {
        return $user->can('assessor-assignment.respond-own')
            && $this->isOwner($user, $assignment);
    }

    public function manageRequirements(User $user): bool
    {
        return $this->isManager($user) && $user->can('assessor-assignment.manage-requirements');
    }

    public function manageAvailability(User $user): bool
    {
        return $this->isManager($user) && $user->can('assessor-assignment.manage-availability');
    }

    private function isOwner(User $user, ScheduleAssessor $assignment): bool
    {
        $assessorId = $user->assessor?->getKey();

        return $assessorId !== null && (int) $assignment->assessor_id === (int) $assessorId;
    }

    private function isManager(User $user): bool
    {
        return $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value]);
    }
}
