# Verifikasi Pendaftaran Akun Asesor

## Ringkasan

Pendaftaran akun Asesor publik (`/register/asesor`) membuat permintaan berstatus `pending_verification` dan mengirim email verifikasi bertanda tangan. Akun role `asesor` dan profil Asesor (`assessors`) baru dibuat setelah tautan email diverifikasi atau admin memverifikasi manual. Superadmin, Admin LSP, dan Admin TUK dapat meninjau, memverifikasi, mengirim ulang email, atau menolak permintaan melalui `/admin/verifikasi-pendaftaran-asesor`.

Pendaftaran akun bukan penetapan asesor, kewenangan skema, atau penugasan asesmen. Hal tersebut tetap mengikuti proses LSP.

## Field Pendaftaran

Wajib: `name`, `national_id` (8-32 digit), `email`, `phone`, `address`, `password` (konfirmasi, minimal 8 karakter berisi huruf dan angka), dan `terms`.

Opsional: `title`, `competency_field`, `certificate_number`.

Honeypot anti-bot: `website` (wajib kosong).

## Pengaturan Email

Layar **Pengaturan Aplikasi -> Notifikasi & Email** (`/admin/application-settings/notification`, khusus Superadmin) mengatur transport email, nama/alamat pengirim, prefix subjek, footer, masa berlaku tautan verifikasi (`registration_verification_hours`), serta subjek dan pembuka email khusus Asesor:

- `assessor_registration_email_subject`
- `assessor_registration_email_intro`

## Alur Publik

1. Pemohon mengisi formulir pendaftaran akun Asesor.
2. Sistem menyimpan `AssessorRegistrationRequest` berstatus `pending_verification`, menolak duplikat NIK/email aktif atau pending, menghitung batas waktu dari pengaturan, dan mengirim email verifikasi.
3. Pemohon membuka tautan bertanda tangan dan mengonfirmasi verifikasi; sistem membuat user aktif dengan role `asesor` (hanya role tersebut) serta profil `Assessor` aktif dengan nomor registrasi unik `ASR-YYYYMMDD-XXXXXX`.
4. Tautan yang kedaluwarsa ditandai `expired`; pemohon perlu mendaftar ulang atau meminta admin mengirim ulang email verifikasi.

Route publik dilindungi rate limiter `asesor-registration` (5 permintaan/menit per IP), middleware `signed` pada tautan verifikasi, dan validasi backend. Role tidak pernah diambil dari input publik.

## Verifikasi oleh Admin

Role yang memiliki akses: Superadmin, Admin LSP, Admin TUK.

| Aksi | Route | Permission |
| --- | --- | --- |
| Daftar permintaan | `GET /admin/verifikasi-pendaftaran-asesor` | `assessor_registrations.view` |
| Detail permintaan | `GET /admin/verifikasi-pendaftaran-asesor/{registration}` | `assessor_registrations.view` |
| Verifikasi manual | `POST /admin/verifikasi-pendaftaran-asesor/{registration}/verifikasi` | `assessor_registrations.verify` |
| Kirim ulang email | `POST /admin/verifikasi-pendaftaran-asesor/{registration}/kirim-ulang` | `assessor_registrations.resend` |
| Tolak permintaan | `POST /admin/verifikasi-pendaftaran-asesor/{registration}/tolak` | `assessor_registrations.reject` |

Aturan:

- Verifikasi manual hanya untuk status `pending_verification` yang belum melewati batas waktu; metode tercatat `admin` beserta `verified_by`.
- Kirim ulang memperpanjang `expires_at`, menaikkan `resend_count`, mengirim ulang email, dan dicatat di audit log. Status `expired` kembali menjadi `pending_verification`.
- Penolakan wajib menyertakan alasan, mencatat `rejected_at`, `rejected_by`, dan `rejection_reason`. Permintaan terverifikasi/ditolak tidak dapat diproses ulang.
- Semua aksi admin tercatat di `audit_logs` tanpa menyimpan password atau token sensitif.

## Data dan Migrasi

Migrasi `2026_12_30_000002_create_assessor_registration_requests_table.php` membuat tabel `assessor_registration_requests` dengan field pemohon, status verifikasi, jejak admin (`verified_by`, `verification_method`, `rejected_at`, `rejected_by`, `rejection_reason`, `resend_count`), relasi `user_id` dan `assessor_id`, serta hash IP/user agent.

## Pengujian

- `tests/Feature/Assessor/AssessorSelfRegistrationTest.php`
- `tests/Feature/Assessor/AssessorRegistrationVerificationTest.php`
- `tests/Feature/ApplicationSettings/ApplicationSettingsTest.php`
- `tests/Feature/CertificationAdministration/AssessmentAdministrationRbacTest.php`
