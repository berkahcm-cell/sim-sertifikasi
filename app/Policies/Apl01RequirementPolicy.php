<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Registration\Models\Apl01Requirement;

class Apl01RequirementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('apl01.manage_requirements');
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function update(User $user, Apl01Requirement $requirement): bool
    {
        return $this->manage($user);
    }

    public function delete(User $user, Apl01Requirement $requirement): bool
    {
        return $this->manage($user);
    }

    private function manage(User $user): bool
    {
        return $user->can('apl01.manage_requirements')
            && $user->hasAnyRole([UserRole::AdminLsp->value, UserRole::Superadmin->value]);
    }
}
