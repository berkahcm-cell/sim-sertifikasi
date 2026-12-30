# Arsitektur Modul WhatsApp Notification

## 1. Lokasi Modul

```
app/Modules/WhatsAppNotification/
├── Console/Commands/PruneWhatsAppLogsCommand.php
├── Database/Migrations/2026_12_28_000002_create_whatsapp_notification_tables.php
├── Enums/
│   ├── WhatsAppMessageStatus.php
│   └── WhatsAppTemplateCategory.php
├── Http/Controllers/
│   ├── Concerns/BuildsLogFilterOptions.php
│   ├── DashboardController.php
│   ├── HistoryController.php
│   ├── NotificationLogController.php
│   ├── ProgressController.php
│   ├── SendController.php
│   ├── SenderSettingController.php
│   └── TemplateController.php
├── Models/
│   ├── WhatsAppMessageTemplate.php
│   └── WhatsAppNotificationLog.php
├── Policies/WhatsAppPolicy.php
├── routes/web.php
└── Services/
    ├── CertificationProgressService.php
    ├── NotificationLogFilterService.php
    ├── PhoneNumberService.php
    ├── TemplatePlaceholderService.php
    ├── WhatsAppAccessService.php
    ├── WhatsAppNotificationService.php
    └── WhatsAppUrlBuilder.php
```

View berada di `resources/views/whatsapp/`, memakai layout `layouts.app` dan komponen yang sama dengan modul lain (`x-page-header`, `x-breadcrumb`, `x-registration-status`).

## 2. Skema Database

### `whatsapp_message_templates`

| Kolom | Keterangan |
| --- | --- |
| `id` | Primary key |
| `name` (150, unique) | Nama template |
| `category` (60) | Kategori `WhatsAppTemplateCategory` |
| `subject` (180, nullable) | Subjek/judul pesan |
| `body` (text) | Isi pesan dengan placeholder |
| `allowed_placeholders` (jsonb) | Daftar key placeholder yang diizinkan |
| `is_active` (boolean) | Template aktif dapat dipilih saat mengirim |
| `timestamps` | Waktu pembuatan/perubahan |

Index: unique `name`, index `(category, is_active)`.

### `whatsapp_notification_logs`

| Kolom | Keterangan |
| --- | --- |
| `id` | Primary key |
| `applicant_id` | FK `applicants.id` (`cascadeOnDelete`) |
| `registration_id` | FK `registrations.id` (`cascadeOnDelete`) |
| `sender_user_id` (nullable) | FK `users.id` (`nullOnDelete`) |
| `assessor_id` (nullable) | FK `assessors.id` (`nullOnDelete`), terisi untuk pengirim Asesor |
| `sender_role` (40) | `admin_lsp`, `superadmin`, `asesor` |
| `sender_phone_snapshot` (30, nullable) | Snapshot nomor pengirim ternormalisasi |
| `recipient_phone_snapshot` (30, nullable) | Snapshot nomor penerima ternormalisasi |
| `template_id` (nullable) | FK `whatsapp_message_templates.id` (`nullOnDelete`) |
| `message_body` (text) | Snapshot pesan final setelah render placeholder |
| `status` (30) | `draft`, `prepared`, `opened`, `confirmed_sent`, `cancelled` |
| `prepared_at` | Waktu disiapkan (null untuk draft) |
| `opened_at` | Waktu tautan WhatsApp dibuka |
| `confirmed_sent_at` | Waktu konfirmasi manual |
| `confirmation_note` (text, nullable) | Catatan konfirmasi manual |
| `metadata` (jsonb, nullable) | Snapshot nama/subjek template, nama pengirim/penerima, sumber nomor, batch, progress, audit pembatalan/konfirmasi |
| `timestamps` | Waktu pembuatan/perubahan |

Index: `(registration_id, status)`, `(applicant_id, created_at)`, `(sender_user_id, created_at)`, `(status, created_at)`, `prepared_at`.

Migration juga men-seed 13 template default secara idempoten (hanya bila tabel template masih kosong). Down migration menghapus kedua tabel.

## 3. Status Pesan

`WhatsAppMessageStatus`:

| Status | Label | Bisa diedit | Bisa dibuka | Bisa konfirmasi | Bisa dibatalkan |
| --- | --- | --- | --- | --- | --- |
| `draft` | Draft | Ya | Tidak | Tidak | Ya |
| `prepared` | Disiapkan | Ya | Ya | Ya | Ya |
| `opened` | WhatsApp Dibuka | Tidak | Ya | Ya | Ya |
| `confirmed_sent` | Konfirmasi Manual | Tidak | Tidak | Tidak | Tidak |
| `cancelled` | Dibatalkan | Tidak | Tidak | Tidak | Tidak |

