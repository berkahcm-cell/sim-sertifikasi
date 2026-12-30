<?php

namespace App\Modules\BackupRestore\Http\Controllers;

use App\Models\User;
use App\Modules\BackupRestore\Enums\BackupStatus;
use App\Modules\BackupRestore\Enums\BackupType;
use App\Modules\BackupRestore\Jobs\RunBackupJob;
use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\BackupRestore\Services\BackupEncryptionService;
use App\Modules\BackupRestore\Services\BackupService;
use App\Modules\BackupRestore\Services\BackupSettingsService;
use App\Modules\BackupRestore\Services\BackupStorageService;
use App\Modules\BackupRestore\Services\BackupVerifierService;
use App\Modules\BackupRestore\Services\RetentionService;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class BackupController extends Controller
{
    public function create(
        BackupStorageService $storage,
        BackupSettingsService $settings,
        BackupEncryptionService $encryption,
    ): View {
        Gate::authorize('create', BackupRecord::class);

        $diskOptions = [];
        foreach ($storage->diskOptions() as $disk => $label) {
            $status = $storage->status($disk);
            $diskOptions[$disk] = [
                'label' => $label,
                'status' => $status,
                'configured' => $status['configured'] && $status['connected'],
            ];
        }

        return view('backup-restore.create', [
            'typeOptions' => BackupType::options(),
            'diskOptions' => $diskOptions,
            'storageSettings' => $settings->storage(),
            'encryptionAvailable' => $encryption->isAvailable(),
            'selectedType' => (string) request()->query('type', BackupType::Database->value),
            'queueAvailable' => ! in_array((string) config('queue.default'), ['sync', 'null'], true),
        ]);
    }

    public function show(BackupRecord $backupRecord, BackupStorageService $storage): View
    {
        Gate::authorize('view', $backupRecord);

        $backupRecord->load(['creator', 'schedule', 'storageLocation']);

        $sidecar = null;
        if ($backupRecord->manifest_path && $storage->exists($backupRecord->storage_disk, $backupRecord->manifest_path)) {
            try {
                $raw = $storage->disk($backupRecord->storage_disk)->get((string) $backupRecord->manifest_path);
                $decoded = is_string($raw) ? json_decode($raw, true, 512, JSON_THROW_ON_ERROR) : null;
                $sidecar = is_array($decoded) ? $decoded : null;
            } catch (\Throwable) {
                $sidecar = null;
            }
        }

        return view('backup-restore.show', [
            'record' => $backupRecord,
            'sidecar' => $sidecar,
        ]);
    }

    public function store(
        Request $request,
        BackupService $backups,
        BackupStorageService $storage,
    ): RedirectResponse {
        Gate::authorize('create', BackupRecord::class);

        $validated = $request->validate([
            'backup_name' => ['nullable', 'string', 'max:150'],
            'backup_type' => ['required', Rule::in(array_keys(BackupType::options()))],
            'description' => ['nullable', 'string', 'max:1000'],
            'storage_disk' => ['required', Rule::in(array_keys($storage->diskOptions()))],
            'encrypt' => ['nullable', 'boolean'],
            'verify_after' => ['nullable', 'boolean'],
            'queue' => ['nullable', 'boolean'],
        ]);

        Gate::authorize('createType', [BackupRecord::class, (string) $validated['backup_type']]);

        try {
            /** @var User $user */
            $user = $request->user();
            $record = $backups->create($validated, $user, 'manual');

            $queueAvailable = ! in_array((string) config('queue.default'), ['sync', 'null'], true);
            $useQueue = $queueAvailable && ($request->boolean('queue') || $backups->queueRecommended((string) $validated['backup_type']));

            if ($useQueue) {
                RunBackupJob::dispatch($record->getKey());

                return redirect()
                    ->route('admin.backup-restore.history.index')
                    ->with('success', 'Backup dijadwalkan melalui queue. Status akan diperbarui otomatis oleh worker.');
            }

            $record = $backups->run($record);

            if (in_array($record->status, [BackupStatus::Failed, BackupStatus::Corrupted], true)) {
                return redirect()
                    ->route('admin.backup-restore.history.index')
                    ->with('error', 'Backup gagal: '.($record->error_message ?? 'terjadi kesalahan.'));
            }

            return redirect()
                ->route('admin.backup-restore.history.index')
                ->with('success', sprintf(
                    'Backup "%s" selesai dengan status %s (%s).',
                    $record->backup_name,
                    $record->status?->label() ?? '-',
                    $record->humanSize(),
                ));
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }
    }

    public function verifyIndex(BackupStorageService $storage): View
    {
        Gate::authorize('verify', BackupRecord::class);

        $records = BackupRecord::query()
            ->with('creator')
            ->orderByRaw("CASE WHEN verification_status = 'pending' THEN 0 WHEN verification_status = 'failed' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')
            ->paginate((int) config('sim_serti.backup.per_page', 20));

        return view('backup-restore.verify', [
            'records' => $records,
            'diskOptions' => $storage->diskOptions(),
        ]);
    }

    public function verify(
        Request $request,
        BackupRecord $backupRecord,
        BackupVerifierService $verifier,
    ): RedirectResponse {
        Gate::authorize('verify', $backupRecord);

        /** @var User $user */
        $user = $request->user();
        $result = $verifier->verifyRecord($backupRecord, $user, false, true);

        if ($result['valid'] ?? false) {
            return back()->with('success', 'Verifikasi backup berhasil. Checksum, manifest, dan seluruh komponen sesuai.');
        }

        return back()->with('error', 'Verifikasi backup gagal: '.($result['error'] ?? 'backup tidak valid.'));
    }

    public function download(
        Request $request,
        BackupRecord $backupRecord,
        BackupStorageService $storage,
        AuditLogService $audit,
    ): StreamedResponse|RedirectResponse {
        Gate::authorize('download', $backupRecord);

        if (! $storage->exists($backupRecord->storage_disk, $backupRecord->storage_path)) {
            return back()->with('error', 'File backup tidak ditemukan pada penyimpanan.');
        }

        /** @var User $user */
        $user = $request->user();
        $audit->recordEvent(
            $user,
            'backup.download',
            'backup_record',
            $backupRecord->getKey(),
            null,
            ['backup_uuid' => $backupRecord->backup_uuid, 'storage_disk' => $backupRecord->storage_disk],
            'File backup diunduh.',
        );

        $extension = str_ends_with((string) $backupRecord->storage_path, '.enc') ? '.zip.enc' : '.zip';
        $filename = $backupRecord->archive_filename ?: ($backupRecord->backup_uuid.$extension);

        return $storage->disk($backupRecord->storage_disk)->download(
            (string) $backupRecord->storage_path,
            $filename,
        );
    }

    public function protect(Request $request, BackupRecord $backupRecord, RetentionService $retention): RedirectResponse
    {
        Gate::authorize('delete', $backupRecord);

        /** @var User $user */
        $user = $request->user();
        $retention->toggleProtection($backupRecord, $user);

        return back()->with('success', $backupRecord->is_protected
            ? 'Backup ditandai protected dan dilindungi dari penghapusan otomatis.'
            : 'Perlindungan backup dilepas.');
    }

    public function destroy(Request $request, BackupRecord $backupRecord, RetentionService $retention): RedirectResponse
    {
        Gate::authorize('delete', $backupRecord);

        $validated = $request->validate([
            'confirm_name' => ['required', 'string'],
        ]);

        if (trim((string) $validated['confirm_name']) !== $backupRecord->backup_name) {
            return back()->with('error', 'Konfirmasi nama backup tidak sesuai. Penghapusan dibatalkan.');
        }

        try {
            /** @var User $user */
            $user = $request->user();
            $retention->deleteManual($backupRecord, $user);

            return redirect()
                ->route('admin.backup-restore.history.index')
                ->with('success', 'Backup berhasil dihapus. Aktivitas penghapusan tercatat pada audit log.');
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }
}
