<?php

namespace Tests\Feature\BackupRestore;

use App\Models\AuditLog;
use App\Modules\BackupRestore\Enums\BackupStatus;
use App\Modules\BackupRestore\Enums\BackupType;
use App\Modules\BackupRestore\Enums\VerificationStatus;
use App\Modules\BackupRestore\Services\BackupEncryptionService;
use App\Modules\BackupRestore\Services\BackupService;
use App\Modules\BackupRestore\Services\BackupVerifierService;
use App\Modules\Notification\Models\Notification;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

class BackupCreationTest extends BackupRestoreTestCase
{
    public function test_database_backup_completes_verified_with_valid_manifest_checksum_and_audit(): void
    {
        $record = $this->runBackup('database');

        $this->assertSame(BackupStatus::Verified, $record->status);
        $this->assertSame(VerificationStatus::Verified, $record->verification_status);
        $this->assertSame(BackupType::Database, $record->backup_type);
        $this->assertGreaterThan(0, $record->file_size);
        $this->assertNotNull($record->checksum);
        $this->assertStringStartsWith('backups/', (string) $record->storage_path);
        $this->assertStringEndsWith('.zip', (string) $record->storage_path);
        $this->assertTrue(Storage::disk('backups')->exists((string) $record->storage_path));
        $this->assertTrue(Storage::disk('backups')->exists((string) $record->manifest_path));

        $local = $this->storedArchivePath($record);
        $this->assertFileExists($local);
        $this->assertSame(hash_file('sha256', $local), $record->checksum);
        $this->assertSame(filesize($local), $record->file_size);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($local) === true);
        $manifestRaw = $zip->getFromName('manifest.json');
        $this->assertIsString($manifestRaw);
        $manifest = json_decode($manifestRaw, true, 512, JSON_THROW_ON_ERROR);
        $zip->close();

        $this->assertSame(1, $manifest['schema_version']);
        $this->assertSame($record->backup_uuid, $manifest['backup_uuid']);
        $this->assertSame('database', $manifest['backup_type']);
        $this->assertArrayHasKey('created_at', $manifest);
        $this->assertSame(config('sim_serti.version'), $manifest['application_version']);
        $this->assertStringContainsString('PostgreSQL', (string) $manifest['database_version']);
        $this->assertCount(1, $manifest['components']);
        $this->assertSame('database.dump', $manifest['components'][0]['path']);
        $this->assertSame('pg_dump_custom', $manifest['components'][0]['format']);
        $this->assertSame('verified', $manifest['verification_status']);

        /** @var BackupVerifierService $verifier */
        $verifier = app(BackupVerifierService::class);
        $this->assertSame($manifest['checksum'], $verifier->componentsChecksum($manifest['components']));

        $inspection = $verifier->inspect($record, true);
        $this->assertTrue($inspection['valid'], (string) ($inspection['error'] ?? ''));
        $this->assertTrue($inspection['checks']['file']['ok']);
        $this->assertTrue($inspection['checks']['checksum']['ok']);
        $this->assertTrue($inspection['checks']['manifest']['ok']);
        $this->assertTrue($inspection['checks']['components']['ok']);
        $this->assertTrue($inspection['checks']['compatibility']['ok']);

