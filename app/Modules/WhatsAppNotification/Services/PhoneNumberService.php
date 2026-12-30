<?php

namespace App\Modules\WhatsAppNotification\Services;

/**
 * Normalisasi dan validasi nomor telepon ke format E.164 (tanpa tanda +).
 *
 * - Awalan 08... (Indonesia) diubah menjadi 628...
 * - Awalan +62 / 62 dipertahankan sebagai 62...
 * - Nomor hanya berisi digit dan panjang 8-15 digit sesuai E.164.
 */
class PhoneNumberService
{
    public function normalize(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $value = trim($raw);

        if ($value === '') {
            return null;
        }

        // Tolak huruf atau karakter yang tidak wajar sebelum membersihkan pemisah umum.
        if (! preg_match('/^[0-9+\s().\-]+$/', $value)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            // Toleransi input nomor seluler Indonesia tanpa awalan 0.
            $digits = '62'.$digits;
        }

        if (str_starts_with($digits, '62')) {
            if (! preg_match('/^628[0-9]{6,12}$/', $digits)) {
                return null;
            }

            return $digits;
        }

        // E.164 internasional: digit pertama 1-9, total 8-15 digit.
        if (! preg_match('/^[1-9][0-9]{7,14}$/', $digits)) {
            return null;
        }

        return $digits;
    }

    public function isValid(?string $raw): bool
    {
        return $this->normalize($raw) !== null;
    }

    public function display(?string $raw): string
    {
        $normalized = $this->normalize($raw);

        return $normalized ? '+'.$normalized : '-';
    }

    public function isValidNormalized(?string $normalized): bool
    {
        if ($normalized === null || $normalized === '' || str_starts_with($normalized, '+')) {
            return false;
        }

        if (! preg_match('/^[0-9]+$/', $normalized)) {
            return false;
        }

        return $this->normalize($normalized) === $normalized;
    }
}
