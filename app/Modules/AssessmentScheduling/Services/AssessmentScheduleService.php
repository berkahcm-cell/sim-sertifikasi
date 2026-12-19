<?php

namespace App\Modules\AssessmentScheduling\Services;

use App\Enums\ScheduleApplicantStatus;
use App\Enums\ScheduleStatus;
use App\Models\User;
use App\Modules\AssessorAssignment\Services\AssessorAssignmentService;
use App\Modules\AssessorAssignment\Services\AssignmentReadinessService;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\AssessmentScheduleHistory;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\SchemeManagement\Models\SchemeVersion;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssessmentScheduleService
{
    public function __construct(
        private readonly ScheduleNumberGenerator $numbers,
        private readonly ScheduleConflictDetectionService $conflicts,
        private readonly ScheduleNotificationService $notifications,
        private readonly AuditLogService $audit,
        private readonly AssignmentReadinessService $assignmentReadiness,
        private readonly AssessorAssignmentService $assessorAssignments,
        private readonly NotificationService $platformNotifications,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, Request $request): AssessmentSchedule
    {
        return DB::transaction(function () use ($data, $actor, $request): AssessmentSchedule {
            $data = $this->prepareData($data);
            $this->assertValidWindow($data);

            $this->lockTukWindow($data);

            $this->assertValidWindow($data);

            $schedule = AssessmentSchedule::create([
                ...$this->snapshotAttributes($data),
                'schedule_number' => $this->numbers->generate(),
                'status' => ScheduleStatus::Draft,
                'participant_count' => 0,
                'created_by' => $actor->getKey(),
                'updated_by' => $actor->getKey(),
            ]);

            $this->recordHistory($schedule, 'created', null, $this->historyValues($schedule), 'Jadwal asesmen dibuat.', $actor);
            $this->audit($schedule, $actor, 'created', null, $this->historyValues($schedule), $request);

            $fresh = $schedule->fresh(['scheme', 'tuk', 'mitra']);
            $this->platformNotifications->scheduleCreated($fresh, $actor);

            return $fresh;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(AssessmentSchedule $schedule, array $data, User $actor, Request $request): AssessmentSchedule
    {
        return DB::transaction(function () use ($schedule, $data, $actor, $request): AssessmentSchedule {
            /** @var AssessmentSchedule $locked */
            $locked = AssessmentSchedule::query()->whereKey($schedule->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->canBeModified()) {
                throw ValidationException::withMessages([
                    'schedule' => 'Jadwal dengan status '.$locked->status->label().' tidak dapat diubah.',
                ]);
            }

            $before = $this->historyValues($locked);
            $data = $this->prepareData($data, $locked);
            $this->assertValidWindow($data, $locked);

            if ((int) $data['participant_capacity'] < (int) $locked->participant_count) {
                throw ValidationException::withMessages([
                    'participant_capacity' => 'Kapasitas tidak boleh lebih kecil daripada jumlah peserta aktif ('.$locked->participant_count.').',
                ]);
            }

            $locked->fill([
                ...$this->snapshotAttributes($data),
                'updated_by' => $actor->getKey(),
            ])->save();

            $locked->refresh();
            $this->syncParticipantCount($locked);
            $locked->refresh();
            $after = $this->historyValues($locked);

            $this->recordHistory($locked, 'updated', $before, $after, 'Jadwal asesmen diperbarui.', $actor);
            $this->audit($locked, $actor, 'updated', $before, $after, $request);

            if ($locked->published_at) {
                $this->notifications->scheduleChanged($locked, (string) ($data['reason'] ?? 'Perubahan informasi jadwal'));
                $this->platformNotifications->scheduleChanged($locked, (string) ($data['reason'] ?? 'Perubahan informasi jadwal'));
            }

            return $locked->fresh(['scheme', 'tuk', 'mitra']);
        });
    }

    public function publish(AssessmentSchedule $schedule, User $actor, Request $request): AssessmentSchedule
    {
        return DB::transaction(function () use ($schedule, $actor, $request): AssessmentSchedule {
            /** @var AssessmentSchedule $locked */
            $locked = AssessmentSchedule::query()->whereKey($schedule->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [ScheduleStatus::Draft, ScheduleStatus::Unscheduled], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya jadwal draf yang dapat dibuka untuk pendaftaran peserta.',
                ]);
            }

            $this->assertValidWindow($this->dataFromSchedule($locked), $locked);

            $before = $this->historyValues($locked);
            $locked->forceFill([
                'status' => $locked->isFull() ? ScheduleStatus::Full : ScheduleStatus::Open,
                'published_at' => now(),
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->recordHistory($locked, 'published', $before, $this->historyValues($locked), 'Jadwal dibuka untuk peserta.', $actor);
            $this->audit($locked, $actor, 'published', $before, $this->historyValues($locked), $request);

            return $locked;
        });
    }

    public function confirm(AssessmentSchedule $schedule, User $actor, Request $request): AssessmentSchedule
    {
        return DB::transaction(function () use ($schedule, $actor, $request): AssessmentSchedule {
            /** @var AssessmentSchedule $locked */
            $locked = AssessmentSchedule::query()->whereKey($schedule->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [ScheduleStatus::Open, ScheduleStatus::Full, ScheduleStatus::Scheduled], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Jadwal hanya dapat dikonfirmasi dari status Dibuka, Penuh, atau Terjadwal.',
                ]);
            }

            $before = $this->historyValues($locked);
            $locked->forceFill([
                'status' => ScheduleStatus::Confirmed,
                'confirmed_at' => now(),
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->recordHistory($locked, 'confirmed', $before, $this->historyValues($locked), 'Jadwal dikonfirmasi.', $actor);
            $this->audit($locked, $actor, 'confirmed', $before, $this->historyValues($locked), $request);
            $this->notifications->scheduleConfirmed($locked);

            return $locked;
        });
    }

    public function start(AssessmentSchedule $schedule, User $actor, Request $request): AssessmentSchedule
    {
        return DB::transaction(function () use ($schedule, $actor, $request): AssessmentSchedule {
            /** @var AssessmentSchedule $locked */
            $locked = AssessmentSchedule::query()->whereKey($schedule->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->status->canTransitionTo(ScheduleStatus::InProgress)) {
                throw ValidationException::withMessages([
                    'status' => 'Status jadwal tidak dapat diubah menjadi Berlangsung.',
                ]);
            }

            // Penugasan asesor harus memenuhi jumlah minimum dan asesor utama
            // sebelum pelaksanaan asesmen dimulai.
            $this->assignmentReadiness->assertReady($locked);

            $before = $this->historyValues($locked);
            $locked->forceFill([
                'status' => ScheduleStatus::InProgress,
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->recordHistory($locked, 'started', $before, $this->historyValues($locked), 'Asesmen dimulai.', $actor);
            $this->audit($locked, $actor, 'started', $before, $this->historyValues($locked), $request);

            return $locked;
        });
    }

    public function complete(AssessmentSchedule $schedule, User $actor, Request $request): AssessmentSchedule
    {
        return DB::transaction(function () use ($schedule, $actor, $request): AssessmentSchedule {
            /** @var AssessmentSchedule $locked */
            $locked = AssessmentSchedule::query()->whereKey($schedule->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [ScheduleStatus::Confirmed, ScheduleStatus::InProgress, ScheduleStatus::Scheduled], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya jadwal terkonfirmasi atau berlangsung yang dapat ditandai selesai.',
                ]);
            }

            $before = $this->historyValues($locked);
            $locked->forceFill([
                'status' => ScheduleStatus::Completed,
                'updated_by' => $actor->getKey(),
            ])->save();

            $locked->scheduleApplicants()
                ->whereIn('status', ScheduleApplicantStatus::occupyingValues())
                ->update(['status' => ScheduleApplicantStatus::Completed->value, 'updated_at' => now()]);

            $this->assessorAssignments->completeForSchedule($locked, $actor, $request);

            $this->recordHistory($locked, 'completed', $before, $this->historyValues($locked), 'Jadwal asesmen ditandai selesai.', $actor);
            $this->audit($locked, $actor, 'completed', $before, $this->historyValues($locked), $request);

            return $locked;
        });
    }

    public function cancel(AssessmentSchedule $schedule, string $reason, User $actor, Request $request): AssessmentSchedule
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan pembatalan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($schedule, $reason, $actor, $request): AssessmentSchedule {
            /** @var AssessmentSchedule $locked */
            $locked = AssessmentSchedule::query()->whereKey($schedule->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->canBeCancelled()) {
                throw ValidationException::withMessages([
                    'status' => 'Jadwal dengan status '.$locked->status->label().' tidak dapat dibatalkan.',
                ]);
            }

            $before = $this->historyValues($locked);
            $locked->forceFill([
                'status' => ScheduleStatus::Cancelled,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
                'updated_by' => $actor->getKey(),
            ])->save();

            $locked->scheduleApplicants()
                ->whereIn('status', ScheduleApplicantStatus::occupyingValues())
                ->update([
                    'status' => ScheduleApplicantStatus::Cancelled->value,
                    'cancelled_at' => now(),
                    'cancellation_reason' => $reason,
                    'updated_at' => now(),
                ]);

            $this->recordHistory($locked, 'cancelled', $before, [
                ...$this->historyValues($locked),
                'reason' => $reason,
            ], 'Jadwal dibatalkan: '.$reason, $actor);
            $this->audit($locked, $actor, 'cancelled', $before, $this->historyValues($locked), $request);
            $this->notifications->scheduleCancelled($locked, $reason);

            return $locked;
        });
    }

    /**
     * Menjadwalkan ulang dengan membuat record jadwal baru. Jadwal lama tetap
     * tersimpan dengan status rescheduled dan peserta lama berstatus transferred.
     *
     * @param  array<string, mixed>  $data
     */
    public function reschedule(AssessmentSchedule $schedule, array $data, User $actor, Request $request): AssessmentSchedule
    {
        $reason = trim((string) ($data['reason'] ?? ''));

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan penjadwalan ulang wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($schedule, $data, $reason, $actor, $request): AssessmentSchedule {
            /** @var AssessmentSchedule $locked */
            $locked = AssessmentSchedule::query()->whereKey($schedule->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->canBeRescheduled()) {
                throw ValidationException::withMessages([
                    'status' => 'Jadwal dengan status '.$locked->status->label().' tidak dapat dijadwalkan ulang.',
                ]);
            }

            $active = $locked->scheduleApplicants()
                ->whereIn('status', ScheduleApplicantStatus::occupyingValues())
                ->lockForUpdate()
                ->get();

            $payload = $this->prepareData(array_merge($this->dataFromSchedule($locked), $data), $locked);
            $payload['participant_capacity'] = max((int) $payload['participant_capacity'], $active->count());
            $this->assertValidWindow($payload, $locked);

            $before = $this->historyValues($locked);

            $newStatus = match (true) {
                $locked->status === ScheduleStatus::Draft => ScheduleStatus::Draft,
                (int) $payload['participant_capacity'] <= $active->count() => ScheduleStatus::Full,
                default => ScheduleStatus::Open,
            };

            $new = AssessmentSchedule::create([
                ...$this->snapshotAttributes($payload),
                'schedule_number' => $this->numbers->generate(),
                'status' => $newStatus,
                'participant_count' => $active->count(),
                'rescheduled_from_id' => $locked->getKey(),
                'reschedule_reason' => $reason,
                'created_by' => $actor->getKey(),
                'updated_by' => $actor->getKey(),
                'published_at' => $locked->status === ScheduleStatus::Draft ? null : now(),
            ]);

            foreach ($active as $participant) {
                $participant->forceFill([
                    'status' => ScheduleApplicantStatus::Transferred,
                    'transferred_at' => now(),
                    'transferred_to_schedule_id' => $new->getKey(),
                    'notes' => trim(((string) $participant->notes).' Dipindahkan ke '.$new->schedule_number.'.'),
                ])->save();

                ScheduleApplicant::create([
                    'assessment_schedule_id' => $new->getKey(),
                    'registration_id' => $participant->registration_id,
                    'applicant_id' => $participant->applicant_id,
                    'status' => ScheduleApplicantStatus::Registered,
                    'registered_at' => now(),
                    'notes' => 'Dipindahkan dari '.$locked->schedule_number.'.',
                ]);
            }

            $locked->forceFill([
                'status' => ScheduleStatus::Rescheduled,
                'participant_count' => 0,
                'reschedule_reason' => $reason,
                'updated_by' => $actor->getKey(),
            ])->save();

            $after = $this->historyValues($new);
            $this->recordHistory($new, 'rescheduled', $before, [
                ...$after,
                'reason' => $reason,
                'previous_schedule_number' => $locked->schedule_number,
            ], 'Jadwal dijadwalkan ulang: '.$reason, $actor);
            $this->recordHistory($locked, 'rescheduled', $before, [
                ...$this->historyValues($locked),
                'reason' => $reason,
                'new_schedule_number' => $new->schedule_number,
            ], 'Jadwal digantikan oleh '.$new->schedule_number.'.', $actor);
            $this->audit($new, $actor, 'rescheduled', $before, $after, $request);
            $this->notifications->scheduleRescheduled($locked, $new, $reason);

            return $new;
        });
    }

    public function deleteDraft(AssessmentSchedule $schedule, User $actor, Request $request): void
    {
        DB::transaction(function () use ($schedule, $actor, $request): void {
            /** @var AssessmentSchedule $locked */
            $locked = AssessmentSchedule::query()->whereKey($schedule->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [ScheduleStatus::Draft, ScheduleStatus::Unscheduled], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya jadwal draf tanpa peserta yang dapat dihapus.',
                ]);
            }

            if ($locked->scheduleApplicants()->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'Jadwal yang memiliki riwayat peserta tidak dapat dihapus. Batalkan jadwal sebagai gantinya.',
                ]);
            }

            $this->audit($locked, $actor, 'draft_deleted', $this->historyValues($locked), null, $request);
            $locked->delete();
        });
    }

    public function addParticipant(
        AssessmentSchedule $schedule,
        Registration $registration,
        User $actor,
        Request $request,
        ?string $notes = null,
    ): ScheduleApplicant {
        return DB::transaction(function () use ($schedule, $registration, $actor, $request, $notes): ScheduleApplicant {
            /** @var AssessmentSchedule $locked */
            $locked = AssessmentSchedule::query()->whereKey($schedule->getKey())->lockForUpdate()->firstOrFail();

            $errors = $this->conflicts->validateParticipant($registration, $locked);

            if ($errors !== []) {
                throw ValidationException::withMessages(['participants' => $errors]);
            }

            $active = $locked->scheduleApplicants()
                ->whereIn('status', ScheduleApplicantStatus::occupyingValues())
                ->count();

            if ($active >= $locked->participant_capacity) {
                throw ValidationException::withMessages([
                    'participants' => 'Kapasitas jadwal sudah penuh ('.$locked->participant_capacity.' peserta).',
                ]);
            }

            try {
                $participant = ScheduleApplicant::create([
                    'assessment_schedule_id' => $locked->getKey(),
                    'registration_id' => $registration->getKey(),
                    'applicant_id' => $registration->applicant_id,
                    'status' => ScheduleApplicantStatus::Registered,
                    'registered_at' => now(),
                    'notes' => $notes,
                ]);
            } catch (QueryException) {
                throw ValidationException::withMessages([
                    'participants' => 'Peserta sudah memiliki jadwal asesmen aktif atau sudah terdaftar pada jadwal ini.',
                ]);
            }

            $this->syncParticipantCount($locked);
            $this->recordHistory($locked, 'participant_added', null, [
                'registration_id' => $registration->getKey(),
                'registration_number' => $registration->registration_number,
                'participant_id' => $participant->getKey(),
            ], 'Peserta '.$registration->displayNumber().' ditambahkan.', $actor);
            $this->audit($locked, $actor, 'participant_added', null, [
                'registration_id' => $registration->getKey(),
                'participant_id' => $participant->getKey(),
            ], $request);
            $this->notifications->participantAdded($participant);

            return $participant->fresh(['registration.applicant', 'schedule']);
        });
    }

    /**
     * @param  list<int>  $registrationIds
     * @return list<array{registration_id: int, registration_number: string|null, success: bool, message: string}>
     */
    public function bulkAddParticipants(
        AssessmentSchedule $schedule,
        array $registrationIds,
        User $actor,
        Request $request,
    ): array {
        $results = [];

        foreach (array_unique($registrationIds) as $registrationId) {
            $registration = Registration::query()->find($registrationId);

            if (! $registration) {
                $results[] = [
                    'registration_id' => (int) $registrationId,
                    'registration_number' => null,
                    'success' => false,
                    'message' => 'Pendaftaran tidak ditemukan.',
                ];

                continue;
            }

            try {
                $this->addParticipant($schedule, $registration, $actor, $request);

                $results[] = [
                    'registration_id' => (int) $registrationId,
                    'registration_number' => $registration->registration_number,
                    'success' => true,
                    'message' => 'Peserta berhasil ditambahkan.',
                ];
            } catch (ValidationException $exception) {
                $results[] = [
                    'registration_id' => (int) $registrationId,
                    'registration_number' => $registration->registration_number,
                    'success' => false,
                    'message' => collect($exception->errors())->flatten()->first() ?? 'Peserta gagal ditambahkan.',
                ];
            }
        }

        return $results;
    }

    public function confirmParticipant(ScheduleApplicant $participant, User $actor, Request $request): ScheduleApplicant
    {
        return DB::transaction(function () use ($participant, $actor, $request): ScheduleApplicant {
            /** @var ScheduleApplicant $locked */
            $locked = ScheduleApplicant::query()->whereKey($participant->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [ScheduleApplicantStatus::Registered, ScheduleApplicantStatus::Scheduled], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya peserta berstatus terdaftar yang dapat dikonfirmasi.',
                ]);
            }

            $locked->forceFill([
                'status' => ScheduleApplicantStatus::Confirmed,
                'confirmed_at' => now(),
            ])->save();

            $this->recordHistory($locked->schedule, 'participant_confirmed', null, [
                'participant_id' => $locked->getKey(),
                'registration_id' => $locked->registration_id,
            ], 'Keikutsertaan peserta dikonfirmasi.', $actor);
            $this->audit($locked->schedule, $actor, 'participant_confirmed', null, [
                'participant_id' => $locked->getKey(),
                'registration_id' => $locked->registration_id,
            ], $request);
            $this->notifications->participantConfirmed($locked);

            return $locked;
        });
    }

    public function cancelParticipant(
        ScheduleApplicant $participant,
        string $reason,
        User $actor,
        Request $request,
    ): ScheduleApplicant {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan pembatalan peserta wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($participant, $reason, $actor, $request): ScheduleApplicant {
            /** @var ScheduleApplicant $locked */
            $locked = ScheduleApplicant::query()->whereKey($participant->getKey())->lockForUpdate()->firstOrFail();
            /** @var AssessmentSchedule $schedule */
            $schedule = AssessmentSchedule::query()->whereKey($locked->assessment_schedule_id)->lockForUpdate()->firstOrFail();

            if (! $locked->status->occupiesCapacity()) {
                throw ValidationException::withMessages([
                    'status' => 'Peserta ini sudah tidak aktif pada jadwal.',
                ]);
            }

            $locked->forceFill([
                'status' => ScheduleApplicantStatus::Cancelled,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ])->save();

            $this->syncParticipantCount($schedule);
            $this->recordHistory($schedule, 'participant_cancelled', null, [
                'participant_id' => $locked->getKey(),
                'registration_id' => $locked->registration_id,
                'reason' => $reason,
            ], 'Peserta dibatalkan: '.$reason, $actor);
            $this->audit($schedule, $actor, 'participant_cancelled', null, [
                'participant_id' => $locked->getKey(),
                'reason' => $reason,
            ], $request);
            $this->notifications->participantCancelled($locked);

            return $locked;
        });
    }

    public function transferParticipant(
        ScheduleApplicant $participant,
        AssessmentSchedule $target,
        string $reason,
        User $actor,
        Request $request,
    ): ScheduleApplicant {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan pemindahan peserta wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($participant, $target, $reason, $actor, $request): ScheduleApplicant {
            /** @var ScheduleApplicant $source */
            $source = ScheduleApplicant::query()->whereKey($participant->getKey())->lockForUpdate()->firstOrFail();
            $sourceSchedule = AssessmentSchedule::query()->whereKey($source->assessment_schedule_id)->lockForUpdate()->firstOrFail();
            $targetSchedule = AssessmentSchedule::query()->whereKey($target->getKey())->lockForUpdate()->firstOrFail();

            if ((int) $sourceSchedule->getKey() === (int) $targetSchedule->getKey()) {
                throw ValidationException::withMessages(['target' => 'Jadwal tujuan harus berbeda dari jadwal asal.']);
            }

            if (! $source->status->occupiesCapacity()) {
                throw ValidationException::withMessages(['status' => 'Peserta ini sudah tidak aktif pada jadwal asal.']);
            }

            $errors = $this->conflicts->validateParticipant($source->registration, $targetSchedule, $source);

            if ($errors !== []) {
                throw ValidationException::withMessages(['target' => $errors]);
            }

            $targetActive = $targetSchedule->scheduleApplicants()
                ->whereIn('status', ScheduleApplicantStatus::occupyingValues())
                ->count();

            if ($targetActive >= $targetSchedule->participant_capacity) {
                throw ValidationException::withMessages(['target' => 'Kapasitas jadwal tujuan sudah penuh.']);
            }

            $source->forceFill([
                'status' => ScheduleApplicantStatus::Transferred,
                'transferred_at' => now(),
                'transferred_to_schedule_id' => $targetSchedule->getKey(),
                'notes' => trim(((string) $source->notes).' Dipindahkan: '.$reason),
            ])->save();

            $new = ScheduleApplicant::create([
                'assessment_schedule_id' => $targetSchedule->getKey(),
                'registration_id' => $source->registration_id,
                'applicant_id' => $source->applicant_id,
                'status' => ScheduleApplicantStatus::Registered,
                'registered_at' => now(),
                'notes' => 'Dipindahkan dari '.$sourceSchedule->schedule_number.': '.$reason,
            ]);

            $this->syncParticipantCount($sourceSchedule);
            $this->syncParticipantCount($targetSchedule);

            $this->recordHistory($sourceSchedule, 'participant_transferred', null, [
                'participant_id' => $source->getKey(),
                'target_schedule_id' => $targetSchedule->getKey(),
                'reason' => $reason,
            ], 'Peserta dipindahkan ke '.$targetSchedule->schedule_number.'.', $actor);
            $this->recordHistory($targetSchedule, 'participant_transferred', null, [
                'participant_id' => $new->getKey(),
                'source_schedule_id' => $sourceSchedule->getKey(),
                'reason' => $reason,
            ], 'Peserta diterima dari '.$sourceSchedule->schedule_number.'.', $actor);
            $this->audit($targetSchedule, $actor, 'participant_transferred', null, [
                'source_schedule_id' => $sourceSchedule->getKey(),
                'target_schedule_id' => $targetSchedule->getKey(),
                'registration_id' => $source->registration_id,
                'reason' => $reason,
            ], $request);
            $this->notifications->participantAdded($new);

            return $new;
        });
    }

    public function syncParticipantCount(AssessmentSchedule $schedule): void
    {
        $count = $schedule->scheduleApplicants()
            ->whereIn('status', ScheduleApplicantStatus::occupyingValues())
            ->count();

        $attributes = ['participant_count' => $count];

        if (in_array($schedule->status, [ScheduleStatus::Open, ScheduleStatus::Full, ScheduleStatus::Scheduled], true)) {
            $attributes['status'] = $count >= $schedule->participant_capacity
                ? ScheduleStatus::Full
                : ScheduleStatus::Open;
        }

        $schedule->forceFill($attributes)->save();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function prepareData(array $data, ?AssessmentSchedule $existing = null): array
    {
        $tuk = Tuk::query()->find($data['tuk_id'] ?? $existing?->tuk_id);
        $scheme = Scheme::query()->with('currentVersion')->find($data['scheme_id'] ?? $existing?->scheme_id);

        $versionId = $data['scheme_version_id'] ?? $existing?->scheme_version_id ?? $scheme?->currentVersion?->getKey();
        $version = $versionId ? SchemeVersion::query()->find($versionId) : null;

        if ($version && $scheme && (int) $version->scheme_id !== (int) $scheme->getKey()) {
            throw ValidationException::withMessages([
                'scheme_version_id' => 'Versi skema tidak sesuai dengan skema yang dipilih.',
            ]);
        }

        $locationName = $data['location_name'] ?? $existing?->location_name;

        return [
            'scheme_id' => $data['scheme_id'] ?? $existing?->scheme_id,
            'scheme_version_id' => $version?->getKey(),
            'mitra_id' => $data['mitra_id'] ?? $tuk?->mitra_id ?? $existing?->mitra_id,
            'tuk_id' => $data['tuk_id'] ?? $existing?->tuk_id,
            'title' => $data['title'] ?? $existing?->title,
            'assessment_date' => $this->dateString($data['assessment_date'] ?? $existing?->assessment_date),
            'start_time' => $this->timeString($data['start_time'] ?? $existing?->start_time),
            'end_time' => $this->timeString($data['end_time'] ?? $existing?->end_time),
            'registration_deadline' => $this->dateString($data['registration_deadline'] ?? $existing?->registration_deadline),
            'location_name' => $locationName,
            'room_name' => $data['room_name'] ?? $existing?->room_name,
            'address_snapshot' => $data['address_snapshot'] ?? $tuk?->address ?? $existing?->address_snapshot,
            'participant_capacity' => (int) ($data['participant_capacity'] ?? $existing?->participant_capacity ?? 1),
            'notes' => $data['notes'] ?? $existing?->notes,
            'mode' => $data['mode'] ?? $existing?->mode ?? 'offline',
            'location' => $locationName,
            'reason' => $data['reason'] ?? null,
            'scheme_name_snapshot' => $scheme?->name,
            'scheme_version_snapshot' => $version?->version ?? $scheme?->version,
            'tuk_name_snapshot' => $tuk?->name,
            'tuk_address_snapshot' => $tuk?->address,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function snapshotAttributes(array $data): array
    {
        return [
            'scheme_id' => $data['scheme_id'],
            'scheme_version_id' => $data['scheme_version_id'],
            'mitra_id' => $data['mitra_id'],
            'tuk_id' => $data['tuk_id'],
            'title' => $data['title'] ?: null,
            'assessment_date' => $data['assessment_date'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'registration_deadline' => $data['registration_deadline'],
            'location_name' => $data['location_name'],
            'room_name' => $data['room_name'],
            'address_snapshot' => $data['address_snapshot'],
            'participant_capacity' => $data['participant_capacity'],
            'scheme_name_snapshot' => $data['scheme_name_snapshot'],
            'scheme_version_snapshot' => $data['scheme_version_snapshot'],
            'tuk_name_snapshot' => $data['tuk_name_snapshot'],
            'tuk_address_snapshot' => $data['tuk_address_snapshot'],
            'notes' => $data['notes'],
            'mode' => $data['mode'],
            'location' => $data['location'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertValidWindow(array $data, ?AssessmentSchedule $ignore = null): void
    {
        $errors = $this->conflicts->validateScheduleWindow($data, $ignore);

        if ($errors !== []) {
            throw ValidationException::withMessages(['schedule' => $errors]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function lockTukWindow(array $data): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $key = 'schedule-tuk-'.($data['tuk_id'] ?? '0').'-'.($data['assessment_date'] ?? '');
        DB::select('select pg_advisory_xact_lock(?)', [abs(crc32($key))]);
    }

    /**
     * @return array<string, mixed>
     */
    private function dataFromSchedule(AssessmentSchedule $schedule): array
    {
        return [
            'scheme_id' => $schedule->scheme_id,
            'scheme_version_id' => $schedule->scheme_version_id,
            'mitra_id' => $schedule->mitra_id,
            'tuk_id' => $schedule->tuk_id,
            'title' => $schedule->title,
            'assessment_date' => $schedule->assessment_date?->toDateString(),
            'start_time' => $schedule->start_time,
            'end_time' => $schedule->end_time,
            'registration_deadline' => $schedule->registration_deadline?->toDateString(),
            'location_name' => $schedule->location_name,
            'room_name' => $schedule->room_name,
            'address_snapshot' => $schedule->address_snapshot,
            'participant_capacity' => $schedule->participant_capacity,
            'notes' => $schedule->notes,
            'mode' => $schedule->mode,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function historyValues(AssessmentSchedule $schedule): array
    {
        return [
            'schedule_number' => $schedule->schedule_number,
            'status' => $schedule->status?->value,
            'scheme_id' => $schedule->scheme_id,
            'tuk_id' => $schedule->tuk_id,
            'assessment_date' => $schedule->assessment_date?->toDateString(),
            'start_time' => $schedule->start_time,
            'end_time' => $schedule->end_time,
            'location_name' => $schedule->location_name,
            'room_name' => $schedule->room_name,
            'participant_capacity' => $schedule->participant_capacity,
            'participant_count' => $schedule->participant_count,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    private function recordHistory(
        AssessmentSchedule $schedule,
        string $action,
        ?array $old,
        ?array $new,
        ?string $notes,
        User $actor,
    ): AssessmentScheduleHistory {
        return AssessmentScheduleHistory::create([
            'assessment_schedule_id' => $schedule->getKey(),
            'action' => $action,
            'old_values' => $old,
            'new_values' => $new,
            'notes' => $notes,
            'actor_id' => $actor->getKey(),
            'acted_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    private function audit(
        AssessmentSchedule $schedule,
        User $actor,
        string $action,
        ?array $old,
        ?array $new,
        Request $request,
    ): void {
        $this->audit->record(
            $actor,
            'assessment_schedule.'.$action,
            $schedule,
            $old,
            $new,
            'Aktivitas jadwal asesmen: '.$action.'.',
            $request,
        );
    }

    private function dateString(mixed $value): ?string
    {
        if (! $value) {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return (string) $value;
    }

    private function timeString(mixed $value): ?string
    {
        if (! $value) {
            return null;
        }

        $value = (string) $value;

        return strlen($value) === 5 ? $value.':00' : $value;
    }
}
