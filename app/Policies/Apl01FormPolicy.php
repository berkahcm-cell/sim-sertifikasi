<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Registration\Models\Apl01Form;
use App\Support\Rbac\DataScope;

class Apl01FormPolicy
{
    public function __construct(private readonly DataScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('apl01.view');
    }

    public function view(User $user, Apl01Form $form): bool
    {
        return $user->can('apl01.view')
            && $this->scope->apl01Forms($user)->whereKey($form->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('apl01.create')
            && $user->hasAnyRole([
                UserRole::Asesi->value,
                UserRole::AdminLsp->value,
                UserRole::Superadmin->value,
            ]);
    }

    public function update(User $user, Apl01Form $form): bool
    {
        return $user->can('apl01.update')
            && $this->view($user, $form)
            && $user->hasAnyRole([UserRole::Asesi->value, UserRole::Superadmin->value]);
    }

    public function submit(User $user, Apl01Form $form): bool
    {
        return $user->can('apl01.submit') && $this->update($user, $form);
    }

    public function verify(User $user, Apl01Form $form): bool
    {
        return $user->can('apl01.verify')
            && $this->view($user, $form)
            && $user->hasAnyRole([UserRole::AdminLsp->value, UserRole::Superadmin->value]);
    }

    public function verifyDocument(User $user, Apl01Form $form): bool
    {
        return $this->verify($user, $form);
    }

    public function requestRevision(User $user, Apl01Form $form): bool
    {
        return $user->can('apl01.request_revision') && $this->verify($user, $form);
    }

    public function reject(User $user, Apl01Form $form): bool
    {
        return $user->can('apl01.reject') && $this->verify($user, $form);
    }

    public function download(User $user, Apl01Form $form): bool
    {
        return $user->can('apl01.download') && $this->view($user, $form);
    }

    public function print(User $user, Apl01Form $form): bool
    {
        return $user->can('apl01.print') && $this->view($user, $form);
    }
}
