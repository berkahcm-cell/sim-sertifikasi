<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Certification\Models\CertificateTemplate;

class CertificateTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('certificates.manage-templates');
    }

    public function create(User $user): bool
    {
        return $user->can('certificates.manage-templates')
            && $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value]);
    }

    public function update(User $user, ?CertificateTemplate $template = null): bool
    {
        return $user->can('certificates.manage-templates')
            && $user->hasAnyRole([UserRole::Superadmin->value, UserRole::AdminLsp->value]);
    }

    public function activate(User $user, ?CertificateTemplate $template = null): bool
    {
        return $this->update($user, $template);
    }

    public function deactivate(User $user, ?CertificateTemplate $template = null): bool
    {
        return $this->update($user, $template);
    }

    public function setDefault(User $user, ?CertificateTemplate $template = null): bool
    {
        return $this->update($user, $template);
    }
}
