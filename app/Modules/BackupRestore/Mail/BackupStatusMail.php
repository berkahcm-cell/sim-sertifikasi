<?php

namespace App\Modules\BackupRestore\Mail;

use App\Modules\BackupRestore\Models\BackupRecord;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Email pemberitahuan backup yang dikirim otomatis ke alamat tujuan backup.
 * Melampirkan arsip backup dari disk penyimpanan bila tersedia dan memenuhi
 * batas ukuran yang dikonfigurasi.
 */
class BackupStatusMail extends Mailable
{
    public function __construct(
        public readonly BackupRecord $record,
        public readonly bool $failed = false,
        bool $attachFile = false,
        public readonly ?string $attachmentNote = null,
    ) {
        if ($attachFile && filled($record->storage_path)) {
            $path = (string) $record->storage_path;
            $encrypted = str_ends_with($path, '.enc');
            $extension = $encrypted ? '.zip.enc' : '.zip';

            $this->attachFromStorageDisk(
                $record->storage_disk,
                $path,
                $record->backup_uuid.$extension,
                ['mime' => $encrypted ? 'application/octet-stream' : 'application/zip'],
            );
        }
    }

    public function envelope(): Envelope
    {
        $appName = trim((string) config('app.name', 'SIM-SERTI KOMSINDO'));
        $status = $this->failed ? 'Backup Gagal' : 'Backup Berhasil';

        return new Envelope(
            subject: '['.$appName.'] '.$status.': '.$this->record->backup_name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'backup-restore.emails.backup-status',
            with: [
                'record' => $this->record,
                'failed' => $this->failed,
                'attachmentNote' => $this->attachmentNote,
                'hasAttachment' => $this->diskAttachments !== [] && count($this->diskAttachments) > 0,
            ],
        );
    }
}
