<?php

namespace App\Modules\BackupRestore\Services;

use App\Models\User;
use App\Modules\BackupRestore\Enums\BackupStatus;
use App\Modules\BackupRestore\Enums\BackupType;
use App\Modules\BackupRestore\Enums\VerificationStatus;
use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\UserManagement\Services\AuditLogService;
use Throwable;
use ZipArchive;

class BackupVerifierService
{
    public function __construct(
        private readonly BackupStorageService $storage,
        private readonly BackupEncryptionService $encryption,
        private readonly PgBinaryLocator $binaries,
        private readonly AuditLogService $audit,
        private readonly BackupNotificationService $notifications,
    ) {}

    /**
     * @return array{valid: bool, checks: array<string, array{ok: bool, label: string, message: string}>, manifest: ?array<string, mixed>, error: ?string}
     */
    public function inspect(BackupRecord $record, bool $forRestore = false): array
    {
        $checks = [];
        $manifest = null;
        $error = null;
        $tempDir = null;

        $add = static function (string $key, string $label, bool $ok, string $message) use (&$checks): void {
            $checks[$key] = ['ok' => $ok, 'label' => $label, 'message' => $message];
        };

        try {
            $add('file', 'File backup tersedia', false, 'Belum diperiksa.');
            $add('checksum', 'Checksum SHA-256', false, 'Belum diperiksa.');
            $add('decryption', 'Dekripsi arsip', false, 'Belum diperiksa.');
            $add('manifest', 'Manifest backup', false, 'Belum diperiksa.');
            $add('components', 'Checksum komponen', false, 'Belum diperiksa.');
            $add('compatibility', 'Kompatibilitas versi', false, 'Belum diperiksa.');

            if (! $this->storage->exists($record->storage_disk, $record->storage_path)) {
                $add('file', 'File backup tersedia', false, 'File backup tidak ditemukan pada penyimpanan.');
                $error = 'File backup tidak ditemukan.';

                return ['valid' => false, 'checks' => $checks, 'manifest' => null, 'error' => $error];
            }
            $add('file', 'File backup tersedia', true, 'File backup ditemukan.');

            $tempDir = $this->storage->tempDirectory('verify');
            $localFile = $tempDir.DIRECTORY_SEPARATOR.'archive.bin';
            $this->storage->getToLocal($record->storage_disk, $record->storage_path, $localFile);
            $actualChecksum = $this->storage->checksumLocal($localFile);
            $expectedChecksum = (string) ($record->checksum ?: $record->checksum_sha256);

            if ($expectedChecksum !== '' && hash_equals($expectedChecksum, $actualChecksum)) {
                $add('checksum', 'Checksum SHA-256', true, 'Checksum arsip sesuai dengan metadata.');
            } else {
                $add('checksum', 'Checksum SHA-256', false, 'Checksum arsip tidak sesuai dengan metadata (file berubah/rusak).');
                $error = 'Checksum backup tidak sesuai.';
            }

            $plainZip = $localFile;

            if ($record->isEncrypted()) {
                try {
                    $plainZip = $tempDir.DIRECTORY_SEPARATOR.'decrypted.zip';
                    $this->encryption->decryptFile($localFile, $plainZip);
                    $add('decryption', 'Dekripsi arsip', true, 'Arsip berhasil didekripsi dengan kunci yang dikonfigurasi.');
                } catch (Throwable $exception) {
                    $add('decryption', 'Dekripsi arsip', false, 'Arsip terenkripsi tidak dapat didekripsi dengan kunci yang tersedia.');
                    $error ??= $this->safeMessage($exception->getMessage());

                    return ['valid' => false, 'checks' => $checks, 'manifest' => null, 'error' => $error];
                }
            } else {
                $add('decryption', 'Dekripsi arsip', true, 'Arsip tidak terenkripsi.');
            }

            $archive = $this->verifyArchive($plainZip, $record->backup_uuid, $record->backup_type);
            $manifest = $archive['manifest'];

            $add('manifest', 'Manifest backup', $archive['checks']['manifest']['ok'] ?? false, $archive['checks']['manifest']['message'] ?? 'Manifest tidak valid.');
            $add('components', 'Checksum komponen', $archive['checks']['components']['ok'] ?? false, $archive['checks']['components']['message'] ?? 'Komponen tidak valid.');

            if (! $archive['valid'] && $error === null) {
                $error = $archive['error'] ?? 'Verifikasi arsip backup gagal.';
            }

            $compatible = $forRestore ? $this->checkRestoreCompatibility($record, $manifest, $reason) : true;
            if ($forRestore) {
                $add('compatibility', 'Kompatibilitas versi', $compatible, $compatible ? 'Versi aplikasi, format backup, dan PostgreSQL kompatibel.' : (string) $reason);
                if (! $compatible) {
                    $error ??= (string) $reason;
                }
            } else {
                $add('compatibility', 'Kompatibilitas versi', true, 'Tidak diperlukan untuk verifikasi rutin.');
            }

            $checksumOk = $checks['checksum']['ok'] ?? false;
            $valid = $checksumOk
                && ($checks['manifest']['ok'] ?? false)
                && ($checks['components']['ok'] ?? false)
                && ($checks['decryption']['ok'] ?? false)
                && $compatible;

            return [
                'valid' => $valid,
                'checks' => $checks,
                'manifest' => $manifest,
                'error' => $valid ? null : ($error ?? 'Verifikasi backup gagal.'),
            ];
        } catch (Throwable $exception) {
            $error = $this->safeMessage($exception->getMessage());

            return ['valid' => false, 'checks' => $checks, 'manifest' => null, 'error' => $error];
        } finally {
            $this->storage->removeDirectory($tempDir);
        }
    }

