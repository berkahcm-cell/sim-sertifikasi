# Laporan Sprint 21 - Modul Pembayaran, Invoice, dan Notifikasi

**Tanggal:** 19 Desember 2026
**Versi aplikasi:** `1.0.0-sprint21`
**Status:** Selesai; pengujian terarah lulus 31/31 skenario dan regresi penuh lulus 466/466 tes.

## 1. Kondisi Awal Proyek

- Aplikasi SIM-SERTI KOMSINDO memakai Laravel 12, PHP target 8.3 (runtime pengujian lokal PHP 8.2.29 dengan `pdo_pgsql`), PostgreSQL, Blade + Bootstrap 5, AdminLTE 4, Vite, Docker Compose, modular monolith, bahasa Indonesia, dan timezone `Asia/Jakarta`.
- HEAD Git berada pada `4779d85` (Sprint 11A selesai). Laporan sprint di repositori tersedia sampai Sprint 19.
- Modul legacy `PaymentManagement` hanya memiliki tabel `payments` sederhana dengan status warisan `PaymentStatus`. Belum ada tarif sertifikasi, invoice, item invoice, bukti pembayaran, riwayat pembayaran, transaksi gateway, pengaturan pembayaran, maupun preferensi notifikasi.
- Tabel `notifications` sudah ada sejak Sprint 02 dan dipakai notifier modul lain; Sprint 21 memperluasnya secara aditif, bukan membuat tabel duplikat.
- Katalog permission sebelum sprint berjumlah 174.

## 2. Audit dan Kesenjangan Sprint 21

| Area | Temuan aktual |
| --- | --- |
| Tabel pembayaran | `payments` warisan belum memiliki nomor pembayaran unik, relasi invoice, metode/status baru, verifikasi, atau reservasi pembayaran. |
| Tarif & invoice | Belum ada `certification_fees`, `invoices`, `invoice_items`, `invoice_histories`, maupun integrasi pendaftaran. |
| Bukti & riwayat | Belum ada `payment_proofs`, `payment_histories`, atau `payment_gateway_transactions`. |
| Pengaturan | Belum ada rekening LSP, jatuh tempo, toggle tunai/parsial di database. |
| Gateway | Tidak ada abstraksi provider maupun webhook bertanda tangan. |
| Notifikasi | Hanya notifikasi per modul; belum ada pusat notifikasi terpadu, deduplikasi event, preferensi kanal/kategori, atau event invoice/pembayaran/sertifikat. |
| RBAC | Belum ada permission tarif, invoice, pembayaran, pengaturan, laporan keuangan, dan notifikasi; belum ada `DataScope` khusus area finansial. |

## 3. Fitur yang Berhasil Diimplementasikan

