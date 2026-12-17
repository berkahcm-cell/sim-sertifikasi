<?php

namespace App\Modules\AssessmentResults\Models;

use App\Enums\CompetencyResult;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\SchemeManagement\Models\CompetencyElement;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\PerformanceCriterion;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentResultDetail extends ModuleModel
{
    protected $fillable = [
        'assessment_result_id',
        'competency_unit_id',
        'competency_element_id',
        'performance_criteria_id',
        'result',
        'justification',
        'evidence_summary',
        'assessor_notes',
        'assessment_method',
        'assessed_by',
        'assessed_at',
    ];

    protected function casts(): array
    {
        return [
            'result' => CompetencyResult::class,
            'assessed_at' => 'datetime',
        ];
    }

    public function header(): BelongsTo
    {
        return $this->belongsTo(AssessmentResult::class, 'assessment_result_id');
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
        return $this->belongsTo(PerformanceCriterion::class, 'performance_criteria_id');
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(Assessor::class, 'assessed_by');
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(AssessmentResultEvidence::class, 'assessment_result_detail_id');
    }
}
