# Audit Pra-Implementasi Sprint 22 - Modul Laporan dan Rekapitulasi LSP

**Tanggal audit:** 19 Desember 2026
**Status:** Selesai (audit baca-saja sebelum implementasi)
**Acuan:** `prd.md` FR-23 (Laporan dan Ekspor), FR-22 (Dashboard), FR-24 (Audit Log), serta instruksi Sprint 22.

## 1. Ringkasan Kondisi Proyek

- Stack: Laravel 12, PHP target `^8.2` (runtime lokal 8.2.29), PostgreSQL, Blade, AdminLTE 4, Bootstrap 5, Vite, modular monolith di `app/Modules`, bahasa Indonesia, timezone aplikasi `Asia/Jakarta`.
- HEAD Git saat audit: `a26a2b8` (`feat(payment): implement sprint 21 payment and notification management`). Perubahan Sprint 20 masih berada di working tree (belum di-commit pada saat audit dimulai) dan tidak boleh dicampur ke commit Sprint 22.
- Modul terkait yang sudah ada: `ApplicantManagement`, `Applicants`, `Registration`, `PartnerManagement`, `TUKManagement`, `UserManagement`, `SchemeManagement`, `Scheduling`, `AssessorAssignment`, `AssessmentExecution`, `AssessmentResults`, `Assessment`, `Certification`, `CertificationDecisions`, `Certificates`, `Payments`, `PaymentManagement`, `Notification`, `Notifications`, `Reporting`.
- Folder `app/Modules/Reports` belum ada. Modul `app/Modules/Reporting` masih berupa placeholder Sprint 02: hanya README, migration `audit_logs`, `system_settings`, `file_attachments`, serta direktori kosong. Sprint 22 membuat modul baru `app/Modules/Reports` dan **tidak** menduplikasi tabel-tabel tersebut.

## 2. Ketersediaan Data Sumber per Laporan

