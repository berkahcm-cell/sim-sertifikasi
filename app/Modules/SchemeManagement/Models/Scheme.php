<?php

namespace App\Modules\SchemeManagement\Models;

use App\Enums\EntityStatus;
use App\Modules\Assessment\Models\AssessmentSchedule;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Registration\Models\Registration;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Models\AssessorScheme;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Scheme extends ModuleModel
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'type',
        'description',
        'requirements',
        'document_path',
        'version',
        'status',
        'effective_from',
        'effective_until',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'status' => EntityStatus::class,
            'is_active' => 'boolean',
            'effective_from' => 'date',
            'effective_until' => 'date',
        ];
    }

    public function competencyUnits(): HasMany
    {
        return $this->hasMany(CompetencyUnit::class);
    }

    public function instruments(): HasMany
    {
        return $this->hasMany(AssessmentInstrument::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function assessmentSchedules(): HasMany
    {
        return $this->hasMany(AssessmentSchedule::class);
    }

    public function assessorSchemes(): HasMany
    {
        return $this->hasMany(AssessorScheme::class);
    }

    public function assessors(): BelongsToMany
    {
        return $this->belongsToMany(Assessor::class, 'assessor_schemes')
            ->withPivot(['assigned_at', 'expires_at', 'is_active'])
            ->withTimestamps();
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
