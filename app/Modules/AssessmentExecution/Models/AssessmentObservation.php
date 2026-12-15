<?php

namespace App\Modules\AssessmentExecution\Models;

use App\Enums\AssessmentObservationMethod;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentEvidence;
use App\Modules\SchemeManagement\Models\PerformanceCriterion;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentObservation extends ModuleModel
{
    protected $fillable = [
        'assessment_execution_id',
        'performance_criteria_id',
        'evidence_id',
        'method',
        'observed_at',
        'activity',
        'conditions',
        'notes',
        'applicant_response',
        'assessor_id',
        'version',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'method' => AssessmentObservationMethod::class,
            'observed_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function execution(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_execution_id');
    }

    public function performanceCriterion(): BelongsTo
    {
        return $this->belongsTo(PerformanceCriterion::class);
    }

    public function evidence(): BelongsTo
    {
        return $this->belongsTo(AssessmentEvidence::class, 'evidence_id');
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(Assessor::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
