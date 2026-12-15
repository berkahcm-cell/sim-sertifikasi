<?php

namespace App\Modules\AssessmentExecution\Models;

use App\Enums\AssessmentResponseType;
use App\Modules\SchemeManagement\Models\CompetencyElement;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\PerformanceCriterion;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentInstrumentItem extends ModuleModel
{
    protected $fillable = [
        'assessment_instrument_section_id',
        'item_code',
        'question',
        'instruction',
        'response_type',
        'options',
        'is_required',
        'sequence',
        'related_competency_unit_id',
        'related_competency_element_id',
        'related_performance_criteria_id',
    ];

    protected function casts(): array
    {
        return [
            'response_type' => AssessmentResponseType::class,
            'options' => 'array',
            'is_required' => 'boolean',
            'sequence' => 'integer',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(AssessmentInstrumentSection::class, 'assessment_instrument_section_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(CompetencyUnit::class, 'related_competency_unit_id');
    }

    public function element(): BelongsTo
    {
        return $this->belongsTo(CompetencyElement::class, 'related_competency_element_id');
    }

    public function performanceCriterion(): BelongsTo
    {
        return $this->belongsTo(PerformanceCriterion::class, 'related_performance_criteria_id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(AssessmentInstrumentResponse::class);
    }
}
