<?php

namespace App\Modules\PhysicalCertificationAdministration\Policies;

use App\Models\User;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentRecord;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalAdminScopeService;

final class PhysicalDocumentPolicy
{
    public function __construct(private readonly PhysicalAdminScopeService $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('physical-admin.documents.view') && $this->scope->isAllowed($user);
    }

    public function view(User $user, PhysicalDocumentRecord $document): bool
    {
        return $user->can('physical-admin.documents.view') && $this->scope->canAccessDocument($user, $document);
    }

    public function create(User $user): bool
    {
        return $user->can('physical-admin.documents.create') && $this->scope->isAllowed($user);
    }

    public function update(User $user, PhysicalDocumentRecord $document): bool
    {
        return $user->can('physical-admin.documents.edit') && $this->scope->canAccessDocument($user, $document);
    }

    public function submit(User $user, PhysicalDocumentRecord $document): bool
    {
        return $user->can('physical-admin.documents.edit') && $this->scope->canAccessDocument($user, $document);
    }

    public function review(User $user, PhysicalDocumentRecord $document): bool
    {
        return $user->can('physical-admin.documents.review') && $this->scope->isLspWide($user) && $this->scope->canAccessDocument($user, $document);
    }

    public function approve(User $user, PhysicalDocumentRecord $document): bool
    {
        return $user->can('physical-admin.documents.approve') && $this->scope->isLspWide($user) && $this->scope->canAccessDocument($user, $document);
    }

    public function finalize(User $user, PhysicalDocumentRecord $document): bool
    {
        return $user->can('physical-admin.documents.finalize') && $this->scope->isLspWide($user) && $this->scope->canAccessDocument($user, $document);
    }

    public function print(User $user, PhysicalDocumentRecord $document): bool
    {
        return $user->can('physical-admin.documents.print') && $this->scope->canAccessDocument($user, $document);
    }

    public function cancel(User $user, PhysicalDocumentRecord $document): bool
    {
        return $user->can('physical-admin.documents.cancel') && $this->scope->isLspWide($user) && $this->scope->canAccessDocument($user, $document);
    }

    public function correct(User $user, PhysicalDocumentRecord $document): bool
    {
        return $user->can('physical-admin.documents.correct') && $this->scope->isLspWide($user) && $this->scope->canAccessDocument($user, $document);
    }

    public function archive(User $user, PhysicalDocumentRecord $document): bool
    {
        return $user->can('physical-admin.documents.archive') && $this->scope->isLspWide($user) && $this->scope->canAccessDocument($user, $document);
    }
}
