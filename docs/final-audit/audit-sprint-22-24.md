# Audit Akhir Proyek — Sprint 22–24 (SIM-SERTI KOMSINDO)

**Tanggal audit:** 28 Desember 2026  
**Sifat audit:** baca-saja (*read-only*), tidak mengimplementasikan Sprint 22, 23A, 23B, atau 24  
**HEAD Git:** `86c5df9` (`feat: add Sprint 23A backup and restore module`)  
**Working tree:** kotor; perubahan Sprint 23A Application Settings (17 berkas termodifikasi + modul/view/test/dokumentasi baru) masih belum di-commit. `pass.txt` tidak dibaca, tidak diubah, dan tidak boleh di-stage/di-commit.  
**Runtime lokal:** PHP 8.2.29; target proyek PHP 8.3; PostgreSQL; Laravel 12; Blade + Vite; AdminLTE 4 + Bootstrap 5; timezone `Asia/Jakarta`; UI bahasa Indonesia.

> **Kesimpulan singkat:** fondasi modul 1–20 sudah ada dan memiliki bukti uji historis, tetapi proyek **belum dapat dinyatakan siap produksi**. Regresi nyata ditemukan pada Reports akibat integrasi 23A yang belum di-commit, Application Settings belum lengkap, Backup & Restore masih berlabel Sprint 23A dan belum terverifikasi runtime, serta beberapa temuan dokumentasi, menu placeholder, dan pengerasan infrastruktur belum selesai.

## 1. Ringkasan Eksekutif dan Status Kesiapan

Status kesiapan: **BELUM SIAP PRODUKSI / PERLU PERBAIKAN TERARAH**.

Bukti utama:

- Inventaris aktual: **544 route**, **25 direktori modul** di `app/Modules`, **63 berkas feature test**, **262 permission katalog**, dan **7 role** dengan matriks permission aktual: Superadmin 262, Admin LSP 225, Direktur 82, Admin Mitra 59, Admin TUK 65, Asesor 71, Asesi 40. Tidak ada permission yang dirujuk route tetapi hilang dari katalog.
- Modul 1–20 memiliki implementasi backend, database, route, view, dan suite uji historis. Namun audit ini tidak menjalankan ulang seluruh suite tersebut; status uji dibedakan secara eksplisit antara **bukti historis** dan **hasil eksekusi audit ini**.
- Modul final:
  - **Reports & Exports** memiliki 28 route, 12 halaman laporan + 2 tab keuangan, ekspor PDF/XLSX/CSV, audit, dan riwayat ekspor. **Status: PERLU PERBAIKAN** karena 2 tes ekspor gagal pada working tree saat ini.
  - **Administrasi Asesmen** memiliki 72 route, 12 controller, 6 tabel admin, layar cetak/PDF/DOCX, berita acara, template, penomoran, registry, riwayat cetak, dan audit. **Status: SUDAH ADA TAPI BELUM TERUJI** untuk keseluruhan suite pada audit ini; suite historis 24 tes tercatat lulus.
  - **Application Settings** memiliki 16 route admin + route logo publik, 8 view, dan integrasi identitas/penomoran/template/sertifikat/notifikasi/pembayaran. **Status: BELUM LENGKAP** — belum ada layar khusus Keamanan dan Pengaturan Sistem, beberapa nilai tersimpan tetapi belum diterapkan ke runtime, dan implementasi belum di-commit.
  - **Backup & Restore** memiliki 28 route, 9 layar, backup DB/file/full, manifest SHA-256, enkripsi opsional, jadwal, retensi, verifikasi, dan restore aman. **Status: PERLU PERBAIKAN** — label/dokumentasi masih Sprint 23A alih-alih 23B dan verifikasi runtime Docker/staging/S3/queue belum tersedia.
  - **Infrastruktur** memiliki Docker Compose, Dockerfile PHP 8.3-FPM, nginx, entrypoint, healthcheck, dan volume. **Status: BELUM LENGKAP** — belum terverifikasi runtime, `.env.example` sudah usang, dan default produksi belum diperkeras.
- Regresi audit saat ini:
  - `tests/Feature/ApplicationSettings`: **10 lulus, 111 asersi**.
  - Gabungan `tests/Feature/Registration` + `tests/Feature/Reports`: **80 lulus, 2 gagal, 1.427 asersi (±548 detik)**. Kedua kegagalan berada di `ReportsExportTest` baris 308 dan 389 karena `ReportExportSupport::organization()` selalu memakai `lsp_name` dari Application Settings sehingga menimpa konfigurasi laporan uji `LSP Komsindo Uji`.
  - `BackupRestore` + `AssessmentAdministrationRbacTest`: **29 lulus, 1.548 asersi (295,21 detik)** — 25 tes BackupRestore dan 4 tes RBAC Administrasi Asesmen lulus.
- Blocker lingkungan: Docker CLI tidak tersedia lokal, tidak ada server staging terpisah untuk uji restore penuh, dan seluruh suite aplikasi tidak dijalankan ulang. Tidak ada `migrate:fresh`, penghapusan data, perubahan konfigurasi produksi, atau staging berkas rahasia dalam audit ini.

## 2. Ruang Lingkup, Metode, dan Batasan

Audit memeriksa sumber aktual, bukan klaim PRD atau laporan sprint saja:

