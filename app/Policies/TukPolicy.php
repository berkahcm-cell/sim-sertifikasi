<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\TUKManagement\Models\Tuk;
use App\Support\Rbac\DataScope;

class TukPolicy
{
    public function __construct(private readonly DataScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('tuks.view');
    }

    public function view(User $user, Tuk $tuk): bool
    {
        return $user->can('tuks.view')
            && $this->scope->tuks($user)->whereKey($tuk->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('tuks.create')
            && $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value]);
    }

    public function update(User $user, Tuk $tuk): bool
    {
        if (! $user->can('tuks.update') || ! $this->view($user, $tuk)) {
            return false;
        }

        return $user->hasAnyRole([
            UserRole::Superadmin->value,
            UserRole::AdminLsp->value,
            UserRole::AdminTuk->value,
        ]);
    }

    public function delete(User $user, Tuk $tuk): bool
    {
        return $user->can('tuks.delete')
            && $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value]);
    }
}
