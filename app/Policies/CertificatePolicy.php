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

    public function checkEligibility(User $user): bool
    {
        return $user->can('certificates.check-eligibility')
            && $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value]);
    }

    public function export(User $user): bool
    {
        return $user->can('certificates.export');
    }

    public function download(User $user, Certificate $certificate): bool
    {
        return $user->can('certificates.download') && $this->view($user, $certificate);
    }

    public function print(User $user, Certificate $certificate): bool
    {
        return $user->can('certificates.print') && $this->view($user, $certificate);
    }

    public function viewHistory(User $user, Certificate $certificate): bool
    {
        return $user->can('certificates.view-history') && $this->view($user, $certificate);
    }

    public function viewVerifications(User $user, Certificate $certificate): bool
    {
        return $user->can('certificates.view-verifications') && $this->view($user, $certificate);
    }

    public function activate(User $user, Certificate $certificate): bool
    {
        return $user->can('certificates.activate')
            && $this->canManageLifecycle($user)
            && $this->view($user, $certificate);
    }

    public function suspend(User $user, Certificate $certificate): bool
    {
        return $user->can('certificates.suspend')
            && $this->canManageLifecycle($user)
            && $this->view($user, $certificate);
    }

    public function reactivate(User $user, Certificate $certificate): bool
    {
        return $user->can('certificates.reactivate')
            && $this->canManageLifecycle($user)
            && $this->view($user, $certificate);
    }

    public function revoke(User $user, Certificate $certificate): bool
    {
        return $user->can('certificates.revoke')
            && $this->canManageLifecycle($user)
            && $this->view($user, $certificate);
    }

    public function requestReplacement(User $user, Certificate $certificate): bool
    {
        return $user->can('certificates.request-replacement')
            && $this->canManageLifecycle($user)
            && $this->view($user, $certificate);
    }

    public function approveReplacement(User $user, Certificate $certificate): bool
    {
        return $user->can('certificates.approve-replacement')
            && $this->canManageLifecycle($user)
            && $this->view($user, $certificate);
    }

    public function manageSettings(User $user): bool
    {
        return $user->can('certificates.manage-settings')
            && $user->hasRole(UserRole::Superadmin->value);
    }

    public function manageNumbering(User $user): bool
    {
        return $user->can('certificates.manage-numbering')
            && $user->hasRole(UserRole::Superadmin->value);
    }

    private function canManageLifecycle(User $user): bool
    {
        return $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value]);
    }
}