- Route dan middleware seluruh aplikasi (544 route, disimpan sebagai inventaris sementara di luar repositori).
- Controller, service, model, migration, policy, middleware, command, job, dan view pada modul terkait.
- Katalog permission, matriks role, `MenuBuilder`, dan pemakaian permission di route/policy/service.
- Migration, foreign key, unique/composite index, aturan hapus/ubah, dan tes constraint/relationship.
- Suite PHPUnit yang relevan dengan Sprint 22–24 serta regresi modul terdampak.
- Konfigurasi `docker-compose.yml`, `Dockerfile`, `docker/`, `.env.example`, `config/sim_serti.php`, `config/logging.php`, `config/queue.php`, `config/cache.php`, `config/filesystems.php`.
- Dokumentasi Sprint 22, 23A, Backup & Restore, Reports, dan README modul untuk mendeteksi drift.

Batasan:

- Runtime lokal adalah PHP 8.2.29, bukan target PHP 8.3.
- Docker Compose tidak dapat dijalankan karena CLI Docker tidak tersedia.
- Restore penuh ke server staging terpisah tidak dapat dilakukan; yang tersedia hanya simulasi PostgreSQL sementara terisolasi pada suite backup.
- Tidak semua modul diuji ulang pada audit ini. Angka “riwayat” berarti bukti uji yang tercatat sebelum audit ini, bukan klaim lulus ulang pada audit ini.
- Tidak ada perubahan kode yang dilakukan selama audit. Rekomendasi perbaikan dicantumkan di bagian 10.

## 3. Matriks Audit Modul 1–20 dan Modul Final

Legenda status: `BELUM ADA`, `BELUM LENGKAP`, `SUDAH ADA TAPI BELUM TERUJI`, `SUDAH ADA DAN LULUS UJI`, `PERLU PERBAIKAN`.

