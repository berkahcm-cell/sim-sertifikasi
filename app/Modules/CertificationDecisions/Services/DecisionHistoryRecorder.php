<?php

namespace App\Modules\CertificationDecisions\Services;

use App\Enums\CertificationDecisionStatus;
use App\Models\User;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\CertificationDecisions\Models\CertificationDecisionHistory;

/**
 * Pencatat riwayat perubahan keputusan sertifikasi (append-only dari sisi
 * service; tidak ada operasi hapus/ubah riwayat).
 */
class DecisionHistoryRecorder
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function record(
        CertificationDecision $decision,
        string $action,
        CertificationDecisionStatus|string|null $previousStatus,
        CertificationDecisionStatus|string|null $newStatus,
        ?string $notes,
        User $actor,
        array $metadata = [],
    ): CertificationDecisionHistory {
        return CertificationDecisionHistory::create([
            'certification_decision_id' => $decision->getKey(),
            'action' => $action,
            'previous_status' => $previousStatus instanceof CertificationDecisionStatus
                ? $previousStatus->value
                : $previousStatus,
            'new_status' => $newStatus instanceof CertificationDecisionStatus
                ? $newStatus->value
                : $newStatus,
            'notes' => $notes,
            'changed_by' => $actor->getKey(),
            'changed_at' => now(),
            'metadata' => $metadata === [] ? null : $metadata,
        ]);
    }
}
