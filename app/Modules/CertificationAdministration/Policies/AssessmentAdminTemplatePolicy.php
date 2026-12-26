<?php

namespace App\Modules\CertificationAdministration\Policies;

use App\Models\User;
use App\Modules\CertificationAdministration\Models\AssessmentAdminTemplate;

/**
 * Pengelolaan template dokumen hanya untuk pemegang izin templates.manage
 * (Superadmin/Admin LSP pada matriks penuh).
 */
final class AssessmentAdminTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('assessment-admin.templates.manage');
    }

    public function view(User $user, AssessmentAdminTemplate $template): bool
    {
        return $user->can('assessment-admin.templates.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('assessment-admin.templates.manage');
    }

    public function update(User $user, AssessmentAdminTemplate $template): bool
    {
        return $user->can('assessment-admin.templates.manage');
    }

    public function delete(User $user, AssessmentAdminTemplate $template): bool
    {
        return false;
    }

    public function uploadLogo(User $user, AssessmentAdminTemplate $template): bool
    {
        return $user->can('assessment-admin.templates.manage');
    }

    public function activate(User $user, AssessmentAdminTemplate $template): bool
    {
        return $user->can('assessment-admin.templates.manage');
    }

    public function deactivate(User $user, AssessmentAdminTemplate $template): bool
    {
        return $user->can('assessment-admin.templates.manage');
    }
}
