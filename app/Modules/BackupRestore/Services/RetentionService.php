<?php

namespace App\Modules\BackupRestore\Services;

use App\Models\User;
use App\Modules\BackupRestore\Enums\BackupStatus;
use App\Modules\BackupRestore\Enums\VerificationStatus;
use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\BackupRestore\Models\RestoreHistory;
use App\Modules\UserManagement\Services\AuditLogService;
use RuntimeException;

class RetentionService
{
    public function __construct(
        private readonly BackupSettingsService $settings,
        private readonly BackupStorageService $storage,
        private readonly AuditLogService $audit,
        private readonly BackupNotificationService $notifications,
    ) {}

    /**
     * @return array{deleted: int, skipped: int, items: list<array{id: int, name: string, reason?: string}>}
     */
    public function prune(?User $actor = null): array
    {
        $settings = $this->settings->retention();
        $deleted = 0;
        $skipped = 0;
        $items = [];
        $activeRestoreIds = $this->activeRestoreBackupIds();

        $records = BackupRecord::query()
            ->whereIn('status', [
                BackupStatus::Completed->value,
                BackupStatus::Verified->value,
                BackupStatus::Failed->value,
                BackupStatus::Corrupted->value,
                BackupStatus::Expired->value,
            ])
            ->whereNotNull('completed_at')
            ->orderBy('completed_at')
            ->orderBy('id')
            ->get();

        foreach ($records as $record) {
            $days = $this->retentionDaysFor($record, $settings);

            if ($days <= 0) {
                $skipped++;

                continue;
            }

            $cutoff = now()->subDays($days);
            $completedAt = $record->completed_at ?? $record->created_at;

            if (! $completedAt || $completedAt->greaterThan($cutoff)) {
                $skipped++;

                continue;
            }

            if ($record->is_protected) {
                $skipped++;
                $items[] = ['id' => $record->getKey(), 'name' => $record->backup_name, 'reason' => 'protected'];

                continue;
            }

            if (in_array($record->getKey(), $activeRestoreIds, true)) {
                $skipped++;
                $items[] = ['id' => $record->getKey(), 'name' => $record->backup_name, 'reason' => 'active_restore'];

                continue;
            }

            if ($record->isUsable() && $this->usableBackupCount() <= 1) {
                $skipped++;
                $items[] = ['id' => $record->getKey(), 'name' => $record->backup_name, 'reason' => 'last_valid_backup'];

                continue;
            }

            $record->status = BackupStatus::Expired;
            $record->save();

            $this->deleteRecordInternal($record, $actor, 'retention.delete');
            $deleted++;
            $items[] = ['id' => $record->getKey(), 'name' => $record->backup_name, 'reason' => 'deleted'];
        }

        if ($deleted > 0) {
            $this->audit->recordEvent(
                $actor,
                'backup.retention.run',
                'backup_record',
                null,
                null,
                ['deleted' => $deleted, 'skipped' => $skipped],
                'Kebijakan retensi backup dijalankan.',
            );
            $this->notifications->retentionPruned($deleted, $skipped);
        }

        return ['deleted' => $deleted, 'skipped' => $skipped, 'items' => $items];
    }

    public function deleteManual(BackupRecord $record, User $actor): void
    {
        if ($record->is_protected) {
            throw new RuntimeException('Backup dilindungi (protected). Lepas perlindungan sebelum menghapus.');
        }

        if (in_array($record->getKey(), $this->activeRestoreBackupIds(), true)) {
            throw new RuntimeException('Backup sedang digunakan dalam proses restore dan tidak dapat dihapus.');
        }

        if (in_array($record->status, [BackupStatus::Pending, BackupStatus::Running], true)) {
            throw new RuntimeException('Backup yang sedang berjalan tidak dapat dihapus.');
        }

        if ($record->isUsable() && $this->usableBackupCount() <= 1) {
            throw new RuntimeException('Backup ini adalah satu-satunya backup valid dan tidak boleh dihapus.');
        }

        $this->deleteRecordInternal($record, $actor, 'backup.delete');
    }

    public function toggleProtection(BackupRecord $record, User $actor): BackupRecord
    {
        $old = $record->is_protected;
        $record->is_protected = ! $old;
        $record->save();

        $this->audit->recordEvent(
            $actor,
            $record->is_protected ? 'backup.protect' : 'backup.unprotect',
            'backup_record',
            $record->getKey(),
            ['is_protected' => $old],
            ['is_protected' => $record->is_protected, 'backup_uuid' => $record->backup_uuid],
            $record->is_protected ? 'Backup ditandai protected.' : 'Perlindungan backup dilepas.',
        );

        return $record;
    }

    /**
     * @param  array<string, int>  $settings
     */
    private function retentionDaysFor(BackupRecord $record, array $settings): int
    {
        if ($record->retention_days !== null) {
            return (int) $record->retention_days;
        }

        if ($record->trigger_type === 'scheduled' && $record->schedule) {
            return (int) $record->schedule->retention_days;
        }

        if ($record->trigger_type === 'safety') {
            return max(1, (int) $settings['daily_days']);
        }

        return (int) ($settings['manual_days'] ?? 0);
    }

    /**
     * @return list<int>
     */
    private function activeRestoreBackupIds(): array
    {
        return RestoreHistory::query()
            ->whereIn('status', ['pending', 'running'])
            ->get(['backup_record_id', 'pre_restore_backup_id', 'safety_backup_id'])
            ->flatMap(static fn (RestoreHistory $history): array => array_filter([
                $history->backup_record_id,
                $history->pre_restore_backup_id,
                $history->safety_backup_id,
            ]))
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    private function usableBackupCount(): int
    {
        return BackupRecord::query()
            ->whereIn('status', [BackupStatus::Completed->value, BackupStatus::Verified->value])
            ->whereIn('verification_status', [VerificationStatus::Pending->value, VerificationStatus::Verified->value])
            ->count();
    }

    private function deleteRecordInternal(BackupRecord $record, ?User $actor, string $action): void
    {
        $metadata = [
            'backup_uuid' => $record->backup_uuid,
            'backup_name' => $record->backup_name,
            'backup_type' => $record->backup_type?->value,
            'storage_disk' => $record->storage_disk,
            'file_size' => $record->file_size,
            'status' => $record->status?->value,
            'trigger_type' => $record->trigger_type,
        ];

        $disk = $record->storage_disk;
        $path = $record->storage_path;
        $manifestPath = $record->manifest_path;
        $recordId = $record->getKey();

        $record->delete();

        if ($path && $path !== '') {
            $this->storage->delete($disk, $path);
        }
        if ($manifestPath && $manifestPath !== '') {
            $this->storage->delete($disk, $manifestPath);
        }

        $this->audit->recordEvent(
            $actor,
            $action,
            'backup_record',
            $recordId,
            null,
            $metadata,
            'Backup dihapus dari penyimpanan dan metadata.',
        );
    }
}
