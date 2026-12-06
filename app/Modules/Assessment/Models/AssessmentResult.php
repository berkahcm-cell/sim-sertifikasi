<?php

namespace App\Modules\Assessment\Models;

use App\Enums\CompetencyResult;
use App\Modules\SchemeManagement\Models\CompetencyElement;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentResult extends ModuleModel
{
    protected $fillable = [
        'assessment_id',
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
            'result' => CompetencyResult::class,
            'score' => 'decimal:2',
            'assessed_at' => 'datetime',
        ];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(CompetencyUnit::class, 'competency_unit_id');
    }

    public function element(): BelongsTo
    {
        return $this->belongsTo(CompetencyElement::class, 'competency_element_id');
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(Assessor::class, 'assessed_by');
    }
}