1. **Tarif sertifikasi** (`CertificationFeeService`): tarif per skema dengan override Mitra opsional, periode berlaku, validasi tumpang tindih, resolusi override di atas tarif global, dan imutabilitas tarif yang sudah dipakai invoice.
2. **Invoice** (`InvoiceService`): pembuatan manual dan otomatis saat pendaftaran diajukan (idempoten), nomor unik dengan advisory lock PostgreSQL, snapshot item/tarif pada `invoice_items` dan metadata, diskon/biaya tambahan, penerbitan, pembatalan beralasan, perhitungan ulang status, penandaan overdue, riwayat, audit, serta PDF/cetak dan ekspor CSV.
3. **Pembayaran manual** (`PaymentService`): transfer bank, tunai (hanya Admin LSP/Superadmin dan bila setting aktif), dan metode lain; transisi `pending → submitted → under_review → verified/rejected`, pembatalan, refund, reservasi nominal pembayaran yang masih diproses, pencegahan overpayment, dan pembayaran sebagian dengan toggle/minimum.
4. **Verifikasi Admin LSP** (`PaymentVerificationService`): review, verifikasi dengan penguncian ulang total invoice, penolakan dengan alasan minimal 5 karakter, sinkronisasi status invoice, riwayat, audit, dan notifikasi.
5. **Bukti pembayaran privat** (`PaymentService::attachProof`): validasi MIME/ukuran/ekstensi, nama berkas UUID, direktori privat per bulan, checksum SHA-256, `file_attachments` privat + `payment_proofs`, serta unduhan ter-scope dengan pemeriksaan kepemilikan.
6. **Payment gateway opsional**: `PaymentGatewayInterface`, `NullPaymentGateway` default, `HmacPaymentGateway` generik; webhook `POST /api/payments/webhook/{provider?}` memverifikasi HMAC signature atas raw body, menolak signature salah (401), nominal mismatch (422), mencegah duplikasi dengan unique `(provider, provider_transaction_id)` dan `processed_at`, serta tidak pernah menandai lunas dari redirect browser.
7. **Dashboard dan laporan keuangan** (`PaymentReportService`, `PaymentReportController`): ringkasan invoiced/collected/pending/refunded/outstanding, status dan metode, tren bulanan, recent payments, filter, dan ekspor CSV dari data PostgreSQL nyata; seluruhnya mengikuti `DataScope`.
8. **Notifikasi terpadu** (`NotificationService`, `PlatformNotification`, `PlatformDatabaseChannel`): deduplikasi `type + event_key`, kanal database dan email sesuai preferensi serta konfigurasi global, pusat notifikasi milik pengguna, tandai dibaca, preferensi kanal/kategori, dan email berbahasa Indonesia.
9. **Integrasi event lintas modul**: jadwal dibuat/berubah, pengingat jadwal, penugasan asesor dibuat, laporan hasil diajukan/dikembalikan, keputusan ditetapkan, serta siklus sertifikat `issued/ready/suspended/revoked/replaced` melalui `CertificateObserver`.
10. **Command terjadwal**: `app:send-invoice-due-soon` (harian 07:00) menandai invoice overdue dan mengirim pengingat; `app:send-schedule-reminders` (harian 08:00) tetap memakai notifier jadwal warisan agar tidak terjadi duplikasi tipe notifikasi.
11. **RBAC dan scoping**: 26 permission baru (katalog total 200), baseline role diperbarui, policy `InvoicePolicy`, `PaymentPolicy`, `CertificationFeePolicy`, `PaymentSettingPolicy`, `DataScope::invoices/payments/certificationFees/paymentProofs`, pembatasan role route admin, menu sidebar, dan navbar notifikasi.
12. **Audit dan riwayat**: seluruh aksi finansial penting menulis `audit_logs` tanpa isi bukti/rahasia; invoice dan pembayaran memiliki tabel riwayat tersendiri.

## 4. Migration dan Tabel

Migration aditif di `app/Modules/Payments/Database/Migrations/`, dijalankan dengan `php artisan migrate --force` pada database pengembangan (semua `Ran`, tanpa `migrate:fresh`):

| Migration | Perubahan |
| --- | --- |
| `2026_12_20_000001_create_certification_fees_table` | Tabel `certification_fees` dan indeksnya. |
| `2026_12_20_000002_create_invoices_and_items_tables` | Tabel `invoices`, `invoice_items`, `invoice_histories`. |
| `2026_12_20_000003_extend_payments_table_for_sprint21` | Kolom baru `payments`, backfill data legacy, pelepasan unique lama `invoice_number` untuk pembayaran parsial, unique `payment_number`. |
| `2026_12_20_000004_create_payment_support_tables` | Tabel `payment_proofs`, `payment_histories`, `payment_gateway_transactions`. |
| `2026_12_20_000005_extend_notifications_and_create_preferences` | Kolom baru `notifications` dan tabel `notification_preferences`. |
| `2026_12_20_000006_create_payment_settings_table` | Tabel `payment_settings`. |

Tabel warisan `payments`, `notifications`, dan `file_attachments` tidak diduplikasi. Tidak ada operasi destruktif pada data produksi/pengembangan; migration legacy hanya melonggarkan constraint untuk mendukung pembayaran parsial.

## 5. Route dan Halaman Baru

51 route baru terdaftar (8 tarif, 11 invoice admin, 13 pembayaran admin, 2 pengaturan/keuangan, 11 portal pembayaran, 1 webhook API, 5 notifikasi):

| Area | Route utama |
| --- | --- |
| Tarif | `/admin/certification-fees` (index, create, store, edit, update, activate, deactivate, destroy). |
| Pengaturan | `GET/PUT /admin/payment-settings`. |
| Invoice | `/admin/invoices` (index, create, store, show, edit, update, issue, cancel, print, pdf, export). |
| Pembayaran | `/admin/payments` (index, create, store, show, review/start, verify, reject, cancel, refund, proof download, receipt, receipt pdf, export). |
| Keuangan | `/admin/keuangan`, `/admin/keuangan/export`. |
| Portal | `/payments/my/invoices`, `/payments/my/invoices/{invoice}`, `/payments/my` (index, show, submit, proof upload/download, gateway initiate, receipt/PDF). |
| Webhook | `POST /api/payments/webhook/{provider?}`. |
| Notifikasi | `/notifications`, `/notifications/preferences`, `/notifications/read-all`, `/notifications/{notification}/read`. |

