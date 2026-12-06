# Laporan Sprint 03 — Authentication & User Management

**Proyek:** SIM-SERTI KOMSINDO
**Sprint:** 03
**Status:** Selesai (Docker runtime tidak dapat diverifikasi pada mesin pengembangan ini)
**Tanggal:** 6 Desember 2026

---

## 1. Ringkasan Implementasi

Sprint 03 membangun fondasi autentikasi dan pengelolaan pengguna yang aman di atas skema Sprint 02. Implementasi memakai autentikasi bawaan Laravel, mekanisme password reset Laravel, serta **Spatie Laravel Permission 6.25.0** untuk model role yang siap diperluas menjadi RBAC penuh pada Sprint 04.

Cakupan utama:

- Login dengan email **atau** username, logout aman, dan riwayat login.
- Lupa password dan reset password berbasis token Laravel.
- Proteksi seluruh halaman internal dengan middleware `auth`.
- Manajemen pengguna (daftar, filter, sorting, pagination, tambah, edit, detail, aktif/nonaktif).
- Profil pengguna, unggah foto privat, dan perubahan password.
- Audit log untuk pembuatan pengguna, perubahan data/role, serta perubahan status.
- Pengamanan agar pengguna tidak dapat menonaktifkan diri sendiri dan Superadmin aktif terakhir tidak dapat dinonaktifkan atau diturunkan role-nya.
- Bootstrap Superadmin melalui command interaktif tanpa password default.

Tidak ada tabel `users` baru. Tabel yang sudah ada diperluas melalui migration tambahan yang aman.

---

## 2. Fitur yang Dibuat

| Fitur | Status |
| --- | --- |
| Login email/username | Selesai |
| Logout + invalidasi sesi | Selesai |
| Lupa password | Selesai (mail driver `log` untuk lokal) |
| Reset password + validasi token | Selesai |
| Proteksi dashboard | Selesai |
| Daftar pengguna + search/filter/sort/pagination | Selesai |
| Tambah pengguna | Selesai |
| Edit pengguna + audit perubahan role | Selesai |
| Detail pengguna + riwayat login | Selesai |
| Aktif/nonaktif akun + guard | Selesai |
| Profil pengguna | Selesai |
| Ubah foto profil (private storage) | Selesai |
| Ubah password | Selesai |
| Riwayat login berhasil/gagal/tidak aktif | Selesai |
| Bootstrap Superadmin | Selesai (command artisan) |

Role yang tersedia: Superadmin, Admin LSP, Direktur, Admin Mitra, Admin TUK, Asesor, Asesi. Pada sprint ini role menjadi atribut pengguna; permission granular belum dibuat.

---

## 3. Route yang Tersedia

### Publik / guest

| Method | URI | Name | Keterangan |
| --- | --- | --- | --- |
| GET | `/` | `home` | Landing page |
| GET | `/login` | `login` | Form login |
| POST | `/login` | `login.store` | Proses login |
| GET | `/forgot-password` | `password.request` | Form lupa password |
| POST | `/forgot-password` | `password.email` | Kirim tautan reset |
| GET | `/reset-password/{token}` | `password.reset` | Form reset password |
| POST | `/reset-password` | `password.store` | Simpan password baru |
| GET | `/health` | `health` | Health check publik |
| GET | `/api/v1/health` | `api.v1.health` | Health check API |

### Terautentikasi

| Method | URI | Name |
| --- | --- | --- |
| POST | `/logout` | `logout` |
| GET | `/dashboard` | `dashboard` |
| GET | `/profile` | `profile.show` |
| GET | `/profile/edit` | `profile.edit` |
| PUT | `/profile` | `profile.update` |
| PUT | `/profile/password` | `profile.password.update` |
| GET | `/profile/photo` | `profile.photo` |

### Manajemen pengguna (`superadmin`, `admin_lsp`)

