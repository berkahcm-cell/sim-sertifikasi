<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Verifikasi Email Pendaftaran Akun Asesor</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #1e293b; line-height: 1.6;">
    <h2 style="margin-bottom: 8px;">Verifikasi Email Pendaftaran Akun Asesor</h2>

    <p>Halo <strong>{{ $registration->name }}</strong>,</p>

    <p>{{ $intro }}</p>

    <p style="margin: 24px 0;">
        <a href="{{ $verificationUrl }}"
           style="display: inline-block; padding: 12px 20px; background: #2563eb; color: #ffffff; text-decoration: none; border-radius: 6px; font-weight: bold;">
            Verifikasi Email &amp; Aktifkan Akun
        </a>
    </p>

    <p style="font-size: 13px; color: #475569;">
        Jika tombol di atas tidak dapat diklik, salin dan buka tautan berikut pada browser Anda:<br>
        <a href="{{ $verificationUrl }}" style="word-break: break-all;">{{ $verificationUrl }}</a>
    </p>

    <p>
        Tautan ini berlaku sampai
        <strong>{{ $registration->expires_at?->format('d-m-Y H:i') }} (Asia/Jakarta)</strong>.
    </p>

    <p style="font-size: 13px; color: #475569;">
        Pendaftaran akun ini belum merupakan penetapan asesor atau penugasan asesmen. Jika Anda tidak merasa
        melakukan pendaftaran, abaikan email ini dan akun tidak akan dibuat.
    </p>

    <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 24px 0;">

    <p style="font-size: 12px; color: #64748b;">{{ $footer }}</p>
    <p style="font-size: 12px; color: #64748b;">{{ $appName }}</p>
</body>
</html>
