# Verifikasi Pendaftaran Akun Asesi

## Ringkasan

Pendaftaran akun Asesi publik (`/register/asesi`) membuat permintaan berstatus `pending_verification` dan mengirim email verifikasi. Akun dan profil Asesi baru dibuat setelah tautan email diverifikasi atau admin memverifikasi manual. Superadmin, Admin LSP, dan Admin TUK dapat meninjau, memverifikasi, mengirim ulang email, atau menolak permintaan melalui `/admin/verifikasi-pendaftaran-akun`.

## Pengaturan Email

Layar **Pengaturan Aplikasi -> Notifikasi & Email** (`/admin/application-settings/notification`, khusus Superadmin) mengatur:

- Sakelar notifikasi email dan notifikasi database.
- Transport email: `mailer` (`smtp`, `log`, `array`), host, port, enkripsi, username, dan password.
- Nama dan alamat pengirim, prefix subjek, serta footer email.
- Masa berlaku tautan verifikasi (jam), subjek email verifikasi, dan kalimat pembuka email.

Password SMTP disimpan terenkripsi (`Crypt::encryptString`) pada `system_settings` dengan `is_public = false`, tidak pernah ditampilkan kembali, dan hanya diterapkan ke konfigurasi runtime. Mengosongkan kolom password saat menyimpan tidak menghapus password tersimpan; gunakan opsi hapus password untuk menghapusnya.

Semua kunci pengaturan dibuat secara lazy saat disimpan sehingga seeder awal dan test seeder tetap kompatibel.

## Alur Publik

1. Pemohon mengisi formulir pendaftaran akun Asesi.
2. Sistem menyimpan `ApplicantRegistrationRequest` berstatus `pending_verification`, menghitung batas waktu dari pengaturan, dan mengirim email verifikasi bertanda tangan.
3. Pemohon membuka tautan dan mengonfirmasi verifikasi; sistem membuat user role `asesi` dan profil Asesi aktif.
4. Tautan yang kedaluwarsa ditandai `expired`; pemohon perlu mendaftar ulang atau meminta admin mengirim ulang email verifikasi.

## Verifikasi oleh Admin

Role yang memiliki akses: Superadmin, Admin LSP, Admin TUK.

| Aksi | Route | Permission |
| --- | --- | --- |
| Daftar permintaan | `GET /admin/verifikasi-pendaftaran-akun` | `applicant_registrations.view` |
| Detail permintaan | `GET /admin/verifikasi-pendaftaran-akun/{registration}` | `applicant_registrations.view` |
| Verifikasi manual | `POST /admin/verifikasi-pendaftaran-akun/{registration}/verifikasi` | `applicant_registrations.verify` |
| Kirim ulang email | `POST /admin/verifikasi-pendaftaran-akun/{registration}/kirim-ulang` | `applicant_registrations.resend` |
| Tolak permintaan | `POST /admin/verifikasi-pendaftaran-akun/{registration}/tolak` | `applicant_registrations.reject` |

Aturan:

- Verifikasi manual hanya untuk status `pending_verification` yang belum melewati batas waktu; metode tercatat `admin` beserta `verified_by`.
- Kirim ulang memperpanjang `expires_at`, menaikkan `resend_count`, mengirim ulang email, dan dicatat di audit log. Status `expired` kembali menjadi `pending_verification`.
- Penolakan wajib menyertakan alasan, mencatat `rejected_at`, `rejected_by`, dan `rejection_reason`. Permintaan terverifikasi/ditolak tidak dapat diproses ulang.
- Semua aksi admin tercatat di `audit_logs` tanpa menyimpan password atau token sensitif.

## Data dan Migrasi

Migrasi `2026_12_30_000001_add_verification_review_columns_to_applicant_registration_requests_table.php` menambahkan kolom `verification_method`, `verified_by`, `rejected_at`, `rejected_by`, `rejection_reason`, dan `resend_count` pada `applicant_registration_requests`.

## Pengujian

- `tests/Feature/Applicants/ApplicantSelfRegistrationTest.php`
- `tests/Feature/Applicants/ApplicantRegistrationVerificationTest.php`
- `tests/Feature/ApplicationSettings/ApplicationSettingsTest.php`
- `tests/Feature/CertificationAdministration/AssessmentAdministrationRbacTest.php`
