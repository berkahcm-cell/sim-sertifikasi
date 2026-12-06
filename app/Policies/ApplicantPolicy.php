<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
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
        return $user->can('applicants.create');
    }

    public function update(User $user, Applicant $applicant): bool
    {
        return $user->can('applicants.update') && $this->view($user, $applicant);
    }
}
