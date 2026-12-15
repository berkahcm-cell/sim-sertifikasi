<?php

namespace App\Modules\AssessmentExecution\Services;

use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\AssessmentExecution\Models\AssessmentObservation;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssessmentObservationService
{
    public function __construct(
        private readonly AssessmentExecutionService $executions,
        private readonly ExecutionHistoryRecorder $histories,
        private readonly AuditLogService $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Assessment $execution, array $data, User $actor, Request $request): AssessmentObservation
    {
        if (! $this->executions->isEditable($execution)) {
            throw ValidationException::withMessages([
                'dokumentasi' => 'Dokumentasi pelaksanaan telah dikunci.',
            ]);
        }

        return DB::transaction(function () use ($execution, $data, $actor, $request): AssessmentObservation {
            $observation = $execution->observations()->create([
                ...$data,
                'assessor_id' => $actor->assessor?->getKey(),
                'version' => 1,
                'created_by' => $actor->getKey(),
                'updated_by' => $actor->getKey(),
            ]);

            $this->histories->record($execution, 'observation_added', $execution->status->value, $execution->status->value, 'Catatan observasi ditambahkan.', $actor, ['observation_id' => $observation->getKey(), 'method' => $observation->method?->value]);
            $this->audit->record($actor, 'assessment_execution.observation_added', $execution, null, ['observation_id' => $observation->getKey()], 'Menambahkan catatan observasi.', $request);

            return $observation;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(AssessmentObservation $observation, array $data, User $actor, Request $request): AssessmentObservation
    {
        $execution = $observation->execution;

        if (! $this->executions->isEditable($execution)) {
            throw ValidationException::withMessages([
                'dokumentasi' => 'Dokumentasi pelaksanaan telah dikunci.',
            ]);
        }

        $old = $observation->only(['method', 'observed_at', 'activity', 'conditions', 'notes', 'applicant_response', 'performance_criteria_id', 'evidence_id']);

        $observation->fill($data);
        $observation->forceFill([
            'version' => (int) $observation->version + 1,
            'updated_by' => $actor->getKey(),
        ])->save();

        $this->histories->record(
            $execution,
            'observation_updated',
            $execution->status->value,
            $execution->status->value,
            'Catatan observasi diperbarui (versi '.$observation->version.').',
            $actor,
            [
                'observation_id' => $observation->getKey(),
                'old' => $this->serialize($old),
                'new' => $this->serialize($observation->only(array_keys($old))),
            ],
        );

        $this->audit->record($actor, 'assessment_execution.observation_updated', $execution, $this->serialize($old), $this->serialize($observation->only(array_keys($old))), 'Memperbarui catatan observasi.', $request);

        return $observation;
    }

    public function delete(AssessmentObservation $observation, User $actor, Request $request): void
    {
        $execution = $observation->execution;

        if (! $this->executions->isEditable($execution)) {
            throw ValidationException::withMessages([
                'dokumentasi' => 'Dokumentasi pelaksanaan telah dikunci.',
            ]);
        }

        $snapshot = $this->serialize($observation->toArray());
        $observation->delete();

        $this->histories->record($execution, 'observation_deleted', $execution->status->value, $execution->status->value, 'Catatan observasi dihapus.', $actor, ['snapshot' => $snapshot]);
        $this->audit->record($actor, 'assessment_execution.observation_deleted', $execution, $snapshot, null, 'Menghapus catatan observasi.', $request);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function serialize(array $values): array
    {
        foreach ($values as $key => $value) {
            if ($value instanceof \DateTimeInterface) {
                $values[$key] = $value->format('c');
            } elseif ($value instanceof \BackedEnum) {
                $values[$key] = $value->value;
            }
        }

        return $values;
    }
}
