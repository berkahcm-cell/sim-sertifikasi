<?php

namespace Tests\Feature\BackupRestore;

use App\Modules\BackupRestore\Mail\BackupStatusMail;
use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\BackupRestore\Services\BackupEmailService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class BackupEmailDeliveryTest extends BackupRestoreTestCase
{
    public function test_successful_backup_is_emailed_to_default_recipient_with_attachment(): void
    {
        Mail::fake();

        $record = $this->runBackup('database');

        Mail::assertSent(BackupStatusMail::class, function (BackupStatusMail $mail) use ($record): bool {
            return $mail->hasTo('d32@alfath.ac.id')
                && ! $mail->hasTo('asesi.backup@example.test')
                && $mail->record->is($record)
                && $mail->failed === false
                && count($mail->diskAttachments) === 1;
        });

        $record->refresh();
        $this->assertSame('sent', data_get($record->metadata, 'email_delivery.status'));
        $this->assertTrue((bool) data_get($record->metadata, 'email_delivery.attached'));
        $this->assertSame(['d32@alfath.ac.id'], data_get($record->metadata, 'email_delivery.recipients'));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'backup.email.sent',
            'entity_type' => 'backup_record',
            'entity_id' => $record->getKey(),
        ]);
    }

    public function test_email_is_skipped_when_disabled(): void
    {
        config(['sim_serti.backup.email.enabled' => false]);
        Mail::fake();

        $record = $this->runBackup('database');

        Mail::assertNothingSent();
        $record->refresh();
        $this->assertSame('skipped', data_get($record->metadata, 'email_delivery.status'));
    }

    public function test_oversized_backup_is_emailed_without_attachment_and_with_note(): void
    {
        config(['sim_serti.backup.email.max_attachment_bytes' => 1]);
        Mail::fake();

        $record = $this->runBackup('database');

        Mail::assertSent(BackupStatusMail::class, function (BackupStatusMail $mail): bool {
            return $mail->hasTo('d32@alfath.ac.id')
                && count($mail->diskAttachments) === 0
                && str_contains((string) $mail->attachmentNote, 'melebihi batas lampiran');
        });

        $record->refresh();
        $this->assertSame('sent', data_get($record->metadata, 'email_delivery.status'));
        $this->assertFalse((bool) data_get($record->metadata, 'email_delivery.attached'));
    }

    public function test_failed_backup_notification_email_has_no_attachment_and_is_sent_to_default_recipient(): void
    {
        Mail::fake();

        $record = BackupRecord::query()->create([
            'backup_uuid' => (string) Str::uuid(),
            'backup_name' => 'Backup Gagal Uji',
            'backup_type' => 'database',
            'storage_disk' => 'backups',
            'storage_path' => 'backups/2026/12/missing.zip',
            'status' => 'failed',
            'verification_status' => 'failed',
            'trigger_type' => 'manual',
            'error_message' => 'pg_dump gagal dijalankan.',
            'created_by' => $this->superadmin->getKey(),
        ]);

        $result = app(BackupEmailService::class)->sendFailed($record, 'pg_dump gagal dijalankan.');

        $this->assertSame('sent', $result['status']);
        $this->assertFalse($result['attached']);
        Mail::assertSent(BackupStatusMail::class, function (BackupStatusMail $mail) use ($record): bool {
            return $mail->hasTo('d32@alfath.ac.id')
                && $mail->record->is($record)
                && $mail->failed === true
                && count($mail->diskAttachments) === 0;
        });

        $record->refresh();
        $this->assertSame('sent', data_get($record->metadata, 'email_delivery.status'));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'backup.failure_email.sent',
            'entity_type' => 'backup_record',
            'entity_id' => $record->getKey(),
        ]);
    }
}
