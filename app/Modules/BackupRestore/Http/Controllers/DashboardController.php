<?php

namespace App\Modules\BackupRestore\Http\Controllers;

use App\Models\User;
use App\Modules\BackupRestore\Enums\BackupStatus;
use App\Modules\BackupRestore\Enums\BackupType;
use App\Modules\BackupRestore\Enums\VerificationStatus;
use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\BackupRestore\Models\BackupSchedule;
use App\Modules\BackupRestore\Models\RestoreHistory;
use App\Modules\BackupRestore\Services\BackupSettingsService;
use App\Modules\BackupRestore\Services\BackupStorageService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function index(Request $request, BackupStorageService $storage, BackupSettingsService $settings): View
    {
        Gate::authorize('viewAny', BackupRecord::class);

        $filters = $this->filters($request);
        $records = $this->filteredQuery($filters)->paginate((int) config('sim_serti.backup.per_page', 20))->withQueryString();

        $all = BackupRecord::query();
        $lastBackup = (clone $all)->orderByDesc('created_at')->orderByDesc('id')->first();
        $lastRestore = RestoreHistory::query()->with(['requester', 'backupRecord'])->orderByDesc('id')->first();
        $nextSchedule = BackupSchedule::query()->where('is_active', true)->whereNotNull('next_run_at')->orderBy('next_run_at')->first();

        $disks = [];
        foreach (array_keys($storage->diskOptions()) as $disk) {
            $status = $storage->status($disk);
            $disks[$disk] = [
                'label' => $storage->diskOptions()[$disk] ?? $disk,
                'status' => $status,
                'stats' => $storage->statistics($disk),
            ];
        }

        $defaultDisk = (string) ($settings->storage()['default_disk'] ?? 'backups');

        return view('backup-restore.dashboard', [
            'filters' => $filters,
            'records' => $records,
            'summary' => [
                'last_backup' => $lastBackup,
                'last_restore' => $lastRestore,
                'next_schedule' => $nextSchedule,
                'available_count' => BackupRecord::query()->whereIn('status', [BackupStatus::Completed->value, BackupStatus::Verified->value])->count(),
                'total_count' => BackupRecord::query()->count(),
                'total_size' => (int) BackupRecord::query()->sum('file_size'),
                'failed_count' => BackupRecord::query()->whereIn('status', [BackupStatus::Failed->value, BackupStatus::Corrupted->value])->count(),
                'corrupted_count' => BackupRecord::query()->where('status', BackupStatus::Corrupted->value)->count(),
                'unverified_count' => BackupRecord::query()
                    ->whereIn('status', [BackupStatus::Completed->value, BackupStatus::Verified->value])
                    ->where('verification_status', '!=', VerificationStatus::Verified->value)
                    ->count(),
                'protected_count' => BackupRecord::query()->where('is_protected', true)->count(),
                'active_schedule_count' => BackupSchedule::query()->where('is_active', true)->count(),
                'schedule_count' => BackupSchedule::query()->count(),
                'restore_count' => RestoreHistory::query()->count(),
                'last_successful_restore' => RestoreHistory::query()->where('status', 'completed')->orderByDesc('completed_at')->first(),
                'storage_total_size' => (int) BackupRecord::query()->sum('file_size'),
            ],
            'disks' => $disks,
            'defaultDisk' => $defaultDisk,
            'typeOptions' => BackupType::options(),
            'statusOptions' => $this->statusOptions(),
            'verificationOptions' => [
                VerificationStatus::Pending->value => VerificationStatus::Pending->label(),
                VerificationStatus::Verified->value => VerificationStatus::Verified->label(),
                VerificationStatus::Failed->value => VerificationStatus::Failed->label(),
            ],
            'userOptions' => User::query()->orderBy('name')->pluck('name', 'id')->all(),
            'diskOptions' => $storage->diskOptions(),
        ]);
    }

    public function history(Request $request, BackupStorageService $storage): View
    {
        Gate::authorize('viewHistory', BackupRecord::class);

        $filters = $this->filters($request);
        $records = $this->filteredQuery($filters)->paginate((int) config('sim_serti.backup.per_page', 20))->withQueryString();

        return view('backup-restore.history', [
            'filters' => $filters,
            'records' => $records,
            'typeOptions' => BackupType::options(),
            'statusOptions' => $this->statusOptions(),
            'verificationOptions' => [
                VerificationStatus::Pending->value => VerificationStatus::Pending->label(),
                VerificationStatus::Verified->value => VerificationStatus::Verified->label(),
                VerificationStatus::Failed->value => VerificationStatus::Failed->label(),
            ],
            'userOptions' => User::query()->orderBy('name')->pluck('name', 'id')->all(),
            'diskOptions' => $storage->diskOptions(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        return [
            'date_from' => $this->dateOrNull($request->query('date_from')),
            'date_to' => $this->dateOrNull($request->query('date_to')),
            'backup_type' => (string) $request->query('backup_type', ''),
            'status' => (string) $request->query('status', ''),
            'user_id' => (string) $request->query('user_id', ''),
            'storage_disk' => (string) $request->query('storage_disk', ''),
            'verification_status' => (string) $request->query('verification_status', ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<BackupRecord>
     */
    private function filteredQuery(array $filters): Builder
    {
        $query = BackupRecord::query()->with(['creator', 'schedule']);

        if ($filters['date_from']) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if ($filters['date_to']) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }
        if ($filters['backup_type'] !== '' && BackupType::tryFrom($filters['backup_type'])) {
            $query->where('backup_type', $filters['backup_type']);
        }
        if ($filters['status'] !== '' && BackupStatus::tryFrom($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if ($filters['user_id'] !== '' && ctype_digit($filters['user_id'])) {
            $query->where('created_by', (int) $filters['user_id']);
        }
        if ($filters['storage_disk'] !== '') {
            $query->where('storage_disk', $filters['storage_disk']);
        }
        if ($filters['verification_status'] !== '' && VerificationStatus::tryFrom($filters['verification_status'])) {
            $query->where('verification_status', $filters['verification_status']);
        }

        return $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * @return array<string, string>
     */
    private function statusOptions(): array
    {
        $options = [];
        foreach (BackupStatus::cases() as $status) {
            $options[$status->value] = $status->label();
        }

        return $options;
    }

    private function dateOrNull(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }
}
