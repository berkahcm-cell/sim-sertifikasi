<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.view');
    }

    public function view(User $user, User $target): bool
    {
        return $user->can('users.view') && $this->canManageTarget($user, $target);
    }

    public function create(User $user): bool
    {
        return $user->can('users.create');
    }

    public function update(User $user, User $target): bool
    {
        return $user->can('users.update') && $this->canManageTarget($user, $target);
    }

    public function delete(User $user, User $target): bool
    {
        return $user->can('users.delete')
            && ! $user->is($target)
            && $this->canManageTarget($user, $target);
    }

    public function assignRole(User $user, User $target): bool
    {
        return $user->can('users.assign_role')
            && $this->canManageTarget($user, $target);
    }

    public function updateStatus(User $user, User $target): bool
    {
        return $user->can('users.update')
            && ! $user->is($target)
            && $this->canManageTarget($user, $target);
    }

    public function assignSuperadmin(User $user): bool
    {
        return $user->hasRole(UserRole::Superadmin->value);
    }

    private function canManageTarget(User $user, User $target): bool
    {
        if ($user->hasRole(UserRole::Superadmin->value)) {
            return true;
        }

        return ! $target->hasRole(UserRole::Superadmin->value);
    }
}
