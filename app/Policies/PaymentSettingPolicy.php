<?php

namespace App\Policies;

use App\Models\User;

class PaymentSettingPolicy
{
    public function view(User $user): bool
    {
        return $user->can('payment-settings.view');
    }

    public function update(User $user): bool
    {
        return $user->can('payment-settings.update');
    }
}
