<?php

namespace App\Modules\AssessmentExecution\Models;

use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentExecutionHistory extends ModuleModel
{
    protected $fillable = [
        'assessment_execution_id',
        'action',
        'old_status',
        'new_status',
        'notes',
        'actor_id',
        'metadata',
        'acted_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'acted_at' => 'datetime',
        ];
    }

    public function execution(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_execution_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