Setiap aksi penting dicatat pada `audit_logs` melalui `AuditLogService` dengan action `whatsapp.notification.*`, `whatsapp.template.*`, `whatsapp.sender_phone.update`, dan `whatsapp.history.export`.

## 4. Route

Prefix `whatsapp`, middleware `auth`, `role:superadmin|admin_lsp|asesor`, ditambah permission per grup:

| Method | Path | Name | Permission |
| --- | --- | --- | --- |
| GET | `/whatsapp` | `whatsapp.dashboard` | `whatsapp.view` |
| GET | `/whatsapp/kirim` | `whatsapp.send.index` | `whatsapp.view` |
| GET | `/whatsapp/kirim/{registration}` | `whatsapp.send.preview` | `whatsapp.view` + policy `send` |
| POST | `/whatsapp/kirim` | `whatsapp.send.store` | `whatsapp.view` + cek pengirim |
| GET | `/whatsapp/notifikasi/{log}` | `whatsapp.logs.show` | `whatsapp.view` + policy `view` |
| PUT | `/whatsapp/notifikasi/{log}` | `whatsapp.logs.update` | `whatsapp.view` + policy `operate` |
| POST | `/whatsapp/notifikasi/{log}/buka` | `whatsapp.logs.open` | `whatsapp.view` + policy `operate` |
| POST | `/whatsapp/notifikasi/{log}/konfirmasi` | `whatsapp.logs.confirm` | `whatsapp.view` + policy `operate` |
| POST | `/whatsapp/notifikasi/{log}/batal` | `whatsapp.logs.cancel` | `whatsapp.view` + policy `operate` |
| GET | `/whatsapp/progress` | `whatsapp.progress.index` | `whatsapp.view` |
| GET | `/whatsapp/progress/{registration}` | `whatsapp.progress.show` | `whatsapp.view` + policy `viewProgress` |
| GET | `/whatsapp/pengaturan-nomor` | `whatsapp.sender.edit` | `whatsapp.view` + policy `manageSender` |
| PUT | `/whatsapp/pengaturan-nomor` | `whatsapp.sender.update` | `whatsapp.view` + policy `manageSender` |
| GET | `/whatsapp/template` | `whatsapp.templates.index` | `whatsapp.template.view` |
| GET/POST/PUT/DELETE | `/whatsapp/template...` | `whatsapp.templates.*` | `whatsapp.template.manage` |
| GET | `/whatsapp/riwayat` | `whatsapp.history.index` | `whatsapp.history.view` |
| GET | `/whatsapp/riwayat/export` | `whatsapp.history.export` | `whatsapp.history.export` |

## 5. Integrasi

- `AppServiceProvider` mendaftarkan `WhatsAppPolicy` untuk `WhatsAppNotificationLog` dan `WhatsAppMessageTemplate`, serta command `PruneWhatsAppLogsCommand`.
- `PermissionCatalog`, `RolePermissionMatrix`, dan `MenuBuilder` diperbarui untuk permission dan menu baru.
- Halaman detail pendaftaran admin (`RegistrationAdminController::show`) menambahkan `$certificationProgress` bila pengguna dapat `whatsapp.view`, dan view `registrations/admin/show.blade.php` menampilkan `whatsapp._progress_card`.
- Modul `Notifications`/`Notification` internal tidak diubah dan tidak dipakai untuk WhatsApp.

## 6. Layanan Inti

- `WhatsAppNotificationService`: `prepare`, `prepareBatch`, `updateMessage`, `open`, `confirm`, `cancel`, `pruneOlderThan`.
- `WhatsAppAccessService`: profil pengirim/penerima, penentuan hak kirim, query pendaftaran yang dapat dikirimi, dan scoping log.
- `WhatsAppUrlBuilder`: membentuk URL `https://wa.me/{e164}?text={rawurlencode(message)}`.
- `TemplatePlaceholderService`: daftar 15 placeholder, ekstraksi, validasi, render.
- `CertificationProgressService`: evaluasi 10 tahap dan konteks placeholder.
- `NotificationLogFilterService`: filter tanggal, pengirim, asesi, skema, TUK, status, pencarian.

## 7. Pemrosesan Batch

`prepareBatch()` memproses setiap `registration_id` dalam transaksi database terpisah. Kegagalan satu penerima (tidak berwenang, nomor tidak valid, data hilang) dicatat pada `errors[registration_id]` dan tidak membatalkan penerima lain. Batas penerima per batch mengikuti `sim_serti.whatsapp.max_bulk_recipients` (default 50). Tidak ada pengiriman otomatis; setiap penerima tetap memiliki halaman pesan sendiri untuk dibuka dan dikonfirmasi manual.
