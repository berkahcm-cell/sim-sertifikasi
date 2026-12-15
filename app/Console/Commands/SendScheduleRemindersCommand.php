<?php

namespace App\Console\Commands;

use App\Enums\ScheduleApplicantStatus;
use App\Enums\ScheduleStatus;
use App\Modules\AssessmentScheduling\Services\ScheduleNotificationService;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use Illuminate\Console\Command;

class SendScheduleRemindersCommand extends Command
{
    protected $signature = 'app:send-schedule-reminders {--days=1 : Jarak hari sebelum tanggal asesmen}';

    protected $description = 'Mengirim notifikasi pengingat jadwal asesmen yang mendekati.';

    public function handle(ScheduleNotificationService $notifications): int
    {
        $days = max(0, (int) $this->option('days'));
        $targetDate = now()->addDays($days)->toDateString();

        $schedules = AssessmentSchedule::query()
            ->whereIn('status', [
                ScheduleStatus::Open->value,
                ScheduleStatus::Full->value,
                ScheduleStatus::Confirmed->value,
                ScheduleStatus::Scheduled->value,
            ])
            ->whereDate('assessment_date', $targetDate)
            ->with(['scheduleApplicants.registration.applicant.user'])
            ->get();

        $processed = 0;

        foreach ($schedules as $schedule) {
            foreach ($schedule->scheduleApplicants as $participant) {
                if (! in_array($participant->status, [
                    ScheduleApplicantStatus::Registered,
                    ScheduleApplicantStatus::Confirmed,
                    ScheduleApplicantStatus::Scheduled,
                ], true)) {
                    continue;
                }

                if (! $participant->registration) {
                    continue;
                }

                $notifications->scheduleUpcoming($schedule, $participant->registration);
                $processed++;
            }
        }

        $this->info("{$processed} pengingat jadwal diproses untuk tanggal {$targetDate}.");

        return self::SUCCESS;
    }
}
