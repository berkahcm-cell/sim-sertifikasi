<?php

namespace App\Modules\PhysicalCertificationAdministration\Policies;

use App\Models\User;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalReportPackage;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalAdminScopeService;

final class PhysicalReportPackagePolicy
{
    public function __construct(private readonly PhysicalAdminScopeService $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('physical-admin.packages.view') && $this->scope->isAllowed($user);
    }

    public function view(User $user, PhysicalReportPackage $package): bool
    {
        return $user->can('physical-admin.packages.view') && $this->scope->isAllowed($user) && $this->accessible($user, $package);
    }

    public function create(User $user): bool
    {
        return $user->can('physical-admin.packages.manage') && $this->scope->isAllowed($user);
    }

    public function update(User $user, PhysicalReportPackage $package): bool
    {
        return $user->can('physical-admin.packages.manage') && $this->scope->isAllowed($user) && $this->accessible($user, $package) && ! $package->isFinal();
    }

    public function finalize(User $user, PhysicalReportPackage $package): bool
    {
        return $user->can('physical-admin.packages.finalize') && $this->scope->isLspWide($user) && $this->accessible($user, $package);
    }

    public function archive(User $user, PhysicalReportPackage $package): bool
    {
        return $user->can('physical-admin.packages.finalize') && $this->scope->isLspWide($user) && $this->accessible($user, $package);
    }

    public function download(User $user, PhysicalReportPackage $package): bool
    {
        return $user->can('physical-admin.packages.view') && $this->scope->isAllowed($user) && $this->accessible($user, $package);
    }

    private function accessible(User $user, PhysicalReportPackage $package): bool
    {
        if ($this->scope->isTukAdmin($user)) {
            return (int) $user->tuk_id > 0 && (int) $package->tuk_id === (int) $user->tuk_id;
        }

        return $this->scope->isLspWide($user);
    }
}
