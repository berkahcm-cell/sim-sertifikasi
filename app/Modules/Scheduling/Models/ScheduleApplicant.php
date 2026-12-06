<?php

namespace App\Modules\Scheduling\Models;

use App\Enums\ScheduleApplicantStatus;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Registration\Models\Registration;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleApplicant extends ModuleModel
{
    protected $fillable = [
        'assessment_schedule_id',
        'registration_id',
        'applicant_id',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => ScheduleApplicantStatus::class,
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(AssessmentSchedule::class, 'assessment_schedule_id');
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }
}
