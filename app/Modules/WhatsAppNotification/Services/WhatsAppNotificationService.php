<?php

namespace App\Modules\WhatsAppNotification\Services;

use App\Models\User;
use App\Modules\Registration\Models\Registration;
use App\Modules\UserManagement\Services\AuditLogService;
use App\Modules\WhatsAppNotification\Enums\WhatsAppMessageStatus;
use App\Modules\WhatsAppNotification\Models\WhatsAppMessageTemplate;
use App\Modules\WhatsAppNotification\Models\WhatsAppNotificationLog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Alur penyiapan, pembukaan, konfirmasi manual, pembatalan, dan retensi
 * notifikasi WhatsApp Click-to-Chat.
 *
 * Modul ini tidak memanggil API/gateway WhatsApp. Status confirmed_sent hanya
 * merupakan konfirmasi manual pengirim, bukan bukti pengiriman atau diterima.
 */
class WhatsAppNotificationService
{
    public function __construct(
        private readonly WhatsAppAccessService $access,
        private readonly CertificationProgressService $progress,
        private readonly TemplatePlaceholderService $placeholders,
        private readonly WhatsAppUrlBuilder $urls,
        private readonly AuditLogService $audit,
    ) {}

    public function prepare(
        User $actor,
        Registration $registration,
        WhatsAppMessageTemplate $template,
        ?string $messageOverride = null,
        bool $draft = false,
        ?string $batchId = null,
    ): WhatsAppNotificationLog {
        if (! $this->access->canSendTo($actor, $registration)) {
            throw new AuthorizationException('Anda tidak berwenang menyiapkan notifikasi untuk pendaftaran ini.');
        }

        if (! $template->is_active) {
            throw ValidationException::withMessages([
                'template_id' => 'Template pesan tidak aktif. Pilih template aktif lainnya.',
            ]);
        }

        $registration->loadMissing([
            'applicant',
            'scheme',
            'mitra',
            'tuk',
        ]);

        $sender = $this->access->senderProfile($actor);

        if (! $sender['valid']) {
            throw ValidationException::withMessages([
                'sender_phone' => $sender['warning'] ?? 'Nomor pengirim tidak valid.',
            ]);
        }

        $recipient = $this->access->recipientProfile($registration);

        if (! $recipient['valid']) {
            throw ValidationException::withMessages([
                'recipient_phone' => $recipient['warning'] ?? 'Nomor penerima tidak valid.',
            ]);
        }

        $progress = $this->progress->evaluate($registration);
        $override = $messageOverride !== null ? trim($messageOverride) : '';
        $rawBody = $override !== '' ? $override : (string) $template->body;

        $this->placeholders->assertValid($rawBody);

        $message = trim(str_replace(["\r\n", "\r"], "\n", $this->placeholders->render($rawBody, $progress['context'])));

        if ($message === '') {
            throw ValidationException::withMessages([
                'message' => 'Pesan WhatsApp tidak boleh kosong.',
            ]);
        }

        if (mb_strlen($message) > 5000) {
            throw ValidationException::withMessages([
                'message' => 'Pesan WhatsApp maksimal 5000 karakter.',
            ]);
        }

        $batchId ??= (string) Str::uuid();
        $status = $draft ? WhatsAppMessageStatus::Draft : WhatsAppMessageStatus::Prepared;

        $log = WhatsAppNotificationLog::query()->create([
            'applicant_id' => $registration->applicant_id,
            'registration_id' => $registration->getKey(),
            'sender_user_id' => $actor->getKey(),
            'assessor_id' => $sender['assessor_id'],
            'sender_role' => $sender['role'],
            'sender_phone_snapshot' => $sender['phone'],
            'recipient_phone_snapshot' => $recipient['phone'],
            'template_id' => $template->getKey(),
            'message_body' => $message,
            'status' => $status,
            'prepared_at' => $draft ? null : now(),
            'metadata' => [
                'batch_id' => $batchId,
                'sender_name' => $sender['name'],
                'sender_source' => $sender['source'],
                'recipient_name' => $recipient['name'],
                'recipient_source' => $recipient['source'],
                'template_name' => $template->name,
                'template_subject' => $template->subject,
                'template_category' => $template->category,
                'registration_number' => $registration->registration_number,
                'scheme_name' => $registration->scheme?->name,
                'mitra_name' => $registration->mitra?->name,
                'tuk_name' => $registration->tuk?->name,
                'progress_percent' => $progress['percent'],
                'progress_current_step' => $progress['current_step'],
                'message_edited' => $override !== '',
                'manual_confirmation_required' => true,
            ],
        ]);

        $this->audit->recordEvent(
            $actor,
            'whatsapp.notification.prepare',
            'whatsapp_notification_log',
            $log->getKey(),
            null,
            [
                'registration_id' => $registration->getKey(),
                'template_id' => $template->getKey(),
                'status' => $log->status?->value,
                'sender_role' => $sender['role'],
            ],
            'Notifikasi WhatsApp disiapkan untuk pendaftaran '.($registration->registration_number ?: $registration->getKey()).'.',
        );

        return $log->fresh(['applicant', 'registration', 'template', 'sender', 'assessor']);
    }

