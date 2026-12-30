<?php

namespace Tests\Feature\BackupRestore;

use App\Modules\BackupRestore\Enums\BackupStatus;
use App\Modules\BackupRestore\Enums\BackupType;
use App\Modules\BackupRestore\Enums\RestoreStatus;
use App\Modules\BackupRestore\Enums\VerificationStatus;
use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\BackupRestore\Models\BackupSchedule;
use App\Modules\BackupRestore\Models\RestoreHistory;
use App\Modules\BackupRestore\Services\BackupSettingsService;
use App\Modules\BackupRestore\Services\RetentionService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class BackupRetentionTest extends BackupRestoreTestCase
{
    public function test_default_retention_policy_is_7_28_365_and_manual_zero(): void
    {
        $retention = app(BackupSettingsService::class)->retention();

        $this->assertSame([
            'daily_days' => 7,
            'weekly_days' => 28,
            'monthly_days' => 365,
            'manual_days' => 0,
        ], $retention);
    }

    public function test_retention_prunes_expired_unprotected_and_keeps_protected_active_and_recent(): void
    {
        $expired = $this->makeRecord('Expired Hapus', now()->subDays(40), [
            'retention_days' => 7,
            'completed_at' => now()->subDays(40),
        ]);
        $protected = $this->makeRecord('Expired Protected', now()->subDays(35), [
            'is_protected' => true,
            'retention_days' => 7,
            'completed_at' => now()->subDays(35),
        ]);
        $activeRestore = $this->makeRecord('Expired Active Restore', now()->subDays(30), [
            'retention_days' => 7,
            'completed_at' => now()->subDays(30),
        ]);
        $recent = $this->makeRecord('Masih Baru', now()->subDay(), [
            'retention_days' => 7,
            'completed_at' => now()->subDay(),
        ]);

        RestoreHistory::query()->create([
            'backup_record_id' => $activeRestore->getKey(),
            'restore_type' => 'database',
            'requested_by' => $this->superadmin->getKey(),
            'restore_reason' => 'Restore sedang berlangsung untuk pengujian retensi.',
            'status' => RestoreStatus::Pending,
        ]);

        $expiredPath = (string) $expired->storage_path;
        $result = app(RetentionService::class)->prune($this->superadmin);

        $this->assertSame(1, $result['deleted']);

        $this->assertSoftDeleted('backup_records', ['id' => $expired->getKey()]);
        $this->assertFalse(Storage::disk('backups')->exists($expiredPath));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'retention.delete',
            'entity_type' => 'backup_record',
            'entity_id' => $expired->getKey(),
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'backup.retention.run']);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->superadmin->getKey(),
            'type' => 'backup.retention_pruned',
            'category' => 'backup',
        ]);

        $this->assertDatabaseHas('backup_records', ['id' => $protected->getKey()]);
        $this->assertDatabaseHas('backup_records', ['id' => $activeRestore->getKey()]);
        $this->assertDatabaseHas('backup_records', ['id' => $recent->getKey()]);

        $reasons = collect($result['items'])->mapWithKeys(static fn (array $item): array => [$item['id'] => $item['reason'] ?? null]);
        $this->assertSame('protected', $reasons[$protected->getKey()] ?? null);
        $this->assertSame('active_restore', $reasons[$activeRestore->getKey()] ?? null);
        $this->assertSame('deleted', $reasons[$expired->getKey()] ?? null);
    }

    public function test_retention_never_deletes_the_last_valid_backup(): void
    {
        $onlyUsable = $this->makeRecord('Satu-satunya Valid', now()->subDays(90), [
            'retention_days' => 7,
            'completed_at' => now()->subDays(90),
        ]);
        $failed = $this->makeRecord('Backup Gagal Lama', now()->subDays(80), [
            'retention_days' => 7,
            'completed_at' => now()->subDays(80),
            'status' => BackupStatus::Failed,
            'verification_status' => VerificationStatus::Failed,
        ]);

        $result = app(RetentionService::class)->prune($this->superadmin);

        $this->assertSame(1, $result['deleted']);
        $this->assertDatabaseHas('backup_records', ['id' => $onlyUsable->getKey()]);
        $this->assertSoftDeleted('backup_records', ['id' => $failed->getKey()]);

        $reasons = collect($result['items'])->mapWithKeys(static fn (array $item): array => [$item['id'] => $item['reason'] ?? null]);
        $this->assertSame('last_valid_backup', $reasons[$onlyUsable->getKey()] ?? null);
    }

    public function test_manual_delete_blocks_protected_active_and_last_valid_backup(): void
    {
        $service = app(RetentionService::class);

        $lastValid = $this->makeRecord('Valid Tunggal', now()->subDay(), [
            'is_protected' => false,
        ]);

        try {
            $service->deleteManual($lastValid, $this->superadmin);
            $this->fail('Backup valid terakhir seharusnya tidak dapat dihapus.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('satu-satunya backup valid', $exception->getMessage());
        }

        $second = $this->makeRecord('Valid Kedua', now()->subHour(), ['is_protected' => false]);

        $protected = $this->makeRecord('Protected Manual', now()->subHours(2), ['is_protected' => true]);
        try {
            $service->deleteManual($protected, $this->superadmin);
            $this->fail('Backup protected seharusnya tidak dapat dihapus manual.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('dilindungi', $exception->getMessage());
        }

        RestoreHistory::query()->create([
            'backup_record_id' => $second->getKey(),
            'restore_type' => 'database',
            'requested_by' => $this->superadmin->getKey(),
            'restore_reason' => 'Restore aktif untuk pengujian larangan hapus.',
            'status' => RestoreStatus::Running,
        ]);
        try {
            $service->deleteManual($second, $this->superadmin);
            $this->fail('Backup yang sedang direstore tidak boleh dihapus.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('proses restore', $exception->getMessage());
        }

        // Setelah restore aktif selesai, backup kedua dapat dihapus karena masih ada backup valid lain.
        RestoreHistory::query()->update(['status' => RestoreStatus::Completed->value, 'completed_at' => now()]);
        $path = (string) $second->storage_path;
        $service->deleteManual($second, $this->superadmin);
        $this->assertSoftDeleted('backup_records', ['id' => $second->getKey()]);
        $this->assertFalse(Storage::disk('backups')->exists($path));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'backup.delete',
            'entity_id' => $second->getKey(),
        ]);
    }

    public function test_http_delete_requires_confirmation_name_and_toggle_protection(): void
    {
        $first = $this->makeRecord('Valid Pertama', now()->subHour());
        $second = $this->makeRecord('Backup Akan Dihapus', now()->subMinutes(30));

        $this->actingAs($this->superadmin)
            ->from(route('admin.backup-restore.history.index'))
            ->delete(route('admin.backup-restore.history.destroy', $second), [
                'confirm_name' => 'Nama Salah',
            ])
            ->assertRedirect(route('admin.backup-restore.history.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('backup_records', ['id' => $second->getKey()]);

        $this->actingAs($this->superadmin)
            ->post(route('admin.backup-restore.history.protect', $second))
            ->assertRedirect()->assertSessionHas('success');
        $this->assertTrue($second->fresh()->is_protected);
        $this->assertDatabaseHas('audit_logs', ['action' => 'backup.protect', 'entity_id' => $second->getKey()]);

        $this->actingAs($this->superadmin)
            ->delete(route('admin.backup-restore.history.destroy', $second), [
                'confirm_name' => $second->backup_name,
            ])
            ->assertRedirect(route('admin.backup-restore.history.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('backup_records', ['id' => $second->getKey()]);

        $this->actingAs($this->superadmin)
            ->post(route('admin.backup-restore.history.protect', $second))
            ->assertRedirect();
        $this->assertFalse($second->fresh()->is_protected);

        $this->actingAs($this->superadmin)
            ->delete(route('admin.backup-restore.history.destroy', $second), [
                'confirm_name' => $second->backup_name,
            ])
            ->assertRedirect(route('admin.backup-restore.history.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('backup_records', ['id' => $second->getKey()]);
        $this->assertDatabaseHas('backup_records', ['id' => $first->getKey()]);
    }

    public function test_retention_update_syncs_schedules_and_prune_endpoint_runs_with_audit(): void
    {
        $this->actingAs($this->superadmin)
            ->put(route('admin.backup-restore.retention.update'), [
                'daily_days' => 10,
                'weekly_days' => 35,
                'monthly_days' => 400,
                'manual_days' => 14,
            ])
            ->assertRedirect(route('admin.backup-restore.retention.index'))
            ->assertSessionHas('success');

        $settings = app(BackupSettingsService::class);
        $this->assertSame(['daily_days' => 10, 'weekly_days' => 35, 'monthly_days' => 400, 'manual_days' => 14], $settings->retention());
        $this->assertSame(10, BackupSchedule::query()->where('frequency', 'daily')->value('retention_days'));
        $this->assertSame(35, BackupSchedule::query()->where('frequency', 'weekly')->value('retention_days'));
        $this->assertSame(400, BackupSchedule::query()->where('frequency', 'monthly')->value('retention_days'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'backup.retention.update']);

        $this->makeRecord('Manual Lama Dihapus', now()->subDays(20), [
            'retention_days' => null,
            'trigger_type' => 'manual',
            'completed_at' => now()->subDays(20),
        ]);
        $this->makeRecord('Manual Baru Disimpan', now()->subDays(5), [
            'retention_days' => null,
            'trigger_type' => 'manual',
            'completed_at' => now()->subDays(5),
        ]);

        $this->actingAs($this->superadmin)
            ->post(route('admin.backup-restore.retention.prune'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSoftDeleted('backup_records', ['backup_name' => 'Manual Lama Dihapus']);
        $this->assertDatabaseHas('backup_records', ['backup_name' => 'Manual Baru Disimpan']);

        $this->actingAs($this->adminLsp)
            ->put(route('admin.backup-restore.retention.update'), [
                'daily_days' => 1,
                'weekly_days' => 1,
                'monthly_days' => 1,
                'manual_days' => 1,
            ])
            ->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeRecord(string $name, \DateTimeInterface $createdAt, array $attributes = []): BackupRecord
    {
        $uuid = (string) Str::uuid();
        $path = 'backups/tests/'.$uuid.'.zip';
        Storage::disk('backups')->put($path, 'dummy-backup-'.$uuid);
        Storage::disk('backups')->put($path.'.manifest.json', '{}');

        $defaults = [
            'backup_uuid' => $uuid,
            'backup_name' => $name,
            'backup_type' => BackupType::Database,
            'storage_disk' => 'backups',
            'storage_path' => $path,
            'file_size' => 128,
            'checksum' => hash('sha256', 'dummy-backup-'.$uuid),
            'encryption_status' => 'none',
            'manifest_path' => $path.'.manifest.json',
            'application_version' => (string) config('sim_serti.version'),
            'database_version' => 'PostgreSQL 14.5',
            'status' => BackupStatus::Verified,
            'verification_status' => VerificationStatus::Verified,
            'is_protected' => false,
            'created_by' => $this->superadmin->getKey(),
            'trigger_type' => 'manual',
            'retention_days' => 7,
            'started_at' => $createdAt,
            'completed_at' => $createdAt,
            'verified_at' => $createdAt,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ];

        $record = new BackupRecord;
        $record->forceFill(array_merge($defaults, $attributes));
        $record->save();

        return $record->fresh();
    }
}
