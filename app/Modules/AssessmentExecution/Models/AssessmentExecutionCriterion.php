<?php

namespace App\Modules\AssessmentExecution\Models;

use App\Enums\AssessmentCriterionStatus;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\SchemeManagement\Models\CompetencyElement;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\PerformanceCriterion;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentExecutionCriterion extends ModuleModel
{
    protected $table = 'assessment_execution_criteria';

    protected $fillable = [
        'assessment_execution_id',
        'competency_unit_id',
        'competency_element_id',
        'performance_criteria_id',
        'assessment_status',
        'observation_notes',
        'assessor_notes',
        'evidence_summary',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'assessment_status' => AssessmentCriterionStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function execution(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_execution_id');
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

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
