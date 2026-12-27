<?php

namespace App\Modules\UserManagement\Models;

use App\Enums\AssessorStatus;
use App\Models\AuditLog;
use App\Models\FileAttachment;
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
use Illuminate\Database\Eloquent\Relations\MorphMany;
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
        'title',
        'competency_field',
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
            'status' => AssessorStatus::class,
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

    public function qualifications(): HasMany
    {
        return $this->hasMany(AssessorQualification::class);
    }

    public function authorizationHistories(): HasMany
    {
        return $this->hasMany(AssessorAuthorizationHistory::class)->latest('id');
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

    public function documents(): MorphMany
    {
        return $this->morphMany(FileAttachment::class, 'attachable');
    }

    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'entity');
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

    public function scopeStatus(Builder $query, AssessorStatus|string $status): Builder
    {
        return $query->where('status', $status instanceof AssessorStatus ? $status->value : $status);
    }

    public function scopeForMitra(Builder $query, int $mitraId): Builder
    {
        return $query->where('mitra_id', $mitraId);
    }

    public function scopeForTuk(Builder $query, int $tukId): Builder
    {
        return $query->where('tuk_id', $tukId);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('name', 'ilike', "%{$term}%")
                ->orWhere('title', 'ilike', "%{$term}%")
                ->orWhere('registration_number', 'ilike', "%{$term}%")
                ->orWhere('certificate_number', 'ilike', "%{$term}%")
                ->orWhere('national_id', 'ilike', "%{$term}%")
                ->orWhere('email', 'ilike', "%{$term}%")
                ->orWhere('phone', 'ilike', "%{$term}%");
        });
    }

    public function scopeAuthorizedForScheme(Builder $query, int $schemeId): Builder
    {
        return $query->whereHas('assessorSchemes', function (Builder $query) use ($schemeId): void {
            $query->where('scheme_id', $schemeId)->where('is_active', true);
        });
    }

    /**
     * Asesor dengan riwayat penugasan/asesmen tidak boleh dihapus fisik.
     */
    public function hasOperationalHistory(): bool
    {
        return $this->scheduleAssignments()->exists()
            || $this->assessments()->exists()
            || $this->assessmentResults()->exists()
            || $this->recommendations()->exists();
    }

    public function isOperational(): bool
    {
        return $this->status === AssessorStatus::Active;
    }

    public function statusLabel(): string
    {
        return $this->status->label();
    }

    public function displayName(): string
    {
        return $this->title ? "{$this->name}, {$this->title}" : $this->name;
    }
}
