# Pendaftaran Akun Asesi Mandiri dan Aktivasi Akun

## 1. Pendaftaran Publik (`/register/asesi`)

Halaman pendaftaran dapat diakses tamu (`guest`) tanpa login. Form meminta:

| Field | Aturan validasi |
| --- | --- |
| Nama Lengkap (`name`) | Wajib, teks, maksimal 150 karakter |
| NIK (`nik`) | Wajib, 16 digit angka; spasi dibersihkan sebelum validasi |
| Tempat Lahir (`birth_place`) | Wajib, teks, maksimal 100 karakter |
| Tanggal Lahir (`birth_date`) | Wajib, tanggal valid sebelum hari ini |
| Jenis Kelamin (`gender`) | Wajib, `L` atau `P` |
| Email (`email`) | Wajib, format email, maksimal 150 karakter, dinormalisasi lowercase |
| Nomor HP (`phone`) | Wajib, 8–30 karakter angka/`+`/`-`/spasi/tanda kurung |
| Alamat (`address`) | Wajib, teks, maksimal 1000 karakter |
| Password (`password`) | Wajib, konfirmasi, minimal 8 karakter berisi huruf dan angka |
| Persetujuan (`terms`) | Wajib, harus disetujui (`accepted`) |
| Honeypot (`website`) | Harus kosong (`prohibited`); diisi berarti bot ditolak |

Perlindungan tambahan:

- Rate limiter `asesi-registration`: maksimal 5 permintaan per menit per klien.
- Role tidak pernah diambil dari input publik. Permintaan yang menyertakan `role`, `roles`,
  `is_active`, atau `email_verified_at` diabaikan karena field tersebut tidak pernah dibaca.
- Pendaftaran akun **bukan** pendaftaran sertifikasi. Tidak ada record `registrations` yang dibuat.

## 2. Penyimpanan Permintaan dan Verifikasi Email

1. Data disimpan sebagai permintaan di tabel `applicant_registration_requests` dengan status
   `pending_verification`, password sudah di-hash, `terms_accepted_at`, `expires_at`, serta hash IP
   dan user-agent. **Akun `users` dan profil `applicants` belum dibuat pada tahap ini.**
2. Sistem mengirim email berisi tautan verifikasi bertanda tangan sementara
   (`URL::temporarySignedRoute`) ke route `register.asesi.verify` dengan parameter UUID pendaftaran.
3. Pemeriksaan duplikat menggunakan `withTrashed()`:
   - NIK yang sudah ada di `applicants` (termasuk soft-deleted) atau permintaan pending yang belum kedaluwarsa.
   - Email (case-insensitive) yang sudah ada di `users`/`applicants` atau permintaan pending.
4. Setelah email diklik, pengguna membuka halaman verifikasi lalu menekan tombol konfirmasi
   (`POST register.asesi.verify.confirm`), keduanya dilindungi middleware `signed`:
   - Signature tidak valid/kedaluwarsa → `403`.
   - Permintaan di database sudah kedaluwarsa → status diubah menjadi `expired`, akun tidak dibuat.
   - Verifikasi dalam transaksi `lockForUpdate`: duplikat dicek ulang, akun `User` aktif dibuat,
     role server-side `asesi` diberikan, profil `Applicant` aktif dibuat, status permintaan menjadi
     `verified` beserta `verified_at`, `user_id`, dan `applicant_id`.
   - Verifikasi ulang bersifat idempoten dan tidak membuat akun ganda.
5. Halaman status `/register/asesi/status/{registration?}` dapat diakses dengan UUID pendaftaran
   atau pencarian email, menampilkan status `Menunggu Verifikasi`, `Terverifikasi`, atau `Kedaluwarsa`.

Tautan login (`/login`) menampilkan tautan ke pendaftaran akun Asesi.

## 3. Aktivasi Akun Undangan (`/account/activation/{token}`)

Akun hasil import Asesi/Asesor dibuat dalam keadaan **nonaktif**, tanpa password yang dapat dipakai,
dan tanpa verifikasi email. Sistem menerbitkan undangan aktivasi:

- Token acak 64 karakter hanya dikirim melalui email; database menyimpan hash SHA-256
  (`account_invitations.token_hash`), sehingga token mentah tidak pernah tersimpan.
- Token sekali pakai (`accepted_at` diisi saat berhasil), memiliki masa berlaku
  `account_invitation_expiry_hours` (default 72 jam), dan dibatasi rate limiter
  `account-activation` (10 permintaan/menit).
- Halaman aktivasi menampilkan identitas akun dan role undangan. Pengguna menetapkan password baru
  (minimal 8 karakter, huruf dan angka, dengan konfirmasi).
- Saat berhasil: password di-hash, `is_active = true`, `email_verified_at` diisi, role undangan
  diberikan hanya jika akun belum memiliki role lain. Akun dengan role lain (misalnya admin)
  ditolak untuk mencegah eskalasi/escalation role.
- Menerbitkan undangan baru otomatis mengedaluwarsakan undangan lama yang belum diterima.

## 4. Audit Trail

| Action | Entity | Keterangan |
| --- | --- | --- |
| `applicant.registration_submitted` | `ApplicantRegistrationRequest` | Permintaan pendaftaran dibuat; NIK dimask |
| `applicant.registration_verified` | `User` | Email terverifikasi, akun dan profil Asesi dibuat |
| `account.invited` | `User` | Undangan aktivasi diterbitkan |
| `account.activated` | `User` | Akun diaktifkan dan password ditetapkan |

## 5. Route Terkait

| Method | URI | Name | Middleware |
| --- | --- | --- | --- |
| GET | `/register/asesi` | `register.asesi.form` | `guest` |
| POST | `/register/asesi` | `register.asesi.store` | `guest`, `throttle:asesi-registration` |
| GET | `/register/asesi/verifikasi/{registration}` | `register.asesi.verify` | `signed` |
| POST | `/register/asesi/verifikasi/{registration}` | `register.asesi.verify.confirm` | `signed` |
| GET | `/register/asesi/status/{registration?}` | `register.asesi.status` | publik |
| GET | `/account/activation/{token}` | `account.activation.show` | `guest`, `throttle:account-activation` |
| POST | `/account/activation/{token}` | `account.activation.store` | `guest`, `throttle:account-activation` |
