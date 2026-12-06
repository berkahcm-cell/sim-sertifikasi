<?php

namespace App\Modules\Registration\Models;

use App\Modules\SchemeManagement\Models\CompetencyElement;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\PerformanceCriterion;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Apl02Answer extends ModuleModel
{
    protected $fillable = [
        'apl02_form_id',
        'competency_unit_id',
        'competency_element_id',
        'performance_criteria_id',
        'self_assessment',
        'evidence_notes',
        'assessor_notes',
    ];

    public function apl02Form(): BelongsTo
    {
        return $this->belongsTo(Apl02Form::class);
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
