<?php

namespace App\Modules\AssessmentExecution\Services;

use App\Enums\AssessmentCriterionStatus;
use App\Enums\AssessmentDocumentationStatus;
use App\Enums\AssessmentStatus;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\AssessmentExecution\Models\AssessmentExecutionAssessor;
use App\Modules\AssessmentExecution\Models\AssessmentExecutionCriterion;
use App\Modules\AssessmentExecution\Models\AssessmentExecutionInstrument;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssessmentExecutionService
{
    public function __construct(
        private readonly ExecutionNumberGenerator $numbers,
        private readonly ExecutionPrerequisiteService $prerequisites,
        private readonly InstrumentSnapshotService $instruments,
        private readonly DocumentationCompletenessService $completeness,
        private readonly AssessmentExecutionNotificationService $notifications,
        private readonly ExecutionHistoryRecorder $histories,
        private readonly AuditLogService $audit,
    ) {}

    public function ensureFor(
        AssessmentSchedule $schedule,
        Registration $registration,
        User $actor,
        Request $request,
    ): Assessment {
        return DB::transaction(function () use ($schedule, $registration, $actor, $request): Assessment {
            $schedule = AssessmentSchedule::query()->whereKey($schedule->getKey())->lockForUpdate()->firstOrFail();
            $registration->loadMissing(['applicant', 'apl01Form', 'apl02Form', 'scheme', 'schemeVersion', 'tuk', 'mitra']);

            $existing = Assessment::query()
                ->where('assessment_schedule_id', $schedule->getKey())
                ->where('registration_id', $registration->getKey())
                ->first();

            if ($existing) {
                return $existing;
            }

            $this->prerequisites->assertReady($schedule, $registration);

            $schedule->loadMissing(['schemeVersion', 'mitra', 'tuk', 'scheme']);
            $lead = $schedule->scheduleAssessors()
                ->whereIn('status', ['accepted', 'confirmed'])
                ->whereIn('role', ['lead_assessor', 'lead'])
                ->first();

            $execution = Assessment::create([
                'execution_number' => $this->numbers->generate(),
                'registration_id' => $registration->getKey(),
                'assessment_schedule_id' => $schedule->getKey(),
                'applicant_id' => $registration->applicant_id,
                'scheme_id' => $registration->scheme_id,
                'scheme_version_id' => $registration->scheme_version_id,
                'assessor_id' => $lead?->assessor_id,
                'lead_assessor_id' => $lead?->assessor_id,
                'status' => AssessmentStatus::NotStarted,
                'documentation_status' => AssessmentDocumentationStatus::Draft,
                'scheme_snapshot' => [
                    'scheme_id' => $registration->scheme_id,
                    'scheme_name' => $registration->scheme?->name ?? $schedule->scheme_name_snapshot,
                    'scheme_version_id' => $registration->scheme_version_id,
                    'scheme_version' => $registration->schemeVersion?->version ?? $schedule->scheme_version_snapshot,
                    'mitra_id' => $schedule->mitra_id,
                    'mitra_name' => $schedule->mitra?->name,
                    'tuk_id' => $schedule->tuk_id,
                    'tuk_name' => $schedule->tuk?->name,
                    'schedule_number' => $schedule->schedule_number,
                    'assessment_date' => $schedule->assessment_date?->format('Y-m-d'),
                    'start_time' => $schedule->start_time,
                    'end_time' => $schedule->end_time,
                    'applicant_name' => $registration->applicant?->name,
                    'registration_number' => $registration->registration_number,
                    'captured_at' => now()->toIso8601String(),
                ],
                'created_by' => $actor->getKey(),
            ]);

            $assignments = $schedule->scheduleAssessors()
                ->whereIn('status', ['accepted', 'confirmed'])
                ->get();

            foreach ($assignments as $assignment) {
                AssessmentExecutionAssessor::create([
                    'assessment_execution_id' => $execution->getKey(),
                    'schedule_assessor_id' => $assignment->getKey(),
                    'assessor_id' => $assignment->assessor_id,
                    'role' => $assignment->role?->value ?? 'member_assessor',
                    'participation_status' => 'assigned',
                ]);
            }

            $this->seedCriteria($execution, $registration);
            $this->attachAvailableInstruments($execution, $registration, $schedule);

            $this->histories->record(
                $execution,
                'created',
                null,
                AssessmentStatus::NotStarted->value,
                'Catatan pelaksanaan asesmen dibuat.',
                $actor,
            );

            $this->audit->record(
                $actor,
                'assessment_execution.created',
                $execution,
                null,
                ['execution_number' => $execution->execution_number, 'status' => $execution->status->value],
                'Membuat catatan pelaksanaan asesmen.',
                $request,
            );

            return $execution;
        });
    }

    public function start(Assessment $execution, User $actor, Request $request): Assessment
    {
        return DB::transaction(function () use ($execution, $actor, $request): Assessment {
            $locked = Assessment::query()->whereKey($execution->getKey())->lockForUpdate()->firstOrFail();
            $schedule = $locked->schedule;
            $registration = $locked->registration;

            abort_unless($schedule && $registration, 422, 'Jadwal atau pendaftaran tidak ditemukan.');

            if (! in_array($locked->status, [AssessmentStatus::NotStarted, AssessmentStatus::Preparation], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pelaksanaan asesmen tidak dapat dimulai dari status saat ini.',
                ]);
            }

            $this->prerequisites->assertReady($schedule, $registration, true);

            $old = $locked->status->value;
            $locked->forceFill([
                'status' => AssessmentStatus::InProgress,
                'documentation_status' => AssessmentDocumentationStatus::Draft,
                'started_at' => $locked->started_at ?? now(),
                'preparation_started_at' => $locked->preparation_started_at ?? now(),
            ])->save();

            $assessorId = $actor->assessor?->getKey();

            if ($assessorId) {
                $locked->executionAssessors()
                    ->where('assessor_id', $assessorId)
                    ->whereNull('started_at')
                    ->update(['started_at' => now(), 'participation_status' => 'in_progress']);
            }

            $this->histories->record($locked, 'started', $old, $locked->status->value, 'Pelaksanaan asesmen dimulai.', $actor);
            $this->audit->record($actor, 'assessment_execution.started', $locked, ['status' => $old], ['status' => $locked->status->value], 'Memulai pelaksanaan asesmen.', $request);
            $this->notifications->started($locked);

            return $locked;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function savePlan(Assessment $execution, array $data, User $actor, Request $request): Assessment
    {
        $this->assertEditable($execution);

        return DB::transaction(function () use ($execution, $data, $actor, $request): Assessment {
            $old = $execution->status->value;
            $plan = $execution->plan()->updateOrCreate([], [
                ...$data,
                'assessment_execution_id' => $execution->getKey(),
                'prepared_by' => $actor->getKey(),
                'prepared_at' => now(),
            ]);

            if ($execution->status === AssessmentStatus::NotStarted) {
                $execution->forceFill(['status' => AssessmentStatus::Preparation])->save();
            }

            $this->histories->record(
                $execution,
                'plan_saved',
                $old,
                $execution->status->value,
                'Rencana asesmen disimpan.',
                $actor,
                ['plan_id' => $plan->getKey()],
            );

            $this->audit->record($actor, 'assessment_execution.plan_saved', $execution, null, ['plan_id' => $plan->getKey()], 'Menyimpan rencana asesmen.', $request);

            return $execution->refresh();
        });
    }

    /**
     * @param  array<int, array{item_id: int|null, response_value: mixed, notes?: string|null}>  $responses
     */
    public function saveInstrumentResponses(
        AssessmentExecutionInstrument $executionInstrument,
        array $responses,
        User $actor,
        Request $request,
    ): AssessmentExecutionInstrument {
        $execution = $executionInstrument->execution;
        $this->assertEditable($execution);

        return DB::transaction(function () use ($execution, $executionInstrument, $responses, $actor, $request): AssessmentExecutionInstrument {
            $allowed = collect($executionInstrument->instrument_snapshot['sections'] ?? [])
                ->flatMap(fn (array $section): array => $section['items'] ?? [])
                ->keyBy('id');

            foreach ($responses as $response) {
                $itemId = $response['item_id'] ?? null;

                if ($itemId === null || ! $allowed->has($itemId)) {
                    continue;
                }

                $itemSnapshot = $allowed->get($itemId);

                $executionInstrument->responses()->updateOrCreate(
                    ['assessment_instrument_item_id' => $itemId],
                    [
                        'item_snapshot' => $itemSnapshot,
                        'response_value' => $this->normalizeResponse($response['response_value'] ?? null),
                        'notes' => $response['notes'] ?? null,
                        'filled_by' => $actor->getKey(),
                        'filled_at' => now(),
                    ],
                );
            }

            $executionInstrument->forceFill([
                'status' => 'filled',
                'filled_by' => $actor->getKey(),
                'filled_at' => now(),
            ])->save();

            $this->histories->record(
                $execution,
                'instrument_filled',
                $execution->status->value,
                $execution->status->value,
                'Instrumen '.$executionInstrument->instrument?->code.' diisi.',
                $actor,
                ['execution_instrument_id' => $executionInstrument->getKey()],
            );

            $this->audit->record($actor, 'assessment_execution.instrument_filled', $execution, null, ['execution_instrument_id' => $executionInstrument->getKey()], 'Mengisi instrumen asesmen.', $request);

            return $executionInstrument->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCriterion(AssessmentExecutionCriterion $criterion, array $data, User $actor, Request $request): AssessmentExecutionCriterion
    {
        $execution = $criterion->execution;
        $this->assertEditable($execution);

        $old = [
            'status' => $criterion->assessment_status->value,
            'observation_notes' => $criterion->observation_notes,
            'assessor_notes' => $criterion->assessor_notes,
            'evidence_summary' => $criterion->evidence_summary,
        ];

        $criterion->fill([
            'assessment_status' => $data['assessment_status'] ?? $criterion->assessment_status,
            'observation_notes' => $data['observation_notes'] ?? $criterion->observation_notes,
            'assessor_notes' => $data['assessor_notes'] ?? $criterion->assessor_notes,
            'evidence_summary' => $data['evidence_summary'] ?? $criterion->evidence_summary,
        ])->save();

        $this->histories->record(
            $execution,
            'criterion_updated',
            $execution->status->value,
            $execution->status->value,
            'Catatan KUK diperbarui.',
            $actor,
            [
                'criterion_id' => $criterion->getKey(),
                'old' => $old,
                'new' => [
                    'status' => $criterion->assessment_status->value,
                    'observation_notes' => $criterion->observation_notes,
                    'assessor_notes' => $criterion->assessor_notes,
                    'evidence_summary' => $criterion->evidence_summary,
                ],
            ],
        );

        $this->audit->record($actor, 'assessment_execution.criterion_updated', $execution, $old, ['criterion_id' => $criterion->getKey()], 'Memperbarui catatan KUK.', $request);

        return $criterion;
    }

    public function updateNotes(Assessment $execution, ?string $notes, User $actor, Request $request): Assessment
    {
        $this->assertEditable($execution);
        $old = $execution->execution_notes;
        $execution->forceFill(['execution_notes' => $notes])->save();

        $this->histories->record($execution, 'notes_updated', $execution->status->value, $execution->status->value, 'Catatan pelaksanaan diperbarui.', $actor, ['old' => $old, 'new' => $notes]);
        $this->audit->record($actor, 'assessment_execution.notes_updated', $execution, ['execution_notes' => $old], ['execution_notes' => $notes], 'Memperbarui catatan pelaksanaan.', $request);

        return $execution;
    }

    public function submit(Assessment $execution, User $actor, Request $request): Assessment
    {
        $this->assertEditable($execution);

        $check = $this->completeness->evaluate($execution->refresh());

        if (! $check['ready']) {
            throw ValidationException::withMessages([
                'dokumentasi' => $check['reasons'],
            ]);
        }

        return DB::transaction(function () use ($execution, $check, $actor, $request): Assessment {
            $locked = Assessment::query()->whereKey($execution->getKey())->lockForUpdate()->firstOrFail();
            $old = $locked->status->value;
            $wasReturned = $locked->status === AssessmentStatus::ReturnedForCorrection;

            $locked->forceFill([
                'status' => AssessmentStatus::Submitted,
                'documentation_status' => AssessmentDocumentationStatus::Submitted,
                'submitted_at' => $locked->submitted_at ?? now(),
                'documentation_submitted_at' => now(),
                'documentation_locked_at' => now(),
            ])->save();

            $assessorId = $actor->assessor?->getKey();

            if ($assessorId) {
                $locked->executionAssessors()
                    ->where('assessor_id', $assessorId)
                    ->update(['completed_at' => now(), 'participation_status' => 'completed']);
            }

            $this->histories->record(
                $locked,
                $wasReturned ? 'resubmitted' : 'submitted',
                $old,
                $locked->status->value,
                $wasReturned ? 'Dokumentasi diperbaiki dan diserahkan kembali.' : 'Dokumentasi pelaksanaan diserahkan.',
                $actor,
                ['completeness' => $check['percentage']],
            );

            $this->audit->record($actor, 'assessment_execution.submitted', $locked, ['status' => $old], ['status' => $locked->status->value], 'Menyerahkan dokumentasi pelaksanaan.', $request);
            $this->notifications->submitted($locked);

            return $locked;
        });
    }

    public function acceptDocumentation(Assessment $execution, User $actor, Request $request): Assessment
    {
        return DB::transaction(function () use ($execution, $actor, $request): Assessment {
            $locked = Assessment::query()->whereKey($execution->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== AssessmentStatus::Submitted) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya dokumentasi yang telah diserahkan dapat diterima.',
                ]);
            }

            $old = $locked->status->value;
            $locked->forceFill([
                'status' => AssessmentStatus::Completed,
                'documentation_status' => AssessmentDocumentationStatus::Accepted,
                'closed_at' => now(),
            ])->save();

            $this->histories->record($locked, 'documentation_accepted', $old, $locked->status->value, 'Dokumentasi diterima secara administratif.', $actor);
            $this->audit->record($actor, 'assessment_execution.accepted', $locked, ['status' => $old], ['status' => $locked->status->value], 'Menerima dokumentasi pelaksanaan.', $request);
            $this->notifications->completed($locked);

            return $locked;
        });
    }

    public function returnDocumentation(Assessment $execution, string $reason, User $actor, Request $request): Assessment
    {
        return DB::transaction(function () use ($execution, $reason, $actor, $request): Assessment {
            $locked = Assessment::query()->whereKey($execution->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== AssessmentStatus::Submitted) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya dokumentasi yang telah diserahkan dapat dikembalikan.',
                ]);
            }

            $old = $locked->status->value;
            $locked->forceFill([
                'status' => AssessmentStatus::ReturnedForCorrection,
                'documentation_status' => AssessmentDocumentationStatus::Returned,
                'returned_at' => now(),
                'return_reason' => $reason,
                'correction_count' => (int) $locked->correction_count + 1,
                'documentation_locked_at' => null,
            ])->save();

            $this->histories->record($locked, 'returned_for_correction', $old, $locked->status->value, $reason, $actor, ['reason' => $reason]);
            $this->audit->record($actor, 'assessment_execution.returned', $locked, ['status' => $old], ['status' => $locked->status->value, 'reason' => $reason], 'Mengembalikan dokumentasi untuk perbaikan.', $request);
            $this->notifications->returned($locked, $reason);

            return $locked;
        });
    }

    public function isEditable(Assessment $execution): bool
    {
        return in_array($execution->status, [
            AssessmentStatus::NotStarted,
            AssessmentStatus::Preparation,
            AssessmentStatus::InProgress,
            AssessmentStatus::Documentation,
            AssessmentStatus::ReturnedForCorrection,
        ], true)
            && ! $execution->documentation_status->isLocked();
    }

    private function assertEditable(Assessment $execution): void
    {
        if (! $this->isEditable($execution)) {
            throw ValidationException::withMessages([
                'dokumentasi' => 'Dokumentasi pelaksanaan telah dikunci. Ajukan pengembalian untuk melakukan perbaikan.',
            ]);
        }
    }

    private function seedCriteria(Assessment $execution, Registration $registration): void
    {
        $units = CompetencyUnit::query()
            ->where('scheme_id', $registration->scheme_id)
            ->with(['elements.performanceCriteria'])
            ->get();

        foreach ($units as $unit) {
            foreach ($unit->elements as $element) {
                foreach ($element->performanceCriteria as $criterion) {
                    AssessmentExecutionCriterion::firstOrCreate(
                        [
                            'assessment_execution_id' => $execution->getKey(),
                            'performance_criteria_id' => $criterion->getKey(),
                        ],
                        [
                            'competency_unit_id' => $unit->getKey(),
                            'competency_element_id' => $element->getKey(),
                            'assessment_status' => AssessmentCriterionStatus::NotAssessed,
                        ],
                    );
                }
            }
        }
    }

    private function attachAvailableInstruments(Assessment $execution, Registration $registration, AssessmentSchedule $schedule): void
    {
        $instruments = $this->instruments->availableInstruments(
            (int) $registration->scheme_id,
            $registration->scheme_version_id,
            $schedule->assessment_date?->format('Y-m-d'),
        );

        foreach ($instruments as $instrument) {
            $this->instruments->attach($execution, $instrument);
        }
    }

    private function normalizeResponse(mixed $value): mixed
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);

            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }

            return $value;
        }

        return $value;
    }
}
