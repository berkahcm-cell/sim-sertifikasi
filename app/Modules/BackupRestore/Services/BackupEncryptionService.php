<?php

namespace App\Modules\BackupRestore\Services;

use RuntimeException;

class BackupEncryptionService
{
    private const MAGIC = 'SBR1';

    public function isAvailable(): bool
    {
        return filled(config('sim_serti.backup.encryption_key'));
    }

    public function isEncryptedFile(string $path): bool
    {
        if (! is_file($path)) {
            return false;
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return false;
        }

        $header = fread($handle, 4);
        fclose($handle);

        return $header === self::MAGIC;
    }

    public function encryptFile(string $sourcePath, string $destinationPath): void
    {
        $key = $this->key();
        $chunkSize = max(65536, (int) config('sim_serti.backup.encryption_chunk_bytes', 1048576));
        $in = fopen($sourcePath, 'rb');
        $out = fopen($destinationPath, 'wb');

        if ($in === false || $out === false) {
            if (is_resource($in)) {
                fclose($in);
            }
            if (is_resource($out)) {
                fclose($out);
            }
            throw new RuntimeException('File backup tidak dapat dibuka untuk enkripsi.');
        }

        try {
            $baseNonce = random_bytes(12);
            fwrite($out, self::MAGIC.$baseNonce);
            $index = 0;
            $wrote = false;

            while (! feof($in)) {
                $plain = fread($in, $chunkSize);
                if ($plain === false) {
                    throw new RuntimeException('Gagal membaca file backup saat enkripsi.');
                }
                if ($plain === '' && $wrote) {
                    break;
                }
                $wrote = true;

                $tag = '';
                $cipher = openssl_encrypt(
                    $plain,
                    'aes-256-gcm',
                    $key,
                    OPENSSL_RAW_DATA,
                    $this->chunkNonce($baseNonce, $index),
                    $tag,
                    self::MAGIC.':'.$index,
                    16,
                );

                if ($cipher === false) {
                    throw new RuntimeException('Enkripsi backup gagal.');
                }

                $payload = $cipher.$tag;
                fwrite($out, pack('N', strlen($payload)).$payload);
                $index++;
            }
        } finally {
            fclose($in);
            fclose($out);
        }
    }

    public function decryptFile(string $sourcePath, string $destinationPath): void
    {
        $key = $this->key();
        $in = fopen($sourcePath, 'rb');
        $out = fopen($destinationPath, 'wb');

        if ($in === false || $out === false) {
            if (is_resource($in)) {
                fclose($in);
            }
            if (is_resource($out)) {
                fclose($out);
            }
            throw new RuntimeException('File backup terenkripsi tidak dapat dibuka.');
        }

        try {
            $magic = fread($in, 4);
            if ($magic !== self::MAGIC) {
                throw new RuntimeException('Format file backup terenkripsi tidak valid.');
            }

            $baseNonce = fread($in, 12);
            if ($baseNonce === false || strlen($baseNonce) !== 12) {
                throw new RuntimeException('Header enkripsi backup tidak lengkap.');
            }

            $index = 0;

            while (! feof($in)) {
                $lengthBytes = fread($in, 4);
                if ($lengthBytes === false || $lengthBytes === '') {
                    break;
                }
                if (strlen($lengthBytes) !== 4) {
                    throw new RuntimeException('Struktur enkripsi backup rusak.');
                }

                $length = unpack('N', $lengthBytes)[1] ?? 0;
                if ($length < 16 || $length > 64 * 1024 * 1024) {
                    throw new RuntimeException('Ukuran blok enkripsi backup tidak valid.');
                }

                $payload = '';
                while (strlen($payload) < $length && ! feof($in)) {
                    $part = fread($in, $length - strlen($payload));
                    if ($part === false || $part === '') {
                        break;
                    }
                    $payload .= $part;
                }

                if (strlen($payload) !== $length) {
                    throw new RuntimeException('Data enkripsi backup terpotong.');
                }

                $tag = substr($payload, -16);
                $cipher = substr($payload, 0, -16);
                $plain = openssl_decrypt(
                    $cipher,
                    'aes-256-gcm',
                    $key,
                    OPENSSL_RAW_DATA,
                    $this->chunkNonce($baseNonce, $index),
                    $tag,
                    self::MAGIC.':'.$index,
                );

                if ($plain === false) {
                    throw new RuntimeException('Gagal mendekripsi backup: ciphertext tidak valid atau kunci enkripsi salah.');
                }

                fwrite($out, $plain);
                $index++;
            }

            if ($index === 0) {
                throw new RuntimeException('File backup terenkripsi tidak memiliki data.');
            }
        } finally {
            fclose($in);
            fclose($out);
        }
    }

    private function key(): string
    {
        $configured = config('sim_serti.backup.encryption_key');
        $configured = is_string($configured) ? trim($configured) : '';

        if ($configured === '') {
            throw new RuntimeException('BACKUP_ENCRYPTION_KEY belum dikonfigurasi. Enkripsi backup tidak dapat dijalankan.');
        }

        if (str_starts_with($configured, 'base64:')) {
            $decoded = base64_decode(substr($configured, 7), true);
            if ($decoded === false || strlen($decoded) !== 32) {
                throw new RuntimeException('Format BACKUP_ENCRYPTION_KEY tidak valid (harus 32 byte base64).');
            }

            return $decoded;
        }

        if (strlen($configured) === 64 && ctype_xdigit($configured)) {
            $decoded = hex2bin($configured);
            if ($decoded !== false && strlen($decoded) === 32) {
                return $decoded;
            }
        }

        if (strlen($configured) === 32) {
            return $configured;
        }

        $decoded = base64_decode($configured, true);
        if ($decoded !== false && strlen($decoded) === 32) {
            return $decoded;
        }

        throw new RuntimeException('Format BACKUP_ENCRYPTION_KEY tidak valid (harus 32 byte base64).');
    }

    private function chunkNonce(string $baseNonce, int $index): string
    {
        $suffix = pack('N', $index);
        $head = substr($baseNonce, 0, 8);
        $tail = substr($baseNonce, 8, 4);

        return $head.($tail ^ $suffix);
    }
}
