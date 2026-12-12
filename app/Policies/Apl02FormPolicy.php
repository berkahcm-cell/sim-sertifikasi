<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Registration\Models\Apl02Form;
use App\Support\Rbac\DataScope;

class Apl02FormPolicy
{
    public function __construct(private readonly DataScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('apl02.view');
    }

    public function view(User $user, Apl02Form $form): bool
    {
        return $user->can('apl02.view')
            && $this->scope->apl02Forms($user)->whereKey($form->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('apl02.create')
            && $user->hasAnyRole([
                UserRole::Asesi->value,
                UserRole::Superadmin->value,
            ]);
    }

    public function update(User $user, Apl02Form $form): bool
    {
        return $user->can('apl02.update')
            && $this->view($user, $form)
            && $form->isEditableByApplicant()
            && $user->hasAnyRole([UserRole::Asesi->value, UserRole::Superadmin->value]);
    }

    public function submit(User $user, Apl02Form $form): bool
    {
        return $user->can('apl02.submit') && $this->update($user, $form);
    }

    public function review(User $user, Apl02Form $form): bool
    {
        return $user->can('apl02.review')
            && $this->view($user, $form)
            && $user->hasAnyRole([UserRole::AdminLsp->value, UserRole::Superadmin->value]);
    }

    public function requestRevision(User $user, Apl02Form $form): bool
    {
        return $user->can('apl02.request_revision') && $this->review($user, $form);
    }

    public function accept(User $user, Apl02Form $form): bool
    {
        return $user->can('apl02.accept') && $this->review($user, $form);
    }

    public function reject(User $user, Apl02Form $form): bool
    {
        return $user->can('apl02.reject') && $this->review($user, $form);
    }

    public function download(User $user, Apl02Form $form): bool
    {
        return $user->can('apl02.download') && $this->view($user, $form);
    }

    public function print(User $user, Apl02Form $form): bool
    {
        return $user->can('apl02.print') && $this->view($user, $form);
    }
}