| Topik laporan | Tabel/model sumber | Kolom/relasi kunci | Catatan domain |
| --- | --- | --- | --- |
| Asesi | `applicants` (`Applicant`) | `name`, `nik`, `email`, `phone`, `education_level`, `status`, `created_at`, relasi `registrations`, `certificates` | NIK dimask default melalui `Applicant::maskedNik()`; NIK penuh hanya lewat `nikFor()` untuk peran berwenang. Status profil (`ApplicantProfileStatus`) terpisah dari status akun. |
| Pendaftaran | `registrations` (`Registration`) | `registration_number`, `applicant_id`, `mitra_id`, `scheme_id`, `tuk_id`, `status`, `source`, `registered_at`, `submitted_at`, `verified_at` | `RegistrationStatus`: draft, submitted, under_review, revision, verified, rejected, withdrawn. |
| APL-01 | `apl01_forms` (`Apl01Form`), `apl01_requirements`, `apl01_documents`, `document_verifications` | `form_number`, `status`, `purpose`, `submitted_at`, `reviewed_at`, relasi `registration`, `applicant` | `FormStatus` memiliki nilai warisan `approved` di samping `verified`; laporan harus menangani keduanya dan memberi label yang jujur. |
| APL-02 | `apl02_forms` (`Apl02Form`), `apl02_answers` (`Apl02Answer`) | `form_number`, `status`, `submitted_at`, `answers.self_assessment` berisi `K`/`BK` | APL-02 adalah **penilaian mandiri Asesi** (`K`/`BK`), bukan hasil asesmen atau keputusan resmi. Status: draft, submitted, under_review, revision, resubmitted, accepted, rejected. |
| Mitra | `mitras` (`Mitra`), relasi `tuk()` hasOne, `registrations()`, `assessors()` | `code`, `name`, `status`, `city`, `province`, `is_active`, soft delete | Satu Mitra memiliki satu TUK (`tuks.mitra_id` unik). Agregasi lintas tabel wajib `COUNT(DISTINCT ...)`/subquery agar tidak menggandakan baris. |
| TUK | `tuks` (`Tuk`), relasi `mitra()`, `registrations()`, `assessmentSchedules()`, `assessors()` | `code`, `name`, `type`, `status`, `mitra_id`, kapasitas/fasilitas | Status TUK dan relasi Mitra harus ditampilkan apa adanya. |
| Kinerja Asesor | `assessors` (`Assessor`), `assessment_schedules`, `schedule_assessors`, `assessments`, `assessment_results` | `assessors.user_id`, `mitra_id`, `tuk_id`, `scheduleAssignments()`, `assessments()`, `assessmentResults()`, `recommendations()` | Rekomendasi asesor (`AssessorRecommendationStatus`: pending, competent, not_yet_competent) dipisahkan dari keputusan resmi. Hindari hitung ganda lewat join jadwal-peserta; gunakan `COUNT(DISTINCT ...)`/subquery. |
| Pelaksanaan & hasil asesmen | `assessments` (`Assessment`), `assessment_results` (`AssessmentResult`), `assessment_result_details`, `assessor_recommendations` | `execution_number`, `status`, `documentation_status`, `assessor_id`, `lead_assessor_id`, `registration_id`, `result_number`, `result_status`, `assessor_recommendation` | Tabel `assessments` berfungsi sebagai header pelaksanaan (Sprint 16-17). `assessment_results` memiliki kolom warisan (`result`, `score`, `assessed_by`) **dan** kolom header Sprint 18 (`result_status`, `assessor_recommendation`, `lead_assessor_id`, `assessment_execution_id`). Laporan tidak boleh mencampur semantik warisan dengan header baru. |
| Keputusan sertifikasi | `certification_decisions` (`CertificationDecision`) | `decision_status`, `status` (warisan), `is_current`, `version_number`, `decided_at`, `effective_date`, `expiry_date`, `mitra_id`, `tuk_id`, `scheme_id` | Hanya keputusan final valid berstatus `competent`/`not_yet_competent` dengan `is_current = true` yang dihitung pada statistik keputusan final. Draf/review/returned/deferred/cancelled dan versi tersupersede tidak dihitung final. |
| Sertifikat | `certificates` (`Certificate`) | `certificate_number`, `status`, `issued_at`, `valid_from`, `valid_until`, `verification_code`, `registration_id`, `applicant_id`, `scheme_id`, `replaced_at`, `revoked_at` | Status nyata: not_issued, issued, active, expired, suspended, revoked, replaced. Jangan menganggap semua baris = sertifikat aktif. |
| Invoice | `invoices` (`Invoice`), `invoice_items` | `invoice_number`, `invoice_status`, `invoice_date`, `due_date`, `total_amount`, `mitra_id`, `tuk_id`, `scheme_id` | Status: draft, issued, partially_paid, paid, overdue, cancelled. Invoice cancelled dikecualikan dari total tagihan. |
| Pembayaran | `payments` (`Payment`), `payment_proofs`, `payment_histories` | `payment_number`, `payment_status`, `payment_method`, `payment_date`, `amount`, `invoice_id`, `registration_id`, `verified_at` | Hanya `payment_status = verified` yang dihitung sebagai penerimaan. Pending/submitted/under_review/rejected/cancelled/refunded dikecualikan dari pendapatan terverifikasi. |
| Rekap keuangan | Gabungan `invoices`, `payments`, `certification_fees` | Total ditagihkan, terverifikasi, piutang, jatuh tempo, rekap bulanan | Laporan `/admin/keuangan` (`PaymentReportService`) sudah ada dan tetap dipertahankan; laporan keuangan Sprint 22 harus konsisten dengan definisi yang sama dan tidak membuat tabel duplikat. |
| Audit log | `audit_logs` (`AuditLog`) | `user_id`, `actor_name`, `action` (maks 50), `entity_type`, `entity_id`, `old_values`, `new_values`, `summary`, `ip_hash`, `user_agent_hash`, `created_at` | Append-only: update/delete memicu `LogicException`. Tidak ada tabel audit khusus laporan; riwayat buka/ekspor laporan memakai tabel ini. |

### 2.1 Relasi dan Risiko Duplikasi Agregasi

- `tuks.mitra_id` unik → relasi Mitra ↔ TUK satu-satu; tetap gunakan `with('tuk')`/subquery, bukan join langsung ke banyak tabel anak.
- `registrations` berelasi hasMany ke `assessments`, `invoices`, `payments`, `decisions`, `certificates`, `scheduleApplicants`. Join langsung beberapa hasMany akan menggandakan baris. Rekomendasi: agregasi dengan `withCount`/subquery berkorelasi atau kueri kelompok terpisah per domain.
- `schedule_assessors` dan `schedule_applicants` juga many-to-many; scoping Asesor melalui relasi jadwal harus memakai `whereHas`/EXISTS.
- `assessment_results` memiliki relasi ganda warisan (`assessment_id`) dan Sprint 18 (`assessment_execution_id`); scoping `DataScope::assessmentResults()` sudah menangani keduanya.
- `certification_decisions` menyimpan `is_current` + versi; statistik final wajib memfilter `is_current = true` dan status final.
- `payments` memiliki kolom warisan `status`/`method` dan Sprint 21 `payment_status`/`payment_method`; laporan keuangan memakai `payment_status` dan fallback method yang sudah ada di `PaymentReportService`.

## 3. RBAC, Permission, dan Scoping yang Ada

