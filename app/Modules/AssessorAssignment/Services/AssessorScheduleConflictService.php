<?php

namespace App\Modules\AssessorAssignment\Services;

use App\Enums\AssessorAssignmentStatus;
use App\Enums\ScheduleStatus;
use App\Modules\AssessorAssignment\Models\AssessorAvailability;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Modules\UserManagement\Models\Assessor;
use Illuminate\Support\Collection;

/**
 * Deteksi benturan jadwal asesor.
 *
 * Dua jadwal dianggap bentrok apabila:
 * start_a < end_b DAN end_a > start_b.
 *
 * Penugasan berstatus replaced/cancelled/rejected/completed tidak dihitung
 * sebagai penugasan aktif, tetapi tetap tersimpan sebagai histori.
 */
class AssessorScheduleConflictService
{
    /**
     * @return list<string>
     */
    public function conflictReasons(
        AssessmentSchedule $schedule,
        Assessor $assessor,
        ?ScheduleAssessor $ignore = null,
    ): array {
        $reasons = [];

        foreach ($this->conflictingAssignments($schedule, $assessor, $ignore) as $assignment) {
            $other = $assignment->schedule;

            $reasons[] = sprintf(
                'Asesor sudah ditugaskan pada jadwal %s (%s, %s-%s) yang waktunya bertumpang tindih.',
                $other?->displayNumber() ?? '-',
                $other?->assessment_date?->format('d-m-Y') ?? '-',
                substr((string) $other?->start_time, 0, 5),
                substr((string) $other?->end_time, 0, 5),
            );
        }

        $availability = $this->conflictingAvailability($schedule, $assessor);

        foreach ($availability as $entry) {
            $reasons[] = sprintf(
                'Asesor tidak tersedia pada %s (%s)%s.',
                $entry->availability_date?->format('d-m-Y') ?? '-',
                $entry->status->label(),
                $entry->notes ? ': '.$entry->notes : '',
            );
        }

        return $reasons;
    }

    public function hasConflict(
        AssessmentSchedule $schedule,
        Assessor $assessor,
        ?ScheduleAssessor $ignore = null,
    ): bool {
        return $this->conflictingAssignments($schedule, $assessor, $ignore)->isNotEmpty()
            || $this->conflictingAvailability($schedule, $assessor)->isNotEmpty();
    }

    /**
     * @return Collection<int, ScheduleAssessor>
     */
    public function conflictingAssignments(
        AssessmentSchedule $schedule,
        Assessor $assessor,
        ?ScheduleAssessor $ignore = null,
    ): Collection {
        $date = $this->date($schedule);
        $start = $this->time($schedule->start_time);
        $end = $this->time($schedule->end_time);

        if (! $date || ! $start || ! $end) {
            return collect();
        }

        return ScheduleAssessor::query()
            ->with('schedule')
            ->where('assessor_id', $assessor->getKey())
            ->whereIn('status', AssessorAssignmentStatus::activeValues())
            ->when($ignore, fn ($query) => $query->whereKeyNot($ignore->getKey()))
            ->whereHas('schedule', function ($query) use ($date, $start, $end): void {
                $query->whereDate('assessment_date', $date)
                    ->whereIn('status', ScheduleStatus::activeValues())
                    ->where('start_time', '<', $end)
                    ->where('end_time', '>', $start);
            })
            ->get();
    }

    /**
     * @return Collection<int, AssessorAvailability>
     */
    public function conflictingAvailability(AssessmentSchedule $schedule, Assessor $assessor): Collection
    {
        $date = $this->date($schedule);
        $start = $this->time($schedule->start_time);
        $end = $this->time($schedule->end_time);

        if (! $date || ! $start || ! $end) {
            return collect();
        }

        return AssessorAvailability::query()
            ->where('assessor_id', $assessor->getKey())
            ->whereDate('availability_date', $date)
            ->blocking()
            ->where(function ($query) use ($start, $end): void {
                $query->whereNull('start_time')
                    ->orWhereNull('end_time')
                    ->orWhere(function ($query) use ($start, $end): void {
                        $query->where('start_time', '<', $end)
                            ->where('end_time', '>', $start);
                    });
            })
            ->get();
    }

    private function date(AssessmentSchedule $schedule): ?string
    {
        return $schedule->assessment_date?->toDateString();
    }

    private function time(mixed $value): ?string
    {
        if (! $value) {
            return null;
        }

        $value = (string) $value;

        return strlen($value) === 5 ? $value.':00' : $value;
    }
}
