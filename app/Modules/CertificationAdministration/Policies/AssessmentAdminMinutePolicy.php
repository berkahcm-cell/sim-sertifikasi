<?php

namespace App\Modules\CertificationAdministration\Policies;

use App\Models\User;
use App\Modules\CertificationAdministration\Models\AssessmentAdminMinute;
use App\Modules\CertificationAdministration\Services\AssessmentAdminScopeService;

/**
 * Otorisasi berita acara: pembuatan/pencetakan dan review/finalisasi
 * dipisahkan, serta dibatasi pada jadwal dalam lingkup pengguna.
 */
final class AssessmentAdminMinutePolicy
{
    public function __construct(private readonly AssessmentAdminScopeService $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission([
            'assessment-admin.minutes.create',
            'assessment-admin.minutes.review',
            'assessment-admin.minutes.finalize',
            'assessment-admin.minutes.print',
        ]);
    }

    public function view(User $user, AssessmentAdminMinute $minute): bool
    {
        return $this->viewAny($user) && $this->inScope($user, $minute);
    }

    public function create(User $user): bool
    {
        return $user->can('assessment-admin.minutes.create');
    }

    public function review(User $user, AssessmentAdminMinute $minute): bool
    {
        return $user->can('assessment-admin.minutes.review') && $this->inScope($user, $minute);
    }

    public function finalize(User $user, AssessmentAdminMinute $minute): bool
    {
        return $user->can('assessment-admin.minutes.finalize') && $this->inScope($user, $minute);
    }

    public function revise(User $user, AssessmentAdminMinute $minute): bool
    {
        return $this->finalize($user, $minute);
    }

    public function archive(User $user, AssessmentAdminMinute $minute): bool
    {
        return $this->finalize($user, $minute);
    }

    public function print(User $user, AssessmentAdminMinute $minute): bool
    {
        return $user->can('assessment-admin.minutes.print') && $this->inScope($user, $minute);
    }

    public function update(User $user, AssessmentAdminMinute $minute): bool
    {
        return false;
    }

    public function delete(User $user, AssessmentAdminMinute $minute): bool
    {
        return false;
    }

    private function inScope(User $user, AssessmentAdminMinute $minute): bool
    {
        return $this->scope->minutes($user)->whereKey($minute->getKey())->exists();
    }
}
