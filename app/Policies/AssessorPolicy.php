<?php

namespace App\Policies;

use App\Enums\AssessorStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Rbac\DataScope;

class AssessorPolicy
{
    public function __construct(private readonly DataScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('assessors.view');
    }

    public function view(User $user, Assessor $assessor): bool
    {
        return $user->can('assessors.view')
            && $this->scope->assessors($user)->whereKey($assessor->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('assessors.create') && $this->isLspAdministrator($user);
    }

    public function import(User $user): bool
    {
        return $user->can('assessors.create') && $this->isLspAdministrator($user);
    }

    public function update(User $user, Assessor $assessor): bool
    {
        return $user->can('assessors.update')
            && $this->isLspAdministrator($user)
            && $this->view($user, $assessor);
    }

    public function delete(User $user, Assessor $assessor): bool
    {
        return $user->can('assessors.delete')
            && $user->hasRole(UserRole::Superadmin->value)
            && $this->view($user, $assessor)
            && ! $assessor->hasOperationalHistory();
    }

    public function changeStatus(User $user, Assessor $assessor): bool
    {
        return $user->can('assessors.change_status')
            && $this->isLspAdministrator($user)
            && $this->view($user, $assessor);
    }

    public function transition(User $user, Assessor $assessor, AssessorStatus $target): bool
    {
        return $this->changeStatus($user, $assessor);
    }

    public function manageQualifications(User $user, Assessor $assessor): bool
    {
        return $user->can('assessors.manage_qualifications')
            && $this->isLspAdministrator($user)
            && $this->view($user, $assessor);
    }

    public function manageSchemes(User $user, Assessor $assessor): bool
    {
        return $user->can('assessors.manage_schemes')
            && $this->isLspAdministrator($user)
            && $this->view($user, $assessor);
    }

    public function manageDocuments(User $user, Assessor $assessor): bool
    {
        return $user->can('assessors.manage_documents')
            && $this->isLspAdministrator($user)
            && $this->view($user, $assessor);
    }

    public function downloadDocument(User $user, Assessor $assessor): bool
    {
        return $this->view($user, $assessor);
    }

    private function isLspAdministrator(User $user): bool
    {
        return $user->hasAnyRole([
            UserRole::Superadmin->value,
            UserRole::AdminLsp->value,
        ]);
    }
}
