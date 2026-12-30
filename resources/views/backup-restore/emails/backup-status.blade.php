<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $failed ? 'Backup Gagal' : 'Backup Berhasil' }}</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #1e293b; line-height: 1.5;">
    <h2 style="color: {{ $failed ? '#b91c1c' : '#15803d' }};">
        {{ $failed ? 'Backup Gagal' : 'Backup Berhasil' }}: {{ $record->backup_name }}
    </h2>

    <p>
        @if ($failed)
            Proses backup berikut mengalami kegagalan. Mohon periksa aplikasi dan segera lakukan backup ulang.
        @else
            Backup berikut telah selesai dibuat dan diverifikasi sesuai kebijakan jadwal aplikasi.
        @endif
    </p>

    <table cellpadding="6" cellspacing="0" style="border-collapse: collapse; font-size: 14px;">
        <tr><td style="font-weight: bold;">Nama Backup</td><td>{{ $record->backup_name }}</td></tr>
        <tr><td style="font-weight: bold;">UUID</td><td>{{ $record->backup_uuid }}</td></tr>
        <tr><td style="font-weight: bold;">Jenis</td><td>{{ $record->backup_type?->label() ?? '-' }}</td></tr>
        <tr><td style="font-weight: bold;">Status</td><td>{{ $record->status?->label() ?? '-' }}</td></tr>
        <tr><td style="font-weight: bold;">Verifikasi</td><td>{{ $record->verification_status?->label() ?? '-' }}</td></tr>
        <tr><td style="font-weight: bold;">Ukuran</td><td>{{ $record->humanSize() }}</td></tr>
        <tr><td style="font-weight: bold;">Checksum SHA-256</td><td>{{ $record->checksum ?: '-' }}</td></tr>
        <tr><td style="font-weight: bold;">Lokasi Penyimpanan</td><td>{{ $record->storage_disk }}: {{ $record->storage_path }}</td></tr>
        <tr><td style="font-weight: bold;">Pemicu</td><td>{{ $record->trigger_type }}</td></tr>
        <tr><td style="font-weight: bold;">Waktu Selesai (WIB)</td><td>{{ ($record->completed_at ?? $record->created_at)?->timezone('Asia/Jakarta')->format('d-m-Y H:i:s') ?? '-' }}</td></tr>
        @if (filled($record->description))
            <tr><td style="font-weight: bold;">Deskripsi</td><td>{{ $record->description }}</td></tr>
        @endif
        @if ($failed && filled($record->error_message))
            <tr><td style="font-weight: bold;">Pesan Kesalahan</td><td>{{ $record->error_message }}</td></tr>
        @endif
    </table>

    <p style="margin-top: 16px;">
        @if ($hasAttachment)
            Arsip backup terlampir pada email ini.
        @elseif ($attachmentNote)
            Catatan: {{ $attachmentNote }}
        @else
            Email ini dikirim tanpa lampiran arsip.
        @endif
    </p>

    <p style="font-size: 12px; color: #64748b;">
        Email ini dikirim otomatis oleh sistem backup aplikasi. Jangan membagikan arsip backup kepada pihak yang tidak berwenang.
    </p>
</body>
</html>
