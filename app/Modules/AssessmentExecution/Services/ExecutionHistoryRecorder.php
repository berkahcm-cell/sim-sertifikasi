<?php

namespace App\Modules\AssessmentExecution\Services;

use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\AssessmentExecution\Models\AssessmentExecutionHistory;

class ExecutionHistoryRecorder
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function record(
        Assessment $execution,
        string $action,
        ?string $oldStatus,
        ?string $newStatus,
        ?string $notes,
        ?User $actor,
        array $metadata = [],
    ): AssessmentExecutionHistory {
        return $execution->histories()->create([
            'action' => $action,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'notes' => $notes,
            'actor_id' => $actor?->getKey(),
            'metadata' => $metadata === [] ? null : $metadata,
            'acted_at' => now(),
        ]);
    }
}
