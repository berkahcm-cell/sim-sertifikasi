<?php

namespace App\Modules\BackupRestore\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class DatabaseBackupService
{
    public function __construct(
        private readonly PgBinaryLocator $binaries,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function connectionConfig(?string $connectionName = null): array
    {
        $name = $connectionName ?: (string) config('database.default');
        $config = config("database.connections.{$name}");

        if (! is_array($config) || ($config['driver'] ?? null) !== 'pgsql') {
            throw new RuntimeException('Koneksi database backup harus PostgreSQL.');
        }

        foreach (['host', 'port', 'database', 'username'] as $key) {
            if (! filled($config[$key] ?? null)) {
                throw new RuntimeException("Konfigurasi database {$key} belum diisi.");
            }
        }

        return $config + ['password' => ''];
    }

    public function serverVersion(?string $connectionName = null): string
    {
        try {
            $name = $connectionName ?: (string) config('database.default');
            $row = DB::connection($name)->selectOne('select version() as version');
            $version = (string) ($row->version ?? '');

            if (preg_match('/PostgreSQL\s+([0-9]+(?:\.[0-9]+)?)/i', $version, $matches)) {
                return 'PostgreSQL '.$matches[1];
            }

            return $version !== '' ? mb_substr($version, 0, 80) : 'PostgreSQL';
        } catch (Throwable) {
            return 'PostgreSQL (tidak diketahui)';
        }
    }

    public function serverMajorVersion(?string $connectionName = null): ?int
    {
        try {
            $name = $connectionName ?: (string) config('database.default');
            $row = DB::connection($name)->selectOne("select current_setting('server_version_num') as version_num");
            $number = (int) ($row->version_num ?? 0);

            return $number > 0 ? (int) floor($number / 10000) : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Dump database ke format custom PostgreSQL yang dapat dipulihkan pg_restore.
     *
     * @param  array<string, mixed>|null  $connection
     */
    public function dump(string $destinationPath, ?array $connection = null, ?string $connectionName = null): void
    {
        $connection ??= $this->connectionConfig($connectionName);
        $binary = $this->binaries->find('pg_dump');
        $directory = dirname($destinationPath);

        if (! is_dir($directory) && ! @mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Direktori tujuan dump database tidak dapat dibuat.');
        }

        $serverMajor = $this->serverMajorVersion($connectionName);
        $this->assertClientCompatible($binary, $serverMajor, 'pg_dump');

        $arguments = [
            $binary,
            '--format=custom',
            '--no-owner',
            '--no-privileges',
            '--host='.(string) $connection['host'],
            '--port='.(string) $connection['port'],
            '--username='.(string) $connection['username'],
            '--dbname='.(string) $connection['database'],
            '--file='.$destinationPath,
        ];

        $process = $this->runProcess($arguments, $connection);

        if (! $process->isSuccessful() || ! is_file($destinationPath) || filesize($destinationPath) === 0) {
            throw new RuntimeException('Backup database gagal: '.$this->sanitize($process->getErrorOutput() ?: $process->getOutput(), $connection));
        }
    }

    /**
     * Pastikan binary klien PostgreSQL tidak lebih lama dari versi server
     * untuk operasi backup/restore yang dipilih.
     */
    public function assertClientCompatible(string $binaryPath, ?int $serverMajor, string $operation = 'pg_dump'): void
    {
        if ($serverMajor === null) {
            return;
        }

        $clientMajor = $this->binaries->majorVersion($binaryPath);

        if ($clientMajor !== null && $clientMajor < $serverMajor) {
            throw new RuntimeException(sprintf(
                'Versi klien %s (%d) lebih lama dari versi server PostgreSQL (%d). Pasang klien PostgreSQL yang sesuai.',
                $operation,
                $clientMajor,
                $serverMajor,
            ));
        }
    }

    /**
     * Restore dump custom ke database target. Koneksi target diputus sebelum
     * pg_restore dijalankan untuk menghindari objek yang masih terkunci.
     *
     * @param  array<string, mixed>  $connection
     */
    public function restoreDump(
        string $dumpPath,
        array $connection,
        bool $clean = true,
        ?string $connectionName = null,
    ): void {
        if (! is_file($dumpPath) || filesize($dumpPath) === 0) {
            throw new RuntimeException('File dump database untuk restore tidak ditemukan.');
        }

        $binary = $this->binaries->find('pg_restore');
        $arguments = [
            $binary,
            '--no-owner',
            '--no-privileges',
            '--single-transaction',
            '--exit-on-error',
        ];

        if ($clean) {
            $arguments[] = '--clean';
            $arguments[] = '--if-exists';
        }

        $arguments[] = '--host='.(string) $connection['host'];
        $arguments[] = '--port='.(string) $connection['port'];
        $arguments[] = '--username='.(string) $connection['username'];
        $arguments[] = '--dbname='.(string) $connection['database'];
        $arguments[] = $dumpPath;

        if ($connectionName) {
            DB::purge($connectionName);
        }

        $process = $this->runProcess($arguments, $connection);

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Restore database gagal: '.$this->sanitize($process->getErrorOutput() ?: $process->getOutput(), $connection));
        }

        if ($connectionName) {
            DB::purge($connectionName);
            DB::connection($connectionName)->getPdo();
        }
    }

    /**
     * Jalankan proses PostgreSQL dengan PGPASSFILE sementara berizin ketat
     * sehingga password tidak pernah tampil di argumen command line.
     *
     * @param  list<string>  $arguments
     * @param  array<string, mixed>  $connection
     */
    private function runProcess(array $arguments, array $connection): Process
    {
        $passFile = null;
        $process = null;

        try {
            $passFile = $this->createPassFile($connection);
            $env = $this->processEnvironment($connection, $passFile);
            $process = new Process($arguments, base_path(), $env);
            $process->setTimeout((int) config('sim_serti.backup.pg_timeout', 3600));
            $process->run();

            return $process;
        } finally {
            if (is_string($passFile) && is_file($passFile)) {
                @unlink($passFile);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $connection
     */
    private function createPassFile(array $connection): ?string
    {
        $password = (string) ($connection['password'] ?? '');
        if ($password === '') {
            return null;
        }

        $passFile = tempnam(sys_get_temp_dir(), 'simserti-pgpass-');
        if ($passFile === false) {
            throw new RuntimeException('File kredensial sementara PostgreSQL tidak dapat dibuat.');
        }

        $escape = static fn (string $value): string => str_replace(['\\', ':'], ['\\\\', '\\:'], $value);
        $line = implode(':', [
            $escape((string) ($connection['host'] ?? 'localhost')),
            $escape((string) ($connection['port'] ?? '5432')),
            $escape((string) ($connection['database'] ?? '')),
            $escape((string) ($connection['username'] ?? '')),
            $escape($password),
        ]).PHP_EOL;

        if (file_put_contents($passFile, $line) === false) {
            @unlink($passFile);
            throw new RuntimeException('File kredensial sementara PostgreSQL tidak dapat ditulis.');
        }

        @chmod($passFile, 0600);

        return $passFile;
    }

    /**
     * @param  array<string, mixed>  $connection
     * @return array<string, string>
     */
    private function processEnvironment(array $connection, ?string $passFile = null): array
    {
        $env = getenv();
        $env = is_array($env) ? $env : [];
        unset($env['PGPASSWORD']);

        if ($passFile !== null) {
            $env['PGPASSFILE'] = $passFile;
        }

        $env['PGCONNECT_TIMEOUT'] = '15';

        if (($connection['sslmode'] ?? null) !== null) {
            $env['PGSSLMODE'] = (string) $connection['sslmode'];
        }

        return $env;
    }

    /**
     * @param  array<string, mixed>  $connection
     */
    public function sanitize(string $message, array $connection): string
    {
        $password = (string) ($connection['password'] ?? '');
        if ($password !== '') {
            $message = str_replace($password, '***', $message);
        }

        $key = (string) config('sim_serti.backup.encryption_key', '');
        if ($key !== '') {
            $message = str_replace($key, '***', $message);
        }

        $message = preg_replace('/(password\s*[=:]\s*)[^\s;]+/i', '$1***', $message) ?? $message;
        $message = preg_replace('/\s+/', ' ', trim($message)) ?? $message;

        return mb_substr($message, 0, 1200);
    }
}
