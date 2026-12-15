<?php

namespace App\Modules\AssessmentExecution\Services;

use App\Enums\AssessmentEvidenceVerificationStatus;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentEvidence;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AssessmentEvidenceService
{
    public function __construct(
        private readonly ExecutionNumberGenerator $numbers,
        private readonly ExecutionHistoryRecorder $histories,
        private readonly AuditLogService $audit,
        private readonly AssessmentExecutionService $executions,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Assessment $execution, array $data, ?UploadedFile $file, User $actor, Request $request): AssessmentEvidence
    {
        if (! $this->executions->isEditable($execution)) {
            throw ValidationException::withMessages([
                'dokumentasi' => 'Dokumentasi pelaksanaan telah dikunci.',
            ]);
        }

        if (! $file instanceof UploadedFile && blank($data['content'] ?? null)) {
            throw ValidationException::withMessages([
                'file' => 'Bukti harus memiliki berkas atau deskripsi teks.',
            ]);
        }

        return DB::transaction(function () use ($execution, $data, $file, $actor, $request): AssessmentEvidence {
            $stored = null;

            if ($file instanceof UploadedFile) {
                $stored = [
                    'file_path' => $file->store('assessment-executions/'.$execution->getKey().'/evidences', 'local'),
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'file_size' => $file->getSize(),
                    'checksum' => hash_file('sha256', $file->getRealPath()),
                ];
            }

            $evidence = $execution->evidences()->create([
                'evidence_number' => $this->numbers->generateEvidenceNumber(),
                'assessment_item_id' => $data['assessment_item_id'] ?? null,
                'competency_unit_id' => $data['competency_unit_id'] ?? null,
                'competency_element_id' => $data['competency_element_id'] ?? null,
                'performance_criteria_id' => $data['performance_criteria_id'] ?? null,
                'assessment_instrument_id' => $data['assessment_instrument_id'] ?? null,
                'type' => $data['evidence_type'] ?? 'other',
                'evidence_type' => $data['evidence_type'] ?? 'other',
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'content' => $data['content'] ?? null,
                'source' => $data['source'] ?? null,
                'captured_at' => $data['collected_at'] ?? now(),
                'collected_at' => $data['collected_at'] ?? now(),
                'collected_by' => $actor->getKey(),
                'uploaded_by' => $actor->getKey(),
                'verification_status' => AssessmentEvidenceVerificationStatus::Pending,
                'notes' => $data['notes'] ?? null,
                ...($stored ?? []),
            ]);

            $this->histories->record(
                $execution,
                'evidence_added',
                $execution->status->value,
                $execution->status->value,
                'Bukti '.$evidence->evidence_number.' ditambahkan.',
                $actor,
                ['evidence_id' => $evidence->getKey(), 'evidence_type' => $evidence->evidence_type],
            );

            $this->audit->record($actor, 'assessment_execution.evidence_added', $execution, null, ['evidence_id' => $evidence->getKey()], 'Menambahkan bukti asesmen.', $request);

            return $evidence;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(AssessmentEvidence $evidence, array $data, User $actor, Request $request): AssessmentEvidence
    {
        $execution = $evidence->assessment;

        if (! $this->executions->isEditable($execution)) {
            throw ValidationException::withMessages([
                'dokumentasi' => 'Dokumentasi pelaksanaan telah dikunci.',
            ]);
        }

        $old = $evidence->only(['title', 'description', 'evidence_type', 'verification_status', 'notes']);

        $evidence->fill([
            'title' => $data['title'] ?? $evidence->title,
            'description' => $data['description'] ?? $evidence->description,
            'evidence_type' => $data['evidence_type'] ?? $evidence->evidence_type,
            'type' => $data['evidence_type'] ?? $evidence->evidence_type,
            'source' => $data['source'] ?? $evidence->source,
            'performance_criteria_id' => $data['performance_criteria_id'] ?? $evidence->performance_criteria_id,
            'competency_unit_id' => $data['competency_unit_id'] ?? $evidence->competency_unit_id,
            'competency_element_id' => $data['competency_element_id'] ?? $evidence->competency_element_id,
            'notes' => $data['notes'] ?? $evidence->notes,
        ])->save();

        $this->histories->record($execution, 'evidence_updated', $execution->status->value, $execution->status->value, 'Bukti '.$evidence->evidence_number.' diperbarui.', $actor, ['evidence_id' => $evidence->getKey(), 'old' => $old, 'new' => $evidence->only(['title', 'description', 'evidence_type', 'notes'])]);
        $this->audit->record($actor, 'assessment_execution.evidence_updated', $execution, $old, $evidence->only(['title', 'description', 'evidence_type', 'notes']), 'Memperbarui bukti asesmen.', $request);

        return $evidence;
    }

    public function verify(AssessmentEvidence $evidence, AssessmentEvidenceVerificationStatus $status, User $actor, Request $request): AssessmentEvidence
    {
        $old = $evidence->verification_status?->value;
        $evidence->forceFill(['verification_status' => $status])->save();

        $this->histories->record($evidence->assessment, 'evidence_verified', null, null, 'Status pemeriksaan bukti diubah menjadi '.$status->label().'.', $actor, ['evidence_id' => $evidence->getKey(), 'old' => $old, 'new' => $status->value]);
        $this->audit->record($actor, 'assessment_execution.evidence_verified', $evidence->assessment, ['verification_status' => $old], ['verification_status' => $status->value], 'Memeriksa bukti asesmen.', $request);

        return $evidence;
    }

    public function delete(AssessmentEvidence $evidence, User $actor, Request $request): void
    {
        $execution = $evidence->assessment;

        if (! $this->executions->isEditable($execution)) {
            throw ValidationException::withMessages([
                'dokumentasi' => 'Dokumentasi pelaksanaan telah dikunci.',
            ]);
        }

        $number = $evidence->evidence_number;

        if ($evidence->file_path) {
            Storage::disk('local')->delete($evidence->file_path);
        }

        $evidence->delete();

        $this->histories->record($execution, 'evidence_deleted', $execution->status->value, $execution->status->value, 'Bukti '.$number.' dihapus.', $actor, ['evidence_number' => $number]);
        $this->audit->record($actor, 'assessment_execution.evidence_deleted', $execution, ['evidence_number' => $number], null, 'Menghapus bukti asesmen.', $request);
    }
}
