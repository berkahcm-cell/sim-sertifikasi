<?php

namespace App\Modules\PhysicalCertificationAdministration\Policies;

use App\Models\User;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentChecklist;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalAdminScopeService;

final class PhysicalDocumentChecklistPolicy
{
    public function __construct(private readonly PhysicalAdminScopeService $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('physical-admin.checklists.view') && $this->scope->isAllowed($user);
    }

    public function view(User $user, PhysicalDocumentChecklist $checklist): bool
    {
        return $user->can('physical-admin.checklists.view') && $this->scope->isAllowed($user) && $this->accessible($user, $checklist);
    }

    public function manage(User $user, PhysicalDocumentChecklist $checklist): bool
    {
        return $user->can('physical-admin.checklists.manage') && $this->scope->isAllowed($user) && $this->accessible($user, $checklist);
    }

    private function accessible(User $user, PhysicalDocumentChecklist $checklist): bool
    {
        if ($this->scope->isTukAdmin($user)) {
            return (int) $user->tuk_id > 0 && (int) $checklist->schedule?->tuk_id === (int) $user->tuk_id;
        }

        return $this->scope->isLspWide($user);
    }
}
