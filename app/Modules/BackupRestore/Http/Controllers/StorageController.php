<?php

namespace App\Modules\BackupRestore\Http\Controllers;

use App\Models\User;
use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\BackupRestore\Services\BackupSettingsService;
use App\Modules\BackupRestore\Services\BackupStorageService;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class StorageController extends Controller
{
    public function index(BackupStorageService $storage, BackupSettingsService $settings): View
    {
        Gate::authorize('manageStorage', BackupRecord::class);

        $disks = [];
        foreach ($storage->diskOptions() as $disk => $label) {
            $disks[$disk] = [
                'label' => $label,
                'location' => $storage->locationLabel($disk),
                'status' => $storage->status($disk),
                'stats' => $storage->statistics($disk),
            ];
        }

        return view('backup-restore.storage', [
            'disks' => $disks,
            'settings' => $settings->storage(),
            'aggregate' => $storage->aggregateStatistics(),
            'recommendedNote' => (string) config('sim_serti.backup.recommended_offsite_note'),
        ]);
    }

    public function update(
        Request $request,
        BackupStorageService $storage,
        BackupSettingsService $settings,
        AuditLogService $audit,
    ): RedirectResponse {
        Gate::authorize('manageStorage', BackupRecord::class);

        $validated = $request->validate([
            'default_disk' => ['required', Rule::in(array_keys($storage->diskOptions()))],
            'capacity_warning_percent' => ['required', 'integer', 'between:50,99'],
            'encryption_default' => ['nullable', 'boolean'],
            'verify_after_default' => ['nullable', 'boolean'],
        ]);

        $old = $settings->storage();
        $validated['encryption_default'] = $request->boolean('encryption_default');
        $validated['verify_after_default'] = $request->boolean('verify_after_default');

        /** @var User $user */
        $user = $request->user();
        $settings->updateStorage($validated, $user);

        $audit->recordEvent(
            $user,
            'backup.storage.update',
            'system_setting',
            null,
            $old,
            $validated,
            'Pengaturan penyimpanan backup diperbarui.',
        );

        return redirect()->route('admin.backup-restore.storage.index')->with('success', 'Pengaturan penyimpanan backup berhasil diperbarui.');
    }

    public function test(
        Request $request,
        BackupStorageService $storage,
        AuditLogService $audit,
    ): RedirectResponse {
        Gate::authorize('manageStorage', BackupRecord::class);

        $validated = $request->validate([
            'disk' => ['required', Rule::in(array_keys($storage->diskOptions()))],
        ]);

        $status = $storage->status((string) $validated['disk']);

        /** @var User $user */
        $user = $request->user();
        $audit->recordEvent(
            $user,
            'backup.storage.test',
            'backup_storage',
            null,
            null,
            ['disk' => $validated['disk'], 'connected' => $status['connected']],
            'Uji koneksi penyimpanan backup dijalankan.',
        );

        if ($status['connected']) {
            return back()->with('success', sprintf('Koneksi storage "%s" berhasil: %s.', $validated['disk'], $status['message']));
        }

        return back()->with('error', sprintf('Koneksi storage "%s" gagal: %s.', $validated['disk'], $status['message']));
    }
}
