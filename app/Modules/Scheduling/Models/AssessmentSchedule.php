<?php

namespace App\Modules\Scheduling\Models;

use App\Enums\ScheduleStatus;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentSchedule extends ModuleModel
{
    protected $fillable = [
        'schedule_number',
        'tuk_id',
        'scheme_id',
        'title',
        'assessment_date',
        'start_time',
        'end_time',
        'status',
        'mode',
        'location',
        'notes',
        'rescheduled_from_id',
        'reschedule_reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => ScheduleStatus::class,
            'assessment_date' => 'date',
        ];
    }

    public function tuk(): BelongsTo
    {
        return $this->belongsTo(Tuk::class);
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(Scheme::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function rescheduledFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'rescheduled_from_id');
    }

    public function reschedules(): HasMany
    {
        return $this->hasMany(self::class, 'rescheduled_from_id');
    }

    public function scheduleApplicants(): HasMany
    {
        return $this->hasMany(ScheduleApplicant::class);
    }

    public function scheduleAssessors(): HasMany
    {
        return $this->hasMany(ScheduleAssessor::class);
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    public function applicants(): BelongsToMany
    {
        return $this->belongsToMany(Applicant::class, 'schedule_applicants')
            ->withPivot(['registration_id', 'status', 'notes'])
            ->withTimestamps();
    }

    public function registrations(): BelongsToMany
    {
        return $this->belongsToMany(Registration::class, 'schedule_applicants')
            ->withPivot(['applicant_id', 'status', 'notes'])
            ->withTimestamps();
    }

    public function assessors(): BelongsToMany
    {
        return $this->belongsToMany(Assessor::class, 'schedule_assessors')
            ->withPivot(['role', 'assigned_at', 'assigned_by'])
            ->withTimestamps();
    }

    public function scopeWithStatus(Builder $query, ScheduleStatus|string $status): Builder
    {
        return $query->where('status', $status instanceof ScheduleStatus ? $status->value : $status);
    }

    public function scopeOnDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('assessment_date', $date);
    }
}
