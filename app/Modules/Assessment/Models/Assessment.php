<?php

namespace App\Modules\Assessment\Models;

use App\Enums\AssessmentDocumentationStatus;
use App\Enums\AssessmentStatus;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\AssessmentExecution\Models\AssessmentExecutionAssessor;
use App\Modules\AssessmentExecution\Models\AssessmentExecutionCriterion;
use App\Modules\AssessmentExecution\Models\AssessmentExecutionHistory;
use App\Modules\AssessmentExecution\Models\AssessmentExecutionInstrument;
use App\Modules\AssessmentExecution\Models\AssessmentExecutionPlan;
use App\Modules\AssessmentExecution\Models\AssessmentObservation;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\SchemeManagement\Models\SchemeVersion;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Catatan pelaksanaan asesmen (Sprint 17).
 *
 * Tabel `assessments` juga menyimpan data pelaksanaan agar tidak membuat tabel
 * duplikat. Status pelaksanaan (`status`) terpisah dari status dokumentasi
 * (`documentation_status`) dan dari hasil kompetensi (Sprint 18).
 */
class Assessment extends ModuleModel
{
    protected $fillable = [
        'execution_number',
        'registration_id',
        'assessment_schedule_id',
        'applicant_id',
        'scheme_id',
        'scheme_version_id',
        'assessor_id',
        'lead_assessor_id',
        'status',
        'documentation_status',
        'started_at',
        'preparation_started_at',
        'submitted_at',
        'documentation_submitted_at',
        'documentation_locked_at',
        'returned_at',
        'return_reason',
        'correction_count',
        'reviewed_at',
        'closed_at',
        'notes',
        'scheme_snapshot',
        'execution_notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => AssessmentStatus::class,
            'documentation_status' => AssessmentDocumentationStatus::class,
            'started_at' => 'datetime',
            'preparation_started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'documentation_submitted_at' => 'datetime',
            'documentation_locked_at' => 'datetime',
            'returned_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'closed_at' => 'datetime',
            'correction_count' => 'integer',
            'scheme_snapshot' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(AssessmentSchedule::class, 'assessment_schedule_id');
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(Scheme::class);
    }

    public function schemeVersion(): BelongsTo
    {
        return $this->belongsTo(SchemeVersion::class);
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(Assessor::class);
    }

    public function leadAssessor(): BelongsTo
    {
        return $this->belongsTo(Assessor::class, 'lead_assessor_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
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

    /** Header laporan hasil asesmen Sprint 18 untuk pelaksanaan ini. */
    public function resultRecord(): HasOne
    {
        return $this->hasOne(AssessmentResult::class, 'assessment_execution_id');
    }

    public function certificationDecision(): HasOne
    {
        return $this->hasOne(CertificationDecision::class);
    }

    // ---- Sprint 17 execution relations ------------------------------------

    public function executionAssessors(): HasMany
    {
        return $this->hasMany(AssessmentExecutionAssessor::class, 'assessment_execution_id');
    }

    public function executionInstruments(): HasMany
    {
        return $this->hasMany(AssessmentExecutionInstrument::class, 'assessment_execution_id');
    }

    public function criteria(): HasMany
    {
        return $this->hasMany(AssessmentExecutionCriterion::class, 'assessment_execution_id');
    }

    public function observations(): HasMany
    {
        return $this->hasMany(AssessmentObservation::class, 'assessment_execution_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(AssessmentExecutionHistory::class, 'assessment_execution_id')
            ->orderByDesc('acted_at')
            ->orderByDesc('id');
    }

    public function plan(): HasOne
    {
        return $this->hasOne(AssessmentExecutionPlan::class, 'assessment_execution_id');
    }

    public function scopeWithStatus(Builder $query, AssessmentStatus|string $status): Builder
    {
        return $query->where('status', $status instanceof AssessmentStatus ? $status->value : $status);
    }

    public function scopeForAssessor(Builder $query, int $assessorId): Builder
    {
        return $query->where(function (Builder $q) use ($assessorId): void {
            $q->where('assessor_id', $assessorId)
                ->orWhere('lead_assessor_id', $assessorId)
                ->orWhereHas('executionAssessors', fn (Builder $inner) => $inner->where('assessor_id', $assessorId))
                ->orWhereHas('schedule.scheduleAssessors', fn (Builder $inner) => $inner->where('assessor_id', $assessorId));
        });
    }

    public function documentationLocked(): bool
    {
        return $this->documentation_status?->isLocked() ?? false;
    }

    public function statusLabel(): string
    {
        return $this->status?->label() ?? '-';
    }
}
