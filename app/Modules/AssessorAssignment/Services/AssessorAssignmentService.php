<?php

namespace App\Modules\AssessorAssignment\Services;

use App\Enums\AssessorAssignmentRole;
use App\Enums\AssessorAssignmentStatus;
use App\Enums\AssessorEligibilityResult;
use App\Enums\ScheduleStatus;
use App\Models\User;
use App\Modules\AssessorAssignment\Models\AssessorAssignmentHistory;
use App\Modules\AssessorAssignment\Models\AssignmentRequirement;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssessorAssignmentService
{
    public function __construct(
        private readonly AssignmentNumberGenerator $numbers,
        private readonly AssessorEligibilityService $eligibility,
        private readonly AssessorAssignmentNotificationService $notifications,
        private readonly AuditLogService $audit,
        private readonly NotificationService $platformNotifications,
    ) {}

    /**
     * Mengirim penawaran penugasan kepada satu asesor.
     *
     * @param  array<string, mixed>  $data
     */
    public function offer(AssessmentSchedule $schedule, array $data, User $actor, Request $request): ScheduleAssessor
    {
        return DB::transaction(function () use ($schedule, $data, $actor, $request): ScheduleAssessor {
            /** @var AssessmentSchedule $locked */
            $locked = AssessmentSchedule::query()->whereKey($schedule->getKey())->lockForUpdate()->firstOrFail();

            $this->assertScheduleAssignable($locked);

            $assignment = $this->persistOffer($locked, $data, $actor, $request);

            return $assignment->fresh(['schedule.scheme', 'schedule.tuk', 'assessor.user', 'histories.actor']);
        });
    }

    public function accept(ScheduleAssessor $assignment, User $actor, Request $request): ScheduleAssessor
    {
        return DB::transaction(function () use ($assignment, $actor, $request): ScheduleAssessor {
            /** @var ScheduleAssessor $locked */
            $locked = ScheduleAssessor::query()->whereKey($assignment->getKey())->lockForUpdate()->firstOrFail();

            $this->assertOwnedBy($locked, $actor);

            if (! $locked->isRespondable()) {
                throw ValidationException::withMessages([
                    'status' => 'Penugasan dengan status '.$locked->statusLabel().' tidak dapat diterima.',
                ]);
            }

            $old = $locked->status;
            $locked->forceFill([
                'status' => AssessorAssignmentStatus::Accepted,
                'responded_at' => now(),
                'accepted_at' => now(),
            ])->save();

            $this->recordHistory($locked, 'accepted', $old, AssessorAssignmentStatus::Accepted, 'Penugasan diterima oleh asesor.', $actor);
            $this->audit($locked, $actor, 'accepted', $old?->value, AssessorAssignmentStatus::Accepted->value, $request);
            $this->notifications->accepted($locked->fresh(['schedule', 'assessor']));

            return $locked->fresh(['schedule.scheme', 'schedule.tuk', 'assessor.user', 'histories.actor']);
        });
    }

    public function reject(ScheduleAssessor $assignment, string $reason, User $actor, Request $request): ScheduleAssessor
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'rejection_reason' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($assignment, $reason, $actor, $request): ScheduleAssessor {
            /** @var ScheduleAssessor $locked */
            $locked = ScheduleAssessor::query()->whereKey($assignment->getKey())->lockForUpdate()->firstOrFail();

            $this->assertOwnedBy($locked, $actor);

            if (! $locked->isRespondable()) {
                throw ValidationException::withMessages([
                    'status' => 'Penugasan dengan status '.$locked->statusLabel().' tidak dapat ditolak.',
                ]);
            }

            $old = $locked->status;
            $locked->forceFill([
                'status' => AssessorAssignmentStatus::Rejected,
                'responded_at' => now(),
                'rejected_at' => now(),
                'rejection_reason' => $reason,
            ])->save();

            $this->recordHistory($locked, 'rejected', $old, AssessorAssignmentStatus::Rejected, 'Penugasan ditolak: '.$reason, $actor);
            $this->audit($locked, $actor, 'rejected', $old?->value, AssessorAssignmentStatus::Rejected->value, $request);
            $this->notifications->rejected($locked->fresh(['schedule', 'assessor']));

            return $locked->fresh(['schedule.scheme', 'schedule.tuk', 'assessor.user', 'histories.actor']);
        });
    }

    public function confirm(ScheduleAssessor $assignment, User $actor, Request $request): ScheduleAssessor
    {
        return DB::transaction(function () use ($assignment, $actor, $request): ScheduleAssessor {
            /** @var ScheduleAssessor $locked */
            $locked = ScheduleAssessor::query()->whereKey($assignment->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [
                AssessorAssignmentStatus::Pending,
                AssessorAssignmentStatus::Offered,
                AssessorAssignmentStatus::Accepted,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya penugasan yang masih aktif atau sudah diterima yang dapat dikonfirmasi.',
                ]);
            }

            $old = $locked->status;
            $locked->forceFill([
                'status' => AssessorAssignmentStatus::Confirmed,
                'responded_at' => $locked->responded_at ?? now(),
                'confirmed_at' => now(),
            ])->save();

            $this->recordHistory($locked, 'confirmed', $old, AssessorAssignmentStatus::Confirmed, 'Penugasan dikonfirmasi Admin LSP.', $actor);
            $this->audit($locked, $actor, 'confirmed', $old?->value, AssessorAssignmentStatus::Confirmed->value, $request);

            return $locked->fresh(['schedule.scheme', 'schedule.tuk', 'assessor.user', 'histories.actor']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function replace(ScheduleAssessor $assignment, array $data, User $actor, Request $request): ScheduleAssessor
    {
        $reason = trim((string) ($data['reason'] ?? ''));

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan penggantian asesor wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($assignment, $data, $reason, $actor, $request): ScheduleAssessor {
            /** @var ScheduleAssessor $old */
            $old = ScheduleAssessor::query()->whereKey($assignment->getKey())->lockForUpdate()->firstOrFail();
            /** @var AssessmentSchedule $schedule */
            $schedule = AssessmentSchedule::query()->whereKey($old->assessment_schedule_id)->lockForUpdate()->firstOrFail();

            $this->assertScheduleAssignable($schedule);

            if (! in_array($old->status, [
                AssessorAssignmentStatus::Pending,
                AssessorAssignmentStatus::Offered,
                AssessorAssignmentStatus::Accepted,
                AssessorAssignmentStatus::Confirmed,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Penugasan dengan status '.$old->statusLabel().' tidak dapat diganti.',
                ]);
            }

            $assessor = Assessor::query()->with(['user', 'qualifications', 'assessorSchemes'])->find($data['assessor_id'] ?? null);

            if (! $assessor) {
                throw ValidationException::withMessages(['assessor_id' => 'Asesor pengganti tidak ditemukan.']);
            }

            $role = $this->role($data['role'] ?? $old->role?->value);

            $report = $this->eligibility->evaluate($schedule, $assessor, $role, $old);

            if ($report->status === AssessorEligibilityResult::Ineligible) {
                throw ValidationException::withMessages([
                    'assessor_id' => $report->reasons,
                ]);
            }

            if ($report->status === AssessorEligibilityResult::NeedsReview && ! ($data['acknowledge_review'] ?? false)) {
                throw ValidationException::withMessages([
                    'eligibility' => [
                        'Asesor memerlukan pemeriksaan manual. Centang persetujuan pemeriksaan untuk melanjutkan.',
                        ...$report->reasons,
                    ],
                ]);
            }

            $oldStatus = $old->status;
            $old->forceFill([
                'status' => AssessorAssignmentStatus::Replaced,
                'replaced_at' => now(),
                'replacement_reason' => $reason,
            ])->save();

            $new = $this->persistOffer($schedule, [
                ...$data,
                'assessor_id' => $assessor->getKey(),
                'role' => $role->value,
                'notes' => $data['notes'] ?? ('Menggantikan '.$old->displayNumber().': '.$reason),
            ], $actor, $request, $report);

            $old->forceFill(['replaced_by_assignment_id' => $new->getKey()])->save();

            $this->recordHistory($old, 'replaced', $oldStatus, AssessorAssignmentStatus::Replaced, 'Asesor diganti: '.$reason, $actor, [
                'replacement_assignment_id' => $new->getKey(),
                'replacement_assignment_number' => $new->assignment_number,
                'replacement_assessor_id' => $assessor->getKey(),
            ]);
            $this->audit($old, $actor, 'replaced', $oldStatus?->value, AssessorAssignmentStatus::Replaced->value, $request);
            $this->notifications->replaced($old->fresh(['schedule', 'assessor.user']), $new, $reason);

            return $new->fresh(['schedule.scheme', 'schedule.tuk', 'assessor.user', 'histories.actor']);
        });
    }

    public function cancel(ScheduleAssessor $assignment, string $reason, User $actor, Request $request): ScheduleAssessor
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'reason' => 'Alasan pembatalan penugasan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($assignment, $reason, $actor, $request): ScheduleAssessor {
            /** @var ScheduleAssessor $locked */
            $locked = ScheduleAssessor::query()->whereKey($assignment->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->isActive()) {
                throw ValidationException::withMessages([
                    'status' => 'Penugasan dengan status '.$locked->statusLabel().' tidak dapat dibatalkan.',
                ]);
            }

            $old = $locked->status;
            $locked->forceFill([
                'status' => AssessorAssignmentStatus::Cancelled,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ])->save();

            $this->recordHistory($locked, 'cancelled', $old, AssessorAssignmentStatus::Cancelled, 'Penugasan dibatalkan: '.$reason, $actor);
            $this->audit($locked, $actor, 'cancelled', $old?->value, AssessorAssignmentStatus::Cancelled->value, $request);
            $this->notifications->cancelled($locked->fresh(['schedule', 'assessor.user']), $reason);

            return $locked->fresh(['schedule.scheme', 'schedule.tuk', 'assessor.user', 'histories.actor']);
        });
    }

    public function completeForSchedule(AssessmentSchedule $schedule, User $actor, Request $request): void
    {
        $assignments = ScheduleAssessor::query()
            ->where('assessment_schedule_id', $schedule->getKey())
            ->whereIn('status', AssessorAssignmentStatus::activeValues())
            ->get();

        foreach ($assignments as $assignment) {
            $old = $assignment->status;
            $assignment->forceFill(['status' => AssessorAssignmentStatus::Completed])->save();

            $this->recordHistory($assignment, 'completed', $old, AssessorAssignmentStatus::Completed, 'Penugasan selesai bersama jadwal asesmen.', $actor);
            $this->audit($assignment, $actor, 'completed', $old?->value, AssessorAssignmentStatus::Completed->value, $request);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateRequirement(AssessmentSchedule $schedule, array $data, User $actor, Request $request): AssignmentRequirement
    {
        return DB::transaction(function () use ($schedule, $data, $actor, $request): AssignmentRequirement {
            $requirement = AssignmentRequirement::query()->updateOrCreate(
                ['assessment_schedule_id' => $schedule->getKey()],
                [
                    'minimum_assessor_count' => max(1, (int) ($data['minimum_assessor_count'] ?? 1)),
                    'required_lead_assessor' => (bool) ($data['required_lead_assessor'] ?? true),
                    'notes' => $data['notes'] ?? null,
                ],
            );

            $this->audit->record(
                $actor,
                'assessor_assignment.requirement_updated',
                $schedule,
                null,
                $requirement->only(['minimum_assessor_count', 'required_lead_assessor', 'notes']),
                'Ketentuan jumlah asesor diperbarui.',
                $request,
            );

            return $requirement;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function persistOffer(
        AssessmentSchedule $schedule,
        array $data,
        User $actor,
        Request $request,
        mixed $precomputedReport = null,
    ): ScheduleAssessor {
        $assessor = Assessor::query()->with(['user', 'qualifications', 'assessorSchemes'])->find($data['assessor_id'] ?? null);

        if (! $assessor) {
            throw ValidationException::withMessages(['assessor_id' => 'Asesor tidak ditemukan.']);
        }

        $role = $this->role($data['role'] ?? AssessorAssignmentRole::MemberAssessor->value);
        $report = $precomputedReport ?? $this->eligibility->evaluate($schedule, $assessor, $role);

        if ($report->status === AssessorEligibilityResult::Ineligible) {
            throw ValidationException::withMessages([
                'assessor_id' => $report->reasons,
            ]);
        }

        if ($report->status === AssessorEligibilityResult::NeedsReview && ! ($data['acknowledge_review'] ?? false)) {
            throw ValidationException::withMessages([
                'eligibility' => [
                    'Asesor memerlukan pemeriksaan manual. Centang persetujuan pemeriksaan untuk melanjutkan.',
                    ...$report->reasons,
                ],
            ]);
        }

        try {
            $assignment = ScheduleAssessor::create([
                'assignment_number' => $this->numbers->generate(),
                'assessment_schedule_id' => $schedule->getKey(),
                'assessor_id' => $assessor->getKey(),
                'role' => $role,
                'status' => AssessorAssignmentStatus::Offered,
                'assigned_at' => now(),
                'assigned_by' => $actor->getKey(),
                'assignment_notes' => $data['notes'] ?? null,
            ]);
        } catch (QueryException $exception) {
            throw ValidationException::withMessages([
                'assessor_id' => $this->duplicateMessage($exception),
            ]);
        }

        $this->recordHistory($assignment, 'offered', null, AssessorAssignmentStatus::Offered, 'Penawaran penugasan dikirim.', $actor, [
            'eligibility' => $report->toArray(),
        ]);
        $this->audit($assignment, $actor, 'offered', null, AssessorAssignmentStatus::Offered->value, $request);
        $this->notifications->offered($assignment->fresh(['schedule', 'assessor.user']));
        $this->platformNotifications->assignmentCreated($assignment->fresh(['schedule', 'assessor.user']));

        return $assignment;
    }

    private function role(AssessorAssignmentRole|string|null $role): AssessorAssignmentRole
    {
        if ($role instanceof AssessorAssignmentRole) {
            return $role;
        }

        $role = AssessorAssignmentRole::tryFrom((string) $role);

        if (! $role || $role === AssessorAssignmentRole::LegacyMember) {
            throw ValidationException::withMessages([
                'role' => 'Peran asesor tidak valid.',
            ]);
        }

        return $role;
    }

    private function assertScheduleAssignable(AssessmentSchedule $schedule): void
    {
        if (! in_array($schedule->status, [
            ScheduleStatus::Draft,
            ScheduleStatus::Open,
            ScheduleStatus::Full,
            ScheduleStatus::Confirmed,
            ScheduleStatus::Scheduled,
        ], true)) {
            throw ValidationException::withMessages([
                'schedule' => 'Jadwal dengan status '.$schedule->status->label().' tidak dapat menerima penugasan baru.',
            ]);
        }
    }

    private function assertOwnedBy(ScheduleAssessor $assignment, User $actor): void
    {
        if ((int) $assignment->assessor?->user_id !== (int) $actor->getKey()) {
            throw ValidationException::withMessages([
                'assignment' => 'Anda hanya dapat merespons penugasan milik sendiri.',
            ]);
        }
    }

    private function duplicateMessage(QueryException $exception): string
    {
        $message = $exception->getMessage();

        if (str_contains($message, 'one_active_lead')) {
            return 'Jadwal ini sudah memiliki asesor utama aktif.';
        }

        return 'Asesor sudah memiliki penugasan aktif pada jadwal ini.';
    }

    private function recordHistory(
        ScheduleAssessor $assignment,
        string $action,
        ?AssessorAssignmentStatus $old,
        ?AssessorAssignmentStatus $new,
        ?string $notes,
        User $actor,
        ?array $metadata = null,
    ): AssessorAssignmentHistory {
        return AssessorAssignmentHistory::create([
            'assignment_id' => $assignment->getKey(),
            'old_status' => $old?->value,
            'new_status' => $new?->value,
            'action' => $action,
            'notes' => $notes,
            'actor_id' => $actor->getKey(),
            'acted_at' => now(),
            'metadata' => $metadata,
        ]);
    }

    private function audit(
        ScheduleAssessor $assignment,
        User $actor,
        string $action,
        ?string $oldStatus,
        ?string $newStatus,
        Request $request,
    ): void {
        $this->audit->record(
            $actor,
            'assessor_assignment.'.$action,
            $assignment,
            $oldStatus ? ['status' => $oldStatus] : null,
            ['status' => $newStatus],
            'Aktivitas penugasan asesor: '.$action.'.',
            $request,
        );
    }
}