- `PermissionCatalog` saat ini memiliki grup `reports` dengan hanya `reports.view` dan `reports.export` (warisan). Total katalog permission setelah Sprint 20: 214.
- `RolePermissionMatrix` memberi `reports.view`/`reports.export` ke Superadmin (semua), Admin LSP, Direktur, Admin Mitra, dan Admin TUK. Asesor dan Asesi tidak memiliki permission laporan.
- `DataScope` menyediakan builder server-side yang siap dipakai ulang:
  - `applicants`, `registrations`, `apl01Forms`, `apl02Forms`, `assessments`, `assessmentResults`, `certificationDecisions`, `certificates`, `schedules`, `scheduleAssignments`, `invoices`, `payments`, `paymentProofs`, `paymentSettings`, `mitras`, `tuks`, `assessors`, `schemes`, `competencyUnits`.
  - Akses luas LSP: `superadmin`, `admin_lsp`, `direktur`.
  - Admin Mitra dibatasi ke `mitra_id` miliknya; Admin TUK ke `tuk_id` miliknya; Asesor ke penugasan/asesmen miliknya; Asesi ke data miliknya; fallback `deny()` memakai `whereRaw('1 = 0')`.
- `MenuBuilder` masih menampilkan placeholder nonaktif `Laporan` (`reports.view`) di bawah `LAPORAN & SISTEM`. Grup sidebar `Laporan dan Rekapitulasi` belum ada.
- `Route::middleware('permission:...')` dan policy sudah dipakai konsisten di modul lain.
- Kebutuhan Sprint 22: 15 permission baru (`reports.dashboard.view`, 11 `reports.*.view`, dan `reports.export.pdf|xlsx|csv`) ditambahkan ke grup `reports` tanpa menghapus `reports.view`/`reports.export`, lalu didistribusikan least-privilege di `RolePermissionMatrix` dan seeder.

## 4. Pola Laporan, PDF, dan Ekspor yang Sudah Ada

- `app/Modules/Payments/Services/PaymentReportService.php` + `PaymentReportController` + route `/admin/keuangan` menyediakan dashboard keuangan ter-scope dan ekspor CSV streaming (`text/csv; charset=UTF-8`). Tetap dipertahankan. Sprint 22 tidak boleh duplikasi route/perilaku yang sama; laporan keuangan baru harus konsisten angka dan scoping (dapat mendelegasikan/memakai ulang `DataScope` dan definisi status yang sama).
- Pola PDF memakai Dompdf (`dompdf/dompdf:^3.1`) dengan `Options` (`isRemoteEnabled=false`, `defaultFont=DejaVu Sans`), Blade view di `resources/views/...`, lalu `$dompdf->output()`. Contoh: `CertificatePdfService`, `InvoicePdfService`, `PaymentReceiptService`, `Apl01PdfService`.
- Belum ada pustaka spreadsheet/XLSX di `composer.json` maupun `vendor/` (tidak ada `phpoffice/phpspreadsheet`, `maatwebsite/excel`, `openspout/openspout`, atau `league/csv`). Ekstensi PHP lokal mendukung (`zip`, `xml`, `xmlreader`, `xmlwriter`, `gd`, `mbstring`).
- Belum ada logo LSP di repositori (`public/` hanya `favicon.svg`); konfigurasi organisasi berasal dari `config/sim_serti.php` (`certificate_organization_*`, `organization`).
- Template resmi BNSP/LSP tidak tersedia di repositori. Semua dokumen laporan harus diberi label internal `DOKUMEN INTERNAL LSP KOMSINDO` dan tidak mengklaim status resmi BNSP.
- Halaman nomor PDF belum terverifikasi pada Dompdf 3.1; perlu diuji sebelum diandalkan (CSS `@page` counter atau canvas API).

## 5. Audit Log untuk Laporan

- `AuditLogService::record()` saat ini mewajibkan parameter `Model $entity`. Kebutuhan audit laporan (buka/ekspor) tidak selalu memiliki model entitas.
- Rencana: tambahkan metode aditif `recordEvent()` (atau overload aman) pada `AuditLogService` yang menulis `audit_logs` dengan `entity_type`/`entity_id` nullable, tanpa mengubah tanda tangan `record()` agar semua pemanggil lama tetap kompatibel.
- Tidak membuat tabel audit baru. Action maksimum 50 karakter (mis. `report.open`, `report.export`). Metadata aman disimpan di `new_values`: tipe laporan, periode/filter (scheme/mitra/TUK/asesor/status), format, jumlah baris, user id/nama, waktu; **tidak** menyimpan NIK penuh, nama asesi, atau isi data sensitif.

## 6. Celah dan Dependensi yang Ditemukan

