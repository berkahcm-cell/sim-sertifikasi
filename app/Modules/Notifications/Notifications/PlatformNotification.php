<?php

namespace App\Modules\Notifications\Notifications;

use App\Enums\NotificationStatus;
use App\Models\User;
use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use App\Modules\Notification\Models\Notification as PlatformNotificationRecord;
use App\Modules\Notification\Models\NotificationPreference;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Channels\MailChannel;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Notifikasi platform SIM-SERTI KOMSINDO.
 *
 * Kanal database menulis ke tabel `notifications` yang sudah ada melalui
 * PlatformDatabaseChannel, sedangkan email memakai MailChannel Laravel (queued).
 */
class PlatformNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public readonly string $type,
        public readonly string $title,
        public readonly string $message,
        public readonly string $category,
        public readonly array $data = [],
        public readonly ?string $url = null,
        public readonly ?string $eventKey = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        $preference = $notifiable instanceof User
            ? NotificationPreference::query()->where('user_id', $notifiable->getKey())->first()
            : null;

        $settings = app(ApplicationSettingsService::class)->notification();
        $channels = [];

        if ($settings['database_enabled'] && $this->categoryEnabled($preference) && ($preference?->database_enabled ?? true)) {
            $channels[] = PlatformDatabaseChannel::class;
        }

        if ($settings['email_enabled']
            && $this->categoryEnabled($preference)
            && ($preference?->email_enabled ?? true)
            && $notifiable instanceof User
            && filled($notifiable->email)) {
            $channels[] = MailChannel::class;
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $settings = app(ApplicationSettingsService::class)->notification();
        $prefix = trim((string) $settings['subject_prefix']);
        $appName = app(ApplicationSettingsService::class)->identity()['app_name'];

        $mail = (new MailMessage)
            ->subject(($prefix !== '' ? $prefix.' ' : '').$this->title)
            ->greeting('Halo '.($notifiable->name ?? 'Pengguna').',')
            ->line($this->message)
            ->line('Kategori: '.$this->categoryLabel().'.');

        if (filled($this->url)) {
            $mail->action('Buka '.$appName, $this->url);
        }

        return $mail
            ->line((string) $settings['email_footer'])
            ->salutation('Salam, '.$appName);
    }

    /**
     * @return array<string, mixed>
     */
    public function toPlatformArray(object $notifiable): array
    {
        return [
            'user_id' => $notifiable->getKey(),
            'notifiable_type' => $this->data['notifiable_type'] ?? null,
            'notifiable_id' => $this->data['notifiable_id'] ?? null,
            'type' => $this->type,
            'event_key' => $this->eventKey ?? $this->type,
            'category' => $this->category,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'channel' => 'database',
            'status' => NotificationStatus::Sent,
            'sent_at' => now(),
            'data' => collect($this->data)->except(['notifiable_type', 'notifiable_id'])->all(),
        ];
    }

    private function categoryEnabled(?NotificationPreference $preference): bool
    {
        if (! $preference) {
            return true;
        }

        return match ($this->category) {
            'payment' => $preference->payment_notifications,
            'certificate' => $preference->certificate_notifications,
            'assessment' => $preference->assessment_notifications,
            default => true,
        };
    }

    private function categoryLabel(): string
    {
        return match ($this->category) {
            'payment' => 'Pembayaran',
            'certificate' => 'Sertifikat',
            'assessment' => 'Asesmen',
            'backup' => 'Backup & Restore',
            default => Str::title($this->category),
        };
    }

    public function duplicateKey(): string
    {
        return $this->type.'|'.($this->eventKey ?? '');
    }

    public static function existsFor(User $user, string $type, string $eventKey): bool
    {
        return PlatformNotificationRecord::query()
            ->where('user_id', $user->getKey())
            ->where('type', $type)
            ->where('event_key', $eventKey)
            ->exists();
    }
}
