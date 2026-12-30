<?php

namespace App\Modules\BackupRestore\Http\Controllers;

use App\Models\User;
use App\Modules\BackupRestore\Enums\BackupFrequency;
use App\Modules\BackupRestore\Enums\BackupType;
use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\BackupRestore\Models\BackupSchedule;
use App\Modules\BackupRestore\Services\BackupEmailService;
use App\Modules\BackupRestore\Services\BackupSchedulerService;
use App\Modules\BackupRestore\Services\BackupStorageService;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class ScheduleController extends Controller
{
    public function index(
        Request $request,
        BackupStorageService $storage,
        BackupSchedulerService $scheduler,
        BackupEmailService $email,
    ): View {
        Gate::authorize('manageSchedule', BackupRecord::class);

        $schedules = BackupSchedule::query()->with('creator')->orderBy('id')->get();
        $editing = null;

        if ($request->filled('edit') && ctype_digit((string) $request->query('edit'))) {
            $editing = BackupSchedule::query()->find((int) $request->query('edit'));
        }

        $recentBySchedule = BackupRecord::query()
            ->whereNotNull('backup_schedule_id')
            ->orderByDesc('created_at')
            ->limit(100)
            ->get()
            ->groupBy('backup_schedule_id');

        return view('backup-restore.schedules', [
            'schedules' => $schedules,
            'editing' => $editing,
            'recentBySchedule' => $recentBySchedule,
            'typeOptions' => BackupType::options(),
            'frequencyOptions' => BackupFrequency::scheduleOptions(),
            'diskOptions' => $storage->diskOptions(),
            'dayOptions' => [0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'],
            'previewNextRun' => $editing ? $scheduler->nextRunAt($editing) : null,
            'emailEnabled' => $email->enabled(),
            'emailRecipients' => $email->recipients(),
            'emailAttach' => $email->attachEnabled(),
        ]);
    }

    public function store(Request $request, BackupStorageService $storage, BackupSchedulerService $scheduler, AuditLogService $audit): RedirectResponse
    {
        Gate::authorize('manageSchedule', BackupRecord::class);

        $validated = $this->validateSchedule($request, $storage, $scheduler);

        /** @var User $user */
        $user = $request->user();
        $schedule = new BackupSchedule($validated);
        $schedule->created_by = $user->getKey();
        $schedule->next_run_at = $schedule->is_active ? $scheduler->nextRunAt($schedule) : null;
        $schedule->save();

        $audit->recordEvent(
            $user,
            'backup.schedule.create',
            'backup_schedule',
            $schedule->getKey(),
            null,
            $this->auditValues($schedule),
            'Jadwal backup otomatis dibuat.',
        );

        return redirect()->route('admin.backup-restore.schedules.index')->with('success', 'Jadwal backup berhasil dibuat.');
    }

    public function update(
        Request $request,
        BackupSchedule $schedule,
        BackupStorageService $storage,
        BackupSchedulerService $scheduler,
        AuditLogService $audit,
    ): RedirectResponse {
        Gate::authorize('manageSchedule', BackupRecord::class);

        $validated = $this->validateSchedule($request, $storage, $scheduler);
        $old = $this->auditValues($schedule);
        $schedule->fill($validated);
        $schedule->next_run_at = $schedule->is_active ? $scheduler->nextRunAt($schedule) : null;
        $schedule->save();

        /** @var User $user */
        $user = $request->user();
        $audit->recordEvent(
            $user,
            'backup.schedule.update',
            'backup_schedule',
            $schedule->getKey(),
            $old,
            $this->auditValues($schedule),
            'Jadwal backup otomatis diperbarui.',
        );

        return redirect()->route('admin.backup-restore.schedules.index')->with('success', 'Jadwal backup berhasil diperbarui.');
    }

    public function toggle(
        Request $request,
        BackupSchedule $schedule,
        BackupSchedulerService $scheduler,
        AuditLogService $audit,
    ): RedirectResponse {
        Gate::authorize('manageSchedule', BackupRecord::class);

        $old = (bool) $schedule->is_active;
        $schedule->is_active = ! $old;
        $schedule->next_run_at = $schedule->is_active ? $scheduler->nextRunAt($schedule) : null;
        $schedule->save();

        /** @var User $user */
        $user = $request->user();
        $audit->recordEvent(
            $user,
            $schedule->is_active ? 'backup.schedule.activate' : 'backup.schedule.deactivate',
            'backup_schedule',
            $schedule->getKey(),
            ['is_active' => $old],
            ['is_active' => $schedule->is_active, 'next_run_at' => $schedule->next_run_at?->toIso8601String()],
            $schedule->is_active ? 'Jadwal backup diaktifkan.' : 'Jadwal backup dinonaktifkan.',
        );

        return back()->with('success', $schedule->is_active ? 'Jadwal backup diaktifkan.' : 'Jadwal backup dinonaktifkan.');
    }

    public function runNow(
        Request $request,
        BackupSchedule $schedule,
        BackupSchedulerService $scheduler,
        AuditLogService $audit,
    ): RedirectResponse {
        Gate::authorize('manageSchedule', BackupRecord::class);

        /** @var User $user */
        $user = $request->user();
        $record = $scheduler->runNow($schedule, $user);

        $audit->recordEvent(
            $user,
            'backup.schedule.run_now',
            'backup_schedule',
            $schedule->getKey(),
            null,
            ['backup_id' => $record->getKey(), 'backup_uuid' => $record->backup_uuid, 'status' => $record->status?->value],
            'Jadwal backup dijalankan manual.',
        );

        if ($record->status?->value === 'failed') {
            return back()->with('error', 'Eksekusi jadwal gagal: '.($record->error_message ?? 'terjadi kesalahan.'));
        }

        return back()->with('success', 'Jadwal backup berhasil dijalankan dan menghasilkan backup '.$record->backup_name.'.');
    }

    public function destroy(
        Request $request,
        BackupSchedule $schedule,
        AuditLogService $audit,
    ): RedirectResponse {
        Gate::authorize('manageSchedule', BackupRecord::class);

        $old = $this->auditValues($schedule);
        $id = $schedule->getKey();
        $schedule->delete();

        /** @var User $user */
        $user = $request->user();
        $audit->recordEvent(
            $user,
            'backup.schedule.delete',
            'backup_schedule',
            $id,
            $old,
            null,
            'Jadwal backup otomatis dihapus.',
        );

        return redirect()->route('admin.backup-restore.schedules.index')->with('success', 'Jadwal backup berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSchedule(Request $request, BackupStorageService $storage, BackupSchedulerService $scheduler): array
    {
        $request->merge([
            'execution_time' => $this->normalizeTime((string) $request->input('execution_time', '01:00')),
            'day_of_week' => $request->input('day_of_week') === '' ? null : $request->input('day_of_week'),
            'day_of_month' => $request->input('day_of_month') === '' ? null : $request->input('day_of_month'),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'backup_type' => ['required', Rule::in(array_keys(BackupType::options()))],
            'frequency' => ['required', Rule::in(array_keys(BackupFrequency::scheduleOptions()))],
            'execution_time' => ['required', 'date_format:H:i'],
            'day_of_week' => ['nullable', 'required_if:frequency,weekly', 'integer', 'between:0,6'],
            'day_of_month' => ['nullable', 'required_if:frequency,monthly', 'integer', 'between:1,31'],
            'retention_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'storage_disk' => ['required', Rule::in(array_keys($storage->diskOptions()))],
            'encryption_enabled' => ['nullable', 'boolean'],
            'verify_after' => ['nullable', 'boolean'],
            'notify_enabled' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['execution_time'] = $this->normalizeTime((string) $validated['execution_time']);
        $validated['day_of_week'] = $validated['frequency'] === 'weekly' ? (int) $validated['day_of_week'] : null;
        $validated['day_of_month'] = $validated['frequency'] === 'monthly' ? (int) $validated['day_of_month'] : null;
        $validated['encryption_enabled'] = $request->boolean('encryption_enabled');
        $validated['verify_after'] = $request->boolean('verify_after');
        $validated['notify_enabled'] = $request->boolean('notify_enabled');
        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }

    private function normalizeTime(string $time): string
    {
        $time = trim($time);
        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $time)) {
            return substr($time, 0, 5);
        }
        if (preg_match('/^\d{1,2}:\d{2}$/', $time)) {
            [$h, $m] = explode(':', $time);

            return str_pad($h, 2, '0', STR_PAD_LEFT).':'.$m;
        }

        return $time;
    }

    /**
     * @return array<string, mixed>
     */
    private function auditValues(BackupSchedule $schedule): array
    {
        return [
            'name' => $schedule->name,
            'backup_type' => $schedule->backup_type?->value,
            'frequency' => $schedule->frequency?->value,
            'execution_time' => $schedule->execution_time,
            'day_of_week' => $schedule->day_of_week,
            'day_of_month' => $schedule->day_of_month,
            'retention_days' => $schedule->retention_days,
            'storage_disk' => $schedule->storage_disk,
            'is_active' => $schedule->is_active,
        ];
    }
}
