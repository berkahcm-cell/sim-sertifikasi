<?php

namespace App\Modules\BackupRestore\Http\Controllers;

use App\Models\User;
use App\Modules\BackupRestore\Enums\BackupType;
use App\Modules\BackupRestore\Enums\RestoreStatus;
use App\Modules\BackupRestore\Jobs\ExecuteRestoreJob;
use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\BackupRestore\Models\RestoreHistory;
use App\Modules\BackupRestore\Services\RestoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

final class RestoreController extends Controller
{
    private const SESSION_KEY = 'backup_restore_authorization';

    public function index(Request $request): View
    {
        Gate::authorize('restore', BackupRecord::class);

        $records = BackupRecord::query()
            ->restorable()
            ->with(['creator', 'schedule'])
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->paginate((int) config('sim_serti.backup.per_page', 20));

        $activeRestore = RestoreHistory::query()
            ->with(['backupRecord', 'requester'])
            ->whereIn('status', [RestoreStatus::Pending->value, RestoreStatus::Running->value])
            ->latest('id')
            ->first();

        return view('backup-restore.restore-index', [
            'records' => $records,
            'activeRestore' => $activeRestore,
        ]);
    }

    public function show(Request $request, BackupRecord $backupRecord, RestoreService $restoreService): View
    {
        Gate::authorize('restore', $backupRecord);

        $preflight = $restoreService->preflight($backupRecord);

        return view('backup-restore.restore-show', [
            'record' => $backupRecord,
            'preflight' => $preflight,
            'manifest' => $preflight['manifest'] ?? null,
            'reasonMin' => (int) config('sim_serti.backup.restore_reason_min_length', 10),
            'activeRestore' => $this->activeRestore(),
            'hasPendingAuth' => $this->validAuthorization($request, $backupRecord) !== null,
            'allowedEnvironments' => $this->allowedEnvironments(),
        ]);
    }

