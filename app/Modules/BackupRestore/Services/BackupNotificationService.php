<?php

namespace App\Modules\BackupRestore\Services;

use App\Models\User;
use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\BackupRestore\Models\BackupSchedule;
use App\Modules\BackupRestore\Models\RestoreHistory;
use App\Modules\Notifications\Services\NotificationService;
use Illuminate\Support\Facades\Route;
use Throwable;

class BackupNotificationService
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function backupSucceeded(BackupRecord $record): void
    {
        $this->toViewers(
            'backup.success',
            'Backup berhasil',
            sprintf(
                'Backup "%s" (%s) berhasil dibuat dengan ukuran %s dan status %s.',
                $record->backup_name,
                $record->backup_type?->label() ?? '-',
                $record->humanSize(),
                $record->status?->label() ?? '-',
            ),
            [
                'backup_id' => $record->getKey(),
                'backup_uuid' => $record->backup_uuid,
                'backup_type' => $record->backup_type?->value,
                'status' => $record->status?->value,
                'file_size' => $record->file_size,
            ],
            $this->routeOrNull('admin.backup-restore.history.index'),
            'backup.success:'.$record->backup_uuid,
        );
    }

    public function backupFailed(BackupRecord $record, ?string $reason = null): void
    {
        $this->toViewers(
            'backup.failed',
            'Backup gagal',
            sprintf(
                'Backup "%s" (%s) gagal. %s',
                $record->backup_name,
                $record->backup_type?->label() ?? '-',
                $this->safeError($reason ?? $record->error_message),
            ),
            [
                'backup_id' => $record->getKey(),
                'backup_uuid' => $record->backup_uuid,
                'backup_type' => $record->backup_type?->value,
                'status' => 'failed',
            ],
            $this->routeOrNull('admin.backup-restore.history.index'),
            'backup.failed:'.$record->backup_uuid,
        );
    }

    public function verificationSucceeded(BackupRecord $record): void
    {
        $this->toViewers(
            'backup.verification_success',
            'Verifikasi backup berhasil',
            sprintf(
                'Backup "%s" (%s) lolos verifikasi integritas. Checksum, manifest, dan komponen sesuai.',
                $record->backup_name,
                $record->backup_type?->label() ?? '-',
            ),
            [
                'backup_id' => $record->getKey(),
                'backup_uuid' => $record->backup_uuid,
                'verification_status' => 'verified',
            ],
            $this->routeOrNull('admin.backup.history.show', ['backupRecord' => $record->getKey()])
                ?? $this->routeOrNull('admin.backup-restore.history.show', ['backupRecord' => $record->getKey()]),
            'backup.verification_success:'.$record->backup_uuid,
        );
    }

    public function scheduleFailed(BackupSchedule $schedule, ?string $reason = null): void
    {
        $this->toViewers(
            'backup.schedule_failed',
            'Jadwal backup gagal dijalankan',
            sprintf(
                'Jadwal "%s" (%s) gagal dijalankan. %s',
                $schedule->name,
                $schedule->backup_type?->label() ?? '-',
                $this->safeError($reason ?? 'Periksa konfigurasi database, storage, dan log aplikasi.'),
            ),
            [
                'schedule_id' => $schedule->getKey(),
                'status' => 'failed',
            ],
            $this->routeOrNull('admin.backup.schedules.index') ?? $this->routeOrNull('admin.backup-restore.schedules.index'),
            'backup.schedule_failed:'.$schedule->getKey().':'.now()->format('YmdHi'),
        );
    }

    public function retentionPruned(int $deleted, int $skipped): void
    {
        $this->toViewers(
            'backup.retention_pruned',
            'Retensi backup dijalankan',
            sprintf('Retensi backup menghapus %d arsip kedaluwarsa dan melewati %d arsip yang dilindungi/aktif.', $deleted, $skipped),
            [
                'deleted' => $deleted,
                'skipped' => $skipped,
            ],
            $this->routeOrNull('admin.backup.retention.index') ?? $this->routeOrNull('admin.backup-restore.retention.index'),
            'backup.retention_pruned:'.now()->format('Y-m-d-H'),
        );
    }

    public function verificationFailed(BackupRecord $record, ?string $reason = null): void
    {
        $this->toViewers(
            'backup.verification_failed',
            'Verifikasi backup gagal',
            sprintf(
                'Backup "%s" tidak dapat diverifikasi. %s',
                $record->backup_name,
                $this->safeError($reason ?? $record->verification_message),
            ),
            [
                'backup_id' => $record->getKey(),
                'backup_uuid' => $record->backup_uuid,
                'verification_status' => 'failed',
            ],
            $this->routeOrNull('admin.backup-restore.verify.index'),
            'backup.verification_failed:'.$record->backup_uuid,
        );
    }

    /**
     * @param  array<string, mixed>  $stats
     */
    public function storageNearFull(string $disk, array $stats): void
    {
        $this->toViewers(
            'backup.storage_near_full',
            'Penyimpanan backup hampir penuh',
            sprintf(
                'Penyimpanan backup "%s" hampir penuh (penggunaan %s%%, sisa %s). Segera salin arsip ke lokasi lain atau kosongkan backup lama yang tidak dilindungi.',
                $disk,
                $stats['usage_percent'] ?? '-',
                app(BackupStorageService::class)->humanBytes(isset($stats['capacity_free']) ? (int) $stats['capacity_free'] : null),
            ),
            [
                'storage_disk' => $disk,
                'usage_percent' => $stats['usage_percent'] ?? null,
                'capacity_free' => $stats['capacity_free'] ?? null,
            ],
            $this->routeOrNull('admin.backup-restore.storage.index'),
            'backup.storage_near_full:'.$disk.':'.now()->format('Y-m-d-H'),
        );
    }

    public function scheduleMissed(BackupSchedule $schedule, ?string $expectedAt = null): void
    {
        $this->toViewers(
            'backup.schedule_missed',
            'Jadwal backup tidak berjalan tepat waktu',
            sprintf(
                'Jadwal "%s" (%s) terlewat pada %s. Periksa layanan scheduler/queue dan segera jalankan backup.',
                $schedule->name,
                $schedule->backup_type?->label() ?? '-',
                $expectedAt ?? $schedule->next_run_at?->format('d-m-Y H:i').' WIB',
            ),
            [
                'schedule_id' => $schedule->getKey(),
                'expected_at' => $expectedAt,
            ],
            $this->routeOrNull('admin.backup-restore.schedules.index'),
            'backup.schedule_missed:'.$schedule->getKey().':'.($expectedAt ?? $schedule->next_run_at?->timestamp ?? ''),
        );
    }

    public function restoreStarted(RestoreHistory $history): void
    {
        $this->toViewers(
            'restore.started',
            'Restore dimulai',
            sprintf(
                'Restore %s untuk backup #%s dimulai oleh %s. Aplikasi masuk mode pemeliharaan selama proses restore.',
                $history->restore_type,
                $history->backup_record_id,
                $history->requester?->name ?? 'Superadmin',
            ),
            [
                'restore_history_id' => $history->getKey(),
                'backup_record_id' => $history->backup_record_id,
                'restore_type' => $history->restore_type,
                'status' => 'running',
            ],
            $this->routeOrNull('admin.backup-restore.restore-history.index'),
            'restore.started:'.$history->getKey(),
        );
    }

    public function restoreSucceeded(RestoreHistory $history): void
    {
        $this->toViewers(
            'restore.success',
            'Restore berhasil',
            sprintf(
                'Restore %s dari backup #%s selesai dan verifikasi pasca-restore berhasil. Aplikasi kembali aktif.',
                $history->restore_type,
                $history->backup_record_id,
            ),
            [
                'restore_history_id' => $history->getKey(),
                'backup_record_id' => $history->backup_record_id,
                'restore_type' => $history->restore_type,
                'status' => 'completed',
            ],
            $this->routeOrNull('admin.backup-restore.restore-history.index'),
            'restore.success:'.$history->getKey(),
        );
    }

    public function restoreFailed(RestoreHistory $history, ?string $reason = null): void
    {
        $this->toViewers(
            'restore.failed',
            'Restore gagal',
            sprintf(
                'Restore %s dari backup #%s gagal. %s',
                $history->restore_type,
                $history->backup_record_id,
                $this->safeError($reason ?? $history->error_message),
            ),
            [
                'restore_history_id' => $history->getKey(),
                'backup_record_id' => $history->backup_record_id,
                'restore_type' => $history->restore_type,
                'status' => 'failed',
            ],
            $this->routeOrNull('admin.backup-restore.restore-history.index'),
            'restore.failed:'.$history->getKey(),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function toViewers(
        string $type,
        string $title,
        string $message,
        array $data,
        ?string $url,
        string $eventKey,
    ): void {
        try {
            $users = User::query()
                ->where('is_active', true)
                ->permission('backup.view')
                ->get();

            foreach ($users as $user) {
                $this->notifications->notify(
                    $user,
                    $type,
                    $title,
                    $this->safeError($message, 500),
                    $data,
                    $url,
                    'backup',
                    null,
                    $eventKey,
                );
            }
        } catch (Throwable) {
            // Kegagalan notifikasi tidak boleh membatalkan proses backup/restore.
        }
    }

    private function safeError(?string $message, int $limit = 300): string
    {
        $message = trim((string) $message);
        $secrets = array_filter([
            (string) config('sim_serti.backup.encryption_key', ''),
            (string) config('database.connections.pgsql.password', ''),
            (string) config('database.connections.'.config('database.default').'.password', ''),
        ], static fn (string $value): bool => strlen($value) >= 4);

        foreach ($secrets as $secret) {
            $message = str_replace($secret, '***', $message);
        }

        $message = preg_replace('/(password|passwd|secret|token|key)\s*[=:]\s*[^\s,;]+/i', '$1=***', $message) ?? $message;
        $message = preg_replace('/\s+/', ' ', $message) ?? $message;

        return mb_substr($message, 0, $limit);
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private function routeOrNull(string $route, array $parameters = []): ?string
    {
        if (! Route::has($route)) {
            return null;
        }

        try {
            return route($route, $parameters);
        } catch (Throwable) {
            return null;
        }
    }
}
