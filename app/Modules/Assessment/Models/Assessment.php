<?php

namespace App\Modules\Assessment\Models;

use App\Enums\AssessmentStatus;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Assessment extends ModuleModel
{
    protected $fillable = [
        'registration_id',
        'assessment_schedule_id',
        'assessor_id',
        'status',
        'started_at',
        'submitted_at',
        'reviewed_at',
        'closed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => AssessmentStatus::class,
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(AssessmentSchedule::class, 'assessment_schedule_id');
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(Assessor::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(AssessmentItem::class);
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(AssessmentEvidence::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(AssessmentResult::class);
    }

    public function recommendation(): HasOne
    {
        return $this->hasOne(AssessorRecommendation::class);
    }

    public function certificationDecision(): HasOne
    {
        return $this->hasOne(CertificationDecision::class);
    }

    public function scopeWithStatus(Builder $query, AssessmentStatus|string $status): Builder
    {
        return $query->where('status', $status instanceof AssessmentStatus ? $status->value : $status);
    }
}
