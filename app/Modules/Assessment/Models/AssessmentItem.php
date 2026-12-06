<?php

namespace App\Modules\Assessment\Models;

use App\Modules\SchemeManagement\Models\AssessmentInstrument;
use App\Modules\SchemeManagement\Models\CompetencyElement;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\PerformanceCriterion;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentItem extends ModuleModel
{
    protected $fillable = [
        'assessment_id',
        'assessment_instrument_id',
        'competency_unit_id',
        'competency_element_id',
        'performance_criteria_id',
        'method',
        'result',
        'score',
        'notes',
        'assessed_at',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'assessed_at' => 'datetime',
        ];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function instrument(): BelongsTo
    {
        return $this->belongsTo(AssessmentInstrument::class, 'assessment_instrument_id');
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
}
