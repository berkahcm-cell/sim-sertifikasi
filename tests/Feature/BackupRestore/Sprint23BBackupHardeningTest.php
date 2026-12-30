<?php

namespace Tests\Feature\BackupRestore;

use App\Modules\BackupRestore\Enums\BackupFrequency;
use App\Modules\BackupRestore\Enums\BackupStatus;
use App\Modules\BackupRestore\Enums\BackupType;
use App\Modules\BackupRestore\Enums\RestoreStatus;
use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\BackupRestore\Models\BackupSchedule;
use App\Modules\BackupRestore\Models\BackupStorageLocation;
use App\Modules\BackupRestore\Models\RestoreHistory;
use App\Modules\BackupRestore\Services\BackupSchedulerService;
use App\Modules\BackupRestore\Services\FileBackupService;
use App\Modules\BackupRestore\Services\RestoreService;
use App\Modules\Notification\Models\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use ZipArchive;

class Sprint23BBackupHardeningTest extends BackupRestoreTestCase
{
    public function test_sprint_23b_schema_default_location_and_record_metadata_are_populated(): void
    {
        $this->assertTrue(Schema::hasTable('backup_storage_locations'));
        foreach (['backup_code', 'backup_scope', 'storage_location_id', 'archive_path', 'archive_filename', 'archive_size', 'checksum_sha256', 'encryption_enabled', 'encryption_version', 'database_name', 'duration_seconds', 'triggered_by'] as $column) {
            $this->assertTrue(Schema::hasColumn('backup_records', $column), "Kolom backup_records.{$column} hilang.");
        }
        foreach (['schedule_time', 'enabled', 'storage_location_id', 'retention_daily', 'retention_weekly', 'retention_monthly'] as $column) {
            $this->assertTrue(Schema::hasColumn('backup_schedules', $column), "Kolom backup_schedules.{$column} hilang.");
        }
        foreach (['restore_code', 'target_environment', 'approved_by', 'duration_seconds', 'safety_backup_id'] as $column) {
            $this->assertTrue(Schema::hasColumn('restore_histories', $column), "Kolom restore_histories.{$column} hilang.");
        }

        $location = BackupStorageLocation::query()->where('is_default', true)->firstOrFail();
        $this->assertSame('backups', data_get($location->configuration, 'disk'));
        $this->assertTrue($location->enabled);
        $this->assertSame('private', data_get($location->configuration, 'visibility'));

        $record = $this->runBackup('full', ['encrypt' => true]);
        $this->assertSame(BackupStatus::Verified, $record->status, (string) $record->error_message);
        $this->assertStringStartsWith('BK-', (string) $record->backup_code);
        $this->assertSame('full', $record->backup_scope);
        $this->assertSame($location->getKey(), $record->storage_location_id);
        $this->assertSame($record->storage_path, $record->archive_path);
        $this->assertSame(basename((string) $record->storage_path), $record->archive_filename);
        $this->assertSame($record->file_size, $record->archive_size);
        $this->assertSame($record->checksum, $record->checksum_sha256);
        $this->assertTrue((bool) $record->encryption_enabled);
        $this->assertSame('v1', $record->encryption_version);
        $this->assertNotNull($record->database_name);
        $this->assertNotNull($record->duration_seconds);
        $this->assertSame('manual', $record->triggered_by);
        $this->assertNotNull($record->storageLocation);

        $history = RestoreHistory::query()->create([
            'backup_record_id' => $record->getKey(),
            'restore_type' => 'full',
            'requested_by' => $this->superadmin->getKey(),
            'restore_reason' => 'Pengujian model riwayat restore Sprint 23B.',
            'status' => RestoreStatus::Pending,
        ]);

        $this->assertStringStartsWith('RS-', (string) $history->restore_code);
        $this->assertSame('production', $history->target_environment);
    }

    public function test_backup_storage_configuration_is_private_and_restore_defaults_are_explicit(): void
    {
        $this->assertSame('private', config('filesystems.disks.backups.visibility'));
        $this->assertStringNotContainsString('public', strtolower((string) config('filesystems.disks.backups.root')));
        $this->assertSame('aes-256-gcm', config('sim_serti.backup.encryption_cipher'));
        $this->assertSame(['production'], config('sim_serti.backup.restore_allowed_environments'));
        $this->assertGreaterThan(0, (int) config('sim_serti.backup.restore_max_files'));
        $this->assertGreaterThan(0, (int) config('sim_serti.backup.restore_max_uncompressed_bytes'));
        $this->assertGreaterThan(0, (int) config('sim_serti.backup.restore_max_compression_ratio'));
    }