View Blade baru berada di `resources/views/payments/` dan `resources/views/notifications/`. Navbar menampilkan tautan notifikasi dan sidebar menambah menu pembayaran/keuangan sesuai permission.

## 6. Service, Model, Policy, Controller, dan Pendukung

- **Service Payments:** `CertificationFeeService`, `InvoiceService`, `InvoiceNumberGenerator`, `InvoicePdfService`, `PaymentService`, `PaymentNumberGenerator`, `PaymentVerificationService`, `PaymentGatewayService`, `PaymentReceiptService`, `PaymentSettingService`, `PaymentReportService`.
- **Service Notifications:** `NotificationService`.
- **Model baru:** `CertificationFee`, `Invoice`, `InvoiceItem`, `InvoiceHistory`, `PaymentProof`, `PaymentHistory`, `PaymentGatewayTransaction`, `PaymentSetting`, `NotificationPreference`; `Payment` dan `Notification` diperluas.
- **Enum baru:** `CertificationFeeStatus`, `InvoiceStatus`, `PaymentMethod`, `PaymentRecordStatus`; `PaymentStatus` warisan disinkronkan.
- **Policy:** `CertificationFeePolicy`, `InvoicePolicy`, `PaymentPolicy`, `PaymentSettingPolicy` terdaftar di `AppServiceProvider`.
- **Controller:** `CertificationFeeController`, `InvoiceController`, `PaymentController`, `PaymentSettingController`, `PaymentReportController`, `MyInvoiceController`, `MyPaymentController`, `PaymentWebhookController`, `NotificationController`.
- **Observer & command:** `CertificateObserver`, `SendInvoiceDueSoonCommand`; hook pada `AssessmentScheduleService`, `AssessorAssignmentService`, `AssessmentResultService`, `CertificationDecisionService`, `RegistrationService`, dan `SendScheduleRemindersCommand`.
- **Konfigurasi:** `config/sim_serti.php` dan `.env.example` (prefix/format nomor, retry, jatuh tempo, due-soon, batas bukti, toggle tunai/parsial, minimum parsial, driver gateway, webhook secret, toggle email, pengaturan default).
- **Seeder/factory:** `RbacSeeder` memuat 26 permission baru melalui katalog/matriks; factory `CertificationFeeFactory`, `InvoiceFactory`, `InvoiceItemFactory`, `PaymentFactory` untuk pengujian.
- **Perbaikan selama pengujian:** penambahan role middleware pada route admin pembayaran agar Asesi tidak dapat memanggil endpoint admin; pemeriksaan nominal webhook dipindahkan sebelum short-circuit duplikat; `routeOrNull` pada notifikasi sertifikat untuk keamanan route; validasi dan fixture periode tarif dirapikan.

## 7. Hasil Automated Tests

Berkas baru:

- `tests/Feature/Payments/PaymentModuleTest.php` — 22 skenario.
- `tests/Feature/Notifications/NotificationCenterTest.php` — 9 skenario.

Hasil suite terarah (PostgreSQL, `RefreshDatabase`, seeder RBAC):

```text
phpunit --no-coverage tests/Feature/Payments/PaymentModuleTest.php tests/Feature/Notifications/NotificationCenterTest.php
OK (31 tests, 202 assertions)
Time: 02:18.270, Memory: 84.00 MB
```

Cakupan skenario pembayaran (22):

1. Resolusi tarif: override Mitra diprioritaskan, tarif global, periode efektif, dan validasi tumpang tindih.
2. Tarif yang dipakai invoice tidak dapat diubah/dihapus dan snapshot invoice dipertahankan.
3. Nomor invoice unik dengan format `INV/YYYY/NNNNNN`.
4. Siklus invoice, riwayat, dan snapshot item.
5. Pengajuan pendaftaran otomatis membuat draf invoice saat tarif tersedia.
6. PDF/cetak invoice dan ekspor CSV untuk role berwenang.
7. Scoping invoice/pembayaran mencegah IDOR lintas Mitra, TUK, dan Asesi lain.
8. Pembayaran pending tercatat tetapi tidak melunasi invoice.
9. Validasi bukti pembayaran, penyimpanan privat, dan nama berkas aman.
10. Unduhan bukti hanya untuk pemilik dan admin berwenang.
11. Pengajuan pembayaran mewajibkan bukti (non-tunai) dan mengubah status menjadi `submitted`.
12. Verifikasi Admin LSP melunasi invoice dan tercatat di audit.
13. Penolakan wajib alasan dan menyimpan alasan.
14. Non-admin (Asesi, Admin Mitra, Admin TUK) tidak dapat memverifikasi/menolak.
15. Pembayaran sebagian memperbarui invoice serta menghormati toggle dan minimum.
16. Overpayment dan reservasi pembayaran pending dicegah.
17. Tunai dibatasi Admin LSP/Superadmin dan setting `allow_cash`.
18. Pembatalan dan refund menyimpan riwayat; pembayaran terverifikasi tidak dapat dihapus.
19. Gateway belum dikonfigurasi dan metode gateway manual ditolak.
20. Signature webhook, idempotensi, nominal mismatch, dan status lunas hanya dari webhook valid.
21. Dashboard, laporan, dan ekspor keuangan ter-scope dan akurat.
22. Audit aksi finansial tanpa rahasia/isi bukti.

