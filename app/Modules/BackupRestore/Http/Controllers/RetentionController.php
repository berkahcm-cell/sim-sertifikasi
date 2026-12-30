<?php

namespace App\Modules\BackupRestore\Http\Controllers;

use App\Models\User;
use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\BackupRestore\Models\BackupSchedule;
use App\Modules\BackupRestore\Services\BackupSettingsService;
use App\Modules\BackupRestore\Services\RetentionService;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class RetentionController extends Controller
{
    public function index(BackupSettingsService $settings): View
    {
        Gate::authorize('manageRetention', BackupRecord::class);

        $retention = $settings->retention();
        $schedules = BackupSchedule::query()->orderBy('id')->get();

        $expiredCandidates = BackupRecord::query()
            ->whereNull('deleted_at')
            ->whereIn('status', ['completed', 'verified', 'failed'])
            ->whereNotNull('completed_at')
            ->orderBy('completed_at')
            ->limit(50)
            ->get()
            ->filter(function (BackupRecord $record) use ($retention): bool {
                $days = $record->retention_days;
                if ($days === null) {
                    $days = $record->trigger_type === 'scheduled' && $record->schedule
                        ? (int) $record->schedule->retention_days
                        : (int) ($record->trigger_type === 'safety' ? $retention['daily_days'] : $retention['manual_days']);
                }
                if ((int) $days <= 0) {
                    return false;
                }

                return ($record->completed_at ?? $record->created_at)?->lessThanOrEqualTo(now()->subDays((int) $days)) ?? false;
            })
            ->values();

        return view('backup-restore.retention', [
            'retention' => $retention,
            'schedules' => $schedules,
            'expiredCandidates' => $expiredCandidates,
        ]);
    }

    public function update(
        Request $request,
        BackupSettingsService $settings,
        AuditLogService $audit,
    ): RedirectResponse {
        Gate::authorize('manageRetention', BackupRecord::class);

        $validated = $request->validate([
            'daily_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'weekly_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'monthly_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'manual_days' => ['required', 'integer', 'min:0', 'max:3650'],
        ]);

        $old = $settings->retention();
        /** @var User $user */
        $user = $request->user();
        $settings->updateRetention($validated, $user);

        BackupSchedule::query()->where('frequency', 'daily')->update(['retention_days' => (int) $validated['daily_days']]);
        BackupSchedule::query()->where('frequency', 'weekly')->update(['retention_days' => (int) $validated['weekly_days']]);
        BackupSchedule::query()->whereIn('frequency', ['monthly', 'end_of_month'])->update(['retention_days' => (int) $validated['monthly_days']]);

        $audit->recordEvent(
            $user,
            'backup.retention.update',
            'system_setting',
            null,
            $old,
            $validated,
            'Kebijakan retensi backup diperbarui.',
        );

        return redirect()->route('admin.backup-restore.retention.index')->with('success', 'Kebijakan retensi backup berhasil diperbarui.');
    }

    public function prune(Request $request, RetentionService $retention, AuditLogService $audit): RedirectResponse
    {
        Gate::authorize('manageRetention', BackupRecord::class);

        /** @var User $user */
        $user = $request->user();
        $result = $retention->prune($user);

        return back()->with('success', sprintf(
            'Retensi dijalankan: %d backup dihapus, %d dilewati (protected/aktif/backup valid terakhir/belum kedaluwarsa).',
            $result['deleted'],
            $result['skipped'],
        ));
    }
}
