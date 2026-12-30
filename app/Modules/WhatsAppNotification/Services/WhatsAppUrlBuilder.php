<?php

namespace App\Modules\WhatsAppNotification\Services;

use InvalidArgumentException;

/**
 * Pembangun URL Click-to-Chat WhatsApp (https://wa.me).
 *
 * Tidak ada token rahasia yang dimasukkan ke URL. Nomor tujuan harus sudah
 * ternormalisasi E.164 tanpa tanda +, spasi, atau tanda baca.
 */
class WhatsAppUrlBuilder
{
    public function __construct(private readonly PhoneNumberService $phones) {}

    public function build(string $recipientPhone, string $message): string
    {
        $phone = trim($recipientPhone);

        if (! $this->phones->isValidNormalized($phone)) {
            throw new InvalidArgumentException('Nomor tujuan WhatsApp tidak valid.');
        }

        $message = trim(str_replace(["\r\n", "\r"], "\n", $message));

        if ($message === '') {
            throw new InvalidArgumentException('Pesan WhatsApp tidak boleh kosong.');
        }

        return 'https://wa.me/'.$phone.'?text='.rawurlencode($message);
    }

    public function buildOrNull(?string $recipientPhone, ?string $message): ?string
    {
        if (blank($recipientPhone) || blank($message)) {
            return null;
        }

        try {
            return $this->build((string) $recipientPhone, (string) $message);
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
