<?php

namespace App\Modules\AssessmentResults\Services;

use App\Models\User;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\AssessmentResults\Models\AssessmentResultHistory;

class ResultHistoryRecorder
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function record(
        AssessmentResult $result,
        string $action,
        ?string $previousStatus,
        ?string $newStatus,
        ?string $previousRecommendation,
        ?string $newRecommendation,
        ?string $notes,
        ?User $actor,
        array $metadata = [],
    ): AssessmentResultHistory {
        return $result->histories()->create([
            'action' => $action,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'previous_recommendation' => $previousRecommendation,
            'new_recommendation' => $newRecommendation,
            'notes' => $notes,
            'changed_by' => $actor?->getKey(),
            'changed_at' => now(),
            'metadata' => $metadata === [] ? null : $metadata,
        ]);
    }
}
