<?php

namespace App\Modules\Registration\Services;

use App\Enums\NotificationStatus;
use App\Modules\Notification\Models\Notification;
use App\Modules\Registration\Models\Registration;

/**
 * Notifikasi internal minimal untuk perubahan status pendaftaran.
 *
 * Channel selalu "database" karena konfigurasi email belum tentu aktif.
 * Notifikasi tidak pernah memuat NIK atau data pribadi lengkap.
 */
class RegistrationNotifier
{
    public function notify(Registration $registration, string $type, string $title, string $message): void
    {
        $user = $registration->applicant?->user;

        if (! $user) {
            return;
        }

        Notification::create([
            'user_id' => $user->getKey(),
            'notifiable_type' => $registration->getMorphClass(),
            'notifiable_id' => $registration->getKey(),
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'channel' => 'database',
            'status' => NotificationStatus::Sent,
            'sent_at' => now(),
            'data' => [
                'registration_number' => $registration->registration_number,
                'status' => $registration->status->value,
            ],
        ]);
    }
}