    /**
     * Verifikasi arsip polos (ZIP berisi manifest.json + komponen).
     *
     * @return array{valid: bool, checks: array<string, array{ok: bool, message: string}>, manifest: ?array<string, mixed>, error: ?string}
     */
    public function verifyArchive(string $zipPath, ?string $expectedUuid = null, ?BackupType $expectedType = null): array
    {
        $checks = [
            'manifest' => ['ok' => false, 'message' => 'Manifest tidak diperiksa.'],
            'components' => ['ok' => false, 'message' => 'Komponen tidak diperiksa.'],
        ];
        $manifest = null;
        $error = null;

        if (! is_file($zipPath)) {
            return ['valid' => false, 'checks' => $checks, 'manifest' => null, 'error' => 'Arsip backup tidak ditemukan.'];
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            return ['valid' => false, 'checks' => $checks, 'manifest' => null, 'error' => 'Arsip backup rusak atau bukan ZIP yang valid.'];
        }

        try {
            $raw = $zip->getFromName('manifest.json');
            if (! is_string($raw) || $raw === '') {
                $checks['manifest'] = ['ok' => false, 'message' => 'manifest.json tidak ditemukan di dalam arsip.'];

                return ['valid' => false, 'checks' => $checks, 'manifest' => null, 'error' => 'Manifest backup tidak ditemukan.'];
            }

            try {
                $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            } catch (Throwable) {
                $checks['manifest'] = ['ok' => false, 'message' => 'manifest.json bukan JSON yang valid.'];

                return ['valid' => false, 'checks' => $checks, 'manifest' => null, 'error' => 'Manifest backup rusak.'];
            }

            if (! is_array($decoded)) {
                $checks['manifest'] = ['ok' => false, 'message' => 'Struktur manifest tidak valid.'];

                return ['valid' => false, 'checks' => $checks, 'manifest' => null, 'error' => 'Manifest backup tidak valid.'];
            }

            $manifest = $decoded;
            $manifestOk = true;
            $manifestMessage = 'Manifest lengkap dan sesuai metadata.';

            foreach (['backup_uuid', 'backup_type', 'created_at', 'application_version', 'components', 'checksum'] as $field) {
                if (! array_key_exists($field, $manifest)) {
                    $manifestOk = false;
                    $manifestMessage = "Field manifest {$field} tidak ditemukan.";
                    break;
                }
            }

            if ($manifestOk && (! is_array($manifest['components']) || $manifest['components'] === [])) {
                $manifestOk = false;
                $manifestMessage = 'Daftar komponen manifest kosong.';
            }

            if ($manifestOk && (int) ($manifest['schema_version'] ?? 0) !== 1) {
                $manifestOk = false;
                $manifestMessage = 'Versi skema manifest tidak didukung.';
            }

            if ($manifestOk && $expectedUuid !== null && ! hash_equals((string) $expectedUuid, (string) $manifest['backup_uuid'])) {
                $manifestOk = false;
                $manifestMessage = 'UUID manifest tidak sesuai dengan metadata backup.';
            }

            if ($manifestOk && $expectedType !== null) {
                $type = $manifest['backup_type'] instanceof BackupType ? $manifest['backup_type']->value : (string) $manifest['backup_type'];
                if ($type !== $expectedType->value) {
                    $manifestOk = false;
                    $manifestMessage = 'Jenis backup pada manifest tidak sesuai.';
                }
            }

            $checks['manifest'] = ['ok' => $manifestOk, 'message' => $manifestMessage];

            if (! $manifestOk) {
                $error = $manifestMessage;

                return ['valid' => false, 'checks' => $checks, 'manifest' => $manifest, 'error' => $error];
            }

            $componentsOk = true;
            $componentsMessage = 'Seluruh checksum komponen sesuai.';
            $required = match ((string) $manifest['backup_type']) {
                BackupType::Database->value => ['database.dump'],
                BackupType::File->value => ['files.zip'],
                BackupType::Full->value => ['database.dump', 'files.zip'],
                default => [],
            };

            if ($required === []) {
                $componentsOk = false;
                $componentsMessage = 'Jenis backup pada manifest tidak dikenal.';
            }

            $found = [];

            foreach ($manifest['components'] as $component) {
                if (! is_array($component)
                    || ! isset($component['path'], $component['sha256'], $component['size'])
                    || ! is_string($component['path'])
                    || ! $this->isSafeComponentPath($component['path'])) {
                    $componentsOk = false;
                    $componentsMessage = 'Entri komponen manifest tidak valid.';
                    break;
                }

                $path = $component['path'];
                $found[] = $path;
                $stat = $zip->statName($path);

                if ($stat === false) {
                    $componentsOk = false;
                    $componentsMessage = "Komponen {$path} tidak ditemukan di dalam arsip.";
                    break;
                }

                if ((int) $stat['size'] !== (int) $component['size']) {
                    $componentsOk = false;
                    $componentsMessage = "Ukuran komponen {$path} tidak sesuai manifest.";
                    break;
                }

                $stream = $zip->getStream($path);
                if ($stream === false) {
                    $componentsOk = false;
                    $componentsMessage = "Komponen {$path} tidak dapat dibaca.";
                    break;
                }

                $context = hash_init('sha256');
                hash_update_stream($context, $stream);
                fclose($stream);
                $hash = hash_final($context);

                if (! hash_equals((string) $component['sha256'], $hash)) {
                    $componentsOk = false;
                    $componentsMessage = "Checksum komponen {$path} tidak sesuai (data rusak/berubah).";
                    break;
                }
            }

            if ($componentsOk) {
                foreach ($required as $requiredPath) {
                    if (! in_array($requiredPath, $found, true)) {
                        $componentsOk = false;
                        $componentsMessage = "Komponen wajib {$requiredPath} tidak tercantum pada manifest.";
                        break;
                    }
                }
            }

            if ($componentsOk && ! hash_equals($this->componentsChecksum((array) $manifest['components']), (string) $manifest['checksum'])) {
                $componentsOk = false;
                $componentsMessage = 'Checksum gabungan manifest tidak sesuai.';
            }

            $checks['components'] = ['ok' => $componentsOk, 'message' => $componentsMessage];

            return [
                'valid' => $manifestOk && $componentsOk,
                'checks' => $checks,
                'manifest' => $manifest,
                'error' => $componentsOk ? null : $componentsMessage,
            ];
        } finally {
            $zip->close();
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $components
     */
    public function componentsChecksum(array $components): string
    {
        $lines = [];
        foreach ($components as $component) {
            $lines[] = ($component['path'] ?? '').':'.($component['sha256'] ?? '').':'.($component['size'] ?? '');
        }

        return hash('sha256', implode("\n", $lines));
    }

    /**
     * @param  array<string, mixed>  $result
     */
    public function updateRecord(BackupRecord $record, array $result, ?User $actor = null, bool $notify = true): BackupRecord
    {
        $valid = (bool) ($result['valid'] ?? false);
        $message = $valid
            ? 'Verifikasi berhasil: checksum, manifest, dan komponen sesuai.'
            : $this->safeMessage((string) ($result['error'] ?? 'Verifikasi backup gagal.'));

        $old = [
            'status' => $record->status?->value,
            'verification_status' => $record->verification_status?->value,
        ];

        if ($valid) {
            if (in_array($record->status, [BackupStatus::Completed, BackupStatus::Verified, BackupStatus::Failed, BackupStatus::Corrupted, BackupStatus::Expired], true)
                && $record->storage_path !== null) {
                $record->status = BackupStatus::Verified;
            }
            $record->verification_status = VerificationStatus::Verified;
            $record->verification_message = $message;
            $record->verified_at = now();
            if ($record->status === BackupStatus::Verified) {
                $record->error_message = null;
            }
        } else {
            $record->verification_status = VerificationStatus::Failed;
            $record->verification_message = $message;
            $record->error_message = $message;
            if (! in_array($record->status, [BackupStatus::Pending, BackupStatus::Running], true) && $record->storage_path !== null) {
                $record->status = BackupStatus::Corrupted;
            }
        }

        $record->save();

        $this->audit->recordEvent(
            $actor,
            $valid ? 'backup.verify.success' : 'backup.verify.failed',
            'backup_record',
            $record->getKey(),
            $old,
            [
                'status' => $record->status?->value,
                'verification_status' => $record->verification_status?->value,
                'backup_uuid' => $record->backup_uuid,
            ],
            $valid ? 'Verifikasi backup berhasil.' : 'Verifikasi backup gagal: checksum/manifest tidak valid.',
        );

        if ($notify) {
            if ($valid) {
                $this->notifications->verificationSucceeded($record);
            } else {
                $this->notifications->verificationFailed($record, $message);
            }
        }

        return $record;
    }

    public function verifyRecord(BackupRecord $record, ?User $actor = null, bool $forRestore = false, bool $notify = true): array
    {
        $result = $this->inspect($record, $forRestore);
        $this->updateRecord($record, $result, $actor, $notify);

        return $result;
    }

    /**
     * @param  array<string, mixed>|null  $manifest
     */
    private function checkRestoreCompatibility(BackupRecord $record, ?array $manifest, ?string &$reason): bool
    {
        $reason = null;

        if (! in_array($record->backup_type, [BackupType::Database, BackupType::File, BackupType::Full], true)) {
            $reason = 'Jenis backup tidak mendukung restore.';

            return false;
        }

        if (! is_array($manifest)) {
            $reason = 'Manifest backup tidak tersedia.';

            return false;
        }

        if ((int) ($manifest['schema_version'] ?? 0) !== 1) {
            $reason = 'Versi skema backup tidak didukung oleh aplikasi ini.';

            return false;
        }

        $currentApp = (string) config('sim_serti.version', '1.0.0');
        $backupApp = (string) ($manifest['application_version'] ?? $record->application_version ?? '');

        if ($this->majorVersion($currentApp) !== $this->majorVersion($backupApp)) {
            $reason = sprintf('Versi aplikasi backup (%s) tidak kompatibel dengan aplikasi saat ini (%s).', $backupApp ?: '-', $currentApp);

            return false;
        }

        $backupPgMajor = $this->parsePostgresMajor((string) ($manifest['database_version'] ?? $record->database_version ?? ''));
        try {
            $client = $this->binaries->find('pg_restore');
            $clientMajor = $this->binaries->majorVersion($client);

            if ($backupPgMajor !== null && $clientMajor !== null && $clientMajor < $backupPgMajor) {
                $reason = sprintf('pg_restore versi %d lebih lama dari PostgreSQL backup versi %d.', $clientMajor, $backupPgMajor);

                return false;
            }
        } catch (Throwable $exception) {
            $reason = 'Binary pg_restore tidak tersedia untuk restore.';

            return false;
        }

        return true;
    }

    private function parsePostgresMajor(string $version): ?int
    {
        if (preg_match('/(\d+)(?:\.\d+)?/', $version, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    private function majorVersion(string $version): string
    {
        return explode('.', explode('-', $version)[0] ?? '')[0] ?? '';
    }

    private function isSafeComponentPath(string $path): bool
    {
        return in_array($path, ['database.dump', 'files.zip'], true);
    }

    private function safeMessage(string $message): string
    {
        $message = preg_replace('/\s+/', ' ', trim($message)) ?: 'Verifikasi backup gagal.';

        return mb_substr($message, 0, 500);
    }
}
