<?php

namespace App\Modules\Applicants\Services;

use App\Enums\ApplicantProfileStatus;
use App\Modules\ApplicantManagement\Models\Applicant;

class ApplicantProfileStatusService
{
    public function derive(Applicant $applicant, bool $resetVerified = false): ApplicantProfileStatus
    {
        if (! $applicant->is_active) {
            return ApplicantProfileStatus::Inactive;
        }

        if (! $applicant->isProfileComplete()) {
            return ApplicantProfileStatus::Incomplete;
        }

        $current = $applicant->profile_status instanceof ApplicantProfileStatus
            ? $applicant->profile_status
            : (is_string($applicant->profile_status) ? ApplicantProfileStatus::tryFrom($applicant->profile_status) : null);

        if (! $resetVerified && $current === ApplicantProfileStatus::Verified) {
            return ApplicantProfileStatus::Verified;
        }

        if (! $resetVerified && $current === ApplicantProfileStatus::NeedsRevision) {
            return ApplicantProfileStatus::NeedsRevision;
        }

        return ApplicantProfileStatus::Complete;
    }

    public function refresh(Applicant $applicant, bool $resetVerified = false, bool $save = true): ApplicantProfileStatus
    {
        $status = $this->derive($applicant, $resetVerified);
        $applicant->profile_status = $status;

        if ($save) {
            $applicant->saveQuietly();
        }

        return $status;
    }
}
