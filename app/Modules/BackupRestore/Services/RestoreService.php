<?php

namespace App\Modules\BackupRestore\Services;

use App\Models\User;
use App\Modules\BackupRestore\Enums\BackupType;
use App\Modules\BackupRestore\Enums\RestoreStatus;
use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\BackupRestore\Models\RestoreHistory;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

class RestoreService
{
    public function __construct(
        private readonly BackupStorageService $storage,
        private readonly BackupEncryptionService $encryption,
        private readonly DatabaseBackupService $database,
        private readonly FileBackupService $files,
        private readonly BackupVerifierService $verifier,
        private readonly BackupService $backups,
        private readonly BackupNotificationService $notifications,
        private readonly AuditLogService $audit,
    ) {}

    /**
     * @return array{valid: bool, checks: array<string, array{ok: bool, label: string, message: string}>, manifest: ?array<string, mixed>, error: ?string}
     */
    public function preflight(BackupRecord $record): array
    {
        return $this->verifier->inspect($record, true);
    }

    public function execute(RestoreHistory $history, User $actor): RestoreHistory
    {
        $lock = Cache::lock('backup:restore:execute', 7200);

        if (! $lock->get()) {
            throw new RuntimeException('Proses restore lain sedang berjalan. Tunggu hingga selesai.');
        }

        $timezone = (string) config('sim_serti.backup.timezone', 'Asia/Jakarta');
        $tempDir = null;
        $maintenance = false;
        $connection = [];
        $targetConnection = (string) (config('sim_serti.backup.restore_connection') ?: config('database.default'));

        try {
            $history->refresh();

            if ($history->status instanceof RestoreStatus && $history->status !== RestoreStatus::Pending) {
                throw new RuntimeException('Riwayat restore ini sudah diproses.');
            }

            $activeOther = RestoreHistory::query()
                ->where('id', '!=', $history->getKey())
                ->whereIn('status', [RestoreStatus::Pending->value, RestoreStatus::Running->value])
                ->exists();

            if ($activeOther) {
                throw new RuntimeException('Terdapat proses restore lain yang belum selesai.');
            }

            $record = BackupRecord::withTrashed()->find($history->backup_record_id);
            if (! $record) {
                throw new RuntimeException('Backup yang akan direstore tidak ditemukan.');
            }

            if (! $record->isRestorable()) {
                throw new RuntimeException('Jenis atau status backup tidak dapat direstore.');
            }

            $this->assertTargetEnvironment($history);

            $history->status = RestoreStatus::Running;
            $history->started_at = now();
            $history->completed_at = null;
            $history->error_message = null;
            $history->save();

            $this->audit->recordEvent(
                $actor,
                'restore.start',
                'restore_history',
                $history->getKey(),
                null,
                [
                    'backup_record_id' => $record->getKey(),
                    'backup_uuid' => $record->backup_uuid,
                    'restore_type' => $history->restore_type,
                    'target_environment' => $history->target_environment,
                    'status' => 'running',
                ],
                'Restore dimulai setelah verifikasi pra-restore.',
            );

            $history->load('requester');
            $this->notifications->restoreStarted($history);

            $inspection = $this->verifier->inspect($record, true);
            if (! $inspection['valid']) {
                throw new RuntimeException('Pre-restore validation gagal: '.($inspection['error'] ?? 'backup tidak valid.'));
            }

            $manifest = (array) $inspection['manifest'];
            $includesDatabase = $record->backup_type !== BackupType::File;
            $includesFiles = $record->backup_type !== BackupType::Database;
            $connection = $includesDatabase ? $this->database->connectionConfig($targetConnection) : [];

            if ($includesDatabase && config('sim_serti.backup.restore_target_database')) {
                $expectedDatabase = (string) config('sim_serti.backup.restore_target_database');
                if ($expectedDatabase !== (string) ($connection['database'] ?? '')) {
                    throw new RuntimeException('Database target restore tidak sesuai konfigurasi yang diizinkan.');
                }
            }

            if (config('sim_serti.backup.safety_backup_enabled', true)) {
                $safetyType = $record->backup_type instanceof BackupType ? $record->backup_type : BackupType::Full;
                $safety = $this->backups->create([
                    'backup_type' => $safetyType->value,
                    'backup_name' => 'Safety Backup sebelum restore #'.$history->getKey().' '.now()->format('d-m-Y H:i'),
                    'description' => 'Safety backup otomatis kondisi terkini sebelum restore backup '.$record->backup_uuid.'.',
                    'storage_disk' => $record->storage_disk,
                    'encrypt' => false,
                    'verify_after' => true,
                ], $actor, 'safety');

                $safety = $this->backups->run($safety);

                if (! $safety->isUsable()) {
                    throw new RuntimeException('Safety backup gagal dibuat. Restore dibatalkan: '.($safety->error_message ?? 'tidak diketahui'));
                }

                $safety->is_protected = true;
                $safety->save();

                $history->pre_restore_backup_id = $safety->getKey();
                $history->safety_backup_id = $safety->getKey();
                $history->save();

                $this->audit->recordEvent(
                    $actor,
                    'restore.safety_backup',
                    'restore_history',
                    $history->getKey(),
                    null,
                    ['pre_restore_backup_id' => $safety->getKey(), 'backup_uuid' => $safety->backup_uuid],
                    'Safety backup kondisi terkini berhasil dibuat.',
                );
            }

            $snapshot = $includesDatabase ? $this->snapshotMetadata($targetConnection) : [];

            $tempDir = $this->storage->tempDirectory('restore');
            $downloaded = $tempDir.DIRECTORY_SEPARATOR.'archive.bin';
            $this->storage->getToLocal($record->storage_disk, $record->storage_path, $downloaded);

            $expectedChecksum = (string) ($record->checksum ?: $record->checksum_sha256);
            if (! hash_equals($expectedChecksum, $this->storage->checksumLocal($downloaded))) {
                throw new RuntimeException('Checksum file backup tidak sesuai sebelum restore.');
            }

            $plainArchive = $downloaded;
            if ($record->isEncrypted()) {
                $plainArchive = $tempDir.DIRECTORY_SEPARATOR.'package.zip';
                $this->encryption->decryptFile($downloaded, $plainArchive);
            }

            $components = $this->extractComponents($plainArchive, $tempDir, $manifest);

            if (config('sim_serti.backup.restore_maintenance', true)) {
                $secret = Str::random(32);
                Artisan::call('down', ['--secret' => $secret]);
                $maintenance = true;
            }

            $restoredFiles = null;
            if ($includesFiles) {
                if (! isset($components['files.zip'])) {
                    throw new RuntimeException('Komponen files.zip tidak ditemukan untuk restore file.');
                }
                $restoredFiles = $this->files->restoreArchive($components['files.zip']);
            }

            if ($includesDatabase) {
                if (! isset($components['database.dump'])) {
                    throw new RuntimeException('Komponen database.dump tidak ditemukan untuk restore database.');
                }
                $this->database->restoreDump($components['database.dump'], $connection, true, $targetConnection);
                DB::connection($targetConnection)->getPdo();

                $this->restoreMetadataSnapshot($targetConnection, $snapshot);
            }

            $verification = $this->postRestoreVerification($targetConnection, $record, $manifest, $restoredFiles, $includesDatabase);

            if (! ($verification['ok'] ?? false)) {
                throw new RuntimeException('Verifikasi pasca-restore gagal: data atau file tidak konsisten.');
            }

            $history->status = RestoreStatus::Completed;
            $history->completed_at = now();
            $history->duration_seconds = $history->started_at ? max(0, $history->started_at->diffInSeconds($history->completed_at)) : null;
            $history->verification_result = $verification;
            $history->error_message = null;
            $history->save();
            $this->syncHistoryToTarget($targetConnection, $history);

            $this->audit->recordEvent(
                $actor,
                'restore.completed',
                'restore_history',
                $history->getKey(),
                null,
                [
                    'backup_record_id' => $record->getKey(),
                    'restore_type' => $history->restore_type,
                    'pre_restore_backup_id' => $history->pre_restore_backup_id,
                    'status' => 'completed',
                    'verification' => $verification,
                ],
                'Restore selesai dan verifikasi pasca-restore berhasil.',
            );

            $this->notifications->restoreSucceeded($history);

            return $history;
        } catch (Throwable $exception) {
            $message = $this->database->sanitize($exception->getMessage(), $connection);

            try {
                $history->refresh();
                $history->status = RestoreStatus::Failed;
                $history->completed_at = now();
                $history->duration_seconds = $history->started_at ? max(0, $history->started_at->diffInSeconds($history->completed_at)) : null;
                $history->error_message = mb_substr($message, 0, 1200);
                $history->save();
                $this->syncHistoryToTarget($targetConnection, $history);
            } catch (Throwable) {
                // Jika database sedang tidak dapat diakses, error tetap dicatat di log aplikasi.
                report($exception);
            }

            try {
                $this->audit->recordEvent(
                    $actor,
                    'restore.failed',
                    'restore_history',
                    $history->getKey(),
                    null,
                    [
                        'backup_record_id' => $history->backup_record_id,
                        'restore_type' => $history->restore_type,
                        'status' => 'failed',
                        'error' => mb_substr($message, 0, 300),
                    ],
                    'Restore gagal.',
                );
                $history->load('requester');
                $this->notifications->restoreFailed($history, $message);
            } catch (Throwable) {
                // Jangan menutupi error utama restore.
            }

            return $history->refresh();
        } finally {
            if ($maintenance) {
                try {
                    Artisan::call('up');
                } catch (Throwable) {
                    // Up tetap dicoba; kegagalan dicatat oleh Artisan.
                }
            }

            $this->storage->removeDirectory($tempDir);
            $lock->release();
        }
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @return array<string, string>
     */
    private function extractComponents(string $plainArchive, string $tempDir, array $manifest): array
    {
        $zip = new ZipArchive;
        if ($zip->open($plainArchive) !== true) {
            throw new RuntimeException('Paket backup tidak dapat dibuka untuk restore.');
        }

        $extracted = [];

        try {
            $paths = array_map(static fn (array $component): string => (string) $component['path'], (array) $manifest['components']);

            foreach ($paths as $path) {
                if (! in_array($path, ['database.dump', 'files.zip'], true)) {
                    throw new RuntimeException('Komponen backup tidak diizinkan untuk restore.');
                }

                $stream = $zip->getStream($path);
                if ($stream === false) {
                    throw new RuntimeException("Komponen {$path} tidak ditemukan di arsip backup.");
                }

                $target = $tempDir.DIRECTORY_SEPARATOR.$path;
                $out = fopen($target, 'wb');

                if ($out === false) {
                    fclose($stream);
                    throw new RuntimeException('File sementara restore tidak dapat dibuat.');
                }

                try {
                    stream_copy_to_stream($stream, $out);
                } finally {
                    fclose($stream);
                    fclose($out);
                }

                $extracted[$path] = $target;
            }
        } finally {
            $zip->close();
        }

        $manifestType = (string) ($manifest['backup_type'] ?? '');
        $requiresDatabase = $manifestType !== BackupType::File->value;
        $requiresFiles = $manifestType !== BackupType::Database->value;

        if ($requiresDatabase && ! isset($extracted['database.dump'])) {
            throw new RuntimeException('Komponen database.dump wajib ada untuk restore.');
        }

        if ($requiresFiles && ! isset($extracted['files.zip'])) {
            throw new RuntimeException('Komponen files.zip wajib ada untuk restore.');
        }

        return $extracted;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshotMetadata(string $connectionName): array
    {
        $db = DB::connection($connectionName);
        $snapshot = [];

        foreach ($this->metadataTables() as $table) {
            try {
                $snapshot[$table] = array_map(
                    static fn ($row): array => (array) $row,
                    $db->table($table)->orderBy('id')->get()->all(),
                );
            } catch (Throwable) {
                $snapshot[$table] = [];
            }
        }

        return $snapshot;
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $snapshot
     */
    private function restoreMetadataSnapshot(string $connectionName, array $snapshot): void
    {
        $db = DB::connection($connectionName);
        $validUsers = [];

        try {
            $validUsers = $db->table('users')->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        } catch (Throwable) {
            $validUsers = [];
        }

        $db->statement('TRUNCATE TABLE restore_histories, backup_records, backup_schedules, audit_logs RESTART IDENTITY CASCADE');

        foreach ($this->metadataTables() as $table) {
            $rows = $snapshot[$table] ?? [];

            foreach ($rows as &$row) {
                if ($table === 'backup_records' && isset($row['created_by']) && ! in_array((int) $row['created_by'], $validUsers, true)) {
                    $row['created_by'] = null;
                }
                if ($table === 'restore_histories' && isset($row['requested_by']) && ! in_array((int) $row['requested_by'], $validUsers, true)) {
                    $row['requested_by'] = null;
                }
            }
            unset($row);

            foreach (array_chunk($rows, 200) as $chunk) {
                $db->table($table)->insert($chunk);
            }

            $db->statement("SELECT setval(pg_get_serial_sequence('{$table}', 'id'), COALESCE((SELECT MAX(id) FROM {$table}), 1), (SELECT COUNT(*) > 0 FROM {$table}))");
        }
    }

    /**
     * @return list<string>
     */
    private function metadataTables(): array
    {
        return ['backup_schedules', 'backup_records', 'restore_histories', 'audit_logs'];
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @param  array{restored_files: int, roots: int}|null  $restoredFiles
     * @return array<string, mixed>
     */
    private function postRestoreVerification(
        string $connectionName,
        BackupRecord $record,
        array $manifest,
        ?array $restoredFiles,
        bool $includesDatabase = true,
    ): array {
        $db = DB::connection($connectionName);
        $db->selectOne('select 1 as ok');

        $tables = ['users', 'migrations'];
        $existingTables = $includesDatabase
            ? $db->table('information_schema.tables')
                ->where('table_schema', 'public')
                ->whereIn('table_name', array_merge($tables, ['file_attachments']))
                ->pluck('table_name')
                ->all()
            : [];

        $migrationsCount = in_array('migrations', $existingTables, true) ? $db->table('migrations')->count() : 0;
        $usersCount = in_array('users', $existingTables, true) ? $db->table('users')->count() : 0;

        $expectedFiles = (int) ($manifest['file_count'] ?? 0);
        $restoredFilesCount = $restoredFiles['restored_files'] ?? null;
        $expectsFiles = $record->backup_type !== BackupType::Database;
        $fileCountOk = ! $expectsFiles
            || ($restoredFilesCount !== null && $restoredFilesCount === $expectedFiles);

        $attachmentTotal = 0;
        $attachmentPresent = 0;

        if (in_array('file_attachments', $existingTables, true)) {
            $attachments = $db->table('file_attachments')->select(['disk', 'path'])->limit(2000)->get();
            foreach ($attachments as $attachment) {
                $disk = (string) ($attachment->disk ?? '');
                $path = (string) ($attachment->path ?? '');
                if ($disk === '' || $path === '') {
                    continue;
                }
                $attachmentTotal++;
                if ($this->storage->exists($disk, $path)) {
                    $attachmentPresent++;
                }
            }
        }

        $consistencyOk = $attachmentTotal === 0 || $attachmentPresent === $attachmentTotal;
        $databaseOk = ! $includesDatabase
            || (in_array('users', $existingTables, true)
                && in_array('migrations', $existingTables, true)
                && $migrationsCount > 0);
        $ok = $databaseOk && $fileCountOk && $consistencyOk;

        return [
            'ok' => $ok,
            'database_connected' => true,
            'database_restored' => $includesDatabase,
            'tables_checked' => $existingTables,
            'migrations_count' => $migrationsCount,
            'users_count' => $usersCount,
            'files_restored' => $restoredFilesCount,
            'files_expected' => $expectsFiles ? $expectedFiles : null,
            'file_count_ok' => $fileCountOk,
            'attachment_total' => $attachmentTotal,
            'attachment_present' => $attachmentPresent,
            'file_consistency_ok' => $consistencyOk,
            'verified_at' => now()->toIso8601String(),
        ];
    }

    private function assertTargetEnvironment(RestoreHistory $history): void
    {
        $allowed = config('sim_serti.backup.restore_allowed_environments', ['production']);
        $allowed = is_array($allowed) && $allowed !== [] ? array_map('strval', $allowed) : ['production'];
        $target = (string) ($history->target_environment ?: 'production');

        if (! in_array($target, $allowed, true)) {
            throw new RuntimeException('Target environment restore tidak diizinkan: '.$target);
        }

        $connectionName = (string) (config('sim_serti.backup.restore_connection') ?: config('database.default'));
        $config = config("database.connections.{$connectionName}");

        if (! is_array($config) || ($config['driver'] ?? null) !== 'pgsql') {
            throw new RuntimeException('Koneksi target restore harus PostgreSQL.');
        }

        if (! filled($config['database'] ?? null)) {
            throw new RuntimeException('Database target restore belum dikonfigurasi.');
        }
    }

    private function syncHistoryToTarget(string $connectionName, RestoreHistory $history): void
    {
        if ($connectionName === (string) config('database.default')) {
            return;
        }

        try {
            DB::connection($connectionName)->table('restore_histories')
                ->where('id', $history->getKey())
                ->update([
                    'status' => $history->status?->value,
                    'started_at' => $history->started_at,
                    'completed_at' => $history->completed_at,
                    'duration_seconds' => $history->duration_seconds,
                    'verification_result' => $history->verification_result ? json_encode($history->verification_result) : null,
                    'error_message' => $history->error_message,
                    'updated_at' => now(),
                ]);
        } catch (Throwable) {
            // Target staging/alternate connection mungkin tidak memiliki tabel yang sama.
        }
    }
}
