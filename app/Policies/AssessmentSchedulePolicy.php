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
        return $this->canView($user);
    }

    public function view(User $user, AssessmentSchedule $schedule): bool
    {
        return $this->canView($user)
            && $this->scope->schedules($user)->whereKey($schedule->getKey())->exists();
    }

    public function viewCalendar(User $user): bool
    {
        return $this->canView($user)
            && ($user->can('assessment-schedule.view-calendar') || $user->can('assessment-schedule.view'));
    }

    public function create(User $user): bool
    {
        return $this->isManager($user) && $user->can('assessment-schedule.create');
    }

    public function update(User $user, AssessmentSchedule $schedule): bool
    {
        return $this->isManager($user)
            && $user->can('assessment-schedule.update')
            && $this->view($user, $schedule);
    }

    public function deleteDraft(User $user, AssessmentSchedule $schedule): bool
    {
        return $this->isManager($user)
            && $user->can('assessment-schedule.delete-draft')
            && $this->view($user, $schedule);
    }

    public function publish(User $user, AssessmentSchedule $schedule): bool
    {
        return $this->isManager($user)
            && $user->can('assessment-schedule.publish')
            && $this->view($user, $schedule);
    }

    public function confirm(User $user, AssessmentSchedule $schedule): bool
    {
        return $this->isManager($user)
            && $user->can('assessment-schedule.confirm')
            && $this->view($user, $schedule);
    }

    public function cancel(User $user, AssessmentSchedule $schedule): bool
    {
        return $this->isManager($user)
            && $user->can('assessment-schedule.cancel')
            && $this->view($user, $schedule);
    }

    public function reschedule(User $user, AssessmentSchedule $schedule): bool
    {
        return $this->isManager($user)
            && $user->can('assessment-schedule.reschedule')
            && $this->view($user, $schedule);
    }

    public function publishPublicly(User $user, AssessmentSchedule $schedule): bool
    {
        return $this->isManager($user)
            && $user->can('public_portal.manage-publications')
            && $this->view($user, $schedule);
    }

    public function manageParticipants(User $user, AssessmentSchedule $schedule): bool
    {
        return $this->isManager($user)
            && $user->can('assessment-schedule.manage-participants')
            && $this->view($user, $schedule);
    }

    private function canView(User $user): bool
    {
        return $user->can('assessment-schedule.view')
            || $user->can('assessment-schedule.view-own')
            || $user->can('schedules.view');
    }

    private function isManager(User $user): bool
    {
        return $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value]);
    }
}
