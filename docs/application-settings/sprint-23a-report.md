# Laporan Sprint 23A — Application Settings

**Tanggal:** 28 Desember 2026
**Status:** Implementasi dan pengujian modul Pengaturan Aplikasi selesai.
**Commit implementasi:** `{{COMMIT_HASH}}`

## 1. Ringkasan

Sprint 23A menambahkan modul terpusat **Pengaturan Aplikasi** (`app/Modules/ApplicationSettings`) untuk Superadmin. Seluruh pengaturan disimpan pada tabel `system_settings` yang sudah ada, memakai permission yang sudah tersedia (`settings.view`, `settings.update`), tanpa migration baru, tanpa perubahan seeder, dan tanpa menambah katalog permission. Implementasi bersifat aditif dan mempertahankan fallback ke konfigurasi lama.

Audit pra-implementasi ditulis sebelum perubahan kode pada [sprint-23a-audit.md](sprint-23a-audit.md).

## 2. Fitur yang Diselesaikan

### 2.1 Modul dan Layanan Inti

- `ApplicationSettingsService`: membaca/menulis pengaturan identitas aplikasi & LSP, penomoran dokumen, template administrasi asesmen, notifikasi/email, dan locale/currency/timezone dengan fallback ke config.
- `ApplyApplicationSettings` middleware web: menerapkan identitas, organisasi, email pengirim, dan default dokumen ke config runtime per request; error database tidak memutus aplikasi.
- Audit trail melalui `AuditLogService::recordEvent` untuk perubahan identitas, logo, penomoran, template asesmen, dan notifikasi.
- Logo disimpan di disk privat `local` folder `application-settings/` dan disajikan melalui route publik terkontrol `GET /app-logo` (`app.logo`) dengan validasi MIME dari disk.
- Tidak ada migration/seeder/permission baru; kunci pengaturan baru dibuat secara lazy saat disimpan, sehingga `SeederTest` tetap melihat 7 baris `system_settings` awal.

### 2.2 Layar dan Route

16 route terdaftar di `admin/application-settings` (auth + role superadmin + permission `settings.view`/`settings.update`) ditambah route logo publik:

| Layar | Route | Kemampuan |
| --- | --- | --- |
| Ringkasan | `admin.application-settings.dashboard` | Ringkasan pengaturan, aktivitas terakhir, status gateway. |
| Identitas Aplikasi & LSP | `identity.edit/update/logo.upload/logo.delete` | Nama aplikasi, nama/kode/alamat/kontak/email/website LSP, footer, timezone, locale, currency, unggah/hapus logo. |
| Penomoran Dokumen | `numbering.edit/update` | Prefix, kode organisasi, format, panjang urutan, validasi token, default penomoran administrasi asesmen. |
| Template Administrasi Asesmen | `assessment.edit/update` | Label internal, label draf, nomor lisensi, footer default, daftar template, tautan ke pengelolaan template/penomoran per jenis. |
| Sertifikat | `certificate.edit/update/numbering.update` | Delegasi ke `CertificateSettingService` untuk identitas, masa berlaku, template default, pemberitahuan verifikasi, dan penomoran sertifikat. |
| Notifikasi & Email | `notification.edit/update` | Sakelar email/database, pengirim email, prefix subjek, footer email, status transport read-only (kredensial tetap di environment). |
| Pembayaran | `payment.edit/update` | Delegasi ke `PaymentSettingService` untuk rekening, jatuh tempo, tunai, pembayaran sebagian, instruksi, status gateway. |

Menu sidebar **Pengaturan Aplikasi** diaktifkan di bawah grup `PENGATURAN APLIKASI` menggunakan `settings.view`; placeholder lama `Pengaturan` dihapus dari grup laporan & sistem.

### 2.3 Integrasi

- **Layout & halaman tamu:** sidebar, navbar, footer, `layouts/app`, dan `layouts/guest` memakai nama aplikasi, nama LSP, logo, dan footer dari pengaturan; meta description mengikuti identitas runtime.
- **Penomoran:** `RegistrationNumberGenerator`, `InvoiceNumberGenerator`, `PaymentNumberGenerator`, dan `DocumentNumberGenerator` (termasuk `defaults()` dan form penomoran template) memakai pengaturan aplikasi.
- **Sertifikat:** `CertificateSettingService::defaults()` mengambil identitas dari pengaturan; update identitas menyinkronkan field organisasi pada `CertificateSetting` yang sudah ada.
- **Dokumen administrasi asesmen:** `PrintDocumentService` memakai identitas LSP, alamat, kontak, nomor lisensi, label internal, label draf, dan footer default; `TemplateService::logoDataUri()` memakai logo aplikasi sebagai fallback.
- **Laporan:** `ReportExportSupport::organization()` dan `logoDataUri()` memakai identitas/logo aplikasi dengan fallback config lama.
- **Notifikasi & email:** `PlatformNotification::via()` menghormati sakelar email/database aplikasi; `toMail()` memakai prefix subjek, footer email, dan nama aplikasi.

