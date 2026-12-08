<?php

namespace App\Policies;

use App\Enums\MitraStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Support\Rbac\DataScope;

class MitraPolicy
{
    public function __construct(private readonly DataScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('mitras.view');
    }

    public function view(User $user, Mitra $mitra): bool
    {
        return $user->can('mitras.view')
            && $this->scope->mitras($user)->whereKey($mitra->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('mitras.create') && $this->isLspAdministrator($user);
    }

    public function update(User $user, Mitra $mitra): bool
    {
        return $user->can('mitras.update')
            && $this->isLspAdministrator($user)
            && $this->view($user, $mitra);
    }

    public function activate(User $user, Mitra $mitra): bool
    {
        return $user->can('mitras.activate')
            && $this->isLspAdministrator($user)
            && $this->view($user, $mitra);
    }

    public function suspend(User $user, Mitra $mitra): bool
    {
        return $user->can('mitras.suspend')
            && $this->isLspAdministrator($user)
            && $this->view($user, $mitra);
    }

    public function archive(User $user, Mitra $mitra): bool
    {
        return $user->can('mitras.archive')
            && $this->isLspAdministrator($user)
            && $this->view($user, $mitra);
    }

    /**
     * Pemeriksaan transisi status memetakan status tujuan ke permission yang
     * tepat. Ini mencegah perubahan status hanya dengan menebak payload.
     */
    public function transition(User $user, Mitra $mitra, MitraStatus $target): bool
    {
        $ability = match ($target) {
            MitraStatus::Active => 'activate',
            MitraStatus::Suspended => 'suspend',
            MitraStatus::Inactive => 'archive',
            default => 'update',
        };

        return $this->{$ability}($user, $mitra);
    }

    public function downloadDocument(User $user, Mitra $mitra): bool
    {
        return $this->view($user, $mitra);
    }

    public function manageDocuments(User $user, Mitra $mitra): bool
    {
        return $user->can('mitras.manage_documents')
            && $this->isLspAdministrator($user)
            && $this->view($user, $mitra);
    }

    public function manageAdminUsers(User $user, Mitra $mitra): bool
    {
        return $user->can('mitras.manage_admin_users')
            && $this->isLspAdministrator($user)
            && $this->view($user, $mitra);
    }

    public function delete(User $user, Mitra $mitra): bool
    {
        return $user->can('mitras.delete')
            && $user->hasRole(UserRole::Superadmin->value)
            && $this->view($user, $mitra)
            && ! $mitra->hasOperationalHistory();
    }

    private function isLspAdministrator(User $user): bool
    {
        return $user->hasAnyRole([
            UserRole::Superadmin->value,
            UserRole::AdminLsp->value,
        ]);
    }
}
