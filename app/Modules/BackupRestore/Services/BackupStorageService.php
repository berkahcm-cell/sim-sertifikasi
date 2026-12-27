<?php

namespace App\Modules\BackupRestore\Services;

use App\Modules\BackupRestore\Models\BackupRecord;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class BackupStorageService
{
    /** @return array<string, string> */
    public function diskOptions(): array
    {
        return (array) config('sim_serti.backup.disks', []);
    }

    public function assertAllowedDisk(string $disk): void
    {
        if (! array_key_exists($disk, $this->diskOptions())) {
            throw new RuntimeException('Lokasi penyimpanan backup tidak dikenal.');
        }
    }

    public function disk(string $disk): Filesystem
    {
        $this->assertAllowedDisk($disk);

        return Storage::disk($disk);
    }

    public function diskRoot(string $disk): ?string
    {
        $config = config("filesystems.disks.{$disk}");

        if (is_array($config) && ($config['driver'] ?? null) === 'local' && isset($config['root'])) {
            return (string) $config['root'];
        }

        return null;
    }

    public function locationLabel(string $disk): string
    {
        if ($disk === 'backups') {
            $root = $this->diskRoot($disk);

            return $root ? 'storage/app/backups (privat, di luar public)' : 'Local Backup Storage';
        }

        $bucket = (string) config("filesystems.disks.{$disk}.bucket", '');
        $label = $this->diskOptions()[$disk] ?? $disk;

        return $bucket !== '' ? $label.' / '.$bucket : $label;
    }

    public function isConfigured(string $disk): bool
    {
        $config = config("filesystems.disks.{$disk}");

        if (! is_array($config)) {
            return false;
        }

        if (($config['driver'] ?? null) === 'local') {
            return filled($config['root'] ?? null);
        }

        return filled($config['bucket'] ?? null)
            && filled($config['key'] ?? null)
            && filled($config['secret'] ?? null);
    }

    /**
     * @return array{configured: bool, connected: bool, message: string, free_bytes: ?int, total_bytes: ?int, usage_percent: ?float, path: ?string}
     */
    public function status(string $disk): array
    {
        if (! array_key_exists($disk, $this->diskOptions())) {
            return [
                'configured' => false,
                'connected' => false,
                'message' => 'Disk backup tidak dikenal.',
                'free_bytes' => null,
                'total_bytes' => null,
                'usage_percent' => null,
                'path' => null,
            ];
        }

        $configured = $this->isConfigured($disk);

        if (! $configured) {
            return [
                'configured' => false,
                'connected' => false,
                'message' => 'Kredensial/bucket storage eksternal belum dikonfigurasi.',
                'free_bytes' => null,
                'total_bytes' => null,
                'usage_percent' => null,
                'path' => $this->locationLabel($disk),
            ];
        }

        try {
            $adapter = $this->disk($disk);
            $root = $this->diskRoot($disk);
            $free = null;
            $total = null;
            $usage = null;

            if ($root) {
                if (! is_dir($root)) {
                    @mkdir($root, 0770, true);
                }

                if (is_dir($root) && is_readable($root)) {
                    $free = @disk_free_space($root);
                    $total = @disk_total_space($root);
                    $free = $free === false ? null : (int) $free;
                    $total = $total === false ? null : (int) $total;
                    if ($free !== null && $total !== null && $total > 0) {
                        $usage = round((($total - $free) / $total) * 100, 1);
                    }
                }
            }

            if (! $root) {
                $adapter->exists('__connection_check__');
            } elseif (! is_dir($root)) {
                throw new RuntimeException('Direktori backup tidak dapat diakses.');
            }

            $connected = true;
            if ($free !== null && $free <= (int) config('sim_serti.backup.min_free_bytes', 52428800)) {
                $connected = false;
            }

            return [
                'configured' => true,
                'connected' => $connected,
                'message' => $connected ? 'Terhubung' : 'Ruang penyimpanan hampir penuh.',
                'free_bytes' => $free,
                'total_bytes' => $total,
                'usage_percent' => $usage,
                'path' => $this->locationLabel($disk),
            ];
        } catch (Throwable $exception) {
            return [
                'configured' => true,
                'connected' => false,
                'message' => $this->safeMessage($exception->getMessage()),
                'free_bytes' => null,
                'total_bytes' => null,
                'usage_percent' => null,
                'path' => $this->locationLabel($disk),
            ];
        }
    }

    /**
     * @return array{total_backups: int, total_size: int, last_backup_at: ?string, capacity_free: ?int, capacity_total: ?int, usage_percent: ?float, near_full: bool}
     */
    public function statistics(string $disk): array
    {
        $base = BackupRecord::query()->where('storage_disk', $disk)->whereNull('deleted_at');
        $status = $this->status($disk);
        $threshold = (int) (app(BackupSettingsService::class)->storage()['capacity_warning_percent'] ?? 85);
        $nearFull = false;

        if ($status['usage_percent'] !== null && $status['usage_percent'] >= $threshold) {
            $nearFull = true;
        }

        if ($status['free_bytes'] !== null && $status['free_bytes'] <= (int) config('sim_serti.backup.min_free_bytes', 52428800)) {
            $nearFull = true;
        }

        return [
            'total_backups' => (clone $base)->count(),
            'total_size' => (int) (clone $base)->sum('file_size'),
            'last_backup_at' => ($latest = (clone $base)->orderByDesc('completed_at')->orderByDesc('id')->value('completed_at')),
            'capacity_free' => $status['free_bytes'],
            'capacity_total' => $status['total_bytes'],
            'usage_percent' => $status['usage_percent'],
            'near_full' => $nearFull,
        ];
    }

    /**
     * @return array{total_backups: int, total_size: int}
     */
    public function aggregateStatistics(): array
    {
        return [
            'total_backups' => BackupRecord::query()->whereNull('deleted_at')->count(),
            'total_size' => (int) BackupRecord::query()->whereNull('deleted_at')->sum('file_size'),
        ];
    }

    public function putFile(string $disk, string $path, string $localPath): void
    {
        $stream = fopen($localPath, 'rb');
        if ($stream === false) {
            throw new RuntimeException('File backup sementara tidak dapat dibaca.');
        }

        try {
            $ok = $this->disk($disk)->put($path, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        if (! $ok) {
            throw new RuntimeException('Gagal menyalin arsip backup ke penyimpanan.');
        }
    }

    public function putContents(string $disk, string $path, string $contents): void
    {
        if (! $this->disk($disk)->put($path, $contents)) {
            throw new RuntimeException('Gagal menulis manifest backup ke penyimpanan.');
        }
    }

    public function getToLocal(string $disk, string $path, string $localPath): void
    {
        $stream = $this->disk($disk)->readStream($path);
        if ($stream === null) {
            throw new RuntimeException('File backup tidak ditemukan pada penyimpanan.');
        }

        $out = fopen($localPath, 'wb');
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
    }

    public function exists(string $disk, ?string $path): bool
    {
        if ($path === null || $path === '') {
            return false;
        }

        try {
            return $this->disk($disk)->exists($path);
        } catch (Throwable) {
            return false;
        }
    }

    public function size(string $disk, string $path): int
    {
        return (int) $this->disk($disk)->size($path);
    }

    public function delete(string $disk, ?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        try {
            $this->disk($disk)->delete($path);
        } catch (Throwable) {
            // Penghapusan file terbaik dilakukan; metadata tetap dicatat.
        }
    }

    public function checksum(string $disk, string $path): string
    {
        $stream = $this->disk($disk)->readStream($path);
        if ($stream === null) {
            throw new RuntimeException('File backup tidak ditemukan pada penyimpanan.');
        }

        $context = hash_init('sha256');

        try {
            hash_update_stream($context, $stream);
        } finally {
            fclose($stream);
        }

        return hash_final($context);
    }

    public function checksumLocal(string $path): string
    {
        $hash = hash_file('sha256', $path);
        if ($hash === false) {
            throw new RuntimeException('Checksum file backup tidak dapat dihitung.');
        }

        return $hash;
    }

    public function tempDirectory(string $prefix = 'backup'): string
    {
        $base = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'sim-serti-'.$prefix.'-'.bin2hex(random_bytes(8));

        if (! is_dir($base) && ! @mkdir($base, 0700, true) && ! is_dir($base)) {
            throw new RuntimeException('Direktori sementara backup tidak dapat dibuat.');
        }

        return $base;
    }

    public function removeDirectory(?string $directory): void
    {
        if (! $directory || ! is_dir($directory)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($items as $item) {
            if ($item->isDir() && ! $item->isLink()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }

        @rmdir($directory);
    }

    public function humanBytes(?int $bytes): string
    {
        $bytes = max(0, (int) $bytes);
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $index = 0;
        $value = (float) $bytes;

        while ($value >= 1024 && $index < count($units) - 1) {
            $value /= 1024;
            $index++;
        }

        return sprintf('%s %s', number_format($value, $index === 0 ? 0 : 2, ',', '.'), $units[$index]);
    }

    private function safeMessage(string $message): string
    {
        return mb_substr(preg_replace('/\s+/', ' ', trim($message)) ?: 'Koneksi storage gagal.', 0, 180);
    }
}
