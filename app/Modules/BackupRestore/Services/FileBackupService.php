<?php

namespace App\Modules\BackupRestore\Services;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use ZipArchive;

class FileBackupService
{
    /**
     * @return list<string>
     */
    public function configuredRoots(): array
    {
        $roots = config('sim_serti.backup.source_roots', []);

        return is_array($roots) ? array_values(array_map('strval', $roots)) : [];
    }

    /**
     * @return list<string>
     */
    public function resolveRoots(): array
    {
        $resolved = [];

        foreach ($this->configuredRoots() as $root) {
            $resolved[] = $this->absolutePath($root);
        }

        return $resolved;
    }

    /**
     * @return array{file_count: int, uncompressed_size: int, roots: list<string>, skipped: int}
     */
    public function createArchive(string $zipPath): array
    {
        $directory = dirname($zipPath);
        if (! is_dir($directory) && ! @mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Direktori arsip file backup tidak dapat dibuat.');
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Arsip file backup tidak dapat dibuat.');
        }

        $fileCount = 0;
        $totalSize = 0;
        $skipped = 0;
        $roots = $this->configuredRoots();
        $excluded = $this->excludedAbsolutePaths();
        $backupRoot = $this->absolutePath('storage/app/backups');
        $publicRoot = $this->absolutePath('public');
        $closed = false;

        try {
            foreach ($this->resolveRoots() as $index => $root) {
                if (! is_dir($root)) {
                    continue;
                }

                if ($this->isWithin($root, $backupRoot)) {
                    continue;
                }

                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::LEAVES_ONLY,
                );

                /** @var SplFileInfo $file */
                foreach ($iterator as $file) {
                    if (! $file->isFile() || $file->isLink()) {
                        continue;
                    }

                    $absolute = $file->getPathname();

                    if ($this->isExcluded($absolute, $excluded, $backupRoot)) {
                        $skipped++;

                        continue;
                    }

                    if ($this->isWithin($absolute, $publicRoot)) {
                        $skipped++;

                        continue;
                    }

                    if ($this->looksTemporary($file)) {
                        $skipped++;

                        continue;
                    }

                    $relative = str_replace('\\', '/', substr($absolute, strlen(rtrim($root, '\\/')) + 1));
                    $entry = 'roots/'.$index.'/'.$relative;

                    if (! $zip->addFile($absolute, $entry)) {
                        throw new RuntimeException('Gagal menambahkan file ke arsip backup.');
                    }

                    $zip->setCompressionName($entry, ZipArchive::CM_DEFLATE, 6);
                    $fileCount++;
                    $totalSize += (int) $file->getSize();
                }
            }

            $zip->addFromString(
                'roots.json',
                json_encode(['roots' => $roots, 'file_count' => $fileCount], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            );

            if (! $zip->close()) {
                throw new RuntimeException('Arsip file backup gagal ditutup.');
            }
            $closed = true;
        } finally {
            if (! $closed) {
                @$zip->close();
            }
        }

        return [
            'file_count' => $fileCount,
            'uncompressed_size' => $totalSize,
            'roots' => $roots,
            'skipped' => $skipped,
        ];
    }

