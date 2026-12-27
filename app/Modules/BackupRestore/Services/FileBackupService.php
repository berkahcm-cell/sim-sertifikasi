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
     * Ekstrak arsip file backup ke root terkonfigurasi. Path relatif divalidasi
     * ketat untuk mencegah path traversal.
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
        $restored = 0;
        $usedRoots = [];

        try {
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

                $targetRoot = $roots[$index];

                if ($this->isWithin($targetRoot, $this->absolutePath('public'))) {
                    throw new RuntimeException('Restore file ke direktori public ditolak.');
                }

                $target = rtrim($targetRoot, '\\/').DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);
                $parent = dirname($target);

                if (! is_dir($parent) && ! @mkdir($parent, 0770, true) && ! is_dir($parent)) {
                    throw new RuntimeException('Direktori tujuan restore file tidak dapat dibuat.');
                }

                $stream = $zip->getStream($name);
                if ($stream === false) {
                    throw new RuntimeException('Gagal membaca file dari arsip backup.');
                }

                $out = fopen($target, 'wb');
                if ($out === false) {
                    fclose($stream);
                    throw new RuntimeException('File tujuan restore tidak dapat ditulis.');
                }

                try {
                    stream_copy_to_stream($stream, $out);
                } finally {
                    fclose($stream);
                    fclose($out);
                }

                $restored++;
                $usedRoots[$index] = true;
            }
        } finally {
            $zip->close();
        }

        return ['restored_files' => $restored, 'roots' => count($usedRoots)];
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
