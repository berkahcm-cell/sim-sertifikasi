<?php

namespace App\Policies;

use App\Enums\TukStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\TUKManagement\Models\Tuk;
use App\Support\Rbac\DataScope;

class TukPolicy
{
    public function __construct(private readonly DataScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('tuks.view');
    }

    public function view(User $user, Tuk $tuk): bool
    {
        return $user->can('tuks.view')
            && $this->scope->tuks($user)->whereKey($tuk->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('tuks.create') && $this->isLspAdministrator($user);
    }

    public function update(User $user, Tuk $tuk): bool
    {
        return $user->can('tuks.update')
            && $this->view($user, $tuk)
            && $user->hasAnyRole([
                UserRole::Superadmin->value,
                UserRole::AdminLsp->value,
                UserRole::AdminTuk->value,
            ]);
    }

    public function verify(User $user, Tuk $tuk): bool
    {
        return $user->can('tuks.verify')
            && $this->isLspAdministrator($user)
            && $this->view($user, $tuk);
    }

    public function activate(User $user, Tuk $tuk): bool
    {
        return $user->can('tuks.activate')
            && $this->isLspAdministrator($user)
            && $this->view($user, $tuk);
    }

    public function suspend(User $user, Tuk $tuk): bool
    {
        return $user->can('tuks.suspend')
            && $this->isLspAdministrator($user)
            && $this->view($user, $tuk);
    }

    /**
     * Pemeriksaan transisi status memetakan status tujuan ke permission yang
     * tepat agar status tidak dapat diubah hanya dengan menebak payload.
     * Seluruh transisi tetap memerlukan kewenangan administrator LSP.
     */
    public function transition(User $user, Tuk $tuk, TukStatus $target): bool
    {
        $ability = match ($target) {
            TukStatus::Active => 'activate',
            TukStatus::Suspended, TukStatus::Inactive => 'suspend',
            default => 'verify',
        };

        return $this->{$ability}($user, $tuk);
    }

    public function manageFacilities(User $user, Tuk $tuk): bool
    {
        return $user->can('tuks.manage_facilities')
            && $this->view($user, $tuk)
            && $user->hasAnyRole([
                UserRole::Superadmin->value,
                UserRole::AdminLsp->value,
                UserRole::AdminTuk->value,
            ]);
    }

    public function manageDocuments(User $user, Tuk $tuk): bool
    {
        return $user->can('tuks.manage_documents')
            && $this->view($user, $tuk)
            && $user->hasAnyRole([
                UserRole::Superadmin->value,
                UserRole::AdminLsp->value,
                UserRole::AdminTuk->value,
            ]);
    }

    public function downloadDocument(User $user, Tuk $tuk): bool
    {
        return $this->view($user, $tuk);
    }

    public function delete(User $user, Tuk $tuk): bool
    {
        return $user->can('tuks.delete')
            && $user->hasRole(UserRole::Superadmin->value)
            && $this->view($user, $tuk)
            && ! $tuk->hasOperationalHistory();
    }

    private function isLspAdministrator(User $user): bool
    {
        return $user->hasAnyRole([
            UserRole::Superadmin->value,
            UserRole::AdminLsp->value,
        ]);
    }
}