    public function authorizeRestore(Request $request, BackupRecord $backupRecord, RestoreService $restoreService): RedirectResponse
    {
        Gate::authorize('restore', $backupRecord);

        $reasonMin = (int) config('sim_serti.backup.restore_reason_min_length', 10);
        $environment = $this->allowedEnvironments();
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'reason' => ['required', 'string', 'min:'.$reasonMin, 'max:1000'],
            'target_environment' => ['nullable', 'string', \Illuminate\Validation\Rule::in($environment)],
            'confirm_restore' => ['accepted'],
        ], [
            'confirm_restore.accepted' => 'Anda wajib mencentang konfirmasi eksplisit risiko restore.',
            'reason.min' => "Alasan restore minimal {$reasonMin} karakter.",
            'target_environment.in' => 'Target environment restore tidak diizinkan.',
        ]);

        /** @var User $user */
        $user = $request->user();

        if (! Hash::check((string) $validated['current_password'], (string) $user->password)) {
            return back()
                ->withInput($request->except('current_password'))
                ->with('error', 'Autentikasi ulang gagal: password saat ini tidak sesuai.');
        }

        if (! $backupRecord->isRestorable()) {
            return back()->withInput($request->except('current_password'))
                ->with('error', 'Backup ini tidak dapat direstore (jenis/status tidak didukung).');
        }

        $preflight = $restoreService->preflight($backupRecord);
        if (! ($preflight['valid'] ?? false)) {
            return back()->withInput($request->except('current_password'))
                ->with('error', 'Backup tidak lolos pemeriksaan: '.($preflight['error'] ?? 'checksum/manifest tidak valid.'));
        }

        $ttl = (int) config('sim_serti.backup.restore_auth_ttl_minutes', 10);
        $request->session()->put(self::SESSION_KEY, [
            'backup_record_id' => $backupRecord->getKey(),
            'user_id' => $user->getKey(),
            'reason' => trim((string) $validated['reason']),
            'target_environment' => (string) ($validated['target_environment'] ?? $environment[0]),
            'token' => Str::random(64),
            'expires_at' => now()->addMinutes($ttl)->timestamp,
        ]);

        return redirect()
            ->route('admin.backup-restore.restore.confirm', $backupRecord)
            ->with('success', 'Autentikasi ulang berhasil. Periksa kembali ringkasan dan konfirmasi eksekusi restore.');
    }

    public function confirm(Request $request, BackupRecord $backupRecord, RestoreService $restoreService): View|RedirectResponse
    {
        Gate::authorize('restore', $backupRecord);

        $authorization = $this->validAuthorization($request, $backupRecord);
        if (! $authorization) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()
                ->route('admin.backup-restore.restore.show', $backupRecord)
                ->with('error', 'Sesi otorisasi restore tidak ditemukan atau sudah kedaluwarsa. Lakukan autentikasi ulang.');
        }

        $preflight = $restoreService->preflight($backupRecord);
        if (! ($preflight['valid'] ?? false)) {
            $request->session()->forget(self::SESSION_KEY);

            return redirect()
                ->route('admin.backup-restore.restore.show', $backupRecord)
                ->with('error', 'Backup tidak lolos pemeriksaan: '.($preflight['error'] ?? 'backup tidak valid.'));
        }

        return view('backup-restore.restore-confirm', [
            'record' => $backupRecord,
            'preflight' => $preflight,
            'manifest' => $preflight['manifest'] ?? null,
            'authorization' => $authorization,
            'activeRestore' => $this->activeRestore(),
        ]);
    }

    public function execute(Request $request, BackupRecord $backupRecord, RestoreService $restoreService): RedirectResponse
    {
        Gate::authorize('restore', $backupRecord);

        $validated = $request->validate([
            'authorization_token' => ['required', 'string'],
        ]);

        $authorization = $this->validAuthorization($request, $backupRecord);
        $request->session()->forget(self::SESSION_KEY);

        if (! $authorization || ! hash_equals((string) $authorization['token'], (string) $validated['authorization_token'])) {
            return redirect()
                ->route('admin.backup-restore.restore.show', $backupRecord)
                ->with('error', 'Otorisasi restore tidak valid atau sudah digunakan. Lakukan autentikasi ulang dan konfirmasi kembali.');
        }

        if ($this->activeRestore()) {
            return redirect()
                ->route('admin.backup-restore.restore.index')
                ->with('error', 'Terdapat proses restore lain yang belum selesai. Restore ganda diblokir.');
        }

        if (! $backupRecord->isRestorable()) {
            return redirect()
                ->route('admin.backup-restore.restore.show', $backupRecord)
                ->with('error', 'Backup tidak dapat direstore.');
        }

        $preflight = $restoreService->preflight($backupRecord);
        if (! ($preflight['valid'] ?? false)) {
            return redirect()
                ->route('admin.backup-restore.restore.show', $backupRecord)
                ->with('error', 'Backup tidak lolos pemeriksaan: '.($preflight['error'] ?? 'backup tidak valid.'));
        }

        /** @var User $user */
        $user = $request->user();

        $history = RestoreHistory::query()->create([
            'backup_record_id' => $backupRecord->getKey(),
            'restore_type' => $backupRecord->backup_type?->value ?? 'database',
            'target_environment' => (string) ($authorization['target_environment'] ?? $this->allowedEnvironments()[0]),
            'requested_by' => $user->getKey(),
            'approved_by' => $user->getKey(),
            'restore_reason' => (string) $authorization['reason'],
            'status' => RestoreStatus::Pending,
        ]);

        $queueAvailable = ! in_array((string) config('queue.default'), ['sync', 'null'], true);
        if (config('sim_serti.backup.restore_async', false) && $queueAvailable) {
            ExecuteRestoreJob::dispatch($history->getKey(), $user->getKey());

            return redirect()
                ->route('admin.backup-restore.restore-history.index')
                ->with('success', 'Restore telah dijadwalkan pada queue worker. Pantau status pada Riwayat Restore.');
        }

        try {
            $history = $restoreService->execute($history, $user);
        } catch (Throwable $exception) {
            return redirect()
                ->route('admin.backup-restore.restore-history.index')
                ->with('error', 'Restore tidak dapat dijalankan: '.$exception->getMessage());
        }

        if ($history->status === RestoreStatus::Completed) {
            return redirect()
                ->route('admin.backup-restore.restore-history.index')
                ->with('success', 'Restore dan verifikasi pasca-restore berhasil. Aplikasi telah diaktifkan kembali.');
        }

        return redirect()
            ->route('admin.backup-restore.restore-history.index')
            ->with('error', 'Restore gagal: '.($history->error_message ?? 'terjadi kesalahan.'));
    }

    public function history(Request $request): View
    {
        Gate::authorize('viewHistory', BackupRecord::class);
        // Riwayat restore hanya dapat dilihat pengguna dengan izin riwayat.

        $status = (string) $request->query('status', '');
        $query = RestoreHistory::query()->with(['backupRecord', 'requester', 'preRestoreBackup']);

        if ($status !== '' && RestoreStatus::tryFrom($status)) {
            $query->where('status', $status);
        }

        $histories = $query->orderByDesc('created_at')->orderByDesc('id')
            ->paginate((int) config('sim_serti.backup.per_page', 20))
            ->withQueryString();

        $statusOptions = [];
        foreach (RestoreStatus::cases() as $case) {
            $statusOptions[$case->value] = $case->label();
        }

        return view('backup-restore.restore-history', [
            'histories' => $histories,
            'status' => $status,
            'statusOptions' => $statusOptions,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function validAuthorization(Request $request, BackupRecord $record): ?array
    {
        $auth = $request->session()->get(self::SESSION_KEY);

        if (! is_array($auth)) {
            return null;
        }

        /** @var User|null $user */
        $user = $request->user();

        if ((int) ($auth['backup_record_id'] ?? 0) !== (int) $record->getKey()
            || (int) ($auth['user_id'] ?? 0) !== (int) $user?->getKey()
            || (int) ($auth['expires_at'] ?? 0) < now()->timestamp
            || ! filled($auth['reason'] ?? null)
            || ! filled($auth['token'] ?? null)) {
            return null;
        }

        return $auth;
    }

    private function activeRestore(): ?RestoreHistory
    {
        return RestoreHistory::query()
            ->with(['backupRecord', 'requester'])
            ->whereIn('status', [RestoreStatus::Pending->value, RestoreStatus::Running->value])
            ->latest('id')
            ->first();
    }

    /**
     * @return list<string>
     */
    private function allowedEnvironments(): array
    {
        $configured = config('sim_serti.backup.restore_allowed_environments', ['production']);

        return is_array($configured) && $configured !== []
            ? array_values(array_map('strval', $configured))
            : ['production'];
    }
}
