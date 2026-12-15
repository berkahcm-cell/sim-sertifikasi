<?php

namespace App\Modules\Scheduling\Models;

use App\Enums\ScheduleApplicantStatus;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Registration\Models\Registration;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleApplicant extends ModuleModel
{
    protected $fillable = [
        'assessment_schedule_id',
        'registration_id',
        'applicant_id',
        'status',
        'registered_at',
        'confirmed_at',
        'cancelled_at',
        'cancellation_reason',
        'transferred_at',
        'transferred_to_schedule_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => ScheduleApplicantStatus::class,
            'registered_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'transferred_at' => 'datetime',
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

    public function transferredToSchedule(): BelongsTo
    {
        return $this->belongsTo(AssessmentSchedule::class, 'transferred_to_schedule_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', ScheduleApplicantStatus::occupyingValues());
    }
}