| Modul | Menu | Backend | Database | Permission | Test | Status |
| --- | --- | --- | --- | --- | --- | --- |
| 1. Autentikasi & Manajemen Pengguna | Login, lupa/reset password, profil, pengguna | Route login/logout/password, profil, CRUD pengguna, status, role, foto, riwayat login; controller + service | `users`, token reset password, sesi, riwayat login, `audit_logs`; email unik | `auth`, `profile.*`, `users.view/create/update/status`, role | Riwayat 12+2+6+10+15 tes lulus; tidak dijalankan ulang di audit ini | SUDAH ADA TAPI BELUM TERUJI |
| 2. RBAC & Scoping | Role, Permission, otorisasi backend | Middleware `role`/`permission`, policy, `DataScope`, `MenuBuilder`, `RolePermissionMatrix` | Tabel Spatie role/permission + pivot; audit | 262 permission; 7 role; tidak ada permission route hilang dari katalog; 56 permission tidak menjadi middleware route langsung | Riwayat Rbac + SeederTest 35 lulus / 401 asersi; audit ini hanya inspeksi statis | SUDAH ADA TAPI BELUM TERUJI |
| 3. Dashboard | Dashboard per role (7 role) | 7 dashboard + service agregasi PostgreSQL, filter tanggal, aktivitas, progres sertifikasi | Agregasi tabel domain; scope per role | `dashboard.view` dan permission dashboard per role | Riwayat 14+3 tes lulus; tidak dijalankan ulang | SUDAH ADA TAPI BELUM TERUJI |
| 4. Mitra | Data Mitra, dokumen, status, akun Admin Mitra | CRUD, dokumen privat, transisi status, relasi TUK, akun admin, activity | `mitras`, `tuks.mitra_id` unik, FK/restrict delete, soft delete | `mitras.view/create/update/status`, dokumen, admin-users | Riwayat 18 tes lulus; constraint diuji di Database suite | SUDAH ADA TAPI BELUM TERUJI |
| 5. TUK | Data TUK, fasilitas, dokumen, status | CRUD, fasilitas, dokumen, status, scoping Admin TUK/Mitra/Asesor/Asesi | `tuks`, `tuk_facilities`, dokumen; relasi Mitra satu-satu | `tuks.view/create/update/status`, dokumen, fasilitas | Riwayat 19 tes lulus; tidak dijalankan ulang | SUDAH ADA TAPI BELUM TERUJI |
| 6. Asesor | Data Asesor, kualifikasi, skema, dokumen | CRUD, akun pengguna tertaut, kualifikasi, kewenangan skema, dokumen, status, activity | `assessors`, `assessor_schemes` unik, kualifikasi/dokumen; FK user | `assessors.view/create/update/status`, scheme, qualification, document | Riwayat 13 tes lulus; tidak dijalankan ulang | SUDAH ADA TAPI BELUM TERUJI |
| 7. Skema Sertifikasi | Skema, versi, dokumen, status | CRUD skema, versi, dokumen, transisi status, activity | `schemes` (kode unik), versi/dokumen | `schemes.view/create/update/status`, dokumen, versions | Riwayat 11 tes lulus; tidak dijalankan ulang | SUDAH ADA TAPI BELUM TERUJI |
| 8. Unit Kompetensi / KUK | Unit, elemen, kriteria, import/export | CRUD unit, elemen, kriteria unjuk kerja, import/export, status | `competency_units`, elemen, kriteria, instrumen; unique/code | `competency_units.view/create/update`, elements, import, export | Riwayat 13 tes lulus; tidak dijalankan ulang | SUDAH ADA TAPI BELUM TERUJI |
| 9. Pendaftaran | Pendaftaran, administrasi, status | Route admin dan portal Asesi; pembuatan nomor via generator yang kini terintegrasi 23A; verifikasi administrasi | `registrations` dengan nomor unik; relasi asesi/skema/mitra/TUK; audit | `registrations.view/create/update/status`, `registrations.my.*` dengan role+policy | **Audit ini:** 34 tes Registration lulus dalam gabungan Registration+Reports | SUDAH ADA DAN LULUS UJI |
| 10. Master Asesi | Data Asesi, dokumen, import/export, perubahan identitas, portal | CRUD, dokumen, import/export, permintaan perubahan identitas, profil portal, toggle aktif | `applicants` (`user_id` unik, NIK unik), dokumen, batch import, riwayat perubahan identitas | `applicants.*`, `applicant.profile.*`, route portal `role:asesi` + policy | Riwayat 5+5+3+9+7 tes lulus; tidak dijalankan ulang | SUDAH ADA TAPI BELUM TERUJI |
| 11. APL-01 | Formulir APL-01, persyaratan, dokumen, verifikasi | Formulir, unggah dokumen, verifikasi dokumen, PDF, status; portal Asesi | `apl01_forms`, requirements, documents, `document_verifications` | `apl01.*`, `document-verification.*`, route portal dengan policy | Riwayat 25+9 tes lulus; tidak dijalankan ulang | SUDAH ADA TAPI BELUM TERUJI |
| 12. APL-02 | Formulir APL-02, bukti, PDF | Formulir penilaian mandiri K/BK, jawaban, bukti, PDF, status; portal Asesi | `apl02_forms`, `apl02_answers`, evidence | `apl02.*`, route portal dengan policy | Riwayat 20 tes lulus; tidak dijalankan ulang | SUDAH ADA TAPI BELUM TERUJI |
| 13. Verifikasi Administrasi | Verifikasi pendaftaran/dokumen APL-01 | Terdistribusi pada modul Applicants, APL-01, dan Registration (tanpa modul terpisah); aksi verifikasi/revisi/tolak | `document_verifications`, status `registrations`/`apl01_forms` | `applicants.verify`, `apl01.verify`, `apl01.request_revision`, `apl01.reject`, `document-verification.*` | Bukti historis menyebar pada suite Applicants/APL-01; tidak dijalankan ulang | SUDAH ADA TAPI BELUM TERUJI |
| 14. Penjadwalan Asesmen | Jadwal, peserta, kalender, reschedule, mulai/selesai/batal | CRUD jadwal, publikasi, konfirmasi, penugasan peserta, kalender, ekspor, mulai/selesai/batal | `assessment_schedules`, `schedule_applicants`, `schedule_assessors` | `assessment-schedule.*`, permission jadwal milik sendiri | Riwayat 26 tes lulus; tidak dijalankan ulang | SUDAH ADA TAPI BELUM TERUJI |
| 15. Penugasan Asesor | Penugasan, ketersediaan, persyaratan, ganti/konfirmasi/batal | Penugasan asesor, ketersediaan, persyaratan, replacement, konfirmasi, pembatalan; portal Asesor | `schedule_assessors`, penugasan/availability; unique composite | `assessor-assignment.*` | Riwayat 26 tes lulus; tidak dijalankan ulang | SUDAH ADA TAPI BELUM TERUJI |
| 16. Pelaksanaan Asesmen | Pelaksanaan, instrumen, observasi, bukti, catatan, submit/accept/return | Execution, instrumen, observasi, bukti, verifikasi, catatan, rencana, mulai, submit, accept, return, cetak | `assessments`, `assessment_items`, `assessment_evidences`, observasi/notes | `assessment-execution.*`, `assessment-instrument.*`, `assessment-observation.*`, ownership Asesor/Asesi | Riwayat 27 tes lulus; tidak dijalankan ulang | SUDAH ADA TAPI BELUM TERUJI |
| 17. Hasil & Rekomendasi Asesmen | Hasil asesmen, detail, bukti, review, rekomendasi | Hasil, detail, bukti, submit, review, rekomendasi asesor, PDF/cetak, ekspor | `assessment_results`, detail, `assessor_recommendations` (`assessment_id` unik) | `assessment-result.*`, `assessment-result-review.view`, rekomendasi | Riwayat 17 tes lulus; tidak dijalankan ulang | SUDAH ADA TAPI BELUM TERUJI |
| 18. Keputusan Sertifikasi | Keputusan, review, assign, decide, defer/return/cancel/koreksi, PDF | Alur keputusan berversi, `is_current`, penetapan, koreksi, pembatalan, lampiran, PDF/cetak/ekspor | `certification_decisions`, versi/lampiran; keputusan final tervalidasi | `certification-decision.*`, `certification_decisions.*` | Riwayat 20 tes lulus; tidak dijalankan ulang | SUDAH ADA TAPI BELUM TERUJI |
| 19. Sertifikat & QR | Sertifikat, penerbitan, penggantian, suspensi/revoke/aktivasi, template, penomoran, verifikasi publik | Penerbitan hanya dari keputusan kompeten, penggantian, siklus status, template, penomoran (23A), PDF, verifikasi publik | `certificates`, template, penomoran, riwayat; nomor unik; aturan `LogicException` | `certificates.*`, verifikasi publik, template, settings, numbering | Riwayat 27 tes lulus; regresi pra-audit Certificates+... 82 lulus / 3.054 asersi | SUDAH ADA TAPI BELUM TERUJI |
| 20. Pembayaran & Notifikasi | Tarif, invoice, pembayaran, gateway, bukti, laporan keuangan, pusat notifikasi, preferensi | Modul aktif `Payments` + `Notifications`; invoice/payment number generator terintegrasi 23A; webhook gateway; notifikasi database/email queued; `PaymentManagement` adalah model/README warisan | `payments` (dipakai bersama model warisan `Payment`), `payment_transactions`, invoice, bukti, riwayat, `notifications`, preferensi | `payments.*`, `invoices.*`, `payment-settings.*`, `payment-reports.*`, `notifications.*`, `certification-fees.*` | Riwayat Payments 22 + NotificationCenter 9 lulus; regresi pra-audit gabungan lulus | SUDAH ADA TAPI BELUM TERUJI |
| 21. Reports & Exports | Dashboard laporan; 12 laporan; tab invoice/pembayaran/rekap; ekspor PDF/XLSX/CSV; riwayat ekspor | 28 route `admin.reports.*`, 13 kelas query, service, policy, audit; ekspor format dicek di `ReportPolicy::exportReport()` | Query agregat lintas tabel domain; tanpa tabel duplikat baru; index sumber dipakai | `reports.dashboard.view`, permission per laporan, `reports.export.pdf/xlsx/csv`; riwayat hanya Superadmin/Admin LSP/Direktur | **Audit ini:** 46 lulus, 2 gagal dari 48 (gabungan dengan Registration: 80 lulus, 2 gagal, 1.427 asersi). Gagal: `ReportsExportTest` L308/L389 | PERLU PERBAIKAN |
| 22. Administrasi Asesmen | Dashboard, administrasi, daftar hadir, surat tugas, dokumen persiapan, 11 formulir, berita acara, hasil, rekomendasi, keputusan, rekap, template, riwayat cetak | 72 route, 12 controller, 23 policy/service/helper, cetak/PDF/DOCX, berita acara dengan revisi/finalisasi, scope via `AssessmentAdminScopeService` | 5 migration / 6 tabel admin, termasuk template, penomoran, registry, print history; audit | `assessment-admin.*`; role internal dan scoping TUK/asesor | Riwayat 24 tes / 2.350 asersi lulus; audit ini: 4 tes `AssessmentAdministrationRbacTest` lulus dalam gabungan 29 lulus / 1.548 asersi | SUDAH ADA TAPI BELUM TERUJI |
| 23. Application Settings | Ringkasan, identitas & logo, penomoran, template asesmen, sertifikat, notifikasi & email, pembayaran; logo publik `/app-logo` | 16 route admin + route logo; 11 kelas PHP; middleware `ApplyApplicationSettings`; delegasi ke service sertifikat/pembayaran; audit | Memakai ulang `system_settings` (tanpa migration/seeder/permission baru); logo di disk privat `local` `application-settings/` | `role:superadmin` + `settings.view`/`settings.update`; route logo publik terkontrol | **Audit ini:** 10 tes / 111 asersi lulus; tetapi regresi Reports gagal 2 tes. Tidak ada test khusus untuk Keamanan/Pengaturan Sistem karena layarnya belum ada | BELUM LENGKAP |
| 24. Backup & Restore | Dashboard, buat backup, riwayat, jadwal, restore, verifikasi, retensi, riwayat restore, penyimpanan | 28 route, 33 berkas PHP; backup DB/file/full, `pg_dump` custom + zip, manifest SHA-256, AES-256-GCM opsional, verifikasi, jadwal, retensi, restore re-auth + safety backup + maintenance + transaksi + verifikasi pasca-restore; perintah `backup:run-due` tiap menit dan `backup:prune` harian 03:30 Asia/Jakarta | 3 tabel backup (schedules, records, restore history) dengan seed jadwal default; backup disimpan di disk `backups` volume `backup_data` | `backup.*`; restore hanya Superadmin dengan re-autentikasi; role internal untuk layar lain | Riwayat 25 tes / 551 asersi lulus termasuk simulasi restore PostgreSQL sementara; audit ini: 25 tes BackupRestore lulus dalam gabungan 29 lulus / 1.548 asersi (295,21 detik). Docker runtime, staging restore, S3, queue async belum teruji | PERLU PERBAIKAN |
| 25. Infrastruktur | Docker Compose, Dockerfile, nginx, entrypoint, scheduler/queue, konfigurasi produksi | `app`, `scheduler`, `queue`, `nginx`, `postgres`, `assets`, `node`; healthcheck; entrypoint `RUN_MIGRATIONS` | Volume `pgdata`, `storage`, `backup_data`, `vendor`; PostgreSQL 16 client di image | N/A (operasional); healthcheck dan konfigurasi lingkungan | Tidak ada uji runtime pada audit ini; inspeksi statis menemukan `.env.example` usang dan default produksi belum diperkeras | BELUM LENGKAP |
| Lintas Modul — Audit Log UI | Audit Log (placeholder sidebar) | **Tidak ada route/controller/view** untuk menampilkan audit log; pencatatan audit append-only sudah berjalan via `AuditLogService` | `audit_logs` ada dan immutable (update/delete ditolak) | `audit_logs.view` ada di katalog, tetapi menu berstatus disabled “Modul berikutnya” | Tidak ada tes route UI; tes immutability ada di Database suite | BELUM ADA |