| Method | URI | Name |
| --- | --- | --- |
| GET | `/users` | `users.index` |
| GET | `/users/create` | `users.create` |
| POST | `/users` | `users.store` |
| GET | `/users/{user}` | `users.show` |
| GET | `/users/{user}/edit` | `users.edit` |
| GET | `/users/{user}/photo` | `users.photo` |
| PUT | `/users/{user}` | `users.update` |
| PATCH | `/users/{user}/status` | `users.status` |

Otorisasi route memakai middleware Spatie `role:superadmin|admin_lsp` yang terdaftar di `bootstrap/app.php`. Penyembunyian menu di Blade bukan mekanisme otorisasi; akses tetap divalidasi di server.

---

## 4. Controller dan Service

### Controller

- `App\Modules\UserManagement\Http\Controllers\Auth\LoginController`
- `App\Modules\UserManagement\Http\Controllers\Auth\ForgotPasswordController`
- `App\Modules\UserManagement\Http\Controllers\Auth\ResetPasswordController`
- `App\Modules\UserManagement\Http\Controllers\ProfileController`
- `App\Modules\UserManagement\Http\Controllers\UserController`

### Service

- `LoginHistoryService` — mencatat percobaan login dan pemangkasan log sesuai retensi.
- `UserManagementService` — pembuatan/perubahan pengguna, sinkronisasi role, guard status, dan audit.
- `AuditLogService` — penulisan audit log append-only dengan hash IP/user agent.

### Form Request

- `LoginRequest`, `ForgotPasswordRequest`, `ResetPasswordRequest`
- `StoreUserRequest`, `UpdateUserRequest`
- `UpdateProfileRequest`, `UpdatePasswordRequest`

### Command

- `app:bootstrap-superadmin` — membuat Superadmin pertama secara interaktif dengan validasi password kuat.
- `app:prune-login-logs` — dijadwalkan harian pukul 02.00 untuk retensi log.

---

## 5. Migration Tambahan

| Migration | Isi |
| --- | --- |
| `2026_03_01_000001_add_authentication_fields_to_users_table` | Kolom `username` (unik, nullable) dan `photo_path` |
| `2026_03_01_000002_create_user_login_logs_table` | Tabel `user_login_logs` + index |
| `2026_12_06_084745_create_permission_tables` | Tabel Spatie Permission (roles, permissions, pivot) |

Migration lama tidak diubah. Migration baru sudah dijalankan pada database pengembangan tanpa `migrate:fresh`.

---

## 6. Tampilan Halaman

Semua halaman menggunakan Blade, Bootstrap 5, dan AdminLTE 4 dengan bahasa Indonesia serta layout responsif.

- Login dua panel (branding + form), tombol tampil/sembunyikan password, ingat saya, dan tautan lupa password.
- Lupa password dan reset password dengan kartu terpusat.
- Dashboard setelah login: sapaan, nama, role, login terakhir, status akun, mitra/TUK, serta tautan modul.
- Profil: ringkasan identitas dan halaman ubah profil/password.
- Manajemen pengguna: tabel responsif dengan filter, sorting, pagination, badge status/role, dan avatar.
- Detail pengguna: identitas, informasi akun, status, serta 10 riwayat login terbaru.

CSS tambahan berada di `resources/css/app.css` (`.sim-auth-wrapper`, `.sim-table`, dan penyesuaian responsif).

---

## 7. Konfigurasi Email

Password reset menggunakan mail broker Laravel (`config/auth.php`, `expire` 60 menit, `throttle` 60 detik).

Konfigurasi lokal saat ini:

```env
MAIL_MAILER=log
MAIL_FROM_ADDRESS="no-reply@simserti.local"
```

