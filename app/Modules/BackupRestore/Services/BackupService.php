<?php

namespace App\Modules\BackupRestore\Services;

use App\Models\User;
use App\Modules\BackupRestore\Enums\BackupStatus;
use App\Modules\BackupRestore\Enums\BackupType;
use App\Modules\BackupRestore\Enums\VerificationStatus;
use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\BackupRestore\Models\BackupSchedule;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

class BackupService
{
    public function __construct(
        private readonly BackupStorageService $storage,
        private readonly BackupSettingsService $settings,
        private readonly BackupEncryptionService $encryption,
        private readonly DatabaseBackupService $database,
        private readonly FileBackupService $files,
        private readonly BackupVerifierService $verifier,
        private readonly AuditLogService $audit,
        private readonly BackupNotificationService $notifications,
        private readonly BackupEmailService $email,
        private readonly PgBinaryLocator $binaries,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function create(array $input, ?User $actor, string $trigger = 'manual', ?BackupSchedule $schedule = null): BackupRecord
    {
        $type = BackupType::tryFrom((string) ($input['backup_type'] ?? ''))
            ?? throw new RuntimeException('Jenis backup tidak valid.');

        $disk = (string) ($input['storage_disk'] ?? $schedule?->storage_disk ?? $this->settings->storage()['default_disk'] ?? 'backups');
        $this->storage->assertAllowedDisk($disk);

        $encrypted = array_key_exists('encrypt', $input)
            ? filter_var($input['encrypt'], FILTER_VALIDATE_BOOLEAN)
            : (bool) ($schedule?->encryption_enabled ?? $this->settings->storage()['encryption_default'] ?? false);

        if ($encrypted && ! $this->encryption->isAvailable()) {
            throw new RuntimeException('Enkripsi diminta tetapi BACKUP_ENCRYPTION_KEY belum dikonfigurasi.');
        }

        $storageStatus = $this->storage->status($disk);
        if (! $storageStatus['configured'] || ! $storageStatus['connected']) {
            throw new RuntimeException('Penyimpanan backup tidak tersedia: '.$storageStatus['message']);
        }

        $verifyAfter = array_key_exists('verify_after', $input)
            ? filter_var($input['verify_after'], FILTER_VALIDATE_BOOLEAN)
            : (bool) ($schedule?->verify_after ?? $this->settings->storage()['verify_after_default'] ?? true);

        $name = trim((string) ($input['backup_name'] ?? ''));
        if ($name === '') {
            $name = $type->label().' '.now()->format('d-m-Y H:i');
        }

        $uuid = (string) Str::uuid();
        $description = trim((string) ($input['description'] ?? ''));
        $retentionDays = $schedule?->retention_days;
        if ($retentionDays === null && $trigger === 'scheduled') {
            $retentionDays = $this->defaultRetentionForSchedule();
        }

        $storagePath = 'backups/'.now('Asia/Jakarta')->format('Y/m').'/'.$uuid.'.zip';
        $backupCode = 'BK-'.now('Asia/Jakarta')->format('Ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
        $locationId = $this->resolveStorageLocationId($disk);

        try {
            $databaseName = (string) ($this->database->connectionConfig($this->sourceConnection())['database'] ?? '');
        } catch (Throwable) {
            $databaseName = '';
        }

        $record = BackupRecord::query()->create([
            'backup_uuid' => $uuid,
            'backup_code' => $backupCode,
            'backup_scope' => $type->value,
            'backup_name' => mb_substr($name, 0, 150),
            'backup_type' => $type,
            'storage_location_id' => $locationId,
            'storage_disk' => $disk,
            'storage_path' => $storagePath,
            'archive_path' => $storagePath,
            'archive_filename' => $uuid.'.zip',
            'file_size' => 0,
            'archive_size' => 0,
            'encryption_status' => $encrypted ? 'encrypted' : 'none',
            'encryption_enabled' => $encrypted,
            'encryption_version' => $encrypted ? 'v1' : null,
            'manifest_path' => $storagePath.'.manifest.json',
            'database_name' => $databaseName !== '' ? $databaseName : null,
            'application_version' => (string) config('sim_serti.version', '1.0.0'),
            'database_version' => $this->database->serverVersion($this->sourceConnection()),
            'status' => BackupStatus::Pending,
            'verification_status' => VerificationStatus::Pending,
            'is_protected' => $trigger === 'safety',
            'created_by' => $actor?->getKey(),
            'backup_schedule_id' => $schedule?->getKey(),
            'trigger_type' => $trigger,
            'triggered_by' => $trigger,
            'retention_days' => $retentionDays,
            'description' => $description !== '' ? $description : null,
            'metadata' => [
                'backup_code' => $backupCode,
                'preferences' => [
                    'verify_after' => $verifyAfter,
                ],
            ],
        ]);

        $this->audit->recordEvent(
            $actor,
            'backup.create',
            'backup_record',
            $record->getKey(),
            null,
            [
                'backup_uuid' => $record->backup_uuid,
                'backup_type' => $type->value,
                'storage_disk' => $disk,
                'encrypted' => $encrypted,
                'trigger_type' => $trigger,
                'schedule_id' => $schedule?->getKey(),
            ],
            'Permintaan backup dibuat.',
        );

        return $record;
    }

    public function run(BackupRecord $record): BackupRecord
    {
        $lock = Cache::lock('backup:run:'.$record->getKey(), 7200);
        if (! $lock->get()) {
            return $record;
        }

        $tempDir = null;
        $sourceConnection = $this->sourceConnection();
        $connection = $this->database->connectionConfig($sourceConnection);

        try {
            $record->refresh();
            if (! $record->status instanceof BackupStatus || ! in_array($record->status, [BackupStatus::Pending, BackupStatus::Failed], true)) {
                return $record;
            }

            $record->status = BackupStatus::Running;
            $record->started_at = now();
            $record->completed_at = null;
            $record->error_message = null;
            $record->triggered_by = $record->triggered_by ?: $record->trigger_type;
            $record->save();

            $this->audit->recordEvent(
                $record->creator,
                'backup.start',
                'backup_record',
                $record->getKey(),
                null,
                ['backup_uuid' => $record->backup_uuid, 'status' => 'running'],
                'Proses backup dimulai.',
            );

            $type = $record->backup_type;
            $tempDir = $this->storage->tempDirectory('build');
            $components = [];
            $manifestExtra = ['file_roots' => [], 'file_count' => 0];

            if ($type->includesDatabase()) {
                $dumpPath = $tempDir.DIRECTORY_SEPARATOR.'database.dump';
                $this->database->dump($dumpPath, $connection);
                $components[] = [
                    'name' => 'database',
                    'path' => 'database.dump',
                    'size' => (int) filesize($dumpPath),
                    'sha256' => $this->storage->checksumLocal($dumpPath),
                    'format' => 'pg_dump_custom',
                    'database_version' => $this->database->serverVersion($sourceConnection),
                ];
            }

            if ($type->includesFiles()) {
                $filesZip = $tempDir.DIRECTORY_SEPARATOR.'files.zip';
                $filesResult = $this->files->createArchive($filesZip);
                $components[] = [
                    'name' => 'files',
                    'path' => 'files.zip',
                    'size' => (int) filesize($filesZip),
                    'sha256' => $this->storage->checksumLocal($filesZip),
                    'format' => 'zip',
                    'file_count' => $filesResult['file_count'],
                    'uncompressed_size' => $filesResult['uncompressed_size'],
                ];
                $manifestExtra = [
                    'file_roots' => $filesResult['roots'],
                    'file_count' => $filesResult['file_count'],
                ];
            }

            $packagePath = $tempDir.DIRECTORY_SEPARATOR.'package.zip';
            $manifest = [
                'schema_version' => 1,
                'backup_uuid' => $record->backup_uuid,
                'backup_name' => $record->backup_name,
                'backup_type' => $type->value,
                'created_at' => now()->toIso8601String(),
                'application_version' => (string) config('sim_serti.version', '1.0.0'),
                'database_version' => $this->database->serverVersion($sourceConnection),
                'encryption' => $record->isEncrypted() ? 'aes-256-gcm' : 'none',
                'checksum_algorithm' => 'sha256',
                'file_size' => array_sum(array_column($components, 'size')),
                'components' => $components,
                'checksum' => $this->verifier->componentsChecksum($components),
                'verification_status' => 'pending',
                ...$manifestExtra,
            ];

            $this->buildPackage($packagePath, $components, $tempDir, $manifest);
            $preVerified = false;

            if ($record->verification_status !== VerificationStatus::Failed) {
                $verifyAfter = $this->shouldVerifyAfter($record);

                if ($verifyAfter) {
                    $record->status = BackupStatus::Verifying;
                    $record->save();
                }

                $archiveCheck = $this->verifier->verifyArchive($packagePath, $record->backup_uuid, $type);

                if (! $archiveCheck['valid']) {
                    throw new RuntimeException('Verifikasi arsip backup gagal: '.($archiveCheck['error'] ?? 'tidak diketahui'));
                }

                if ($verifyAfter) {
                    $preVerified = true;
                    $manifest['verification_status'] = 'verified';
                    $this->writeManifestIntoZip($packagePath, $manifest);
                }
            }

            $finalLocal = $packagePath;
            $extension = '.zip';

            if ($record->isEncrypted()) {
                $finalLocal = $tempDir.DIRECTORY_SEPARATOR.'package.zip.enc';
                $this->encryption->encryptFile($packagePath, $finalLocal);
                $extension = '.zip.enc';
            }

            $checksum = $this->storage->checksumLocal($finalLocal);
            $fileSize = (int) filesize($finalLocal);
            $storagePath = 'backups/'.now()->format('Y/m').'/'.$record->backup_uuid.$extension;
            $manifestPath = $storagePath.'.manifest.json';

            $this->storage->putFile($record->storage_disk, $storagePath, $finalLocal);
            $sidecar = $manifest + [
                'package_checksum' => $checksum,
                'package_size' => $fileSize,
                'encryption_status' => $record->isEncrypted() ? 'encrypted' : 'none',
                'storage_disk' => $record->storage_disk,
                'storage_path' => $storagePath,
                'verified_at' => $preVerified ? now()->toIso8601String() : null,
            ];
            $this->storage->putContents($record->storage_disk, $manifestPath, json_encode($sidecar, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

            $record->storage_path = $storagePath;
            $record->archive_path = $storagePath;
            $record->archive_filename = basename($storagePath);
            $record->manifest_path = $manifestPath;
            $record->file_size = $fileSize;
            $record->archive_size = $fileSize;
            $record->checksum = $checksum;
            $record->checksum_sha256 = $checksum;
            $record->encryption_enabled = $record->isEncrypted();
            $record->encryption_version = $record->isEncrypted() ? 'v1' : null;
            $record->application_version = $manifest['application_version'];
            $record->database_version = $manifest['database_version'];
            $record->status = $preVerified ? BackupStatus::Verified : BackupStatus::Completed;
            $record->verification_status = $preVerified ? VerificationStatus::Verified : VerificationStatus::Pending;
            $record->verified_at = $preVerified ? now() : null;
            $record->verification_message = $preVerified ? 'Verifikasi otomatis berhasil.' : 'Menunggu verifikasi manual.';
            $record->completed_at = now();
            $record->duration_seconds = $record->started_at ? max(0, $record->started_at->diffInSeconds($record->completed_at)) : null;
            $record->metadata = [
                'schema_version' => 1,
                'backup_code' => $record->backup_code,
                'components' => $components,
                'file_roots' => $manifestExtra['file_roots'],
                'file_count' => $manifestExtra['file_count'],
                'encryption' => $record->isEncrypted() ? 'aes-256-gcm' : 'none',
                'trigger_type' => $record->trigger_type,
                'triggered_by' => $record->triggered_by,
                'preferences' => (array) data_get($record->metadata, 'preferences', []),
            ];
            $record->save();

            $this->audit->recordEvent(
                $record->creator,
                'backup.completed',
                'backup_record',
                $record->getKey(),
                null,
                [
                    'backup_uuid' => $record->backup_uuid,
                    'status' => $record->status->value,
                    'verification_status' => $record->verification_status->value,
                    'file_size' => $fileSize,
                    'storage_disk' => $record->storage_disk,
                ],
                'Backup selesai dibuat.',
            );

            if ($preVerified) {
                $this->audit->recordEvent(
                    $record->creator,
                    'backup.verify.success',
                    'backup_record',
                    $record->getKey(),
                    null,
                    [
                        'status' => $record->status->value,
                        'verification_status' => $record->verification_status->value,
                        'backup_uuid' => $record->backup_uuid,
                    ],
                    'Verifikasi otomatis setelah backup berhasil.',
                );
            }

            if ($record->trigger_type !== 'safety' && $this->shouldNotify($record)) {
                $this->notifications->backupSucceeded($record);

                try {
                    $this->email->sendCompleted($record);
                } catch (Throwable) {
                    // Kegagalan email tidak boleh membatalkan backup yang sudah selesai.
                }
            }

            $this->checkStorageCapacity($record->storage_disk);

            return $record;
        } catch (Throwable $exception) {
            $message = $this->database->sanitize($exception->getMessage(), $connection);
            $record->refresh();
            $record->status = BackupStatus::Failed;
            $record->verification_status = $record->verification_status === VerificationStatus::Verified
                ? VerificationStatus::Failed
                : $record->verification_status;
            $record->error_message = $message;
            $record->verification_message = $message;
            $record->completed_at = now();
            $record->duration_seconds = $record->started_at ? max(0, $record->started_at->diffInSeconds($record->completed_at)) : null;
            $record->save();

            $this->audit->recordEvent(
                $record->creator,
                'backup.failed',
                'backup_record',
                $record->getKey(),
                null,
                [
                    'backup_uuid' => $record->backup_uuid,
                    'status' => 'failed',
                    'error' => mb_substr($message, 0, 300),
                ],
                'Backup gagal.',
            );

            if ($record->trigger_type !== 'safety' && $this->shouldNotify($record)) {
                $this->notifications->backupFailed($record, $message);

                try {
                    $this->email->sendFailed($record, $message);
                } catch (Throwable) {
                    // Kegagalan email tidak boleh menutupi error backup.
                }
            }

            return $record;
        } finally {
            $this->storage->removeDirectory($tempDir);
            $lock->release();
        }
    }

    public function queueRecommended(string $type): bool
    {
        $connection = (string) config('queue.default', 'sync');
        if (in_array($connection, ['sync', 'null'], true)) {
            return false;
        }

        $threshold = (int) config('sim_serti.backup.queue_large_backup_bytes', 52428800);

        try {
            $size = (int) (DB::connection($this->sourceConnection())
                ->selectOne('select pg_database_size(current_database()) as size')->size ?? 0);
        } catch (Throwable) {
            $size = 0;
        }

        if ($type !== BackupType::Database->value) {
            try {
                $size += $this->files->estimateSize();
            } catch (Throwable) {
                // Estimasi ukuran file bersifat opsional; backup tetap dapat dijalankan.
            }
        }

        return $size >= $threshold;
    }

    private function buildPackage(string $packagePath, array $components, string $tempDir, array $manifest): void
    {
        $zip = new ZipArchive;
        if ($zip->open($packagePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Paket backup tidak dapat dibuat.');
        }

        try {
            foreach ($components as $component) {
                $path = $tempDir.DIRECTORY_SEPARATOR.$component['path'];
                if (! $zip->addFile($path, $component['path'])) {
                    throw new RuntimeException('Komponen backup gagal dimasukkan ke paket.');
                }
                $zip->setCompressionName($component['path'], ZipArchive::CM_STORE);
            }

            $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

            if (! $zip->close()) {
                throw new RuntimeException('Paket backup gagal ditutup.');
            }
        } catch (Throwable $exception) {
            @$zip->close();
            throw $exception;
        }
    }

    private function writeManifestIntoZip(string $packagePath, array $manifest): void
    {
        $zip = new ZipArchive;
        if ($zip->open($packagePath) !== true) {
            throw new RuntimeException('Paket backup tidak dapat dibuka untuk memperbarui manifest.');
        }

        try {
            $zip->deleteName('manifest.json');
            $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            $zip->close();
        } catch (Throwable $exception) {
            @$zip->close();
            throw $exception;
        }
    }

    private function shouldVerifyAfter(BackupRecord $record): bool
    {
        $metadata = $record->metadata;
        if (is_array($metadata) && array_key_exists('verify_after', (array) data_get($metadata, 'preferences', []))) {
            return (bool) data_get($metadata, 'preferences.verify_after', true);
        }

        if ($record->backup_schedule_id) {
            $schedule = $record->schedule;

            return $schedule ? (bool) $schedule->verify_after : true;
        }

        return true;
    }

    private function shouldNotify(BackupRecord $record): bool
    {
        if ($record->backup_schedule_id) {
            $schedule = $record->schedule;

            return $schedule ? (bool) $schedule->notify_enabled : true;
        }

        return true;
    }

    private function sourceConnection(): ?string
    {
        $configured = config('sim_serti.backup.source_connection');

        return is_string($configured) && $configured !== '' ? $configured : null;
    }

    private function defaultRetentionForSchedule(): int
    {
        return (int) ($this->settings->retention()['daily_days'] ?? 7);
    }

    private function checkStorageCapacity(string $disk): void
    {
        try {
            $stats = $this->storage->statistics($disk);
            if ($stats['near_full']) {
                $this->notifications->storageNearFull($disk, [
                    'usage_percent' => $stats['usage_percent'],
                    'capacity_free' => $stats['capacity_free'],
                ]);
            }
        } catch (Throwable) {
            // Peringatan kapasitas tidak boleh menggagalkan backup yang sudah selesai.
        }
    }

    private function resolveStorageLocationId(string $disk): ?int
    {
        try {
            return \App\Modules\BackupRestore\Models\BackupStorageLocation::query()
                ->where('enabled', true)
                ->where(function ($query) use ($disk): void {
                    $query->where('configuration->disk', $disk);
                    if ($disk === 'backups') {
                        $query->orWhere('is_default', true);
                    }
                })
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->value('id');
        } catch (Throwable) {
            return null;
        }
    }
}
