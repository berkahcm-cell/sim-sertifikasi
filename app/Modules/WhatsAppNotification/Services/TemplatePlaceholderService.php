<?php

namespace App\Modules\WhatsAppNotification\Services;

use Illuminate\Validation\ValidationException;

class TemplatePlaceholderService
{
    /** @var array<string, string> */
    public const ALLOWED = [
        'nama_asesi' => 'Nama Asesi',
        'nomor_pendaftaran' => 'Nomor Pendaftaran',
        'nama_skema' => 'Nama Skema',
        'nama_mitra' => 'Nama Mitra',
        'nama_tuk' => 'Nama TUK',
        'tanggal_uji' => 'Tanggal Uji',
        'waktu_uji' => 'Waktu Uji',
        'lokasi_uji' => 'Lokasi Uji',
        'nama_asesor' => 'Nama Asesor',
        'status_aplikasi' => 'Status Pendaftaran',
        'status_apl01' => 'Status APL-01',
        'status_apl02' => 'Status APL-02',
        'status_asesmen' => 'Status Asesmen',
        'status_keputusan' => 'Status Keputusan Sertifikasi',
        'nomor_sertifikat' => 'Nomor Sertifikat',
    ];

    /** @return array<string, string> */
    public function placeholders(): array
    {
        return self::ALLOWED;
    }

    /** @return list<string> */
    public function keys(): array
    {
        return array_keys(self::ALLOWED);
    }

    /** @return list<string> */
    public function extract(?string $body): array
    {
        if (blank($body)) {
            return [];
        }

        preg_match_all('/\{([a-zA-Z0-9_]+)\}/', (string) $body, $matches);

        $keys = array_values(array_unique($matches[1] ?? []));

        return array_values(array_filter($keys, fn (string $key): bool => array_key_exists($key, self::ALLOWED)));
    }

    /** @return list<string> */
    public function extractRaw(?string $body): array
    {
        if (blank($body)) {
            return [];
        }

        preg_match_all('/\{([^{}]+)\}/', (string) $body, $matches);

        return array_values(array_unique($matches[1] ?? []));
    }

    /** @return list<string> */
    public function unknown(?string $body): array
    {
        return array_values(array_filter(
            $this->extractRaw($body),
            fn (string $key): bool => ! array_key_exists($key, self::ALLOWED),
        ));
    }

    /**
     * @param  array<int, string>|null  $allowedKeys  null berarti seluruh placeholder yang dikenal.
     */
    public function assertValid(?string $body, ?array $allowedKeys = null): void
    {
        $unknown = $this->unknown($body);

        if ($unknown !== []) {
            throw ValidationException::withMessages([
                'message' => 'Placeholder tidak dikenal: {'.implode('}, {', $unknown).'}.',
            ]);
        }

        if ($allowedKeys !== null) {
            $normalized = array_map(static fn (string $key): string => ltrim(trim($key), '{}'), $allowedKeys);
            $used = $this->extract($body);
            $notAllowed = array_values(array_diff($used, $normalized));

            if ($notAllowed !== []) {
                throw ValidationException::withMessages([
                    'message' => 'Placeholder tidak diizinkan untuk template ini: {'.implode('}, {', $notAllowed).'}.',
                ]);
            }
        }
    }

    /**
     * @param  array<int, string>  $keys
     * @return list<string>
     */
    public function normalizeAllowed(array $keys): array
    {
        $normalized = array_map(static fn ($key): string => ltrim(trim((string) $key), '{}'), $keys);
        $unknown = array_values(array_filter($normalized, fn (string $key): bool => ! array_key_exists($key, self::ALLOWED)));

        if ($unknown !== []) {
            throw ValidationException::withMessages([
                'allowed_placeholders' => 'Variabel tidak dikenal: '.implode(', ', $unknown).'.',
            ]);
        }

        return array_values(array_unique($normalized));
    }

    /**
     * Ganti hanya placeholder yang dikenal dan diizinkan. Placeholder asing
     * tidak diproses/diganti.
     *
     * @param  array<string, mixed>  $context
     * @param  array<int, string>|null  $allowedKeys
     */
    public function render(string $body, array $context, ?array $allowedKeys = null): string
    {
        $keys = $allowedKeys === null
            ? array_keys(self::ALLOWED)
            : array_values(array_intersect(
                array_map(static fn (string $key): string => ltrim(trim($key), '{}'), $allowedKeys),
                array_keys(self::ALLOWED),
            ));

        $replacements = [];

        foreach ($keys as $key) {
            if (! array_key_exists($key, $context)) {
                continue;
            }

            $value = $context[$key];
            $replacements['{'.$key.'}'] = ($value === null || $value === '') ? '-' : (string) $value;
        }

        return strtr($body, $replacements);
    }
}