    /**
     * Siapkan pesan untuk banyak asesi. Setiap penerima diproses terpisah
     * dalam transaksi sendiri sehingga kegagalan satu nomor tidak membatalkan
     * penerima lain.
     *
     * @param  array<int, int|string>  $registrationIds
     * @return array{logs: list<WhatsAppNotificationLog>, errors: array<int, string>, batch_id: string}
     */
    public function prepareBatch(
        User $actor,
        array $registrationIds,
        WhatsAppMessageTemplate $template,
        ?string $messageOverride = null,
        bool $draft = false,
    ): array {
        $batchId = (string) Str::uuid();
        $logs = [];
        $errors = [];

        $uniqueIds = array_values(array_unique(array_map('intval', $registrationIds)));

        foreach ($uniqueIds as $registrationId) {
            try {
                $registration = Registration::query()->find($registrationId);

                if (! $registration) {
                    $errors[$registrationId] = 'Pendaftaran tidak ditemukan.';
                    continue;
                }

                $logs[] = DB::transaction(fn (): WhatsAppNotificationLog => $this->prepare(
                    $actor,
                    $registration,
                    $template,
                    $messageOverride,
                    $draft,
                    $batchId,
                ));
            } catch (AuthorizationException) {
                $errors[$registrationId] = 'Anda tidak berwenang mengirim notifikasi untuk pendaftaran ini.';
            } catch (ValidationException $exception) {
                $errors[$registrationId] = collect($exception->errors())->flatten()->first() ?? 'Data tidak valid.';
            } catch (\Throwable $exception) {
                report($exception);
                $errors[$registrationId] = 'Gagal menyiapkan notifikasi untuk pendaftaran ini.';
            }
        }

        return [
            'logs' => $logs,
            'errors' => $errors,
            'batch_id' => $batchId,
        ];
    }

    public function updateMessage(
        User $actor,
        WhatsAppNotificationLog $log,
        string $messageBody,
        bool $logAudit = true,
    ): WhatsAppNotificationLog {
        $this->assertOwnership($actor, $log);

        if (! $log->status?->isEditable()) {
            throw ValidationException::withMessages([
                'message' => 'Pesan hanya dapat diubah saat berstatus draft atau disiapkan.',
            ]);
        }

        $raw = trim(str_replace(["\r\n", "\r"], "\n", $messageBody));

        if ($raw === '') {
            throw ValidationException::withMessages([
                'message' => 'Pesan WhatsApp tidak boleh kosong.',
            ]);
        }

        $this->placeholders->assertValid($raw);

        $registration = $log->registration()->with(['applicant', 'scheme', 'mitra', 'tuk'])->firstOrFail();
        $context = $this->progress->contextFor($registration);
        $message = trim($this->placeholders->render($raw, $context));

        if (mb_strlen($message) > 5000) {
            throw ValidationException::withMessages([
                'message' => 'Pesan WhatsApp maksimal 5000 karakter.',
            ]);
        }

        $metadata = $log->metadata ?? [];
        $metadata['message_edited'] = true;

        $log->forceFill([
            'message_body' => $message,
            'metadata' => $metadata,
        ])->save();

        if ($logAudit) {
            $this->audit->recordEvent(
                $actor,
                'whatsapp.notification.update_message',
                'whatsapp_notification_log',
                $log->getKey(),
                null,
                ['status' => $log->status?->value, 'message_length' => mb_strlen($message)],
                'Pesan notifikasi WhatsApp diperbarui sebelum dikirim.',
            );
        }

        return $log->fresh();
    }

