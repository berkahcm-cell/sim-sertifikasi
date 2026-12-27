<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Applicants\Models\ApplicantIdentityChangeRequest;
use App\Support\Rbac\DataScope;

class ApplicantPolicy
{
    public function __construct(private readonly DataScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('applicants.view');
    }

    public function view(User $user, Applicant $applicant): bool
    {
        return $user->can('applicants.view')
            && $this->scope->applicants($user)->whereKey($applicant->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('applicants.create')
            && $user->hasAnyRole([
                UserRole::Superadmin->value,
                UserRole::AdminLsp->value,
                UserRole::AdminMitra->value,
            ]);
    }

    public function update(User $user, Applicant $applicant): bool
    {
        return $user->can('applicants.update') && $this->view($user, $applicant);
    }

    public function updateIdentity(User $user, Applicant $applicant): bool
    {
        return $user->can('applicants.update_identity')
            && $this->view($user, $applicant)
            && $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value]);
    }

    public function verify(User $user, Applicant $applicant): bool
    {
        return $user->can('applicants.verify')
            && $this->view($user, $applicant)
            && $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value]);
    }

    public function rejectRevision(User $user, Applicant $applicant): bool
    {
        return $user->can('applicants.reject_revision')
            && $this->view($user, $applicant)
            && $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value]);
    }

    public function manageDocuments(User $user, Applicant $applicant): bool
    {
        return $user->can('applicants.manage_documents') && $this->view($user, $applicant);
    }

    /**
     * Operasi dokumen melalui halaman Admin LSP. Asesi hanya boleh mengelola
     * dokumennya melalui portal (kemampuan manageDocuments), bukan rute admin.
     */
    public function manageDocumentsAsAdmin(User $user, Applicant $applicant): bool
    {
        return $this->manageDocuments($user, $applicant)
            && $user->hasAnyRole([
                UserRole::Superadmin->value,
                UserRole::AdminLsp->value,
                UserRole::AdminMitra->value,
            ]);
    }

    public function export(User $user): bool
    {
        return $user->can('applicants.export');
    }

    public function import(User $user): bool
    {
        // Admin Mitra hanya boleh mengimpor bila secara eksplisit diberi
        // permission applicants.import; service membatasi ke mode update
        // terbatas pada asesi dalam DataScope mitranya.
        return $user->can('applicants.import')
            && $user->hasAnyRole([
                UserRole::Superadmin->value,
                UserRole::AdminLsp->value,
                UserRole::AdminMitra->value,
            ]);
    }

    public function viewHistory(User $user, Applicant $applicant): bool
    {
        return $user->can('applicants.view_history') && $this->view($user, $applicant);
    }

    public function reviewIdentityChange(User $user, ApplicantIdentityChangeRequest $changeRequest): bool
    {
        return $user->can('applicants.update_identity')
            && $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value])
            && $this->view($user, $changeRequest->applicant);
    }

    public function downloadDocument(User $user, Applicant $applicant): bool
    {
        return $this->view($user, $applicant);
    }
}