## 4. Fitur yang Benar-benar Tersedia

Berdasarkan sumber aktual dan bukti uji yang tercatat:

1. **Autentikasi, profil, pengguna, role, dan permission**: login/logout, reset password, profil, riwayat login, manajemen pengguna, role, permission, policy, data scope, dan menu berbasis permission.
2. **Dashboard tujuh role** dengan agregasi PostgreSQL dan isolasi data per role.
3. **Master data dan administrasi**: Mitra (termasuk relasi satu Mitra satu TUK), TUK, Asesor, Skema, Unit Kompetensi/KUK, Master Asesi, dokumen privat, import/export, dan transisi status.
4. **Alur sertifikasi**: pendaftaran, APL-01, APL-02, verifikasi administrasi, penjadwalan, penugasan asesor, pelaksanaan asesmen, hasil/rekomendasi, keputusan sertifikasi, sertifikat/QR/verifikasi publik.
5. **Pembayaran dan notifikasi**: tarif, invoice, pembayaran, bukti, gateway/webhook, laporan keuangan, pusat notifikasi, preferensi, email queued. **Catatan:** pengiriman email nyata dan kredensial gateway produksi tidak diverifikasi end-to-end.
6. **Reports & Exports**: 12 halaman laporan, 2 tab keuangan, ekspor PDF/XLSX/CSV, audit buka/ekspor, riwayat ekspor, dan scoping. **Namun status keseluruhan Reports saat ini PERLU PERBAIKAN karena 2 tes ekspor gagal; jangan mengklaim seluruh laporan lulus sebelum regresi diperbaiki.**
7. **Administrasi Asesmen**: 72 route, dokumen cetak/PDF/DOCX, 11 formulir, berita acara, hasil/rekap, rekomendasi, keputusan, template, penomoran, registry, riwayat cetak, audit, dan scoping.
8. **Application Settings (subset yang sudah berfungsi)**: identitas aplikasi/LSP, unggah/hapus logo privat via route terkontrol, penomoran dokumen, template administrasi asesmen, delegasi pengaturan sertifikat dan pembayaran, pengaturan kanal/pengirim/prefix/footer notifikasi, audit perubahan, dan penerapan runtime identitas/organisasi/currency/mail-from.
9. **Backup & Restore**: fitur inti tersedia di kode dan suite Backup & Restore tercatat lulus secara historis (serta hasil audit ini di bagian 10), termasuk simulasi restore full PostgreSQL terisolasi, tetapi belum diverifikasi pada runtime Docker/staging.
10. **Audit trail**: pencatatan audit append-only dan immutable tersedia di seluruh modul, meskipun layar Audit Log belum ada.