    /**
     * @return array{log: WhatsAppNotificationLog, url: string}
     */
    public function open(User $actor, WhatsAppNotificationLog $log, ?string $messageBody = null): array
    {
        $this->assertOwnership($actor, $log);

        if (! $log->status?->isOpenable()) {
            throw ValidationException::withMessages([
                'status' => 'Pesan berstatus '.($log->status?->label() ?? '-').' tidak dapat dibuka ke WhatsApp.',
            ]);
        }

        if ($messageBody !== null && trim($messageBody) !== '' && $log->status->isEditable()) {
            $log = $this->updateMessage($actor, $log, $messageBody, false);
        }

        $url = $this->urls->build((string) $log->recipient_phone_snapshot, (string) $log->message_body);

        $metadata = $log->metadata ?? [];

        $log->forceFill([
            'status' => WhatsAppMessageStatus::Opened,
            'opened_at' => $log->opened_at ?? now(),
            'metadata' => array_merge($metadata, [
                'opened_by' => $actor->getKey(),
                'opened_at' => now()->toDateTimeString(),
            ]),
        ])->save();

        $this->audit->recordEvent(
            $actor,
            'whatsapp.notification.open',
            'whatsapp_notification_log',
            $log->getKey(),
            ['status' => WhatsAppMessageStatus::Prepared->value],
            ['status' => WhatsAppMessageStatus::Opened->value],
            'WhatsApp Click-to-Chat dibuka untuk notifikasi pendaftaran.',
        );

        return ['log' => $log->fresh(), 'url' => $url];
    }

    public function confirm(User $actor, WhatsAppNotificationLog $log, bool $confirmed, ?string $note = null): WhatsAppNotificationLog
    {
        $this->assertOwnership($actor, $log);

        if (! $confirmed) {
            throw ValidationException::withMessages([
                'confirmed' => 'Centang pernyataan konfirmasi manual sebelum menyimpan status terkirim.',
            ]);
        }

        if (! $log->status?->isConfirmable()) {
            throw ValidationException::withMessages([
                'status' => 'Status pesan saat ini tidak dapat dikonfirmasi manual.',
            ]);
        }

        $note = $note !== null ? trim($note) : null;

        if ($note !== null && mb_strlen($note) > 1000) {
            throw ValidationException::withMessages([
                'confirmation_note' => 'Catatan konfirmasi maksimal 1000 karakter.',
            ]);
        }

        $metadata = $log->metadata ?? [];
        $metadata['confirmed_by'] = $actor->getKey();
        $metadata['confirmed_by_name'] = $actor->name;
        $metadata['manual_confirmation_only'] = true;
        $previous = $log->status?->value;

        $log->forceFill([
            'status' => WhatsAppMessageStatus::ConfirmedSent,
            'confirmed_sent_at' => now(),
            'confirmation_note' => $note !== '' ? $note : null,
            'metadata' => $metadata,
        ])->save();

        $this->audit->recordEvent(
            $actor,
            'whatsapp.notification.confirm_manual',
            'whatsapp_notification_log',
            $log->getKey(),
            ['status' => $previous],
            ['status' => WhatsAppMessageStatus::ConfirmedSent->value],
            'Pengirim mengonfirmasi manual bahwa pesan telah dikirim melalui WhatsApp.',
        );

        return $log->fresh();
    }

    public function cancel(User $actor, WhatsAppNotificationLog $log, ?string $reason = null): WhatsAppNotificationLog
    {
        $this->assertOwnership($actor, $log);

        if (! $log->status?->isCancellable()) {
            throw ValidationException::withMessages([
                'status' => 'Status pesan saat ini tidak dapat dibatalkan.',
            ]);
        }

        $reason = $reason !== null ? trim($reason) : null;

        if ($reason !== null && mb_strlen($reason) > 1000) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan pembatalan maksimal 1000 karakter.',
            ]);
        }

        $metadata = $log->metadata ?? [];
        $metadata['cancelled_by'] = $actor->getKey();
        $metadata['cancelled_at'] = now()->toDateTimeString();
        $metadata['cancellation_reason'] = $reason !== '' ? $reason : null;

        $previous = $log->status?->value;

        $log->forceFill([
            'status' => WhatsAppMessageStatus::Cancelled,
            'metadata' => $metadata,
        ])->save();

        $this->audit->recordEvent(
            $actor,
            'whatsapp.notification.cancel',
            'whatsapp_notification_log',
            $log->getKey(),
            ['status' => $previous],
            ['status' => WhatsAppMessageStatus::Cancelled->value],
            'Notifikasi WhatsApp dibatalkan.',
        );

        return $log->fresh();
    }

    public function pruneOlderThan(int $days): int
    {
        if ($days <= 0) {
            return 0;
        }

        $cutoff = Carbon::now()->subDays($days);

        return WhatsAppNotificationLog::query()
            ->where('created_at', '<', $cutoff)
            ->delete();
    }

    private function assertOwnership(User $actor, WhatsAppNotificationLog $log): void
    {
        if ((int) $log->sender_user_id !== (int) $actor->getKey()) {
            throw new AuthorizationException('Hanya pengirim yang menyiapkan pesan ini yang dapat memprosesnya.');
        }

        if (! $this->access->canSendAdmin($actor) && ! $this->access->canSendAssessor($actor)) {
            throw new AuthorizationException('Akun Anda tidak memiliki kewenangan pengiriman WhatsApp.');
        }
    }
}