Dengan driver `log`, tautan reset ditulis ke `storage/logs/laravel.log`; email **tidak benar-benar dikirim**. Untuk produksi:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="no-reply@domain-resmi.go.id"
MAIL_FROM_NAME="${APP_NAME}"
```

Jangan menyimpan password SMTP di repository. Respons form selalu generik agar keberadaan akun tidak terungkap.

---

## 8. Pengaturan Keamanan

- CSRF aktif pada semua form; logout memakai POST.
- Session diregenerasi setelah login dan password berubah; session diinvalidasi saat logout.
- Password di-hash dengan cast `hashed`/`Hash::make`; tidak pernah disimpan atau dicatat dalam plaintext.
- Throttling login: 5 percobaan per kombinasi identifier + IP.
- Validasi server-side melalui Form Request untuk seluruh input.
- Mass assignment dibatasi melalui `$fillable`.
- Escaping Blade untuk mencegah XSS.
- Upload foto divalidasi MIME/ekstensi (`jpg`, `jpeg`, `png`, `webp`), ukuran maksimal 2 MB, nama file acak, disimpan pada disk privat `local`, dan disajikan melalui route terautentikasi.
- Dashboard dan seluruh route internal dilindungi middleware `auth`.
- Akun nonaktif ditolak saat login.
- Stack trace hanya aktif jika `APP_DEBUG=true`; produksi wajib `APP_DEBUG=false`.
- `.env` diabaikan Git; `.env.example` hanya berisi placeholder.
- Password, token reset, dan session ID tidak dicatat ke log aplikasi.
- Audit log tidak menyimpan password/token.

---

## 9. Hasil Automated Testing

Perintah:

```powershell
C:\laragon\bin\php\php-8.2.29\php.exe artisan test
```

Hasil terakhir:

- **82 tests passed**
- **311 assertions**
- Database pengujian: **PostgreSQL** (`sim_serti_komsindo_test`)
- Durasi ±17 detik

Cakupan baru Sprint 03:

- Login berhasil via email dan username.
- Login gagal karena password salah / email tidak terdaftar / akun nonaktif.
- Session berubah setelah login dan berakhir setelah logout.
- Dashboard tidak dapat diakses tamu.
- Lupa password menghasilkan token; email tak dikenal tidak membocorkan keberadaan akun.
- Reset password valid, token salah, token kedaluwarsa, dan token sekali pakai.
- Profil: lihat, ubah, validasi email unik, upload foto valid/tidak valid, ubah password benar/salah.
- Manajemen pengguna: otorisasi role, daftar/filter, tambah, validasi role-mitra-TUK, edit + audit role, guard self/last Superadmin, nonaktif lalu gagal login, riwayat login.

Quality gate:

- `vendor/bin/pint --test` → **passed**
- `npm run build` → **berhasil**

---

## 10. Kendala dan Solusi

| Kendala | Solusi |
| --- | --- |
| Docker tidak terpasang pada mesin pengembangan | Verifikasi runtime memakai PHP Laragon 8.2.29 dengan `pdo_pgsql`; langkah Docker didokumentasikan dan tidak diklaim berhasil |
| PHP default XAMPP 8.2 tanpa `pdo_pgsql` | Semua perintah dijalankan dengan `C:\laragon\bin\php\php-8.2.29\php.exe` |
| Spatie v8 memerlukan PHP 8.3 | Dipilih v6.25.0 yang kompatibel dengan Laravel 12 dan PHP 8.2 lokal; target produksi tetap PHP 8.3 |
| Belum ada akun untuk login | Dibuat command `app:bootstrap-superadmin` tanpa password default |
| Database pengembangan berisi data Sprint 02 | Hanya `migrate`, bukan `migrate:fresh` |
| SMTP belum tersedia | Mail driver `log` untuk lokal; konfigurasi SMTP produksi didokumentasikan |

---

## 11. Catatan Integrasi Sprint 04

- Role sudah dikelola Spatie; permission granular belum di-seed.
- Middleware `role`, `permission`, dan `role_or_permission` sudah terdaftar.
- `UserRole` enum menjadi sumber nilai role; hindari role manual di luar enum.
- Tambahkan policy/permission untuk modul berikutnya, lalu ganti pembatasan route manajemen pengguna dari `role:` menjadi `permission:` bila matriks hak akses final tersedia.
- Pertimbangkan pemisahan scope Admin Mitra/Admin TUK agar hanya mengelola pengguna dalam organisasinya (belum diaktifkan pada Sprint 03).
- Audit log siap menerima aksi modul lain melalui `AuditLogService`.
- Retensi login log diatur `LOGIN_LOG_RETENTION_DAYS` dan scheduler harian.