## 5. Fitur yang Belum Tersedia

1. **Layar Audit Log**: menu `Audit Log` hanya placeholder nonaktif (`routeName = null`, permission `audit_logs.view`), tidak ada route, controller, atau view. Pencatatan audit tetap berjalan.
2. **Halaman khusus Keamanan dan Pengaturan Sistem di Application Settings**: tidak ada layar terpisah; pengaturan keamanan tingkat aplikasi belum dikelola dari UI.
3. **Konfigurasi kredensial SMTP/queue dari UI**: layar Notifikasi & Email hanya mengubah sakelar/pengirim/prefix/footer dan menampilkan informasi transport secara read-only; kredensial tetap di environment.
4. **Penerapan runtime untuk `default_timezone`, `default_locale`, dan `app_footer_text`**: nilai dapat disimpan/ditampilkan, tetapi `ApplyApplicationSettings` tidak menerapkannya ke config runtime (yang diterapkan baru nama aplikasi, organisasi, currency, sertifikat, laporan, admin, dan mail-from). Ini membuat pengaturan tersebut belum fungsional penuh.
5. **Laporan Rekomendasi berdiri sendiri**: tidak ada halaman “Laporan Rekomendasi” terpisah; rekomendasi asesor hanya tertanam pada laporan asesmen/asesor. Ekspor laporan juga tidak menyediakan DOCX.
6. **Verifikasi operasional Backup & Restore**: Docker Compose runtime, restore ke server staging terpisah, penyimpanan objek/S3, PostgreSQL 16 runtime, dan jalur antrean async belum teruji di lingkungan nyata.
7. **Pengelolaan nilai `notification_database_enabled`/preferensi lanjutan**: hanya sebagian yang terhubung ke UI; tidak ada bukti uji end-to-end pengiriman email nyata.

## 6. Fitur yang Perlu Perbaikan

Prioritas dan temuan:

| Prioritas | Temuan | Bukti | Dampak | Tindakan yang Disarankan |
| --- | --- | --- | --- | --- |
| Kritis | Regresi ekspor Reports akibat integrasi 23A | `ReportsExportTest` L308/L389 gagal; `ReportExportSupport::organization()` selalu memakai `identity()['lsp_name']` sehingga menimpa `sim_serti.reports.organization_name/address/contact` | Ekspor laporan memakai identitas yang salah dan suite Reports merah | Perbaiki prioritas fallback: nilai eksplisit pengaturan identitas hanya menang bila tersimpan; jika tidak, hormati konfigurasi laporan; tinjau juga prioritas logo; jalankan ulang Reports + ApplicationSettings |
| Tinggi | Application Settings belum lengkap | Tidak ada layar Keamanan/Pengaturan Sistem; timezone/locale/footer tidak diterapkan runtime; SMTP read-only; sebagian nilai hanya ditampilkan | Ekspektasi fitur “Pengaturan Aplikasi” belum terpenuhi penuh | Selesaikan layar/nilai yang menjadi lingkup 23A atau dokumentasikan sebagai batasan resmi; tambah tes untuk setiap nilai yang benar-benar diterapkan |
| Tinggi | Backup & Restore masih berlabel Sprint 23A | Route, komentar, menu/dokumen, `docs/backup-restore/README.md`, dan `docs/sprint-reports/sprint-23a-report.md` menyebut 23A; seharusnya 23B | Kebingungan sprint, audit trail, dan traceability | Selaraskan seluruh label/dokumen/komentar ke Sprint 23B; buat laporan 23B; jangan mengubah fungsi inti tanpa tes |
| Tinggi | Working tree 23A belum di-commit | 17 berkas termodifikasi + `app/Modules/ApplicationSettings`, view, test, docs belum di-stage; `pass.txt` untracked | Rilis tidak reprodusibel; regresi belum terkunci di Git | Setelah regresi Reports diperbaiki dan seluruh tes terdampak lulus, commit 23A secara bersih tanpa `pass.txt`/rahasia |
| Tinggi | Verifikasi infrastruktur belum dilakukan | Docker CLI tidak tersedia; tidak ada staging; `.env.example` berisi `APP_VERSION=1.0.0-sprint21` dan tidak memuat variabel backup | Risiko kegagalan deploy/restore produksi | Jalankan Docker Compose di lingkungan yang tersedia, uji restore staging, perbarui `.env.example` dan dokumentasi deployment |
| Tinggi | Default produksi belum diperkeras | `config/logging.php` default `single` tanpa rotasi; `SESSION_ENCRYPT` default false; `MAIL_MAILER=log`; queue/cache/session database | Log membengkak, sesi kurang terlindungi, email tidak terkirim nyata jika konfigurasi produksi lupa diubah | Dokumentasikan dan terapkan baseline produksi: rotasi log, enkripsi sesi, SMTP nyata, worker queue dan scheduler sehat |
| Sedang | Menu Audit Log placeholder | `MenuBuilder` item `Audit Log` dengan `routeName=null`; tidak ada route/controller/view | Menu terlihat tetapi tidak dapat dipakai; membingungkan pengguna | Implementasikan halaman audit log dengan `audit_logs.view`, atau sembunyikan sampai tersedia |
| Sedang | Drift dokumentasi dan modul warisan | `README.md` masih status Sprint 17; `docs/reports/report-limitations.md` menyebut DOCX/page number/logo yang tidak sesuai kondisi; README `PaymentManagement`/`Reporting` masih menyatakan route/controller belum ada padahal modul aktif `Payments`/`Reports` sudah ada; `PaymentManagement\Models\Payment` masih ada sebagai warisan | Salah informasi operator dan developer | Perbarui README/dokumen; tegaskan `Payments`/`Notifications` sebagai modul aktif dan `PaymentManagement` sebagai warisan |
| Sedang | 56 permission katalog tidak menjadi middleware route | Termasuk format export laporan yang dicek di `ReportPolicy`, `audit_logs.view`, dan permission operasi/legacy | Bukan otomatis celah, tetapi enforcement tersebar dan sulit diaudit | Buat matriks pemetaan permission → route/policy/service/controller; tambah tes negatif untuk permission yang tidak memakai middleware |
| Sedang | Cakupan uji audit belum penuh | Hanya subset suite dijalankan ulang; PHP lokal 8.2.29 bukan target 8.3 | Keyakinan rilis terbatas | Jalankan seluruh `php artisan test` pada PHP 8.3 + PostgreSQL yang sesuai setelah perbaikan |

