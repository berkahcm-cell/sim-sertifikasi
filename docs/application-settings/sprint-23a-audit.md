# Audit Pra-Implementasi Sprint 23A — Application Settings

Tanggal audit: 28 Desember 2026
Commit awal: `86c5df9` (feat: add Sprint 23A backup and restore module)
Status: audit selesai sebelum perubahan kode Sprint 23A Application Settings.

## 1. Ringkasan Kondisi Aktual

- Belum ada modul terpusat **Pengaturan Aplikasi** (`app/Modules/ApplicationSettings`) maupun layar pengaturan aplikasi yang aktif.
- Tabel `system_settings`, model `App\Models\SystemSetting`, dan `SystemSettingSeeder` sudah tersedia (7 kunci awal: `app_name`, `lsp_name`, `default_currency`, `default_timezone`, `default_locale`, `registration_number_prefix`, `certificate_number_prefix`).
- Permission `settings.view` dan `settings.update` sudah ada di katalog, hanya dimiliki `superadmin`. Menu `Pengaturan` di sidebar masih berupa placeholder nonaktif (`routeName = null`, badge "Modul berikutnya").
- Sebagian pengaturan tersebar di modul fitur: pengaturan sertifikat (`CertificateSetting`), pengaturan pembayaran (`PaymentSetting`), template & penomoran administrasi asesmen (`AssessmentAdminTemplate`, `AssessmentAdminNumberSequence`), preferensi notifikasi per pengguna, dan konfigurasi email melalui `.env`.
- Identitas aplikasi/LSP pada layout masih membaca `config('app.name')` dan `config('sim_serti.organization')`; belum ada logo, alamat, kontak, situs, atau footer yang dapat dikelola dari database.
- Modul Backup & Restore yang ada pada commit `86c5df9` sebelumnya diberi label Sprint 23A. Sesuai arahan terbaru, modul tersebut dipetakan menjadi **Sprint 23B** dan tidak dianggap memenuhi Sprint 23A Application Settings.

## 2. Yang Sudah Tersedia

| Komponen | Lokasi | Catatan |
| --- | --- | --- |
| Penyimpanan key-value | `system_settings`, `App\Models\SystemSetting` | Tipe, grup, deskripsi, `is_public`, `updated_by` tersedia. |
| Seeder awal | `database/seeders/SystemSettingSeeder.php` | 7 kunci; test `SeederTest` mengunci jumlah 7 sehingga seeder tidak diubah agar kompatibel. |
| Permission dasar | `PermissionCatalog` grup `settings` | `settings.view`, `settings.update`. |
| Pengaturan sertifikat | `CertificateSettingService`, `CertificateSettingController` | Identitas organisasi, masa berlaku, template default, penomoran, reset nomor. |
| Pengaturan pembayaran | `PaymentSettingService`, `PaymentSettingController` | Rekening, jatuh tempo, tunai, pembayaran sebagian, instruksi. |
| Template dokumen asesmen | `TemplateService`, `TemplateController`, `AssessmentAdminTemplate` | 7 jenis template, logo, header/kop, footer, penandatangan, versi, aktivasi. |
| Penomoran dokumen | `DocumentNumberGenerator`, `RegistrationNumberGenerator`, `InvoiceNumberGenerator`, `PaymentNumberGenerator`, `CertificateNumberGenerator` | Sebagian membaca konfigurasi statis dari `config/sim_serti.php`. |
| Notifikasi & email | `NotificationService`, `PlatformNotification`, `MailChannel` | Kanal database dan email queued; pengaturan email saat ini hanya dari env/config. |
| Audit log | `AuditLogService` | `record()` dan `recordEvent()` siap dipakai. |
| Modul auto-discovery | `ModuleServiceProvider` | Folder modul baru otomatis memuat `routes/web.php` dan `Database/Migrations`. |

## 3. Yang Belum Tersedia / Parsial

- Belum ada layar terpusat untuk identitas aplikasi/LSP, logo, footer, locale/currency/timezone.
- Belum ada integrasi runtime identitas aplikasi ke layout aplikasi, halaman tamu, sidebar, navbar, footer, laporan, sertifikat, dan dokumen asesmen.
- Belum ada pengaturan terpusat untuk penomoran registrasi, invoice, pembayaran, dan default penomoran administrasi asesmen; generator masih membaca config statis.
- Belum ada pengaturan terpusat untuk template administrasi asesmen (label internal, draft, nomor lisensi, footer default) dan logo default dokumen.
- Belum ada pengaturan email/notifikasi aplikasi (aktif/nonaktif email, pengirim, prefix subjek, footer email) yang tersimpan di database.
- Belum ada sinkronisasi identitas LSP ke pengaturan sertifikat.
- Belum ada menu sidebar aktif untuk Pengaturan Aplikasi.
- Dokumentasi laporan Sprint 23A Application Settings belum ada.

## 4. Potensi Konflik / Risiko

- `SystemSettingSeeder` dan `tests/Feature/Database/SeederTest.php` mengharapkan tepat 7 baris setelah seeding; kunci pengaturan baru harus memakai default di service (bukan menambah seeder) agar test lama tetap lolos.
- Hook menu sidebar dan test RBAC (`SidebarTest`, `RbacSeederTest`) sensitif terhadap perubahan permission/menu; implementasi memakai permission `settings.view`/`settings.update` yang sudah ada tanpa mengubah jumlah katalog permission.
- Beberapa modul (sertifikat, pembayaran, template) sudah punya layar pengaturan sendiri; layar terpusat harus memanggil service yang sama agar aturan validasi, audit trail, dan perilaku lama tidak terduplikasi/rusak.
- `PrintDocumentService`, `ReportExportSupport`, dan `CertificateSettingService` membaca config; integrasi harus menjaga fallback ke nilai config lama ketika pengaturan database belum diisi.
- Route modul baru dimuat otomatis; route logo publik harus aman (hanya membaca path yang tersimpan dari setting, bukan input pengguna).
- Folder `public/storage` belum tersedia; logo aplikasi akan disajikan lewat route terkontrol dari disk privat, bukan symlink publik.

## 5. Rencana Implementasi

1. Modul `App\Modules\ApplicationSettings`: service pengaturan bertipe dengan fallback config, audit trail, dan validasi.
2. Layar terpusat: Dasbor Pengaturan, Identitas Aplikasi & LSP (termasuk unggah/hapus logo), Penomoran Dokumen, Template Administrasi Asesmen, Sertifikat, Notifikasi & Email, Pembayaran.
3. Integrasi: middleware runtime (nama aplikasi, organisasi, mail from), layout/sidebar/navbar/footer/guest, generator nomor, template/print dokumen, sertifikat, notifikasi email, pembayaran, laporan.
4. Menu sidebar `Pengaturan Aplikasi` aktif menggunakan permission yang ada.
5. Test fitur: akses/permission, CRUD tiap bagian, audit log, integrasi layout, penomoran, cetak dokumen, notifikasi, sertifikat, pembayaran, logo.
6. Dokumentasi laporan `docs/application-settings/sprint-23a-report.md`.
