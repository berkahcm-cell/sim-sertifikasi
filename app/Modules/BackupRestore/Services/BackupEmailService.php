<?php

namespace App\Modules\BackupRestore\Services;

use App\Modules\BackupRestore\Mail\BackupStatusMail;
use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Pengiriman arsip backup ke email tujuan (default: d32@alfath.ac.id).
 *
 * Kegagalan pengiriman email tidak boleh membatalkan backup yang sudah
 * berhasil dibuat; status pengiriman dicatat pada metadata record dan audit.
 */
class BackupEmailService
{
    public const DEFAULT_RECIPIENT = 'd32@alfath.ac.id';

    public function __construct(
        private readonly BackupStorageService $storage,
        private readonly AuditLogService $audit,
    ) {}

    public function enabled(): bool
    {
        return filter_var(config('sim_serti.backup.email.enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    public function attachEnabled(): bool
    {
        return filter_var(config('sim_serti.backup.email.attach', true), FILTER_VALIDATE_BOOLEAN);
    }

    public function attachmentLimitBytes(): int
    {
        return max(0, (int) config('sim_serti.backup.email.max_attachment_bytes', 20971520));
    }

    /** @return list<string> */
    public function recipients(): array
    {
        $configured = config('sim_serti.backup.email.to', self::DEFAULT_RECIPIENT);

        if (is_string($configured)) {
            $configured = explode(',', $configured);
        }

        if (! is_array($configured) || $configured === []) {
            return [];
        }

        $recipients = [];
        foreach ($configured as $email) {
            $email = trim((string) $email);
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $recipients[] = $email;
            }
        }

        return array_values(array_unique($recipients));
    }

    /**
     * @return array{status: string, event: string, recipients: list<string>, attached: bool, message: ?string, at: string}
     */
    public function sendCompleted(BackupRecord $record): array
    {
        return $this->deliver($record, false, 'completed');
    }

    /**
     * @return array{status: string, event: string, recipients: list<string>, attached: bool, message: ?string, at: string}
     */
    public function sendFailed(BackupRecord $record, ?string $reason = null): array
    {
        return $this->deliver($record, true, 'failed', $reason);
    }

    /**
     * @return array{status: string, event: string, recipients: list<string>, attached: bool, message: ?string, at: string}
     */
    private function deliver(BackupRecord $record, bool $failed, string $event, ?string $reason = null): array
    {
        $timestamp = now()->toIso8601String();

        if (! $this->enabled()) {
            return $this->finish($record, $event, [
                'status' => 'skipped',
                'event' => $event,
                'recipients' => [],
                'attached' => false,
                'message' => 'Pengiriman email backup dinonaktifkan.',
                'at' => $timestamp,
            ]);
        }

        $recipients = $this->recipients();
        if ($recipients === []) {
            return $this->finish($record, $event, [
                'status' => 'skipped',
                'event' => $event,
                'recipients' => [],
                'attached' => false,
                'message' => 'Alamat email tujuan backup belum dikonfigurasi.',
                'at' => $timestamp,
            ]);
        }

        $attached = false;
        $note = $failed ? ($reason !== null && $reason !== '' ? mb_substr($reason, 0, 500) : $record->error_message) : null;

        if (! $failed) {
            $archiveExists = $this->storage->exists($record->storage_disk, $record->storage_path);

            if (! $archiveExists) {
                $note = 'File arsip backup tidak ditemukan pada penyimpanan; email dikirim tanpa lampiran.';
            } elseif (! $this->attachEnabled()) {
                $note = 'Lampiran arsip dinonaktifkan melalui konfigurasi; email dikirim tanpa lampiran.';
            } else {
                $size = (int) ($record->file_size ?: $this->safeSize($record));
                $limit = $this->attachmentLimitBytes();

                if ($limit > 0 && $size > $limit) {
                    $note = sprintf(
                        'Ukuran arsip %s melebihi batas lampiran %s; unduh backup melalui menu Riwayat Backup.',
                        $this->storage->humanBytes($size),
                        $this->storage->humanBytes($limit),
                    );
                } else {
                    $attached = true;
                }
            }
        }

        try {
            Mail::to($recipients)->send(new BackupStatusMail($record, $failed, $attached, $note));

            return $this->finish($record, $event, [
                'status' => 'sent',
                'event' => $event,
                'recipients' => $recipients,
                'attached' => $attached,
                'message' => $note,
                'at' => $timestamp,
            ]);
        } catch (Throwable $exception) {
            return $this->finish($record, $event, [
                'status' => 'failed',
                'event' => $event,
                'recipients' => $recipients,
                'attached' => $attached,
                'message' => mb_substr($exception->getMessage(), 0, 300),
                'at' => $timestamp,
            ]);
        }
    }

    /**
     * @param  array{status: string, event: string, recipients: list<string>, attached: bool, message: ?string, at: string}  $result
     * @return array{status: string, event: string, recipients: list<string>, attached: bool, message: ?string, at: string}
     */
    private function finish(BackupRecord $record, string $event, array $result): array
    {
        try {
            $metadata = is_array($record->metadata) ? $record->metadata : [];
            $metadata['email_delivery'] = $result;
            $record->metadata = $metadata;
            $record->saveQuietly();

            if ($result['status'] !== 'skipped') {
                $prefix = $event === 'failed' ? 'backup.failure_email.' : 'backup.email.';
                $action = $prefix.($result['status'] === 'sent' ? 'sent' : 'delivery_failed');
                $summary = $result['status'] === 'sent'
                    ? 'Email backup berhasil dikirim.'
                    : 'Pengiriman email backup gagal.';

                $this->audit->recordEvent(
                    $record->creator,
                    $action,
                    'backup_record',
                    $record->getKey(),
                    null,
                    [
                        'backup_uuid' => $record->backup_uuid,
                        'recipients' => $result['recipients'],
                        'attached' => $result['attached'],
                        'status' => $result['status'],
                    ],
                    $summary,
                );
            }
        } catch (Throwable) {
            // Pencatatan status email tidak boleh mengganggu alur backup/restore.
        }

        return $result;
    }

    private function safeSize(BackupRecord $record): int
    {
        try {
            return $this->storage->size($record->storage_disk, (string) $record->storage_path);
        } catch (Throwable) {
            return 0;
        }
    }
}
