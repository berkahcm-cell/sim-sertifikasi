<?php

namespace App\Modules\Assessment\Models;

use App\Enums\AssessmentEvidenceType;
use App\Enums\AssessmentEvidenceVerificationStatus;
use App\Models\User;
use App\Modules\AssessmentExecution\Models\AssessmentObservation;
use App\Modules\SchemeManagement\Models\AssessmentInstrument;
use App\Modules\SchemeManagement\Models\CompetencyElement;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\PerformanceCriterion;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentEvidence extends ModuleModel
{
    /**
     * "Evidence" tidak dijamakkan otomatis oleh Laravel, sedangkan tabel
     * historis bernama assessment_evidences.
     *
     * @var string
     */
    protected $table = 'assessment_evidences';

    protected $fillable = [
        'evidence_number',
        'assessment_id',
        'assessment_item_id',
        'competency_unit_id',
        'competency_element_id',
        'performance_criteria_id',
        'assessment_instrument_id',
        'type',
        'evidence_type',
        'title',
        'description',
        'content',
        'source',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
        'checksum',
        'uploaded_by',
        'collected_at',
        'collected_by',
        'captured_at',
        'verification_status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'evidence_type' => AssessmentEvidenceType::class,
            'verification_status' => AssessmentEvidenceVerificationStatus::class,
            'file_size' => 'integer',
            'captured_at' => 'datetime',
            'collected_at' => 'datetime',
        ];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(AssessmentItem::class, 'assessment_item_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(CompetencyUnit::class, 'competency_unit_id');
    }

    public function element(): BelongsTo
    {
        return $this->belongsTo(CompetencyElement::class, 'competency_element_id');
    }

    public function performanceCriterion(): BelongsTo
    {
        return $this->belongsTo(PerformanceCriterion::class);
    }

    public function instrument(): BelongsTo
    {
        return $this->belongsTo(AssessmentInstrument::class, 'assessment_instrument_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    public function observations(): HasMany
    {
        return $this->hasMany(AssessmentObservation::class, 'evidence_id');
    }
}
