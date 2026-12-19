<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Payments\Models\CertificationFee;
use App\Support\Rbac\DataScope;

class CertificationFeePolicy
{
    public function __construct(private readonly DataScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('certification-fees.view');
    }

    public function view(User $user, CertificationFee $fee): bool
    {
        return $this->viewAny($user)
            && $this->scope->certificationFees($user)->whereKey($fee->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('certification-fees.create');
    }

    public function update(User $user, CertificationFee $fee): bool
    {
        return $user->can('certification-fees.update')
            && $this->scope->certificationFees($user)->whereKey($fee->getKey())->exists();
    }

    public function deactivate(User $user, CertificationFee $fee): bool
    {
        return $user->can('certification-fees.deactivate')
            && $this->scope->certificationFees($user)->whereKey($fee->getKey())->exists();
    }

    public function delete(User $user, CertificationFee $fee): bool
    {
        return $user->can('certification-fees.deactivate')
            && ! $fee->isUsed()
            && $this->scope->certificationFees($user)->whereKey($fee->getKey())->exists();
    }
}