## 3. Pengujian

### 3.1 Test fitur baru

`tests/Feature/ApplicationSettings/ApplicationSettingsTest.php` — **10 tes, 111 asersi, lulus**:

- Superadmin dapat membuka semua layar dan tautan sidebar aktif.
- Role non-Superadmin ditolak (403) dan tamu diarahkan ke login.
- Update identitas tersimpan, tersinkron ke sertifikat, teraudit, dan tampil di layout/tamu.
- Unggah logo tersimpan di disk privat, disajikan route publik, dapat dihapus, dan menolak berkas non-gambar (SVG).
- Pengaturan penomoran memengaruhi generator registrasi, invoice, pembayaran, dan dokumen administrasi asesmen.
- Validasi format menolak format tanpa `{sequence}` dan token tidak dikenal.
- Pengaturan template asesmen dipakai oleh `PrintDocumentService` dan teraudit.
- Pengaturan dan penomoran sertifikat dapat dikelola terpusat melalui layanan lama.
- Pengaturan notifikasi/email mengubah kanal dan isi email serta config runtime middleware.
- Pengaturan pembayaran didelegasikan ke `PaymentSettingService` dan teraudit.

### 3.2 Regresi modul terdampak

| Suite | Hasil |
| --- | --- |
| `tests/Feature/Rbac` + `tests/Feature/Database/SeederTest.php` | 35 tes, 401 asersi, lulus |
| `tests/Feature/Certificates` + `CertificationAdministration` + `Notifications` + `Payments` | 82 tes, 3.054 asersi, lulus |
| `tests/Feature/Registration` + `tests/Feature/Reports` | `{{REGRESSION_RESULT}}` |

Validasi tambahan: `php -l` seluruh berkas PHP yang diubah/ditambah, Laravel Pint pada berkas terkait, dan `php artisan view:cache`/`view:clear` berhasil tanpa error.

## 4. Yang Belum Dikerjakan / Keterbatasan

- **Sprint 23B Backup & Restore belum disentuh pada sprint ini.** Modul backup pada commit `86c5df9` masih berlabel Sprint 23A di sebagian kode/dokumen dan akan diselaraskan pada Sprint 23B setelah laporan ini.
- **Verifikasi runtime Docker & restore staging belum tersedia** di lingkungan lokal (Docker CLI dan server staging tidak ada); ini merupakan blocker Sprint 23B, bukan Sprint 23A.
- Email/SMTP hanya mengatur sakelar, pengirim, subjek, dan footer; kredensial SMTP tetap di environment server dan tidak disimpan/ditampilkan.
- Pengaturan yang bersifat per jenis dokumen (template & penomoran administrasi asesmen) tetap dikelola di layar modul masing-masing; layar terpusat menyediakan default dan tautan.
- Test penuh seluruh aplikasi tidak dijalankan ulang; regresi difokuskan pada modul yang disentuh.

## 5. Risiko dan Catatan Teknis

- Pembacaan pengaturan dilakukan beberapa kali pada view layout; saat ini mengandalkan query ringan ke `system_settings` dengan fallback jika DB belum siap. Bila trafik meningkat, hasil dapat di-cache per request.
- Perubahan identitas menyinkronkan `CertificateSetting` yang sudah ada; jika belum ada baris, nilai default akan mengikuti pengaturan saat baris pertama dibuat.
- Perubahan prefix/format penomoran hanya berlaku untuk nomor baru; nomor yang sudah terbit tidak berubah.
- Logo publik disajikan melalui route Laravel (bukan symlink `public/storage`) sehingga tidak memerlukan `storage:link`; MIME dibaca dari disk, bukan dari input pengguna.
- Berkas `pass.txt` tidak pernah di-stage/di-commit.

## 6. Rencana Tindak Lanjut

1. Sprint 23B: selaraskan label/dokumen modul Backup & Restore ke Sprint 23B, jalankan ulang seluruh suite backup/restore termasuk simulasi restore terisolasi, dan tulis `docs/backup-restore/sprint-23b-report.md`.
2. Verifikasi Docker Compose dan restore ke staging dilakukan saat lingkungan tersedia.