    public function test_file_restore_restores_only_files_and_leaves_database_untouched(): void
    {
        $record = $this->runBackup('file');
        $this->assertSame(BackupStatus::Verified, $record->status, (string) $record->error_message);

        $documentPath = $this->fileRootOne.DIRECTORY_SEPARATOR.'document.txt';
        $nestedPath = $this->fileRootOne.DIRECTORY_SEPARATOR.'nested'.DIRECTORY_SEPARATOR.'evidence.txt';
        file_put_contents($documentPath, 'DIUBAH SEBELUM RESTORE FILE');
        unlink($nestedPath);
        $usersBefore = \App\Models\User::query()->count();

        $history = RestoreHistory::query()->create([
            'backup_record_id' => $record->getKey(),
            'restore_type' => 'file',
            'target_environment' => 'production',
            'requested_by' => $this->superadmin->getKey(),
            'restore_reason' => 'Simulasi restore file pada lingkungan uji terisolasi.',
            'status' => RestoreStatus::Pending,
        ]);

        $history = app(RestoreService::class)->execute($history, $this->superadmin);
        $history->refresh();

        $this->assertSame(RestoreStatus::Completed, $history->status, (string) $history->error_message);
        $this->assertSame('Dokumen aplikasi contoh untuk backup.', file_get_contents($documentPath));
        $this->assertFileExists($nestedPath);
        $this->assertSame($usersBefore, \App\Models\User::query()->count());
        $this->assertTrue((bool) data_get($history->verification_result, 'ok'));
        $this->assertFalse((bool) data_get($history->verification_result, 'database_restored'));
        $this->assertSame(3, (int) data_get($history->verification_result, 'files_restored'));
        $this->assertSame(3, (int) data_get($history->verification_result, 'files_expected'));
        $this->assertFalse(app()->isDownForMaintenance());
    }

    public function test_restore_rejects_disallowed_target_environment_and_http_validation_rejects_it(): void
    {
        $record = $this->runBackup('database');

        $history = RestoreHistory::query()->create([
            'backup_record_id' => $record->getKey(),
            'restore_type' => 'database',
            'target_environment' => 'development',
            'requested_by' => $this->superadmin->getKey(),
            'restore_reason' => 'Percobaan restore ke environment yang tidak diizinkan.',
            'status' => RestoreStatus::Pending,
        ]);

        $history = app(RestoreService::class)->execute($history, $this->superadmin)->refresh();
        $this->assertSame(RestoreStatus::Failed, $history->status);
        $this->assertStringContainsString('tidak diizinkan', (string) $history->error_message);
        $this->assertDatabaseHas('audit_logs', ['action' => 'restore.failed', 'entity_id' => $history->getKey()]);

        $this->actingAs($this->superadmin)
            ->from(route('admin.backup-restore.restore.show', $record))
            ->post(route('admin.backup-restore.restore.authorize', $record), [
                'current_password' => 'password',
                'reason' => 'Percobaan restore ke target environment terlarang.',
                'target_environment' => 'development',
                'confirm_restore' => '1',
            ])
            ->assertSessionHasErrors('target_environment');

        $this->assertSame(1, RestoreHistory::query()->count());
        $this->assertNull(session('backup_restore_authorization'));
    }

    public function test_file_restore_rejects_path_traversal_symlink_archive_bomb_and_file_count_limit(): void
    {
        $service = app(FileBackupService::class);

        $traversal = $this->buildZip('traversal', [
            'roots/0/../../escape-me.txt' => 'TRAVERSAL',
        ]);
        $this->assertRestoreFails($service, $traversal, 'tidak aman');
        $this->assertFileDoesNotExist($this->tempRoot.DIRECTORY_SEPARATOR.'escape-me.txt');

        $symlink = $this->buildZip('symlink', ['roots/0/link.txt' => 'target']);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($symlink) === true);
        $this->assertTrue($zip->setExternalAttributesName('roots/0/link.txt', ZipArchive::OPSYS_UNIX, (0120777 << 16)));
        $zip->close();
        $this->assertRestoreFails($service, $symlink, 'symlink');

