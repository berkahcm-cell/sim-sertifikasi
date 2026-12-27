<?php

namespace App\Modules\BackupRestore\Services;

use RuntimeException;
use Symfony\Component\Process\Process;

class PgBinaryLocator
{
    public function find(string $binary): string
    {
        if (! in_array($binary, ['pg_dump', 'pg_restore', 'psql'], true)) {
            throw new RuntimeException('Binary PostgreSQL tidak diizinkan.');
        }

        $candidates = [];
        $configured = config('sim_serti.backup.pg_bin');

        if (is_string($configured) && $configured !== '') {
            $candidates[] = rtrim($configured, '\\/').DIRECTORY_SEPARATOR.$binary;
            $candidates[] = rtrim($configured, '\\/').DIRECTORY_SEPARATOR.$binary.'.exe';
        }

        $path = (string) getenv('PATH');
        foreach (explode(PATH_SEPARATOR, $path) as $directory) {
            $directory = trim($directory, '"');
            if ($directory === '') {
                continue;
            }
            $candidates[] = rtrim($directory, '\\/').DIRECTORY_SEPARATOR.$binary;
            $candidates[] = rtrim($directory, '\\/').DIRECTORY_SEPARATOR.$binary.'.exe';
        }

        // Jalur umum instalasi lokal (Laragon/Windows) sebagai fallback terdokumentasi.
        $globs = [
            'C:\\laragon\\bin\\postgresql\\*\\bin\\'.$binary.'.exe',
            'C:\\Program Files\\PostgreSQL\\*\\bin\\'.$binary.'.exe',
            '/usr/lib/postgresql/*/bin/'.$binary,
            '/usr/local/bin/'.$binary,
            '/usr/bin/'.$binary,
        ];

        foreach ($globs as $glob) {
            foreach (glob($glob) ?: [] as $match) {
                $candidates[] = $match;
            }
        }

        foreach ($candidates as $candidate) {
            if (is_file($candidate) && is_executable($candidate)) {
                return $candidate;
            }
        }

        throw new RuntimeException(sprintf(
            'Binary %s tidak ditemukan. Instal PostgreSQL client atau atur BACKUP_PG_BIN.',
            $binary,
        ));
    }

    public function majorVersion(string $binary): ?int
    {
        try {
            $process = new Process([$binary, '--version']);
            $process->setTimeout(15);
            $process->run();

            if (! $process->isSuccessful()) {
                return null;
            }

            if (preg_match('/(\d+)(?:\.\d+)?/', $process->getOutput(), $matches)) {
                return (int) $matches[1];
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }
}
