<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Support\Rbac\DataScope;

class CompetencyUnitPolicy
{
    public function __construct(private readonly DataScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('competency_units.view');
    }

    public function view(User $user, CompetencyUnit $unit): bool
    {
        return $user->can('competency_units.view')
            && $this->scope->competencyUnits($user)->whereKey($unit->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('competency_units.create') && $this->isLspAdministrator($user);
    }

    public function update(User $user, CompetencyUnit $unit): bool
    {
        return $user->can('competency_units.update')
            && $this->isLspAdministrator($user)
            && $this->view($user, $unit);
    }

    public function delete(User $user, CompetencyUnit $unit): bool
    {
        return $user->can('competency_units.delete')
            && $this->isLspAdministrator($user)
            && $this->view($user, $unit)
            && ! $unit->hasOperationalHistory()
            && ! $unit->hasReferenceDependencies();
    }

    public function changeStatus(User $user, CompetencyUnit $unit): bool
    {
        return $this->update($user, $unit);
    }

    public function manageElements(User $user, CompetencyUnit $unit): bool
    {
        return $user->can('competency_elements.manage')
            && $this->isLspAdministrator($user)
            && $this->view($user, $unit);
    }

    public function manageCriteria(User $user, CompetencyUnit $unit): bool
    {
        return $user->can('performance_criteria.manage')
            && $this->isLspAdministrator($user)
            && $this->view($user, $unit);
    }

    public function import(User $user): bool
    {
        return $user->can('competency_units.import') && $this->isLspAdministrator($user);
    }

    public function export(User $user): bool
    {
        return $user->can('competency_units.export')
            && ($this->isLspAdministrator($user) || $user->hasRole(UserRole::Direktur->value));
    }

    private function isLspAdministrator(User $user): bool
    {
        return $user->hasAnyRole([
            UserRole::Superadmin->value,
            UserRole::AdminLsp->value,
        ]);
    }
}
