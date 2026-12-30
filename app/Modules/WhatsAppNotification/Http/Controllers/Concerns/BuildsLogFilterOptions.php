<?php

namespace App\Modules\WhatsAppNotification\Http\Controllers\Concerns;

use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\WhatsAppNotification\Enums\WhatsAppMessageStatus;
use Illuminate\Database\Eloquent\Builder;

trait BuildsLogFilterOptions
{
    /**
     * @return array<string, mixed>
     */
    protected function filterOptions(Builder $visible): array
    {
        $senderIds = (clone $visible)->whereNotNull('sender_user_id')->distinct()->pluck('sender_user_id')->all();
        $applicantIds = (clone $visible)->distinct()->pluck('applicant_id')->all();
        $registrationIds = (clone $visible)->distinct()->pluck('registration_id')->all();

        $registrations = Registration::query()
            ->whereIn('id', $registrationIds === [] ? [0] : $registrationIds)
            ->get(['scheme_id', 'tuk_id']);

        $schemeIds = $registrations->pluck('scheme_id')->filter()->unique()->values()->all();
        $tukIds = $registrations->pluck('tuk_id')->filter()->unique()->values()->all();

        return [
            'statusOptions' => WhatsAppMessageStatus::options(),
            'senderOptions' => User::query()
                ->whereIn('id', $senderIds === [] ? [0] : $senderIds)
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all(),
            'applicantOptions' => Applicant::query()
                ->whereIn('id', $applicantIds === [] ? [0] : $applicantIds)
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all(),
            'schemeOptions' => Scheme::query()
                ->whereIn('id', $schemeIds === [] ? [0] : $schemeIds)
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all(),
            'tukOptions' => Tuk::query()
                ->whereIn('id', $tukIds === [] ? [0] : $tukIds)
                ->orderBy('name')
                ->pluck('name', 'id')
                ->all(),
        ];
    }
}