## 7. Audit Database dan Integritas Data

**Kesimpulan:** skema PostgreSQL aktual memiliki relasi, foreign key, unique/composite index, dan tes invariant yang memadai untuk aturan bisnis utama. Tidak ditemukan tabel duplikat untuk Reports atau Application Settings; keduanya memakai ulang tabel yang ada. Tidak ada migration yang dijalankan atau diubah dalam audit ini.

Bukti invariant utama:

- **Mitra–TUK satu-satu**: `tuks.mitra_id` unik; Mitra yang memiliki TUK tidak dapat dihapus fisik (`restrict`/`QueryException`); tes `ConstraintTest::test_one_mitra_can_only_have_one_tuk` dan `test_mitra_with_tuk_cannot_be_deleted_physically`.
- **Pendaftaran dan skema**: nomor pendaftaran unik; kode skema unik.
- **Asesor dan penugasan**: relasi asesor–skema unik; data user tertaut dengan `nullOnDelete` agar riwayat tidak hilang saat akun dihapus.
- **Hasil dan keputusan**: `assessor_recommendations.assessment_id` unik; keputusan berversi dengan `is_current`; hanya keputusan final valid yang dihitung pada laporan.
- **Sertifikat**: penerbitan hanya dari keputusan kompeten (`LogicException` bila dipaksa); nomor sertifikat unik; status siklus hidup dan penggantian tercatat.
- **Pembayaran**: status terverifikasi dibedakan dari pending/rejected/refunded; invoice cancelled dikecualikan dari total tagihan; model warisan `PaymentManagement\Models\Payment` memakai tabel `payments` yang sama, bukan tabel kedua.
- **Audit log**: append-only; update/delete memicu `LogicException`; tes immutability tersedia.
- **Reports**: query agregat memakai `COUNT(DISTINCT ...)`/subquery untuk relasi hasMany ganda; tidak membuat tabel laporan baru.
- **Application Settings**: semua nilai disimpan di `system_settings`; logo di disk privat; tidak menambah migration, seeder, atau permission.
- **Backup & Restore**: migration menambah tiga tabel backup dan seed jadwal default; restore memakai transaksi database, safety backup, maintenance mode, dan verifikasi pasca-restore; simulasi restore full PostgreSQL sementara lulus secara historis.
- **Tes database historis**: Migration/Constraint/Relationship/Seeder tercatat 11+4+7+4 tes lulus; tidak dijalankan ulang di audit ini.
- **Catatan risiko**: tidak semua index komposit untuk seluruh pola filter laporan diverifikasi ulang dengan `EXPLAIN`; ini layak menjadi bagian uji performa lanjutan, bukan temuan kerusakan data saat ini.

## 8. Audit RBAC dan Permission Tujuh Role

