<?php

namespace App\Modules\UserManagement\Models;

use App\Enums\EntityStatus;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Assessment\Models\AssessmentSchedule;
use App\Modules\Assessment\Models\AssessorRecommendation;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Assessor extends ModuleModel
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'mitra_id',
        'tuk_id',
        'registration_number',
        'name',
        'email',
        'phone',
        'national_id',
        'address',
        'certificate_number',
        'certified_at',
        'certificate_expires_at',
        'status',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => EntityStatus::class,
            'is_active' => 'boolean',
            'certified_at' => 'date',
            'certificate_expires_at' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class);
    }

    public function tuk(): BelongsTo
    {
        return $this->belongsTo(Tuk::class);
    }

    public function schemes(): BelongsToMany
    {
        return $this->belongsToMany(Scheme::class, 'assessor_schemes')
            ->withPivot(['assigned_at', 'expires_at', 'is_active'])
            ->withTimestamps();
    }

    public function assessorSchemes(): HasMany
    {
        return $this->hasMany(AssessorScheme::class);
    }

    public function scheduleAssignments(): HasMany
    {
        return $this->hasMany(ScheduleAssessor::class);
    }

    public function assessmentSchedules(): BelongsToMany
    {
        return $this->belongsToMany(AssessmentSchedule::class, 'schedule_assessors')
            ->withPivot(['role', 'assigned_at', 'assigned_by'])
            ->withTimestamps();
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    public function assessmentResults(): HasMany
    {
        return $this->hasMany(AssessmentResult::class, 'assessed_by');
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(AssessorRecommendation::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeAuthorizedForScheme(Builder $query, int $schemeId): Builder
    {
        return $query->whereHas('assessorSchemes', function (Builder $query) use ($schemeId): void {
            $query->where('scheme_id', $schemeId)->where('is_active', true);
        });
    }
}