Cakupan skenario notifikasi (9):

1. Deduplikasi berdasarkan `type + event_key`.
2. Kanal database menghormati preferensi pengguna.
3. Pemilihan kanal email/database dan konten email mengikuti preferensi serta konfigurasi global.
4. Pusat notifikasi ter-scope ke pemilik dan tandai dibaca/semua dibaca.
5. Endpoint preferensi memperbarui nilai dan menolak tanpa permission/tamu.
6. Notifikasi `invoice.issued/paid/due_soon`, command pengingat, dan penandaan overdue.
7. Event jadwal dibuat/berubah/mendekati dan penugasan asesor dibuat serta deduplikasi.
8. Event hasil asesmen diajukan/dikembalikan dan keputusan ditetapkan.
9. Observer sertifikat memancarkan `issued/ready/suspended/revoked/replaced`.

Hasil regresi penuh:

```text
phpunit --no-coverage
OK (466 tests, 3570 assertions)
Time: 34:26.522, Memory: 124.00 MB
```

## 8. Hasil Pemeriksaan Keamanan

- **IDOR/objek:** seluruh endpoint memakai policy dan `DataScope`; uji otomatis membuktikan lintas Mitra, lintas Asesi, dan bukti lintas pembayaran ditolak (403/404).
- **RBAC dan pemisahan tugas:** Admin LSP/Superadmin memverifikasi; Admin Mitra hanya membuat/mengajukan pembayaran dan melihat invoice Mitra; Admin TUK hanya membaca; Asesor tanpa akses finansial; Asesi hanya data sendiri dan tidak dapat memanggil route admin.
- **Asesi:** route admin dibatasi role middleware; portal `/payments/my` tetap memakai policy/scope; Asesi tidak dapat memverifikasi, menolak, refund, membatalkan, atau mengubah tarif.
- **Validasi input:** validasi tanggal/nominal/status, alasan minimal 5 karakter, bukti MIME/ukuran/ekstensi, webhook HMAC, dan `Rule::in` pada status/metode.
- **Transaksi dan konkurensi:** `DB::transaction` + `lockForUpdate` untuk invoice/pembayaran; advisory transaction lock PostgreSQL untuk nomor invoice/pembayaran; unique index sebagai pengaman terakhir; unique `(provider, provider_transaction_id)` untuk webhook.
- **Integritas finansial:** hanya status `verified` yang dihitung sebagai penerimaan; pembayaran pending/submitted/under_review mereservasi sisa tagihan tanpa melunasi; refund/pembatalan tercatat sebagai riwayat; tarif terpakai immutable.
- **Berkas dan dokumen:** bukti di disk privat `local` dengan nama UUID; akses unduh policy + kepemilikan; PDF/CSV memakai header `private, no-store`/`nosniff`; tidak ada data sensitif di audit/notifikasi.
- **XSS/output:** Blade meng-escape output; tidak ada `{!! !!}` dari input pengguna; pesan notifikasi berupa teks.
- **Rahasia:** `.env` tidak dilacak/dikomit; hanya `.env.example` yang diperbarui; `pass.txt` tidak dilacak dan tidak masuk commit; webhook secret tidak ditulis ke log/audit/payload.

## 9. Dokumentasi yang Dibuat

- `docs/sprint-reports/sprint-21-report.md`
- `docs/payments/README.md`
- `docs/payments/payment-workflow.md`
- `docs/payments/certification-fee-management.md`
- `docs/payments/invoice-management.md`
- `docs/payments/payment-data-dictionary.md`
- `docs/payments/payment-permission-matrix.md`
- `docs/payments/payment-proof-and-security.md`
- `docs/payments/finance-dashboard-and-reports.md`
- `docs/notifications/README.md`
- `docs/notifications/notification-events.md`
- `docs/notifications/notification-center.md`
- `docs/notifications/notification-preferences.md`
- `docs/notifications/notification-data-dictionary.md`
- Pembaruan `docs/security/role-permission-matrix.md` (bagian Sprint 21, katalog 200, ringkasan jumlah permission per role).

