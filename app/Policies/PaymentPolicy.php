<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Models\PaymentProof;
use App\Support\Rbac\DataScope;

class PaymentPolicy
{
    public function __construct(private readonly DataScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('payments.view');
    }

    public function view(User $user, Payment $payment): bool
    {
        return $this->viewAny($user) && $this->inScope($user, $payment);
    }

    public function create(User $user): bool
    {
        return $user->can('payments.create');
    }

    public function submit(User $user, Payment $payment): bool
    {
        return $user->can('payments.submit') && $this->inScope($user, $payment);
    }

    public function payInvoice(User $user, Invoice $invoice): bool
    {
        return $user->can('payments.submit')
            && $this->scope->invoices($user)->whereKey($invoice->getKey())->exists();
    }

    public function uploadProof(User $user, Payment $payment): bool
    {
        return $this->submit($user, $payment);
    }

    public function verify(User $user, Payment $payment): bool
    {
        return $user->can('payments.verify')
            && $this->inScope($user, $payment)
            && ! $user->hasRole(UserRole::Asesi->value);
    }

    public function reject(User $user, Payment $payment): bool
    {
        return $user->can('payments.reject')
            && $this->inScope($user, $payment)
            && ! $user->hasRole(UserRole::Asesi->value);
    }

    public function cancel(User $user, Payment $payment): bool
    {
        return $user->can('payments.cancel') && $this->inScope($user, $payment);
    }

    public function refund(User $user, Payment $payment): bool
    {
        return $user->can('payments.refund')
            && $this->inScope($user, $payment)
            && ! $user->hasRole(UserRole::Asesi->value);
    }

    public function print(User $user, Payment $payment): bool
    {
        return $user->can('payments.print') && $this->inScope($user, $payment);
    }

    public function export(User $user): bool
    {
        return $user->can('payments.export');
    }

    public function downloadProof(User $user, Payment $payment, PaymentProof $proof): bool
    {
        return $this->view($user, $payment)
            && (int) $proof->payment_id === (int) $payment->getKey();
    }

    private function inScope(User $user, Payment $payment): bool
    {
        return $this->scope->payments($user)->whereKey($payment->getKey())->exists();
    }
}
