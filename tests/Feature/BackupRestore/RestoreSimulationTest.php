<?php

namespace Tests\Feature\BackupRestore;

use App\Models\AuditLog;
use App\Modules\BackupRestore\Enums\BackupStatus;
use App\Modules\BackupRestore\Enums\RestoreStatus;
use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\BackupRestore\Models\RestoreHistory;
use App\Modules\BackupRestore\Services\PgBinaryLocator;
use App\Modules\BackupRestore\Services\RestoreService;
use App\Modules\Notification\Models\Notification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PDO;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Simulasi restore nonproduksi terisolasi: PostgreSQL sementara (port acak),
 * database sumber dan staging terpisah dari database pengujian.
 */
class RestoreSimulationTest extends BackupRestoreTestCase
{
    private ?string $clusterDir = null;

    private ?string $dataDir = null;

    private ?string $logFile = null;

    private ?int $clusterPort = null;

    protected function tearDown(): void
    {
        $this->stopCluster();
        parent::tearDown();
    }

    public function test_nonproduction_full_restore_restores_database_and_files_with_safety_backup_and_verification(): void
    {
        $this->startCluster();
        $this->createDatabase('simserti_source');
        $this->createDatabase('simserti_target');

        config([
            'database.connections.sim_source' => [
                'driver' => 'pgsql',
                'host' => '127.0.0.1',
                'port' => $this->clusterPort,
                'database' => 'simserti_source',
                'username' => 'postgres',
                'password' => '',
                'charset' => 'utf8',
                'prefix' => '',
                'prefix_indexes' => true,
                'search_path' => 'public',
                'sslmode' => 'prefer',
            ],
            'database.connections.sim_target' => [
                'driver' => 'pgsql',
                'host' => '127.0.0.1',
                'port' => $this->clusterPort,
                'database' => 'simserti_target',
                'username' => 'postgres',
                'password' => '',
                'charset' => 'utf8',
                'prefix' => '',
                'prefix_indexes' => true,
                'search_path' => 'public',
                'sslmode' => 'prefer',
            ],
            'sim_serti.backup.source_connection' => 'sim_source',
            'sim_serti.backup.restore_connection' => 'sim_target',
            'sim_serti.backup.safety_backup_enabled' => true,
            'sim_serti.backup.restore_maintenance' => true,
            'sim_serti.backup.restore_async' => false,
        ]);
        DB::purge('sim_source');
        DB::purge('sim_target');

        // 1. Siapkan database sumber nonproduksi melalui migrasi aplikasi.
        $exitCode = Artisan::call('migrate', [
            '--database' => 'sim_source',
            '--force' => true,
        ]);
        $this->assertSame(0, $exitCode, Artisan::output());
        $this->assertGreaterThan(0, DB::connection('sim_source')->table('migrations')->count());

        DB::connection('sim_source')->table('users')->insert([
            'name' => 'Pengguna Sumber Awal',
            'email' => 'sumber.awal@example.test',
            'password' => password_hash('rahasia-sumber', PASSWORD_BCRYPT),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Buat full backup terenkripsi dari database + file sumber.
        $record = $this->runBackup('full', ['encrypt' => true]);
        $this->assertSame(BackupStatus::Verified, $record->status, (string) $record->error_message);
        $this->assertSame('PostgreSQL 14.5', $record->database_version);
        $this->assertSame(1, DB::connection('sim_source')->table('users')->count());

        // 3. Ubah database dan file sumber setelah backup untuk membuktikan restore memulihkan kondisi backup.
        DB::connection('sim_source')->table('users')
            ->where('email', 'sumber.awal@example.test')
            ->update(['name' => 'Nama Diubah Setelah Backup']);
        DB::connection('sim_source')->table('users')->insert([
            'name' => 'Pengguna Ditambahkan Setelah Backup',
            'email' => 'setelah.backup@example.test',
            'password' => password_hash('rahasia-setelah', PASSWORD_BCRYPT),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $documentPath = $this->fileRootOne.DIRECTORY_SEPARATOR.'document.txt';
        $evidencePath = $this->fileRootOne.DIRECTORY_SEPARATOR.'nested'.DIRECTORY_SEPARATOR.'evidence.txt';
        file_put_contents($documentPath, 'DIUBAH SETELAH BACKUP');
        unlink($evidencePath);
        $this->assertSame(2, DB::connection('sim_source')->table('users')->count());
        $this->assertFileDoesNotExist($evidencePath);

        // 4. Jalankan restore ke database staging terisolasi (bukan database pengujian/produksi).
        $history = RestoreHistory::query()->create([
            'backup_record_id' => $record->getKey(),
            'restore_type' => 'full',
            'requested_by' => $this->superadmin->getKey(),
            'restore_reason' => 'Simulasi restore full backup ke database staging nonproduksi terisolasi.',
            'status' => RestoreStatus::Pending,
        ]);

        /** @var RestoreService $restore */
        $restore = app(RestoreService::class);
        $history = $restore->execute($history, $this->superadmin);
        $history->refresh();

        $this->assertSame(RestoreStatus::Completed, $history->status, (string) $history->error_message);
        $this->assertNull($history->error_message);
        $this->assertTrue((bool) data_get($history->verification_result, 'ok'));
        $this->assertTrue((bool) data_get($history->verification_result, 'database_connected'));
        $this->assertSame(1, (int) data_get($history->verification_result, 'users_count'));
        $this->assertGreaterThan(0, (int) data_get($history->verification_result, 'migrations_count'));
        $this->assertSame(3, (int) data_get($history->verification_result, 'files_restored'));
        $this->assertSame(3, (int) data_get($history->verification_result, 'files_expected'));
        $this->assertTrue((bool) data_get($history->verification_result, 'file_consistency_ok'));
        $this->assertNotNull($history->completed_at);

        // 5. Database staging berisi kondisi saat backup, bukan kondisi sumber yang diubah setelahnya.
        $stagingUsers = DB::connection('sim_target')->table('users')->orderBy('id')->get();
        $this->assertCount(1, $stagingUsers);
        $this->assertSame('Pengguna Sumber Awal', $stagingUsers->first()->name);
        $this->assertSame('sumber.awal@example.test', $stagingUsers->first()->email);
        $this->assertSame(0, DB::connection('sim_target')->table('users')
            ->where('email', 'setelah.backup@example.test')->count());
        // Metadata internal aplikasi pada target dipulihkan dari snapshot pra-restore
        // (target staging baru belum memiliki metadata), bukan ditimpa metadata sumber.
        $this->assertSame(0, DB::connection('sim_target')->table('backup_schedules')->count());
        $this->assertGreaterThan(0, DB::connection('sim_target')->table('migrations')->count());

        // Database sumber tetap utuh dengan perubahan pasca-backup (tidak ikut tertimpa).
        $this->assertSame(2, DB::connection('sim_source')->table('users')->count());

        // 6. File aplikasi dipulihkan ke kondisi backup.
        $this->assertSame('Dokumen aplikasi contoh untuk backup.', file_get_contents($documentPath));
        $this->assertFileExists($evidencePath);
        $this->assertSame('Bukti nested contoh.', file_get_contents($evidencePath));

        // 7. Safety backup kondisi sebelum restore dibuat, dilindungi, dan valid.
        $this->assertNotNull($history->pre_restore_backup_id);
        $safety = BackupRecord::query()->findOrFail($history->pre_restore_backup_id);
        $this->assertSame('safety', $safety->trigger_type);
        $this->assertTrue($safety->is_protected);
        $this->assertSame(BackupStatus::Verified, $safety->status, (string) $safety->error_message);
        $this->assertTrue(Storage::disk('backups')->exists((string) $safety->storage_path));

        // 8. Mode pemeliharaan sudah diaktifkan kembali; audit dan notifikasi tercatat tanpa rahasia.
        $this->assertFalse(app()->isDownForMaintenance());
        $this->assertDatabaseHas('audit_logs', ['action' => 'restore.start', 'entity_id' => $history->getKey()]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'restore.safety_backup', 'entity_id' => $history->getKey()]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'restore.completed', 'entity_id' => $history->getKey()]);

        foreach (['restore.started', 'restore.success'] as $type) {
            $this->assertTrue(Notification::query()
                ->where('type', $type)
                ->where('user_id', $this->superadmin->getKey())
                ->where('category', 'backup')
                ->exists(), "Notifikasi {$type} tidak ditemukan.");
        }

        $surfaces = [
            json_encode($history->fresh()->toArray()),
            json_encode($safety->fresh()->toArray()),
            Notification::query()->get()->toJson(),
            AuditLog::query()->get()->toJson(),
        ];
        $dbPassword = (string) config('database.connections.pgsql.password');
        foreach ($surfaces as $surface) {
            $this->assertStringNotContainsString('rahasia-sumber', (string) $surface);
            $this->assertStringNotContainsString('rahasia-setelah', (string) $surface);
            if ($dbPassword !== '') {
                $this->assertStringNotContainsString($dbPassword, (string) $surface);
            }
            $this->assertStringNotContainsString($this->encryptionKey, (string) $surface);
        }
    }

    private function startCluster(): void
    {
        $binDir = dirname(app(PgBinaryLocator::class)->find('pg_dump'));
        $suffix = PHP_OS_FAMILY === 'Windows' ? '.exe' : '';
        $initdb = $binDir.DIRECTORY_SEPARATOR.'initdb'.$suffix;
        $pgCtl = $binDir.DIRECTORY_SEPARATOR.'pg_ctl'.$suffix;
        $this->assertFileExists($initdb, 'Binary initdb PostgreSQL tidak ditemukan.');
        $this->assertFileExists($pgCtl, 'Binary pg_ctl PostgreSQL tidak ditemukan.');

        $base = rtrim(sys_get_temp_dir(), '\\/').DIRECTORY_SEPARATOR.'simserti-pg-sim-'.bin2hex(random_bytes(5));
        $this->clusterDir = $base;
        $this->dataDir = $base.DIRECTORY_SEPARATOR.'data';
        $this->logFile = $base.DIRECTORY_SEPARATOR.'postgres.log';
        @mkdir($base, 0700, true);

        $init = new Process([$initdb, '-D', $this->dataDir, '-U', 'postgres', '-A', 'trust', '--encoding=UTF8', '--locale=C']);
        $init->setTimeout(90);
        $init->run();
        $this->assertTrue($init->isSuccessful(), 'initdb gagal: '.$init->getErrorOutput().$init->getOutput());

        $socket = @stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        $this->assertIsResource($socket, 'Port bebas untuk cluster sementara tidak dapat dialokasikan: '.$errstr);
        $address = stream_socket_get_name($socket, false);
        fclose($socket);
        $this->clusterPort = (int) substr((string) $address, strrpos((string) $address, ':') + 1);

        $start = new Process([
            $pgCtl,
            '-D', $this->dataDir,
            '-o', '-p '.$this->clusterPort.' -h 127.0.0.1',
            '-l', $this->logFile,
            '-w',
            '-t', '30',
            'start',
        ]);
        $start->setTimeout(45);
        try {
            $start->run();
        } catch (Throwable $exception) {
            // Sebagian build Windows menahan handle pipa; status koneksi tetap diverifikasi di bawah.
        }

        $deadline = microtime(true) + 25;
        $lastError = 'belum terhubung';
        do {
            try {
                $pdo = $this->pdo('postgres');
                $pdo->query('select 1');
                $pdo = null;

                return;
            } catch (Throwable $exception) {
                $lastError = $exception->getMessage();
                usleep(300000);
            }
        } while (microtime(true) < $deadline);

        $log = is_file((string) $this->logFile) ? (string) file_get_contents((string) $this->logFile) : '';
        $this->fail('Cluster PostgreSQL sementara gagal dimulai: '.$lastError.' | '.substr($log, -800));
    }

    private function createDatabase(string $name): void
    {
        $this->assertMatchesRegularExpression('/^[a-z_][a-z0-9_]*$/', $name);
        $pdo = $this->pdo('postgres');
        $pdo->exec('CREATE DATABASE '.$name);
        $pdo = null;
    }

    private function pdo(string $database): PDO
    {
        return new PDO(
            sprintf('pgsql:host=127.0.0.1;port=%d;dbname=%s', (int) $this->clusterPort, $database),
            'postgres',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        );
    }

    private function stopCluster(): void
    {
        if ($this->clusterPort === null && $this->clusterDir === null) {
            return;
        }

        try {
            DB::purge('sim_source');
            DB::purge('sim_target');
        } catch (Throwable) {
            // Diabaikan saat pembersihan.
        }

        if ($this->dataDir && is_dir($this->dataDir)) {
            try {
                $binDir = dirname(app(PgBinaryLocator::class)->find('pg_dump'));
                $pgCtl = $binDir.DIRECTORY_SEPARATOR.'pg_ctl'.(PHP_OS_FAMILY === 'Windows' ? '.exe' : '');
                if (is_file($pgCtl)) {
                    $stop = new Process([$pgCtl, '-D', $this->dataDir, '-m', 'immediate', '-w', '-t', '20', 'stop']);
                    $stop->setTimeout(30);
                    try {
                        $stop->run();
                    } catch (Throwable) {
                        // Proses tetap dibersihkan di bawah.
                    }
                }
            } catch (Throwable) {
                // Diabaikan saat pembersihan.
            }
        }

        $this->removeDirectory($this->clusterDir);
        $this->clusterDir = null;
        $this->dataDir = null;
        $this->logFile = null;
        $this->clusterPort = null;
    }
}