## 10. Commit Git

Commit dibuat dengan pesan:

```text
feat(payment): implement sprint 21 payment and notification management
```

Seluruh berkas Sprint 21 ditambahkan secara eksplisit; `.env`, kredensial, dan `pass.txt` tidak termasuk commit. Setelah commit, working tree hanya menyisakan `pass.txt` yang tidak dilacak.

## 11. Kendala dan Pekerjaan yang Belum Selesai

- **Docker CLI tidak tersedia** di lingkungan ini; verifikasi memakai PostgreSQL lokal `sim_serti_komsindo` dan database uji `sim_serti_komsindo_test`, bukan container Compose.
- **Kredensial gateway dan rekening resmi LSP belum diberikan:** adapter gateway generik HMAC disediakan dan default driver `null`; rekening/instruksi memakai pengaturan database yang dapat diisi Admin LSP. Tidak ada provider yang dikarang.
- **Template resmi invoice/kuitansi LSP** belum tersedia; dokumen bersifat internal dan tidak mengklaim format resmi.
- **Runtime lokal PHP 8.2.29** dengan `pdo_pgsql`; target proyek tetap PHP 8.3 sehingga verifikasi container PHP 8.3 belum dilakukan.
- **Antivirus/scan malware** dan integrasi pajak/e-Faktur belum tersedia.
- **Notifikasi real-time** (websocket) belum tersedia; halaman pusat notifikasi dimuat ulang secara normal.

## 12. Instruksi Menjalankan dan Memverifikasi

```powershell
# 1. Migration aditif dan seeder permission (jangan migrate:fresh)
& 'C:\laragon\bin\php\php-8.2.29\php.exe' artisan migrate --force
& 'C:\laragon\bin\php\php-8.2.29\php.exe' artisan db:seed --class=PermissionSeeder --force
& 'C:\laragon\bin\php\php-8.2.29\php.exe' artisan db:seed --class=RolePermissionSeeder --force

# 2. Cache view dan verifikasi route
& 'C:\laragon\bin\php\php-8.2.29\php.exe' artisan view:cache
& 'C:\laragon\bin\php\php-8.2.29\php.exe' artisan route:list --path=payments
& 'C:\laragon\bin\php\php-8.2.29\php.exe' artisan route:list --path=notifications

# 3. Pengujian terarah Sprint 21 (PostgreSQL)
& 'C:\laragon\bin\php\php-8.2.29\php.exe' vendor/bin/phpunit --no-coverage tests/Feature/Payments/PaymentModuleTest.php tests/Feature/Notifications/NotificationCenterTest.php

# 4. Regresi penuh (jalankan berurutan, jangan bersamaan)
& 'C:\laragon\bin\php\php-8.2.29\php.exe' vendor/bin/phpunit --no-coverage

# 5. Menjalankan aplikasi lokal
& 'C:\laragon\bin\php\php-8.2.29\php.exe' artisan serve
```

Alur verifikasi manual:

1. Login sebagai Admin LSP; buka **Tarif Sertifikasi**, buat tarif aktif untuk skema; pastikan tumpang tindih ditolak.
2. Ajukan pendaftaran Asesi atau buat invoice manual; pastikan invoice draf terbentuk dengan snapshot item.
3. Terbitkan invoice; login sebagai Asesi dan buka portal untuk melihat invoice, lalu catat pembayaran dan unggah bukti privat.
4. Login sebagai Admin LSP; catat tunai bila diaktifkan, mulai review, verifikasi atau tolak dengan alasan; pastikan hanya verified yang melunasi invoice.
5. Uji pembayaran sebagian, pembatalan, refund, dan pastikan riwayat serta audit tercatat.
6. Bila gateway dikonfigurasi, uji webhook bertanda tangan valid dan pastikan signature salah/duplikat ditangani.
7. Buka **Keuangan** sebagai Admin LSP/Direktur; uji filter dan ekspor CSV.
8. Buka **Notifikasi** dan **Preferensi**; pastikan notifikasi hanya milik pengguna, dapat ditandai dibaca, dan preferensi memengaruhi kanal email/database.
9. Pastikan `pass.txt` tetap tidak dilacak dan tidak masuk Git.
