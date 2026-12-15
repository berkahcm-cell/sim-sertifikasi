<?php

namespace App\Modules\AssessorAssignment\Services;

use App\Modules\AssessorAssignment\Models\AssignmentRequirement;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use Illuminate\Validation\ValidationException;

/**
 * Menentukan apakah kebutuhan asesor pada suatu jadwal sudah terpenuhi.
 */
class AssignmentReadinessService
{
    /**
     * @return array{
     *     requirement: AssignmentRequirement,
     *     minimum_assessor_count: int,
     *     required_lead_assessor: bool,
     *     active_count: int,
     *     ready_count: int,
     *     lead_present: bool,
     *     ready_lead_present: bool,
     *     meets_minimum: bool,
     *     missing_lead: bool,
     *     is_ready: bool,
     *     reasons: list<string>
     * }
     */
    public function snapshot(AssessmentSchedule $schedule): array
    {
        $requirement = $this->requirement($schedule);

        $assignments = ScheduleAssessor::query()
            ->where('assessment_schedule_id', $schedule->getKey())
            ->get();

        $active = $assignments->filter(fn (ScheduleAssessor $assignment): bool => $assignment->isActive());
        $ready = $assignments->filter(fn (ScheduleAssessor $assignment): bool => $assignment->isReady());

        $activeCount = $active->count();
        $readyCount = $ready->count();

        $leadPresent = $active->contains(fn (ScheduleAssessor $assignment): bool => $assignment->isLead());
        $readyLeadPresent = $ready->contains(fn (ScheduleAssessor $assignment): bool => $assignment->isLead());

        $minimum = max(1, (int) $requirement->minimum_assessor_count);
        $requiresLead = (bool) $requirement->required_lead_assessor;

        $meetsMinimum = $readyCount >= $minimum;
        $missingLead = $requiresLead && ! $readyLeadPresent;

        $reasons = [];

        if (! $meetsMinimum) {
            $reasons[] = sprintf(
                'Jadwal membutuhkan minimal %d asesor terkonfirmasi, baru tersedia %d.',
                $minimum,
                $readyCount,
            );
        }

        if ($missingLead) {
            $reasons[] = 'Jadwal belum memiliki asesor utama yang menerima atau dikonfirmasi.';
        }

        return [
            'requirement' => $requirement,
            'minimum_assessor_count' => $minimum,
            'required_lead_assessor' => $requiresLead,
            'active_count' => $activeCount,
            'ready_count' => $readyCount,
            'lead_present' => $leadPresent,
            'ready_lead_present' => $readyLeadPresent,
            'meets_minimum' => $meetsMinimum,
            'missing_lead' => $missingLead,
            'is_ready' => $meetsMinimum && ! $missingLead,
            'reasons' => $reasons,
        ];
    }

    public function requirement(AssessmentSchedule $schedule): AssignmentRequirement
    {
        $requirement = AssignmentRequirement::query()
            ->where('assessment_schedule_id', $schedule->getKey())
            ->first();

        if ($requirement) {
            return $requirement;
        }

        $defaults = AssignmentRequirement::defaults();

        return new AssignmentRequirement([
            'assessment_schedule_id' => $schedule->getKey(),
            ...$defaults,
        ]);
    }

    public function isReady(AssessmentSchedule $schedule): bool
    {
        return $this->snapshot($schedule)['is_ready'];
    }

    public function assertReady(AssessmentSchedule $schedule): void
    {
        $snapshot = $this->snapshot($schedule);

        if ($snapshot['is_ready']) {
            return;
        }

        throw ValidationException::withMessages([
            'assignments' => $snapshot['reasons'],
        ]);
    }
}