- **Sumber kebenaran:** `app/Support/Rbac/PermissionCatalog.php`, `RolePermissionMatrix.php`, `MenuBuilder.php`, middleware Spatie, policy, dan `DataScope`.
- **Jumlah permission:** 262. **Tidak ada permission yang direferensikan route tetapi tidak ada di katalog.**
- **Jumlah permission per role:** Superadmin 262; Admin LSP 225; Direktur 82; Admin Mitra 59; Admin TUK 65; Asesor 71; Asesi 40.
- **Enforcement backend:** route internal umumnya memakai `auth` + `role` + `permission`; route portal Asesi (`asesi/...`) memakai `auth` + `role:asesi` ditambah policy/ownership. Ini bukan pelanggaran selama setiap aksi memeriksa kepemilikan; perlu tetap diuji negatif lintas pengguna.
- **Permission non-middleware:** 56 permission katalog tidak dirujuk sebagai middleware route. Sebagian besar ditegakkan di service/policy/controller, misalnya:
  - `reports.export.pdf/xlsx/csv` diperiksa di `ReportPolicy::exportReport()` bersama permission laporan.
  - Riwayat ekspor hanya untuk Superadmin, Admin LSP, dan Direktur.
  - `audit_logs.view` belum terhubung ke route karena layar Audit Log belum ada.
  - Permission operasi/legacy lain tersebar di service/policy.
  Rekomendasi: buat matriks pemetaan dan tes negatif agar tidak ada permission yang hanya “ada di katalog” tanpa enforcement.
- **Application Settings:** seluruh route admin dibatasi `role:superadmin` + `settings.view`/`settings.update`; route logo publik hanya membaca logo tersimpan dan tidak membuka daftar berkas.
- **Backup & Restore:** route dibatasi role internal (`superadmin|admin_lsp|direktur`) + `backup.*`; restore hanya Superadmin dan memerlukan re-autentikasi.
- **Menu:** item disembunyikan bila pengguna tidak memiliki permission; placeholder nonaktif hanya Audit Log dengan label “Modul berikutnya”. Test Rbac/Menu historis lulus.
- **Kesimpulan:** kontrol akses backend tersedia dan konsisten secara umum, tetapi enforcement 56 permission non-middleware perlu inventarisasi formal dan pengujian negatif berkelanjutan.

## 9. Audit Integrasi, Frontend, Ekspor, dan Infrastruktur

### 9.1 Integrasi dan Frontend

- Arsitektur modular monolith dipertahankan: `app/Modules/*`, route modul auto-discovery, Blade + Vite, AdminLTE 4/Bootstrap 5, UI Indonesia, timezone `Asia/Jakarta`.
- Application Settings terintegrasi ke layout, sidebar/navbar/footer, halaman tamu, generator nomor registrasi/invoice/pembayaran/dokumen administrasi, `PrintDocumentService`, template/logo, sertifikat, pembayaran, notifikasi, dan `ReportExportSupport`.
- **Masalah integrasi utama:** `ReportExportSupport::organization()` memberi prioritas salah sehingga identitas default `LSP Komsindo` menimpa konfigurasi laporan uji; ini penyebab 2 kegagalan Reports.
- **Masalah integrasi parsial:** `default_timezone`, `default_locale`, `app_footer_text` belum diterapkan ke runtime; pengaturan Notifikasi/Email tidak menyediakan konfigurasi kredensial SMTP/queue dan tidak ada uji pengiriman email nyata.
- **Legacy:** `PaymentManagement` masih memiliki model warisan yang memakai tabel `payments`; `Reporting` masih placeholder README. Modul aktif untuk laporan dan pembayaran adalah `Reports` dan `Payments`.

### 9.2 Ekspor dan Administrasi Dokumen

- Reports: PDF/XLSX/CSV, filter tervalidasi, scoping, masking NIK, sanitasi formula CSV, audit buka/ekspor, riwayat ekspor, batas baris ekspor; tidak ada DOCX dan tidak ada laporan rekomendasi berdiri sendiri.
- Administrasi Asesmen: cetak/PDF/DOCX untuk daftar hadir, surat tugas, dokumen persiapan, 11 formulir, berita acara, hasil/rekap, rekomendasi, keputusan; template dan penomoran adaptif.
- Dokumen internal diberi label internal LSP; tidak ada klaim status resmi BNSP.

### 9.3 Infrastruktur

- **Docker Compose:** service `app`, `scheduler`, `queue`, `nginx`, `postgres`, `assets`, `node`; volume `pgdata`, `storage`, `backup_data`, `vendor`; healthcheck; `RUN_MIGRATIONS`; environment backup dan queue.
- **Dockerfile:** multi-stage PHP 8.3-FPM dengan ekstensi `pgsql`, `zip`, `intl`, `bcmath`, `postgresql16-client`, `tzdata`, dan entrypoint.
- **Kesenjangan konfigurasi:**
  - `.env.example` masih `APP_VERSION=1.0.0-sprint21` dan tidak memuat variabel backup yang dipakai Compose.
  - `config/sim_serti.php` masih bercampur label/komentar Sprint 23A untuk Backup & Restore.
  - Logging default `single` tanpa rotasi; session encryption default false; mail default `log`; cache/session/queue default database.
  - Docker runtime tidak dapat dijalankan di lingkungan audit (CLI Docker tidak tersedia); tidak ada staging restore terpisah; S3/storage objek dan queue async belum teruji.
- **Kesimpulan:** konfigurasi deploy tersedia sebagai kode, tetapi belum terbukti berjalan di runtime nyata dan belum diperkeras untuk produksi.

## 10. Bukti Pengujian, Rekomendasi Sprint 22–24, dan Perintah Uji

### 10.1 Bukti Pengujian

**Dijalankan ulang pada audit ini:**

| Suite | Hasil | Keterangan |
| --- | --- | --- |
| `tests/Feature/ApplicationSettings` | 10 lulus, 111 asersi | Modul 23A Application Settings |
| `tests/Feature/Registration` + `tests/Feature/Reports` | 80 lulus, 2 gagal, 1.427 asersi (±548 detik) | Registration lulus; Reports gagal 2 tes ekspor (`ReportsExportTest` L308/L389) |
| `tests/Feature/BackupRestore` + `tests/Feature/CertificationAdministration/AssessmentAdministrationRbacTest.php` | 29 lulus, 1.548 asersi (295,21 detik) | 25 tes BackupRestore + 4 tes RBAC Administrasi Asesmen; termasuk simulasi restore full PostgreSQL sementara |

