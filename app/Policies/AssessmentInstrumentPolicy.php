<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\SchemeManagement\Models\AssessmentInstrument;

class AssessmentInstrumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('assessment-instrument.view');
    }

    public function view(User $user, AssessmentInstrument $instrument): bool
    {
        return $user->can('assessment-instrument.view');
    }

    public function create(User $user): bool
    {
        return $user->can('assessment-instrument.manage');
    }

    public function update(User $user, AssessmentInstrument $instrument): bool
    {
        return $user->can('assessment-instrument.manage');
    }

    public function manage(User $user): bool
    {
        return $user->can('assessment-instrument.manage');
    }

    public function manageInstrument(User $user): bool
    {
        return $this->manage($user);
    }
}
