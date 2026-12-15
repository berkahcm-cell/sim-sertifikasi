<?php

namespace App\Modules\AssessmentExecution\Models;

use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentExecutionPlan extends ModuleModel
{
    protected $fillable = [
        'assessment_execution_id',
        'objectives',
        'scope',
        'methods',
        'instruments',
        'location',
        'scheduled_at',
        'equipment',
        'special_needs',
        'notes',
        'prepared_by',
        'prepared_at',
    ];

    protected function casts(): array
    {
        return [
            'methods' => 'array',
            'scheduled_at' => 'datetime',
            'prepared_at' => 'datetime',
        ];
    }

    public function execution(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_execution_id');
    }

    public function preparer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }
}
