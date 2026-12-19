<?php

namespace App\Policies;

use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Payments\Models\Invoice;
use App\Support\Rbac\DataScope;

class InvoicePolicy
{
    public function __construct(private readonly DataScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('invoices.view');
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $this->viewAny($user) && $this->inScope($user, $invoice);
    }

    public function create(User $user): bool
    {
        return $user->can('invoices.create');
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $user->can('invoices.update')
            && $this->inScope($user, $invoice)
            && $invoice->invoice_status === InvoiceStatus::Draft;
    }

    public function issue(User $user, Invoice $invoice): bool
    {
        return $user->can('invoices.issue')
            && $this->inScope($user, $invoice)
            && $invoice->invoice_status === InvoiceStatus::Draft;
    }

    public function cancel(User $user, Invoice $invoice): bool
    {
        return $user->can('invoices.cancel')
            && $this->inScope($user, $invoice)
            && ! in_array($invoice->invoice_status, [InvoiceStatus::Cancelled, InvoiceStatus::Paid], true);
    }

    public function print(User $user, Invoice $invoice): bool
    {
        return $user->can('invoices.print') && $this->inScope($user, $invoice);
    }

    public function export(User $user): bool
    {
        return $user->can('invoices.export');
    }

    public function viewHistory(User $user, Invoice $invoice): bool
    {
        return $this->view($user, $invoice) && ! $user->hasRole(UserRole::Asesi->value);
    }

    private function inScope(User $user, Invoice $invoice): bool
    {
        return $this->scope->invoices($user)->whereKey($invoice->getKey())->exists();
    }
}