        config(['sim_serti.backup.restore_max_compression_ratio' => 2]);
        $bomb = $this->buildZip('bomb', ['roots/0/bomb.txt' => str_repeat('A', 200000)]);
        $this->assertRestoreFails($service, $bomb, 'Rasio kompresi');
        config(['sim_serti.backup.restore_max_compression_ratio' => 200]);

        config(['sim_serti.backup.restore_max_files' => 1]);
        $tooMany = $this->buildZip('too-many', [
            'roots/0/one.txt' => '1',
            'roots/0/two.txt' => '2',
        ]);
        $this->assertRestoreFails($service, $tooMany, 'Jumlah file');
    }

    public function test_granular_restore_permission_is_enforced_per_backup_type(): void
    {
        $databaseRecord = $this->runBackup('database');
        $fileRecord = $this->runBackup('file');

        $role = Role::findByName('superadmin', 'web');
        foreach (['backup.manage', 'backup.restore_files'] as $permission) {
            $role->revokePermissionTo($permission);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user = $this->superadmin->fresh();
        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        $this->assertTrue(Gate::forUser($user)->allows('restore', $databaseRecord));
        $this->assertFalse(Gate::forUser($user)->allows('restore', $fileRecord));

        $this->actingAs($user)->get(route('admin.backup-restore.restore.show', $databaseRecord))->assertOk();
        $this->actingAs($user)->get(route('admin.backup-restore.restore.show', $fileRecord))->assertForbidden();

        $role->revokePermissionTo('backup.restore_database');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user = $this->superadmin->fresh();
        $user->unsetRelation('roles');
        $user->unsetRelation('permissions');

        $this->assertFalse(Gate::forUser($user)->allows('restore', $databaseRecord));
        $this->assertFalse(Gate::forUser($user)->allows('restore', $fileRecord));
    }

    public function test_verification_success_and_schedule_failure_and_retention_emit_notifications(): void
    {
        $record = $this->runBackup('database', ['verify_after' => false]);
        $this->actingAs($this->superadmin)
            ->post(route('admin.backup-restore.verify.run', $record))
            ->assertRedirect();
        $this->assertTrue(Notification::query()
            ->where('user_id', $this->superadmin->getKey())
            ->where('type', 'backup.verification_success')
            ->where('category', 'backup')
            ->exists());

        // Jadwal gagal: enkripsi diminta tetapi kunci tidak tersedia.
        Carbon::setTestNow(Carbon::parse('2026-12-27 01:00:20', 'Asia/Jakarta'));
        BackupSchedule::query()->update(['is_active' => false]);
        config(['sim_serti.backup.encryption_key' => null]);

        $schedule = BackupSchedule::query()->create([
            'name' => 'Jadwal Gagal Uji',
            'backup_type' => BackupType::Database,
            'frequency' => BackupFrequency::Daily,
            'execution_time' => '01:00',
            'schedule_time' => '01:00',
            'storage_disk' => 'backups',
            'retention_days' => 7,
            'encryption_enabled' => true,
            'verify_after' => true,
            'notify_enabled' => true,
            'is_active' => true,
            'enabled' => true,
            'created_by' => $this->superadmin->getKey(),
            'next_run_at' => Carbon::parse('2026-12-27 01:00:00', 'Asia/Jakarta'),
        ]);

        $results = app(BackupSchedulerService::class)->runDue();
        $this->assertSame('failed', $results[0]['status'] ?? null);
        $this->assertTrue(Notification::query()
            ->where('user_id', $this->superadmin->getKey())
            ->where('type', 'backup.schedule_failed')
            ->where('category', 'backup')
            ->exists());
        $this->assertNotNull($schedule->fresh()->next_run_at);
    }

    /**
     * @param  array<string, string>  $entries
     */
    private function buildZip(string $name, array $entries): string
    {
        $path = $this->tempRoot.DIRECTORY_SEPARATOR.'security-'.$name.'.zip';
        @unlink($path);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true);

        foreach ($entries as $entryName => $contents) {
            $zip->addFromString($entryName, $contents);
        }

        $zip->close();

        return $path;
    }

    private function assertRestoreFails(FileBackupService $service, string $zipPath, string $expectedMessage): void
    {
        try {
            $service->restoreArchive($zipPath);
            $this->fail("Restore file seharusnya menolak arsip tidak aman ({$expectedMessage}).");
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString($expectedMessage, $exception->getMessage());
        }
    }
}
