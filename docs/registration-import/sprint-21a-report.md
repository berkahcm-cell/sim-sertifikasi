# Laporan Sprint 21A — Pendaftaran Akun Asesi dan Import Data Asesi & Asesor

## 1. Ringkasan

Sprint 21A mengimplementasikan pendaftaran akun Asesi publik dengan verifikasi email, aktivasi akun
undangan tanpa password default, import massal Asesi, dan import massal Asesor di atas arsitektur
modular monolith Laravel 12 + PostgreSQL + AdminLTE 4/Bootstrap 5.

## 2. Audit Baseline

- Tabel `users`, `applicants`, `assessors`, `assessor_schemes`, `schemes`, `mitras`, `tuks`
  digunakan ulang tanpa duplikasi tabel master.
- `applicant_import_batches` yang sudah ada diperluas untuk mendukung tipe import Asesor dan
  metadata batch lengkap, bukan membuat tabel batch baru.
- Katalog permission (`PermissionCatalog`) tetap 262 agar kontrak tes RBAC tidak berubah; import
  Asesi memakai `applicants.import` dan import Asesor memakai `assessors.create` + Policy.
- Kontrak legacy `ApplicantImportExportTest` (template 29 kolom, nama route, audit action, job
  antrean, konfirmasi idempoten) dipertahankan dan tetap lulus.

## 3. Implementasi

### Backend

- **Pendaftaran publik**: `ApplicantRegistrationController`, `RegisterApplicantRequest`,
  `ApplicantSelfRegistrationService`, model `ApplicantRegistrationRequest`.
- **Aktivasi undangan**: `AccountActivationController`, `ActivateAccountRequest`,
  `AccountInvitationService`, model `AccountInvitation`.
- **Import bersama**: `app/Support/Import/ImportFileReader.php` (CSV/XLSX streaming, validasi
  ekstensi/MIME/ukuran/ZIP), `app/Support/Import/TemplateWriter.php`.
- **Import Asesi**: `ApplicantImportService` (dua format template: ringkas 11 kolom dan legacy 29
  kolom), `ApplicantImportController`, request preview/mapping/confirm, `ProcessApplicantImportJob`.
- **Import Asesor**: `AssessorImportService`, `AssessorImportController`, request preview/mapping/
  confirm, `ProcessAssessorImportJob`, model `AssessorImportBatch`, `AssessorAuthorizationHistory`.
- **Keamanan**: rate limiter `asesi-registration` dan `account-activation`, honeypot, signed URL,
  token undangan di-hash SHA-256 sekali pakai, lock transaksi, pengecekan duplikat `withTrashed()`,
  penolakan eskalasi role.
- **Menu**: `MenuBuilder` menambahkan **Import Asesor** dan **Import Asesi** di grup operasional.

### Database (Migrasi Baru)

| Berkas Migrasi | Isi |
| --- | --- |
| `app/Modules/UserManagement/Database/Migrations/2026_12_28_000001_create_applicant_registration_requests_table.php` | Tabel `applicant_registration_requests` |
| `app/Modules/UserManagement/Database/Migrations/2026_12_28_000002_create_account_invitations_table.php` | Tabel `account_invitations` |
| `app/Modules/Applicants/Database/Migrations/2026_12_28_000003_extend_applicant_import_batches_for_sprint21a.php` | Kolom tambahan batch: `import_type`, `report_path`, `options`, `summary`, `mode` nullable-safe, dll. |
| `app/Modules/UserManagement/Database/Migrations/2026_12_28_000004_add_sprint21a_fields_to_assessors_table.php` | Kolom `competency_field` pada `assessors` |
| `app/Modules/UserManagement/Database/Migrations/2026_12_28_000005_create_assessor_authorization_histories_table.php` | Tabel `assessor_authorization_histories` |

### Frontend (Blade/AdminLTE)

- `resources/views/applicants/public/register.blade.php`, `verify.blade.php`, `status.blade.php`
- `resources/views/auth/activate-account.blade.php`
- `resources/views/auth/login.blade.php` (tautan pendaftaran Asesi)
- `resources/views/applicants/admin/import.blade.php`, `import-preview.blade.php`, `import-mapping.blade.php`
- `resources/views/assessors/import.blade.php`, `import-preview.blade.php`, `import-mapping.blade.php`
- `resources/views/assessors/index.blade.php` (tombol Import Asesor)

### Route

- Publik: `/register/asesi`, `/register/asesi/verifikasi/{registration}` (signed),
  `/register/asesi/status/{registration?}`, `/account/activation/{token}`.
- Asesi: `/admin/asesi/impor`, `/template`, `/pratinjau`, `/pemetaan`, `/konfirmasi`,
  `/{token}/laporan`.
- Asesor: `/assessors/import`, `/template`, `/preview`, `/mapping`, `/confirm`, `/{token}/laporan`.

## 4. Keputusan Desain Penting

- **Ledger batch bersama**: `applicant_import_batches` dipakai untuk kedua tipe dengan kolom
  `import_type`; `AssessorImportBatch` memakai global scope `import_type = assessor` sehingga batch
  terpisah di daftar dan laporan.
- **Tanpa password default**: akun hasil import selalu nonaktif dan aktivasi melalui undangan
  sekali pakai; Asesi publik baru membuat akun setelah verifikasi email.
- **Asesor tidak diaktifkan otomatis**: status baru dipaksa `Inactive`/`is_active=false`; status
  yang diminta dan otorisasi skema dicatat di riwayat; tanggal sertifikat tidak pernah dikarang.
- **Update terbatas aman**: kolom kosong tidak menimpa data lama; kolom identitas tidak diubah;
  mode `add_only` tidak pernah menimpa.
- **Admin Mitra terisolasi**: wajib izin eksplisit, hanya update terbatas dalam lingkup mitra, dan
  riwayat/laporan dibatasi milik sendiri.
- **Import besar**: melewati ambang baris memicu job antrean dan pemrosesan per potongan dengan
  pembacaan berkas streaming.

## 5. Hasil Pengujian

- 27 tes baru lulus (489 assertions).
- 38 tes regresi terkait lulus (454 assertions), termasuk kontrak legacy `ApplicantImportExportTest`
  dan `AssessorManagementTest`.
- Detail lengkap: [testing-report.md](testing-report.md).

## 6. Kendala

- Docker tidak tersedia di lingkungan eksekusi; pengujian memakai PostgreSQL lokal.
- Runtime lokal PHP 8.2.29 sedangkan target proyek PHP 8.3; kode tidak memakai fitur khusus 8.3.

## 7. Commit

Pesan commit: `feat(registration): implement applicant self-registration and bulk import`.

Berkas rahasia (`pass.txt`, `.env`) dan perubahan Sprint lain yang belum terkait tidak di-stage.
