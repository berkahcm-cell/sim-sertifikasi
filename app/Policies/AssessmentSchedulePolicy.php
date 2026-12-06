<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Support\Rbac\DataScope;

class AssessmentSchedulePolicy
{
    public function __construct(private readonly DataScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('schedules.view');
    }

    public function view(User $user, AssessmentSchedule $schedule): bool
    {
        return $user->can('schedules.view')
            && $this->scope->schedules($user)->whereKey($schedule->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('schedules.create')
            && $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value]);
    }

    public function update(User $user, AssessmentSchedule $schedule): bool
    {
        return $user->can('schedules.update')
            && $this->view($user, $schedule)
            && $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value]);
    }
}
