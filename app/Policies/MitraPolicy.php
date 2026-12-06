<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Support\Rbac\DataScope;

class MitraPolicy
{
    public function __construct(private readonly DataScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('mitras.view');
    }

    public function view(User $user, Mitra $mitra): bool
    {
        return $user->can('mitras.view')
            && $this->scope->mitras($user)->whereKey($mitra->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('mitras.create')
            && $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value]);
    }

    public function update(User $user, Mitra $mitra): bool
    {
        return $this->create($user) && $this->view($user, $mitra);
    }

    public function delete(User $user, Mitra $mitra): bool
    {
        return $user->can('mitras.delete')
            && $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value]);
    }
}
