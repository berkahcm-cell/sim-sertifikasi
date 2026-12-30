<?php

namespace App\Modules\PhysicalCertificationAdministration\Policies;

use App\Models\User;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentTemplate;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalAdminScopeService;

final class PhysicalDocumentTemplatePolicy
{
    public function __construct(private readonly PhysicalAdminScopeService $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('physical-admin.templates.view') && $this->scope->isLspWide($user);
    }

    public function view(User $user, PhysicalDocumentTemplate $template): bool
    {
        return $user->can('physical-admin.templates.view') && $this->scope->isLspWide($user);
    }

    public function create(User $user): bool
    {
        return $user->can('physical-admin.templates.manage') && $this->scope->isLspWide($user);
    }

    public function update(User $user, PhysicalDocumentTemplate $template): bool
    {
        return $user->can('physical-admin.templates.manage') && $this->scope->isLspWide($user) && ! $template->isOfficial() && ! $template->is_locked;
    }

    public function review(User $user, PhysicalDocumentTemplate $template): bool
    {
        return $user->can('physical-admin.templates.manage') && $this->scope->isLspWide($user) && ! $template->isOfficial();
    }
}
