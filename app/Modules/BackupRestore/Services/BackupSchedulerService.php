<?php

namespace App\Modules\BackupRestore\Services;

use App\Models\User;
use App\Modules\BackupRestore\Enums\BackupFrequency;
use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\BackupRestore\Models\BackupSchedule;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Throwable;

class BackupSchedulerService
{
    public function __construct(
        private readonly BackupService $backups,
        private readonly BackupNotificationService $notifications,
    ) {}

    public function nextRunAt(BackupSchedule $schedule, ?CarbonInterface $from = null): ?Carbon
    {
        $timezone = (string) config('sim_serti.backup.timezone', 'Asia/Jakarta');
        $from = $from ? Carbon::instance($from)->timezone($timezone) : Carbon::now($timezone);
        $frequency = $schedule->frequency;

        if (! $frequency instanceof BackupFrequency || $frequency === BackupFrequency::Manual) {
            return null;
        }

        [$hour, $minute] = $this->timeParts((string) $schedule->execution_time);

        if ($frequency === BackupFrequency::Daily) {
            $candidate = $from->copy()->setTime($hour, $minute, 0);
            if ($candidate->lte($from)) {
                $candidate->addDay();
            }

            return $candidate;
        }

        if ($frequency === BackupFrequency::Weekly) {
            $day = max(0, min(6, (int) ($schedule->day_of_week ?? 0)));
            $candidate = $from->copy()->startOfWeek(Carbon::SUNDAY)->addDays($day)->setTime($hour, $minute, 0);
            if ($candidate->lte($from)) {
                $candidate->addWeek();
            }

            return $candidate;
        }

        if ($frequency === BackupFrequency::EndOfMonth) {
            $candidate = $from->copy()->endOfMonth()->setTime($hour, $minute, 0);
            if ($candidate->lte($from)) {
                $candidate = $from->copy()->startOfMonth()->addMonth()->endOfMonth()->setTime($hour, $minute, 0);
            }

            return $candidate;
        }

        $dayOfMonth = max(1, min(31, (int) ($schedule->day_of_month ?? 1)));
        $month = $from->copy()->startOfMonth();
        $candidate = $month->copy()->addDays(min($dayOfMonth, $month->daysInMonth) - 1)->setTime($hour, $minute, 0);

        if ($candidate->lte($from)) {
            $nextMonth = $month->copy()->addMonthNoOverflow()->startOfMonth();
            $candidate = $nextMonth->copy()->addDays(min($dayOfMonth, $nextMonth->daysInMonth) - 1)->setTime($hour, $minute, 0);
        }

        return $candidate;
    }

    public function syncNextRun(BackupSchedule $schedule): void
    {
        $schedule->next_run_at = $schedule->is_active ? $this->nextRunAt($schedule) : null;
    }

    /**
     * @return list<array{schedule_id: int, backup_id: ?int, status: string, missed: bool}>
     */
    public function runDue(?CarbonInterface $now = null): array
    {
        $timezone = (string) config('sim_serti.backup.timezone', 'Asia/Jakarta');
        $now = $now ? Carbon::instance($now)->timezone($timezone) : Carbon::now($timezone);
        $outerLock = Cache::lock('backup:schedule:run-due', 7200);

        if (! $outerLock->get()) {
            return [];
        }

        $results = [];

        try {
            $schedules = BackupSchedule::query()
                ->where('is_active', true)
                ->where(function ($query) use ($now): void {
                    $query->whereNull('next_run_at')->orWhere('next_run_at', '<=', $now);
                })
                ->orderBy('next_run_at')
                ->orderBy('id')
                ->get();

            foreach ($schedules as $schedule) {
                $lock = Cache::lock('backup:schedule:run:'.$schedule->getKey(), 7200);

                if (! $lock->get()) {
                    continue;
                }

                try {
                    $schedule->refresh();
                    if (! $schedule->is_active) {
                        continue;
                    }

                    $expected = $schedule->next_run_at?->copy();
                    if (! $expected) {
                        $schedule->next_run_at = $this->nextRunAt($schedule, $now);
                        $schedule->save();

                        continue;
                    }

                    if ($expected->gt($now)) {
                        continue;
                    }

                    $grace = (int) config('sim_serti.backup.missed_grace_minutes', 15);
                    $missed = $now->gt($expected->copy()->addMinutes($grace));

                    if ($missed) {
                        $this->notifications->scheduleMissed($schedule, $expected->format('d-m-Y H:i').' WIB');
                    }

                    $record = null;

                    try {
                        $record = $this->backups->create([
                            'backup_type' => $schedule->backup_type->value,
                            'backup_name' => $schedule->name.' '.$now->format('d-m-Y H:i'),
                            'description' => 'Backup otomatis dari jadwal: '.$schedule->name,
                            'storage_disk' => $schedule->storage_disk,
                            'encrypt' => (bool) $schedule->encryption_enabled,
                            'verify_after' => (bool) $schedule->verify_after,
                        ], $schedule->creator, 'scheduled', $schedule);

                        $record = $this->backups->run($record);
                    } catch (Throwable $exception) {
                        if ((bool) $schedule->notify_enabled) {
                            $this->notifications->scheduleFailed($schedule, $exception->getMessage());
                        }

                        $results[] = [
                            'schedule_id' => $schedule->getKey(),
                            'backup_id' => $record?->getKey(),
                            'status' => 'failed',
                            'missed' => $missed,
                        ];
                    }

                    $schedule->last_run_at = $now;
                    $schedule->next_run_at = $this->nextRunAt($schedule, $now);
                    $schedule->save();

                    $results[] = [
                        'schedule_id' => $schedule->getKey(),
                        'backup_id' => $record?->getKey(),
                        'status' => $record?->status?->value ?? 'failed',
                        'missed' => $missed,
                    ];
                } finally {
                    $lock->release();
                }
            }
        } finally {
            $outerLock->release();
        }

        return $results;
    }

    public function runNow(BackupSchedule $schedule, User $actor): BackupRecord
    {
        $record = $this->backups->create([
            'backup_type' => $schedule->backup_type->value,
            'backup_name' => $schedule->name.' (manual) '.now()->format('d-m-Y H:i'),
            'description' => 'Dijalankan manual dari jadwal: '.$schedule->name,
            'storage_disk' => $schedule->storage_disk,
            'encrypt' => (bool) $schedule->encryption_enabled,
            'verify_after' => (bool) $schedule->verify_after,
        ], $actor, 'manual', $schedule);

        $record = $this->backups->run($record);

        $schedule->last_run_at = now();
        if ($schedule->is_active) {
            $schedule->next_run_at = $this->nextRunAt($schedule);
        }
        $schedule->save();

        return $record;
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function timeParts(string $time): array
    {
        $parts = explode(':', $time);
        $hour = max(0, min(23, (int) ($parts[0] ?? 1)));
        $minute = max(0, min(59, (int) ($parts[1] ?? 0)));

        return [$hour, $minute];
    }
}
