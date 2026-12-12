<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Registration\Models\Registration;
use App\Support\Rbac\DataScope;

class RegistrationPolicy
{
    public function __construct(private readonly DataScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('registrations.view');
    }

    public function view(User $user, Registration $registration): bool
    {
        return $user->can('registrations.view')
            && $this->scope->registrations($user)->whereKey($registration->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('registrations.create')
            && $user->hasAnyRole([
                UserRole::Superadmin->value,
                UserRole::AdminLsp->value,
                UserRole::AdminMitra->value,
                UserRole::Asesi->value,
            ]);
    }

    public function update(User $user, Registration $registration): bool
    {
        return $user->can('registrations.update')
            && $this->view($user, $registration)
            && $user->hasAnyRole([
                UserRole::Superadmin->value,
                UserRole::AdminLsp->value,
                UserRole::AdminMitra->value,
                UserRole::Asesi->value,
            ]);
    }

    public function verify(User $user, Registration $registration): bool
    {
        return $user->can('registrations.verify')
            && $this->view($user, $registration)
            && $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value]);
    }

    public function submit(User $user, Registration $registration): bool
    {
        return $this->update($user, $registration);
    }

    public function withdraw(User $user, Registration $registration): bool
    {
        return $this->update($user, $registration);
    }
}
