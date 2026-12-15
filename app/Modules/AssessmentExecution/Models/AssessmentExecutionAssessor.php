<?php

namespace App\Modules\AssessmentExecution\Models;

use App\Enums\AssessorAssignmentRole;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentExecutionAssessor extends ModuleModel
{
    protected $fillable = [
        'assessment_execution_id',
        'schedule_assessor_id',
        'assessor_id',
        'role',
        'participation_status',
        'started_at',
        'completed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'role' => AssessorAssignmentRole::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function execution(): BelongsTo
    {
        return $this->belongsTo(Assessment::class, 'assessment_execution_id');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(ScheduleAssessor::class, 'schedule_assessor_id');
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(Assessor::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