**Bukti historis/pra-audit (tidak dijalankan ulang seluruhnya pada audit ini):**

| Area | Bukti tercatat |
| --- | --- |
| Auth/User | 12+2+6+10+15 tes |
| RBAC + Seeder | 35 lulus, 401 asersi |
| Certificates + CertificationAdministration + Notifications + Payments | 82 lulus, 3.054 asersi |
| Backup & Restore | 25 tes, 551 asersi (termasuk simulasi restore full PostgreSQL terisolasi) |
| CertificationAdministration | 24 tes, 2.350 asersi |
| Reports | 48 tes (sebelum regresi 23A) |
| Mitra/TUK/Asesor/Skema/Kompetensi | 18 / 19 / 13 / 11 / 13 tes |
| Pendaftaran/APL-01/APL-02/Asesi | 34 / 25+9 / 20 / 5+5+3+9+7 tes |
| Jadwal/Penugasan/Pelaksanaan/Hasil/Keputusan | 26 / 26 / 27 / 17 / 20 tes |
| Dashboard/Notifikasi/Payments | 14+3 / 9 / 22 tes |
| Database | 11+4+7+4 tes |

**Validasi statis yang dilakukan:** inspeksi 544 route, katalog 262 permission, matriks 7 role, migration/constraint/relationship, konfigurasi Docker dan config Laravel. Audit tidak menjalankan `migrate:fresh`, tidak menghapus data, tidak mengubah konfigurasi produksi, dan tidak men-stage/meng-commit `.env`, `pass.txt`, atau rahasia.

### 10.2 Rekomendasi Sprint 22–24

**Sprint 22 — Stabilisasi Reports, RBAC, dan Administrasi:**

1. Perbaiki `ReportExportSupport::organization()` agar konfigurasi laporan eksplisit dihormati saat identitas tidak disimpan; tinjau juga fallback logo; pastikan `ReportsExportTest` L308/L389 lulus.
2. Jalankan ulang seluruh `tests/Feature/Reports` dan `tests/Feature/ApplicationSettings`; jangan commit 23A sebelum hijau.
3. Buat matriks enforcement 56 permission non-middleware dan tambah tes negatif untuk export format, akses lintas Mitra/TUK/Asesor/Asesi, dan portal Asesi.
4. Putuskan Audit Log: implementasikan route/controller/view dengan `audit_logs.view`, atau sembunyikan menu placeholder sampai siap.
5. Perbarui dokumen Reports, README utama, dan README modul warisan agar sesuai implementasi aktual.

**Sprint 23A — Penyelesaian Application Settings:**

6. Lengkapi atau tetapkan batasan resmi untuk layar Keamanan dan Pengaturan Sistem; bila `default_timezone`, `default_locale`, `app_footer_text` dipertahankan sebagai fitur, terapkan ke config runtime dan tambah tes.
7. Pastikan pengaturan notifikasi/email yang dapat diubah benar-benar memengaruhi pengiriman; dokumentasikan bahwa kredensial SMTP/queue tetap di environment.
8. Setelah regresi Reports diperbaiki dan seluruh suite terdampak lulus, commit Sprint 23A secara bersih tanpa `pass.txt`/rahasia.

**Sprint 23B — Backup & Restore:**

9. Selaraskan seluruh label, komentar, menu, route, dan dokumentasi Backup & Restore dari Sprint 23A ke Sprint 23B; tulis `docs/backup-restore/sprint-23b-report.md`.
10. Jalankan ulang suite BackupRestore di PostgreSQL yang sesuai dan, saat lingkungan tersedia, verifikasi Docker Compose, restore ke staging terpisah, S3/storage objek, dan antrean async.
11. Perbarui `.env.example` dengan variabel backup/versi terbaru dan dokumentasikan prosedur restore produksi.

**Sprint 24 — Kesiapan Produksi:**

12. Verifikasi Docker Compose end-to-end (build, healthcheck, migration, scheduler, queue, nginx, backup otomatis) pada PHP 8.3 + PostgreSQL 16.
13. Terapkan baseline produksi: rotasi log, enkripsi sesi, SMTP nyata, worker queue dan scheduler terpantau, serta konfigurasi `APP_ENV=production`, `APP_DEBUG=false`.
14. Jalankan seluruh suite PHPUnit dan uji asap peran utama; siapkan checklist rilis, backup pra-deploy, dan uji restore staging.

### 10.3 Perintah Uji yang Disarankan

```bash
# Regresi langsung temuan audit
php artisan test tests/Feature/Reports
php artisan test tests/Feature/ApplicationSettings
php artisan test tests/Feature/Registration tests/Feature/Reports

# Modul final dan terkait
php artisan test tests/Feature/BackupRestore
php artisan test tests/Feature/CertificationAdministration
php artisan test tests/Feature/Certificates tests/Feature/CertificationAdministration tests/Feature/Notifications tests/Feature/Payments
php artisan test tests/Feature/Rbac tests/Feature/Database/SeederTest.php

# Database dan validasi aplikasi
php artisan test tests/Feature/Database
php artisan route:list
php artisan migrate:status
php artisan view:cache
php artisan view:clear

# Suite penuh (gunakan PHP 8.3 + PostgreSQL yang sesuai di lingkungan rilis)
php artisan test
```

**Catatan penutup:** jangan menandai proyek siap produksi sampai regresi Reports diperbaiki, Application Settings 23A selesai dan di-commit, label/dokumentasi Backup 23B diselaraskan, serta verifikasi Docker/staging restore benar-benar dijalankan.
