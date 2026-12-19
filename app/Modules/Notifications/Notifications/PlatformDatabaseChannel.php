<?php

namespace App\Modules\Notifications\Notifications;

use App\Models\User;
use App\Modules\Notification\Models\Notification as PlatformNotificationRecord;
use Illuminate\Notifications\Notification;

/**
 * Kanal database khusus yang menulis ke tabel `notifications` milik aplikasi.
 * Tabel ini sudah ada sejak Sprint 02 dan dipakai notifier modul lain.
 */
class PlatformDatabaseChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notifiable instanceof User || ! $notification instanceof PlatformNotification) {
            return;
        }

        $payload = $notification->toPlatformArray($notifiable);
        $eventKey = (string) ($payload['event_key'] ?? $notification->type);

        $exists = PlatformNotificationRecord::query()
            ->where('user_id', $notifiable->getKey())
            ->where('type', $notification->type)
            ->where('event_key', $eventKey)
            ->exists();

        if ($exists) {
            return;
        }

        PlatformNotificationRecord::create($payload);
    }
}
