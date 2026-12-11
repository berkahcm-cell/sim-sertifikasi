<?php

namespace App\Policies;

use App\Enums\SchemeStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Support\Rbac\DataScope;

class SchemePolicy
{
    public function __construct(private readonly DataScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('schemes.view');
    }

    public function view(User $user, Scheme $scheme): bool
    {
        return $user->can('schemes.view')
            && $this->scope->schemes($user)->whereKey($scheme->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('schemes.create') && $this->isLspAdministrator($user);
    }

    public function update(User $user, Scheme $scheme): bool
    {
        return $user->can('schemes.update')
            && $this->isLspAdministrator($user)
            && $this->view($user, $scheme);
    }

    public function delete(User $user, Scheme $scheme): bool
    {
        return $user->can('schemes.delete')
            && $user->hasRole(UserRole::Superadmin->value)
            && $this->view($user, $scheme)
            && ! $scheme->hasOperationalHistory()
            && ! $scheme->hasReferenceDependencies();
    }

    public function changeStatus(User $user, Scheme $scheme): bool
    {
        return $user->can('schemes.change_status')
            && $this->isLspAdministrator($user)
            && $this->view($user, $scheme);
    }

    public function transition(User $user, Scheme $scheme, SchemeStatus $target): bool
    {
        return $this->changeStatus($user, $scheme);
    }

    public function manageDocuments(User $user, Scheme $scheme): bool
    {
        return $user->can('schemes.manage_documents')
            && $this->isLspAdministrator($user)
            && $this->view($user, $scheme);
    }

    public function downloadDocument(User $user, Scheme $scheme): bool
    {
        return $this->view($user, $scheme);
    }

    public function manageVersions(User $user, Scheme $scheme): bool
    {
        return $user->can('schemes.manage_versions')
            && $this->isLspAdministrator($user)
            && $this->view($user, $scheme);
    }

    private function isLspAdministrator(User $user): bool
    {
        return $user->hasAnyRole([
            UserRole::Superadmin->value,
            UserRole::AdminLsp->value,
        ]);
    }
}