| Item | Status | Rencana |
| --- | --- | --- |
| Modul `Reports` dan 12 halaman laporan | Belum ada | Implementasi di `app/Modules/Reports/` terpisah: query/scoping, validasi filter, agregasi, ekspor, audit, policy, presentasi. |
| 15 permission laporan + matriks role | Belum ada | Tambahkan ke `PermissionCatalog`, `RolePermissionMatrix`, seeder; perbarui `docs/security/role-permission-matrix.md`. |
| Ekspor XLSX | **BLOCKED sementara** - pustaka belum terpasang | Setelah suite PHPUnit latar belakang selesai, pasang pustaka terpelihara yang kompatibel (mis. `phpoffice/phpspreadsheet`) atau catat jika jaringan tidak memungkinkan; jangan mengklaim XLSX berfungsi tanpa verifikasi. |
| Audit buka/ekspor laporan | Perlu metode baru | Tambahkan `AuditLogService::recordEvent()`; pakai `audit_logs`; sediakan halaman riwayat ekspor untuk Admin LSP/Superadmin/Direktur. |
| Template/logo resmi LSP/BNSP | **BLOCKED** - aset tidak disediakan | Gunakan template internal berlabel `DOKUMEN INTERNAL LSP KOMSINDO`; logo Opsional dari path terkonfigurasi jika tersedia. |
| Indeks pendukung laporan | Perlu dicek | Audit indeks komposit yang relevan (mis. status+tanggal, scoping) dan tambahkan migration aditif hanya bila belum tercakup. |
| Docker Compose config/build | **BLOCKED** - CLI `docker` tidak tersedia lokal | Tidak dapat diverifikasi lokal; dokumentasikan sebagai belum terverifikasi. |
| Verifikasi halaman nomor PDF | Belum diuji | Uji pada test PDF; gunakan mekanisme Dompdf yang terbukti. |
| Pekerjaan latar belakang / export berat | Belum ada antrean laporan | Ekspor streaming/chunk untuk CSV; batas baris ekspor di konfigurasi; dokumen bila ekspor besar harus melalui batas aman. |

## 7. Keputusan Desain Awal

1. Modul baru `app/Modules/Reports` (bukan mengisi placeholder `Reporting`), dengan `routes/web.php` prefix `admin/reports`, middleware `auth` + `permission` per laporan.
2. Filter global tervalidasi server-side: `date_from`, `date_to`, `year`, `month`, `scheme_id`, `mitra_id`, `tuk_id`, `assessor_id`, `status`, `report_type`, `format`; periode dihitung di `Asia/Jakarta`; rentang maksimum lewat konfigurasi; scope selalu diambil dari `DataScope` lalu dipersempit (bukan diperluas) oleh filter.
3. ID filter di luar scope pengguna (Mitra/TUK/Asesor) ditolak 403; tidak ada jalan bypass lewat parameter permintaan.
4. 12 item sidebar dalam grup `Laporan dan Rekapitulasi`: Dashboard Laporan, Asesi, Pendaftaran, APL-01, APL-02, Mitra, TUK, Kinerja Asesor, Pelaksanaan & Hasil Asesmen, Keputusan Sertifikasi, Sertifikat, dan Keuangan (halaman keuangan menyediakan sub-laporan Invoice, Pembayaran, dan Rekap Keuangan pada route terpisah).
5. Ekspor PDF/XLSX/CSV tersedia melalui endpoint terautentikasi yang menerapkan permission ekspor format + permission laporan, filter identik dengan tampilan, masking NIK, sanitasi formula CSV, serta audit log tanpa PII.
6. Read-only: laporan tidak mengubah data domain. Cache (jika dipakai) aman per user/scope/filter dengan invalidasi atau TTL pendek; utamakan kueri agregat langsung yang terindeks.

## 8. Rencana Verifikasi Sprint 22

- Tes fitur PostgreSQL (RefreshDatabase) minimum 25 skenario: dashboard per peran, semua 12 laporan, filter tanggal/tahun/bulan, validasi rentang (`start <= end`, max range), scope Mitra/TUK/Asesor/Asesi, aturan domain APL-02, keputusan final current, status sertifikat, hanya pembayaran verified, Mitra-TUK satu-satu tanpa duplikasi, ekspor PDF/XLSX/CSV sesuai filter & scope, sanitasi CSV, masking NIK, header/versi/footer PDF, audit buka/ekspor dan riwayat, pagination, tidak ada N+1 (query count stabil), serta permission per peran.
- Validasi: `composer validate`, `route:list`, `migrate:status`, Pint, Vite build, tes terarah dan suite penuh, pemeriksaan query/log/ekspor. Docker Compose hanya jika CLI tersedia.
- Dokumentasi: `docs/sprint-reports/sprint-22-report.md` dan 9 dokumen di `docs/reports/`.
