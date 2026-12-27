<?php

namespace Tests\Feature\BackupRestore;

use App\Modules\BackupRestore\Enums\BackupStatus;
use App\Modules\BackupRestore\Enums\VerificationStatus;
use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\BackupRestore\Services\BackupSettingsService;
use App\Modules\BackupRestore\Services\BackupStorageService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BackupStorageTest extends BackupRestoreTestCase
{
    public function test_storage_service_reports_local_status_statistics_and_unconfigured_external_storage(): void
    {
        /** @var BackupStorageService $storage */
        $storage = app(BackupStorageService::class);
        $this->assertSame(['backups', 'backup_external', 'backup_object'], array_keys($storage->diskOptions()));

        $local = $storage->status('backups');
        $this->assertTrue($local['configured']);
        $this->assertTrue($local['connected'], (string) $local['message']);
        $this->assertStringContainsString('storage/app/backups', (string) $local['path']);
        $this->assertNotNull($local['free_bytes']);

        $external = $storage->status('backup_external');
        $this->assertFalse($external['configured']);
        $this->assertFalse($external['connected']);
        $this->assertStringContainsString('belum dikonfigurasi', $external['message']);

        $record = $this->makeStoredRecord(2048, now()->subMinutes(10));
        $this->makeStoredRecord(1024, now()->subMinutes(5));

        $stats = $storage->statistics('backups');
        $this->assertSame(2, $stats['total_backups']);
        $this->assertSame(3072, $stats['total_size']);
        $this->assertNotNull($stats['last_backup_at']);
        $this->assertNotNull($stats['capacity_free']);
        $this->assertSame(['total_backups' => 2, 'total_size' => 3072], $storage->aggregateStatistics());

        // Disk tidak dikenal ditolak.
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Lokasi penyimpanan backup tidak dikenal');
        $storage->disk('public');
    }

    public function test_storage_index_displays_locations_capacity_status_and_recommendation(): void
    {
        $this->makeStoredRecord(4096, now()->subMinutes(2));

        $this->actingAs($this->superadmin)
            ->get(route('admin.backup-restore.storage.index'))
            ->assertOk()
            ->assertSee('Pengaturan Penyimpanan Backup')
            ->assertSee('Local Backup Storage (privat)')
            ->assertSee('External Storage (S3-compatible)')
            ->assertSee('storage/app/backups')
            ->assertSee('Rekomendasi salinan off-server')
            ->assertSee('Belum dikonfigurasi')
            ->assertSee('Terhubung')
            ->assertSee('Simpan salinan arsip di lokasi/server terpisah');

        $this->actingAs($this->adminLsp)
            ->get(route('admin.backup-restore.storage.index'))
            ->assertForbidden();
    }

    public function test_storage_settings_update_and_connection_test_are_audited(): void
    {
        $this->actingAs($this->superadmin)
            ->put(route('admin.backup-restore.storage.update'), [
                'default_disk' => 'backups',
                'capacity_warning_percent' => 90,
                'encryption_default' => '0',
                'verify_after_default' => '1',
            ])
            ->assertRedirect(route('admin.backup-restore.storage.index'))
            ->assertSessionHas('success');

        $settings = app(BackupSettingsService::class)->storage();
        $this->assertSame('backups', $settings['default_disk']);
        $this->assertSame(90, $settings['capacity_warning_percent']);
        $this->assertFalse($settings['encryption_default']);
        $this->assertTrue($settings['verify_after_default']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'backup.storage.update']);

        $this->actingAs($this->superadmin)
            ->put(route('admin.backup-restore.storage.update'), [
                'default_disk' => 'backups',
                'capacity_warning_percent' => 80,
                'encryption_default' => '1',
                'verify_after_default' => '0',
            ])
            ->assertRedirect(route('admin.backup-restore.storage.index'));

        $settings = app(BackupSettingsService::class)->storage();
        $this->assertSame(80, $settings['capacity_warning_percent']);
        $this->assertTrue($settings['encryption_default']);
        $this->assertFalse($settings['verify_after_default']);

        // Validasi rentang kapasitas dan disk.
        $this->actingAs($this->superadmin)
            ->from(route('admin.backup-restore.storage.index'))
            ->put(route('admin.backup-restore.storage.update'), [
                'default_disk' => 'tidak-ada',
                'capacity_warning_percent' => 10,
            ])
            ->assertSessionHasErrors(['default_disk', 'capacity_warning_percent']);

        // Uji koneksi lokal berhasil.
        $this->actingAs($this->superadmin)
            ->from(route('admin.backup-restore.storage.index'))
            ->post(route('admin.backup-restore.storage.test'), ['disk' => 'backups'])
            ->assertRedirect(route('admin.backup-restore.storage.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('audit_logs', ['action' => 'backup.storage.test']);

        // Uji koneksi storage eksternal yang belum dikonfigurasi gagal dengan pesan aman.
        $this->actingAs($this->superadmin)
            ->from(route('admin.backup-restore.storage.index'))
            ->post(route('admin.backup-restore.storage.test'), ['disk' => 'backup_external'])
            ->assertRedirect(route('admin.backup-restore.storage.index'))
            ->assertSessionHas('error');

        // Disk di luar daftar ditolak validasi.
        $this->actingAs($this->superadmin)
            ->from(route('admin.backup-restore.storage.index'))
            ->post(route('admin.backup-restore.storage.test'), ['disk' => 'public'])
            ->assertSessionHasErrors('disk');

        $this->actingAs($this->adminLsp)
            ->put(route('admin.backup-restore.storage.update'), [
                'default_disk' => 'backups',
                'capacity_warning_percent' => 70,
            ])
            ->assertForbidden();

        $this->actingAs($this->adminLsp)
            ->post(route('admin.backup-restore.storage.test'), ['disk' => 'backups'])
            ->assertForbidden();
    }

    private function makeStoredRecord(int $size, \DateTimeInterface $completedAt): BackupRecord
    {
        $uuid = (string) Str::uuid();
        $path = 'backups/tests/'.$uuid.'.zip';
        Storage::disk('backups')->put($path, 'storage-test-'.$uuid);

        $record = new BackupRecord;
        $record->forceFill([
            'backup_uuid' => $uuid,
            'backup_name' => 'Storage Test '.$uuid,
            'backup_type' => 'database',
            'storage_disk' => 'backups',
            'storage_path' => $path,
            'file_size' => $size,
            'checksum' => hash('sha256', 'storage-test-'.$uuid),
            'encryption_status' => 'none',
            'status' => BackupStatus::Verified,
            'verification_status' => VerificationStatus::Verified,
            'created_by' => $this->superadmin->getKey(),
            'trigger_type' => 'manual',
            'completed_at' => $completedAt,
            'verified_at' => $completedAt,
            'created_at' => $completedAt,
            'updated_at' => $completedAt,
        ]);
        $record->save();

        return $record->fresh();
    }
}