    /**
     * Ekstrak arsip file backup ke staging privat terlebih dahulu, validasi
     * seluruh entri (path traversal, symlink, ukuran/rasio kompresi), lalu
     * salin ke root terkonfigurasi setelah validasi selesai.
     *
     * @return array{restored_files: int, roots: int}
     */
    public function restoreArchive(string $zipPath): array
    {
        if (! is_file($zipPath)) {
            throw new RuntimeException('Arsip file backup tidak ditemukan.');
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Arsip file backup rusak atau tidak dapat dibuka.');
        }

        $roots = $this->resolveRoots();
        $publicRoot = $this->absolutePath('public');
        $stagingDir = null;
        $restored = 0;
        $usedRoots = [];
        $entries = [];

        $maxFiles = max(1, (int) config('sim_serti.backup.restore_max_files', 10000));
        $maxUncompressedBytes = max(1, (int) config('sim_serti.backup.restore_max_uncompressed_bytes', 2147483648));
        $maxRatio = max(1, (int) config('sim_serti.backup.restore_max_compression_ratio', 200));

        try {
            if ($zip->numFiles > $maxFiles) {
                throw new RuntimeException('Jumlah file di dalam arsip backup melebihi batas aman.');
            }

            $totalUncompressed = 0;
            $totalCompressed = 0;

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (! is_string($name) || $name === 'roots.json' || str_ends_with($name, '/')) {
                    continue;
                }

                if (! preg_match('#^roots/(\d+)/(.+)$#', $name, $matches)) {
                    throw new RuntimeException('Entri arsip file backup tidak dikenali.');
                }

                $index = (int) $matches[1];
                $relative = $matches[2];

                if (! isset($roots[$index])) {
                    throw new RuntimeException('Root tujuan restore file tidak tersedia.');
                }

                if (! $this->isSafeRelativePath($relative)) {
                    throw new RuntimeException('Path file di dalam arsip backup tidak aman.');
                }

                if ($this->isSymlinkEntry($zip, $i)) {
                    throw new RuntimeException('Arsip backup mengandung symlink yang tidak diizinkan.');
                }

                $stat = $zip->statIndex($i);
                $size = (int) ($stat['size'] ?? 0);
                $compressed = (int) ($stat['comp_size'] ?? 0);

                if ($size < 0 || $compressed < 0) {
                    throw new RuntimeException('Metadata ukuran entri arsip backup tidak valid.');
                }

                $totalUncompressed += $size;
                $totalCompressed += $compressed;

                if ($totalUncompressed > $maxUncompressedBytes) {
                    throw new RuntimeException('Ukuran hasil ekstraksi arsip backup melebihi batas aman.');
                }

                $targetRoot = $roots[$index];
                if ($this->isWithin($targetRoot, $publicRoot)) {
                    throw new RuntimeException('Restore file ke direktori public ditolak.');
                }

                $entries[] = [
                    'index' => $i,
                    'name' => $name,
                    'root_index' => $index,
                    'relative' => $relative,
                    'size' => $size,
                ];
            }

            if ($totalUncompressed > 0 && $totalUncompressed > max(1, $totalCompressed) * $maxRatio) {
                throw new RuntimeException('Rasio kompresi arsip backup mencurigakan (potensi archive bomb).');
            }

            $stagingDir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
                .DIRECTORY_SEPARATOR.'sim-serti-file-restore-'.bin2hex(random_bytes(8));
            if (! @mkdir($stagingDir, 0700, true) && ! is_dir($stagingDir)) {
                throw new RuntimeException('Direktori staging restore file tidak dapat dibuat.');
            }

            // Tahap 1: ekstrak ke staging tanpa menyentuh direktori aplikasi.
            foreach ($entries as $entry) {
                $staged = $stagingDir.DIRECTORY_SEPARATOR.$entry['root_index'].DIRECTORY_SEPARATOR
                    .str_replace('/', DIRECTORY_SEPARATOR, $entry['relative']);
                $stagedParent = dirname($staged);

                if (! is_dir($stagedParent) && ! @mkdir($stagedParent, 0700, true) && ! is_dir($stagedParent)) {
                    throw new RuntimeException('Direktori staging restore file tidak dapat dibuat.');
                }

                $stream = $zip->getStream($entry['name']);
                if ($stream === false) {
                    throw new RuntimeException('Gagal membaca file dari arsip backup.');
                }

                $out = fopen($staged, 'wb');
                if ($out === false) {
                    fclose($stream);
                    throw new RuntimeException('File staging restore tidak dapat ditulis.');
                }

                try {
                    $written = stream_copy_to_stream($stream, $out);
                } finally {
                    fclose($stream);
                    fclose($out);
                }

                if ($written === false || (int) $written !== (int) $entry['size']) {
                    throw new RuntimeException('Ukuran file hasil ekstraksi tidak sesuai metadata arsip.');
                }
            }

            // Tahap 2: setelah seluruh entri valid, salin ke root tujuan.
            foreach ($entries as $entry) {
                $index = $entry['root_index'];
                $targetRoot = $roots[$index];
                $target = rtrim($targetRoot, '\\/').DIRECTORY_SEPARATOR
                    .str_replace('/', DIRECTORY_SEPARATOR, $entry['relative']);

                if (! $this->isWithin($target, $targetRoot)) {
                    throw new RuntimeException('Path file di dalam arsip backup tidak aman.');
                }

                $parent = dirname($target);
                if (! is_dir($parent) && ! @mkdir($parent, 0770, true) && ! is_dir($parent)) {
                    throw new RuntimeException('Direktori tujuan restore file tidak dapat dibuat.');
                }

                $staged = $stagingDir.DIRECTORY_SEPARATOR.$index.DIRECTORY_SEPARATOR
                    .str_replace('/', DIRECTORY_SEPARATOR, $entry['relative']);

                if (! @copy($staged, $target)) {
                    throw new RuntimeException('File tujuan restore tidak dapat ditulis.');
                }

                @chmod($target, 0640);
                $restored++;
                $usedRoots[$index] = true;
            }
        } finally {
            $zip->close();
            if (is_string($stagingDir) && is_dir($stagingDir)) {
                $this->removeDirectory($stagingDir);
            }
        }

