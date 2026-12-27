# Laporan Pengujian Sprint 21A

Lingkungan: PHP 8.2.29 lokal (target proyek PHP 8.3), Laravel 12, PostgreSQL
(`sim_serti_komsindo_test`), `RefreshDatabase`, `array` mail/cache/session, `sync` queue,
`Storage::fake('local')`, `withoutVite`.

## 1. Berkas Uji Baru

| Berkas | Cakupan |
| --- | --- |
| `tests/Feature/Applicants/ApplicantSelfRegistrationTest.php` | Halaman publik & tautan login; pendaftaran sukses + verifikasi membuat akun aktif role `asesi` dan profil Asesi; verifikasi idempoten; duplikat email case-insensitive; duplikat NIK (termasuk spasi); duplikat pending; role publik tidak dapat dimanipulasi; honeypot; payload invalid; signature/expiry; rate limit |
| `tests/Feature/Auth/AccountActivationTest.php` | Aktivasi akun undangan: token di-hash, password ditetapkan, akun aktif + role; token sekali pakai; token invalid/kedaluwarsa; tidak ada eskalasi role multi-role |
| `tests/Feature/Applicants/ApplicantImportSprint21ATest.php` | Akses & menu; template CSV/XLSX/ringkas; import XLSX sukses dengan akun nonaktif + undangan + laporan + audit; import parsial dengan duplikat/baris invalid tanpa menimpa data; `update_limited` menjaga identitas & nilai kosong; pemetaan manual; penolakan berkas invalid; batch besar via antrean/job; isolasi Admin Mitra (tidak bisa tambah, tidak bisa sentuh data mitra lain, tidak lihat batch/laporan mitra lain) |
| `tests/Feature/Assessor/AssessorImportTest.php` | Akses & template XLSX/CSV; import XLSX membuat Asesor nonaktif, relasi skema, riwayat otorisasi, akun nonaktif role `asesor`, undangan, laporan, audit; import parsial & penolakan skema/status/tanggal/email role lain; `update_limited`; pemetaan manual; berkas invalid & token batch lintas tipe; batch besar via antrean/job |

## 2. Hasil Pengujian

Perintah:

```bash
php artisan test --filter='ApplicantSelfRegistrationTest|AccountActivationTest|ApplicantImportSprint21ATest|AssessorImportTest' --compact
```

Hasil akhir: **27 lulus, 0 gagal (489 assertions)**.

Regresi terkait:

```bash
php artisan test --filter='ApplicantImportSprint21ATest|ApplicantImportExportTest|AssessorManagementTest|AuthenticationTest' --compact
```

Hasil: **38 lulus, 0 gagal (454 assertions)**, termasuk kontrak legacy
`ApplicantImportExportTest` (5 tes / 104 assertions) dan `AssessorManagementTest` (13 tes).

## 3. Cakupan Persyaratan Wajib

| Persyaratan | Status | Bukti uji |
| --- | --- | --- |
| Pendaftaran sukses | Lulus | `ApplicantSelfRegistrationTest::test_successful_registration...` |
| Duplikat email | Lulus | `test_duplicate_email_is_rejected_case_insensitively` |
| Duplikat NIK | Lulus | `test_duplicate_nik_is_rejected` |
| Role publik tidak dapat dimanipulasi | Lulus | `test_public_registration_cannot_manipulate_role...` |
| Verifikasi berfungsi | Lulus | pendaftaran sukses + `test_verification_requires_valid_signature...` |
| Import Asesi | Lulus | `ApplicantImportSprint21ATest` |
| Import Asesor | Lulus | `AssessorImportTest` |
| Berkas invalid ditolak | Lulus | `test_invalid_files_are_rejected`, `test_invalid_files_and_cross_type_report_tokens_are_rejected` |
| Baris duplikat | Lulus | tes import parsial Asesi & Asesor |
| Relasi asesor–skema | Lulus | `test_xlsx_import_creates_inactive_assessor_schemes_history_account_and_report` |
| Laporan import parsial akurat | Lulus | tes import parsial + verifikasi baris laporan & audit |
| Pengguna tidak berwenang ditolak | Lulus | tes guard Asesi & Asesor (403) |
| Tidak ada kebocoran lintas Mitra | Lulus | `test_admin_mitra_import_is_scoped...` (preview, konfirmasi, riwayat, laporan 404) |
| Batch atomik/konsisten | Lulus | transaksi per baris; baris gagal tidak membatalkan baris valid; laporan konsisten |
| Integritas PostgreSQL | Lulus | constraint unik, `lockForUpdate`, penangkapan `QueryException`, migrasi dijalankan pada PostgreSQL |

## 4. Catatan

- Docker Compose tidak tersedia pada lingkungan eksekusi; pengujian dijalankan langsung terhadap
  PostgreSQL lokal.
- Tiga kegagalan awal pada pengembangan (normalisasi `mode` null di service Asesor, tipe kembalian
  `applyMapping`, dan `email_verified_at` tidak fillable pada `User::create`) telah diperbaiki
  sebelum hasil akhir di atas.
- Katalog permission tetap 262; tes RBAC lain tidak perlu diubah.
