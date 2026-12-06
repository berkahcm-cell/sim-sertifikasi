<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Certification\Models\Certificate;
use App\Support\Rbac\DataScope;

class CertificatePolicy
{
    public function __construct(private readonly DataScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('certificates.view');
    }

    public function view(User $user, Certificate $certificate): bool
    {
        return $user->can('certificates.view')
            && $this->scope->certificates($user)->whereKey($certificate->getKey())->exists();
    }

    public function issue(User $user): bool
    {
        return $user->can('certificates.issue')
            && $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value]);
    }

    public function revoke(User $user, Certificate $certificate): bool
    {
        return $user->can('certificates.revoke')
            && $this->view($user, $certificate)
            && $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value]);
    }
}