        return ['restored_files' => $restored, 'roots' => count($usedRoots)];
    }

    private function isSymlinkEntry(ZipArchive $zip, int $index): bool
    {
        $opsys = 0;
        $attributes = 0;

        if (! $zip->getExternalAttributesIndex($index, $opsys, $attributes)) {
            return false;
        }

        if ($opsys !== ZipArchive::OPSYS_UNIX) {
            return false;
        }

        $mode = ($attributes >> 16) & 0170000;

        return $mode === 0120000;
    }

    private function removeDirectory(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }

        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($items as $item) {
            $item->isDir() && ! $item->isLink()
                ? @rmdir($item->getPathname())
                : @unlink($item->getPathname());
        }

        @rmdir($directory);
    }

    /**
     * @return list<string>
     */
    public function excludedAbsolutePaths(): array
    {
        $paths = [];

        foreach ((array) config('sim_serti.backup.excluded_directories', []) as $path) {
            $paths[] = $this->absolutePath((string) $path);
        }

        return $paths;
    }

    public function absolutePath(string $path): string
    {
        $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, trim($path));

        if (preg_match('/^[A-Za-z]:\\\\/', $path) || str_starts_with($path, DIRECTORY_SEPARATOR)) {
            return rtrim($path, '\\/');
        }

        return rtrim(base_path($path), '\\/');
    }

    /**
     * Estimasi total ukuran file sumber backup untuk keputusan queue.
     */
    public function estimateSize(): int
    {
        $total = 0;
        $excluded = $this->excludedAbsolutePaths();
        $backupRoot = $this->absolutePath('storage/app/backups');
        $publicRoot = $this->absolutePath('public');

        foreach ($this->resolveRoots() as $root) {
            if (! is_dir($root) || $this->isWithin($root, $backupRoot)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY,
            );

            /** @var SplFileInfo $file */
            foreach ($iterator as $file) {
                if (! $file->isFile() || $file->isLink()) {
                    continue;
                }

                $absolute = $file->getPathname();

                if ($this->isExcluded($absolute, $excluded, $backupRoot)
                    || $this->isWithin($absolute, $publicRoot)
                    || $this->looksTemporary($file)) {
                    continue;
                }

                $total += (int) $file->getSize();
            }
        }

        return $total;
    }

    /**
     * @param  list<string>  $excluded
     */
    private function isExcluded(string $absolute, array $excluded, string $backupRoot): bool
    {
        if ($this->isWithin($absolute, $backupRoot)) {
            return true;
        }

        foreach ($excluded as $path) {
            if ($this->isWithin($absolute, $path)) {
                return true;
            }
        }

        $normalized = str_replace('\\', '/', $absolute);

        return str_contains($normalized, '/storage/framework/')
            || str_contains($normalized, '/storage/logs/')
            || str_contains($normalized, '/node_modules/')
            || str_contains($normalized, '/.git/');
    }

    private function looksTemporary(SplFileInfo $file): bool
    {
        $name = strtolower($file->getFilename());

        return str_ends_with($name, '.tmp')
            || str_ends_with($name, '.temp')
            || str_ends_with($name, '.part')
            || str_ends_with($name, '.cache')
            || str_starts_with($name, '~$')
            || $name === '.ds_store';
    }

    private function isWithin(string $path, string $parent): bool
    {
        $path = strtolower(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $this->normalizePath($path)));
        $parent = strtolower(rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $this->normalizePath($parent)), DIRECTORY_SEPARATOR));

        return $path === $parent || str_starts_with($path, $parent.DIRECTORY_SEPARATOR);
    }

    private function normalizePath(string $path): string
    {
        $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        $real = realpath($path);

        if ($real !== false) {
            return $real;
        }

        // Normalisasi manual untuk path yang belum ada.
        $isAbsolute = str_starts_with($path, DIRECTORY_SEPARATOR) || (bool) preg_match('/^[A-Za-z]:\\\\/', $path);
        $prefix = '';
        if (preg_match('/^([A-Za-z]:)\\\\/', $path, $matches)) {
            $prefix = $matches[1].DIRECTORY_SEPARATOR;
            $path = substr($path, strlen($prefix));
        } elseif ($isAbsolute) {
            $prefix = DIRECTORY_SEPARATOR;
            $path = ltrim($path, DIRECTORY_SEPARATOR);
        }

        $parts = [];
        foreach (explode(DIRECTORY_SEPARATOR, $path) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                array_pop($parts);

                continue;
            }
            $parts[] = $part;
        }

        return $prefix.implode(DIRECTORY_SEPARATOR, $parts);
    }

    private function isSafeRelativePath(string $relative): bool
    {
        if ($relative === '' || str_contains($relative, "\0") || str_contains($relative, '\\')) {
            return false;
        }

        if (str_starts_with($relative, '/') || preg_match('#^[A-Za-z]:#', $relative)) {
            return false;
        }

        foreach (explode('/', $relative) as $part) {
            if ($part === '' || $part === '.' || $part === '..') {
                return false;
            }
        }

        return true;
    }
}
