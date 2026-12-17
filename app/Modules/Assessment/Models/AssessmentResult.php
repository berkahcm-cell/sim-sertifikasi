<?php

namespace App\Modules\Assessment\Models;

use App\Enums\AssessmentResultStatus;
use App\Enums\AssessorRecommendationStatus;
use App\Enums\CompetencyResult;
use App\Models\User;
use App\Modules\AssessmentResults\Models\AssessmentResultDetail;
use App\Modules\AssessmentResults\Models\AssessmentResultHistory;
use App\Modules\AssessmentResults\Models\AssessmentResultReview;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\CompetencyElement;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\SchemeManagement\Models\SchemeVersion;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Header laporan hasil asesmen (Sprint 18).
 *
 * Tabel `assessment_results` pada Sprint 18 diperluas menjadi header laporan.
 * Kolom warisan (`assessment_id`, `competency_unit_id`, `result`, dan
 * seterusnya) dipertahankan untuk kompatibilitas, tetapi penilaian per KUK
 * disimpan pada `assessment_result_details`.
 */
class AssessmentResult extends ModuleModel
{
    protected $fillable = [
        'assessment_id',
        'assessment_execution_id',
        'result_number',
        'registration_id',
        'scheme_id',
        'scheme_version_id',
        'lead_assessor_id',
        'result_status',
        'assessor_recommendation',
        'recommendation_notes',
        'special_notes',
        'summary',
        'submitted_at',
        'reviewed_at',
        'returned_at',
        'returned_reason',
        'version_number',
        'document_hash',
        'document_generated_at',
        'closed_at',
        'created_by',
        'updated_by',
        // Legacy per-unit columns (kept for compatibility).
        'competency_unit_id',
        'competency_element_id',
        'result',
        'score',
        'notes',
        'assessed_by',
        'assessed_at',
    ];

    protected function casts(): array
    {
        return [
            'result_status' => AssessmentResultStatus::class,
            'assessor_recommendation' => AssessorRecommendationStatus::class,
            'result' => CompetencyResult::class,
            'score' => 'decimal:2',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'returned_at' => 'datetime',
            'document_generated_at' => 'datetime',
            'closed_at' => 'datetime',
            'assessed_at' => 'datetime',
            'version_number' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function execution(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_execution_id');
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function scheme(): BelongsTo
    {
        return $this->belongsTo(Scheme::class);
    }

    public function schemeVersion(): BelongsTo
    {
        return $this->belongsTo(SchemeVersion::class, 'scheme_version_id');
    }

    public function leadAssessor(): BelongsTo
    {
        return $this->belongsTo(Assessor::class, 'lead_assessor_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(CompetencyUnit::class, 'competency_unit_id');
    }

    public function element(): BelongsTo
    {
        return $this->belongsTo(CompetencyElement::class, 'competency_element_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(AssessmentResultDetail::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(AssessmentResultHistory::class)->orderByDesc('changed_at')->orderByDesc('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(AssessmentResultReview::class)->orderByDesc('reviewed_at')->orderByDesc('id');
    }

    public function isEditable(): bool
    {
        return $this->result_status?->isAssessorEditable() ?? false;
    }

    public function detailsAssessedCount(): int
    {
        return $this->details->filter(fn (AssessmentResultDetail $detail): bool => $detail->result->isAssessed())->count();
    }
}