        $sidecar = json_decode(Storage::disk('backups')->get((string) $record->manifest_path), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame($record->checksum, $sidecar['package_checksum']);
        $this->assertSame($record->file_size, $sidecar['package_size']);
        $this->assertSame('backups', $sidecar['storage_disk']);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'backup.create',
            'entity_type' => 'backup_record',
            'entity_id' => $record->getKey(),
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'backup.completed',
            'entity_type' => 'backup_record',
            'entity_id' => $record->getKey(),
        ]);
        $this->assertTrue(AuditLog::query()->where('action', 'backup.completed')->exists());

        $this->assertTrue(Notification::query()
            ->where('user_id', $this->superadmin->getKey())
            ->where('type', 'backup.success')
            ->where('category', 'backup')
            ->exists());

        // Unduh backup dan catat audit.
        $download = $this->actingAs($this->superadmin)
            ->get(route('admin.backup-restore.history.download', $record));
        $download->assertOk();
        $download->assertDownload($record->backup_uuid.'.zip');
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'backup.download',
            'entity_type' => 'backup_record',
            'entity_id' => $record->getKey(),
        ]);
    }

    public function test_file_backup_packages_only_configured_files_and_excludes_temp(): void
    {
        $record = $this->runBackup('file');

        $this->assertSame(BackupStatus::Verified, $record->status, (string) $record->error_message);
        $this->assertSame(BackupType::File, $record->backup_type);

        $local = $this->storedArchivePath($record);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($local) === true);
        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('file', $manifest['backup_type']);
        $this->assertCount(1, $manifest['components']);
        $this->assertSame('files.zip', $manifest['components'][0]['path']);

        $filesZipPath = $this->tempRoot.DIRECTORY_SEPARATOR.'extracted-files.zip';
        file_put_contents($filesZipPath, (string) $zip->getFromName('files.zip'));
        $zip->close();

        $filesZip = new ZipArchive;
        $this->assertTrue($filesZip->open($filesZipPath) === true);
        $names = [];
        for ($i = 0; $i < $filesZip->numFiles; $i++) {
            $names[] = (string) $filesZip->getNameIndex($i);
        }
        $filesZip->close();

        $this->assertContains('roots/0/document.txt', $names);
        $this->assertContains('roots/0/nested/evidence.txt', $names);
        $this->assertContains('roots/1/public-example.txt', $names);
        $this->assertContains('roots.json', $names);
        $this->assertNotContains('roots/0/abaikan.tmp', $names);
        $this->assertNotContains('roots/0/.git/config', $names);

        $inspection = app(BackupVerifierService::class)->inspect($record, false);
        $this->assertTrue($inspection['valid'], (string) ($inspection['error'] ?? ''));
    }

    public function test_full_backup_contains_database_and_files_components(): void
    {
        $record = $this->runBackup('full');

        $this->assertSame(BackupStatus::Verified, $record->status, (string) $record->error_message);
        $this->assertSame(BackupType::Full, $record->backup_type);
        $this->assertCount(2, (array) data_get($record->metadata, 'components', []));
        $this->assertGreaterThanOrEqual(3, (int) data_get($record->metadata, 'file_count', 0));

        $local = $this->storedArchivePath($record);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($local) === true);
        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true, 512, JSON_THROW_ON_ERROR);
        $paths = array_column($manifest['components'], 'path');
        $zip->close();

        sort($paths);
        $this->assertSame(['database.dump', 'files.zip'], $paths);

        $inspection = app(BackupVerifierService::class)->inspect($record, true);
        $this->assertTrue($inspection['valid'], (string) ($inspection['error'] ?? ''));
    }

    public function test_encrypted_backup_uses_aes_gcm_and_never_stores_or_logs_the_key(): void
    {
        $record = $this->runBackup('full', ['encrypt' => true]);

        $this->assertSame(BackupStatus::Verified, $record->status);
        $this->assertStringEndsWith('.zip.enc', (string) $record->storage_path);
        $this->assertSame('encrypted', $record->encryption_status);
        $local = $this->storedArchivePath($record);
        $this->assertSame('SBR1', file_get_contents($local, false, null, 0, 4));
        $this->assertSame(hash_file('sha256', $local), $record->checksum);

        /** @var BackupEncryptionService $encryption */
        $encryption = app(BackupEncryptionService::class);
        $this->assertTrue($encryption->isEncryptedFile($local));
        $decrypted = $this->tempRoot.DIRECTORY_SEPARATOR.'decrypted.zip';
        $encryption->decryptFile($local, $decrypted);

        /** @var BackupVerifierService $verifier */
        $verifier = app(BackupVerifierService::class);
        $archive = $verifier->verifyArchive($decrypted, $record->backup_uuid, BackupType::Full);
        $this->assertTrue($archive['valid'], (string) ($archive['error'] ?? ''));
        $this->assertSame('aes-256-gcm', $archive['manifest']['encryption'] ?? null);
        $this->assertNotSame(hash_file('sha256', $decrypted), $record->checksum);

        // Kunci salah harus ditolak.
        config(['sim_serti.backup.encryption_key' => 'base64:'.base64_encode(random_bytes(32))]);
        try {
            $encryption->decryptFile($local, $this->tempRoot.DIRECTORY_SEPARATOR.'wrong.zip');
            $this->fail('Dekripsi dengan kunci salah seharusnya gagal.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('kunci enkripsi salah', $exception->getMessage());
        }
        config(['sim_serti.backup.encryption_key' => $this->encryptionKey]);

        // Kunci tidak boleh muncul di metadata, audit, notifikasi, atau sidecar.
        $keyBody = substr($this->encryptionKey, 7);
        $dbPassword = (string) config('database.connections.pgsql.password');
        $surfaces = [
            json_encode($record->fresh()->toArray()),
            (string) Storage::disk('backups')->get((string) $record->manifest_path),
            AuditLog::query()->get()->toJson(),
            Notification::query()->get()->toJson(),
        ];
        foreach ($surfaces as $surface) {
            $this->assertStringNotContainsString($this->encryptionKey, (string) $surface);
            $this->assertStringNotContainsString($keyBody, (string) $surface);
            if ($dbPassword !== '') {
                $this->assertStringNotContainsString($dbPassword, (string) $surface);
            }
        }

        // Enkripsi tanpa kunci harus ditolak.
        config(['sim_serti.backup.encryption_key' => null]);
        Storage::forgetDisk('backups');
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('BACKUP_ENCRYPTION_KEY belum dikonfigurasi');
        app(BackupService::class)->create([
            'backup_type' => 'database',
            'storage_disk' => 'backups',
            'encrypt' => true,
        ], $this->superadmin, 'manual');
    }

    public function test_corrupt_backup_is_detected_and_triggers_verification_failed_notification(): void
    {
        $record = $this->runBackup('database');
        $local = $this->storedArchivePath($record);

        // Rusak arsip di penyimpanan tanpa mengubah metadata checksum.
        file_put_contents($local, 'CORRUPTED-DATA', FILE_APPEND);

        /** @var BackupVerifierService $verifier */
        $verifier = app(BackupVerifierService::class);
        $result = $verifier->verifyRecord($record, $this->superadmin, false, true);
        $updated = $record->fresh();

        $this->assertFalse($result['valid']);
        $this->assertStringContainsString('Checksum', (string) ($result['error'] ?? ''));
        $this->assertSame(BackupStatus::Corrupted, $updated->status);
        $this->assertSame(VerificationStatus::Failed, $updated->verification_status);
        $this->assertStringContainsString('tidak sesuai', (string) $updated->verification_message);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'backup.verify.failed',
            'entity_type' => 'backup_record',
            'entity_id' => $record->getKey(),
        ]);
        $this->assertTrue(Notification::query()
            ->where('user_id', $this->superadmin->getKey())
            ->where('type', 'backup.verification_failed')
            ->where('category', 'backup')
            ->exists());
        $this->assertStringNotContainsString('CORRUPTED-DATA', (string) json_encode($updated->toArray()));
    }

    public function test_backup_without_auto_verify_can_be_verified_manually_via_endpoint(): void
    {
        $record = $this->runBackup('database', ['verify_after' => false]);

        $this->assertSame(BackupStatus::Completed, $record->status);
        $this->assertSame(VerificationStatus::Pending, $record->verification_status);
        $this->assertNull($record->verified_at);

        $this->actingAs($this->superadmin)
            ->post(route('admin.backup-restore.verify.run', $record))
            ->assertRedirect()
            ->assertSessionHas('success');

        $record->refresh();
        $this->assertSame(BackupStatus::Verified, $record->status);
        $this->assertSame(VerificationStatus::Verified, $record->verification_status);
        $this->assertNotNull($record->verified_at);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'backup.verify.success',
            'entity_id' => $record->getKey(),
        ]);
    }

    public function test_backup_rejects_unknown_storage_disk(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Lokasi penyimpanan backup tidak dikenal');
        app(BackupService::class)->create([
            'backup_type' => 'database',
            'storage_disk' => 'public',
        ], $this->superadmin, 'manual');
    }
}
