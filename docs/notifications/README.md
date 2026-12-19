# Modul Notifikasi

Dokumen ini menjelaskan **pusat notifikasi, preferensi pengguna, dan event notifikasi** (Sprint 21) pada SIM-SERTI KOMSINDO.

## Tujuan

Menyatukan notifikasi lintas modul (pembayaran, sertifikat, asesmen, umum) ke dalam satu tabel `notifications` yang sudah ada, dengan:

- Kanal database dan email.
- Pencegahan duplikasi berbasis `type` + `event_key`.
- Pusat notifikasi milik pengguna.
- Preferensi kanal dan kategori per pengguna.
- Integrasi event pembayaran, jadwal, penugasan, hasil asesmen, keputusan, dan siklus sertifikat.

## Struktur

```text
app/Modules/Notifications/
├── Http/Controllers/NotificationController.php
├── Notifications/PlatformNotification.php
├── Notifications/PlatformDatabaseChannel.php
├── Observers/CertificateObserver.php
├── Services/NotificationService.php
└── routes/web.php
```

Model record tetap `App\Modules\Notification\Models\Notification`; preferensi berada di `App\Modules\Notification\Models\NotificationPreference`.

## Cara Kerja

1. Service memanggil `NotificationService::notify($user, $type, $title, $message, $data, $url, $category, $subject, $eventKey)`.
2. Service memeriksa duplikat `(user_id, type, event_key)`.
3. `PlatformNotification` (ShouldQueue) menentukan kanal berdasarkan preferensi:
   - Database bila `database_enabled` dan kategori aktif.
   - Email bila `email_enabled`, `notification_email_enabled`, kategori aktif, dan email pengguna terisi.
4. `PlatformDatabaseChannel` menulis ke tabel `notifications` dengan status `sent`.
5. Email memakai `MailChannel` Laravel dengan subjek `[SIM-SERTI KOMSINDO] {judul}`.

## Tabel

- `notifications` (diperluas): `event_key`, `category`, `url`, `email_status`.
- `notification_preferences`: preferensi kanal dan kategori per pengguna.

Detail kolom ada di [Data Dictionary Notifikasi](notification-data-dictionary.md).

## Halaman

| Route | Permission | Keterangan |
| --- | --- | --- |
| `GET /notifications` | `notifications.view` | Daftar notifikasi milik pengguna. |
| `GET /notifications/preferences` | `notifications.preferences` | Form preferensi. |
| `PUT /notifications/preferences` | `notifications.preferences` | Simpan preferensi. |
| `POST /notifications/read-all` | `notifications.view` | Tandai semua dibaca. |
| `POST /notifications/{notification}/read` | `notifications.view` | Tandai satu dibaca. |

Notifikasi hanya dapat dibaca/ditandai oleh pemiliknya. ID notifikasi pengguna lain menghasilkan 404.

## Event

Lihat [Events Notifikasi](notification-events.md) untuk daftar lengkap dan penerimanya.

## Kategori

| Kategori | Cakupan |
| --- | --- |
| `payment` | Invoice dan pembayaran. |
| `certificate` | Keputusan sertifikasi dan siklus sertifikat. |
| `assessment` | Jadwal, penugasan asesor, hasil asesmen, pelaksanaan. |
| `general` | Event umum/lainnya. |

## Penjadwalan

- `app:send-invoice-due-soon` berjalan harian pukul 07:00: menandai invoice overdue dan mengirim pengingat jatuh tempo.
- `app:send-schedule-reminders` berjalan harian pukul 08:00 melalui notifier jadwal yang sudah ada.

## Dokumen Terkait

- [Events Notifikasi](notification-events.md)
- [Pusat Notifikasi](notification-center.md)
- [Preferensi Notifikasi](notification-preferences.md)
- [Data Dictionary Notifikasi](notification-data-dictionary.md)
- [Laporan Sprint 21](../sprint-reports/sprint-21-report.md)
