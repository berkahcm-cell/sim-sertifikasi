<?php

namespace Tests\Feature\BackupRestore;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\BackupRestore\Services\BackupService;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

abstract class BackupRestoreTestCase extends TestCase
{
    use RefreshDatabase;

    protected string $tempRoot;

    protected string $backupRoot;

    protected string $fileRootOne;

    protected string $fileRootTwo;

    protected string $encryptionKey;

    protected User $superadmin;

    protected User $adminLsp;

    protected User $direktur;

    protected User $adminMitra;

    protected User $adminTuk;

    protected User $asesor;

    protected User $asesi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);

        $this->tempRoot = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
            .DIRECTORY_SEPARATOR.'sim-serti-backup-test-'.bin2hex(random_bytes(6));
        $this->backupRoot = $this->tempRoot.DIRECTORY_SEPARATOR.'backups';
        $this->fileRootOne = $this->tempRoot.DIRECTORY_SEPARATOR.'files-one';
        $this->fileRootTwo = $this->tempRoot.DIRECTORY_SEPARATOR.'files-two';

        foreach ([$this->backupRoot, $this->fileRootOne, $this->fileRootOne.DIRECTORY_SEPARATOR.'nested', $this->fileRootTwo, $this->fileRootOne.DIRECTORY_SEPARATOR.'.git'] as $directory) {
            @mkdir($directory, 0770, true);
        }

        file_put_contents($this->fileRootOne.DIRECTORY_SEPARATOR.'document.txt', 'Dokumen aplikasi contoh untuk backup.');
        file_put_contents($this->fileRootOne.DIRECTORY_SEPARATOR.'nested'.DIRECTORY_SEPARATOR.'evidence.txt', 'Bukti nested contoh.');
        file_put_contents($this->fileRootTwo.DIRECTORY_SEPARATOR.'public-example.txt', 'File root kedua contoh.');
        file_put_contents($this->fileRootOne.DIRECTORY_SEPARATOR.'abaikan.tmp', 'File sementara yang harus dikecualikan.');
        file_put_contents($this->fileRootOne.DIRECTORY_SEPARATOR.'.git'.DIRECTORY_SEPARATOR.'config', 'harus dikecualikan');

        $this->encryptionKey = 'base64:'.base64_encode(random_bytes(32));

        config([
            'filesystems.disks.backups.root' => $this->backupRoot,
            'sim_serti.backup.source_roots' => [$this->fileRootOne, $this->fileRootTwo],
            'sim_serti.backup.excluded_directories' => [],
            'sim_serti.backup.encryption_key' => $this->encryptionKey,
            'sim_serti.backup.encryption_chunk_bytes' => 65536,
            'sim_serti.backup.capacity_warning_percent' => 99,
            'sim_serti.backup.queue_large_backup_bytes' => 104857600,
            'sim_serti.backup.safety_backup_enabled' => false,
            'sim_serti.backup.restore_maintenance' => true,
            'sim_serti.backup.restore_connection' => null,
            'sim_serti.backup.source_connection' => null,
            'sim_serti.backup.restore_async' => false,
            'queue.default' => 'sync',
        ]);
        Storage::forgetDisk('backups');

        $this->superadmin = User::factory()->withRole(UserRole::Superadmin)->create([
            'name' => 'Superadmin Backup',
            'email' => 'superadmin.backup@example.test',
        ]);
        $this->adminLsp = User::factory()->withRole(UserRole::AdminLsp)->create([
            'name' => 'Admin LSP Backup',
            'email' => 'admin.lsp.backup@example.test',
        ]);
        $this->direktur = User::factory()->withRole(UserRole::Direktur)->create([
            'name' => 'Direktur Backup',
            'email' => 'direktur.backup@example.test',
        ]);
        $this->adminMitra = User::factory()->withRole(UserRole::AdminMitra)->create([
            'name' => 'Admin Mitra Backup',
            'email' => 'admin.mitra.backup@example.test',
        ]);
        $this->adminTuk = User::factory()->withRole(UserRole::AdminTuk)->create([
            'name' => 'Admin TUK Backup',
            'email' => 'admin.tuk.backup@example.test',
        ]);
        $this->asesor = User::factory()->withRole(UserRole::Asesor)->create([
            'name' => 'Asesor Backup',
            'email' => 'asesor.backup@example.test',
        ]);
        $this->asesi = User::factory()->withRole(UserRole::Asesi)->create([
            'name' => 'Asesi Backup',
            'email' => 'asesi.backup@example.test',
        ]);
    }

    protected function tearDown(): void
    {
        Storage::forgetDisk('backups');
        $this->removeDirectory($this->tempRoot);

        parent::tearDown();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function runBackup(string $type, array $overrides = [], ?User $actor = null): BackupRecord
    {
        /** @var BackupService $service */
        $service = app(BackupService::class);

        $record = $service->create(array_merge([
            'backup_type' => $type,
            'backup_name' => 'Test '.$type.' '.bin2hex(random_bytes(3)),
            'description' => 'Backup pengujian otomatis.',
            'storage_disk' => 'backups',
            'encrypt' => false,
            'verify_after' => true,
        ], $overrides), $actor ?? $this->superadmin, 'manual');

        return $service->run($record);
    }

    protected function storedArchivePath(BackupRecord $record): string
    {
        return $this->backupRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, (string) $record->storage_path);
    }

    protected function removeDirectory(?string $directory): void
    {
        if (! $directory || ! is_dir($directory)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($items as $item) {
            $item->isDir() && ! $item->isLink()
                ? @rmdir($item->getPathname())
                : @unlink($item->getPathname());
        }

        @rmdir($directory);
    }
}
