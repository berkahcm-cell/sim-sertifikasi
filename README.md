# SIM-SERTI KOMSINDO

Sistem Informasi Manajemen Sertifikasi Kompetensi LSP Komsindo. Aplikasi web berbasis Laravel 12 untuk mengelola proses sertifikasi kompetensi secara terintegrasi, mulai dari mitra dan TUK, pendaftaran asesi, asesmen, keputusan, hingga sertifikat digital.

> **Status saat ini: Sprint 03 — Authentication & User Management.**
> Sprint 01 menyiapkan fondasi aplikasi, Sprint 02 menambahkan skema PostgreSQL dan model domain, dan Sprint 03 menambahkan autentikasi aman, profil, riwayat login, serta manajemen pengguna. Permission granular dan RBAC penuh disiapkan untuk Sprint 04.

## Ringkasan Teknologi

| Komponen | Implementasi |
| --- | --- |
| Backend | Laravel 12, PHP 8.3 (Docker), PHP 8.2+ kompatibel |
| Database | PostgreSQL, tanpa SQLite |
| UI | AdminLTE 4.10, Bootstrap 5.3, Bootstrap Icons |
| Asset build | Vite 7, Node.js 22 |
| Web server | Nginx 1.27 + PHP-FPM |
| Container | Docker multi-stage + Docker Compose |
| Arsitektur | Modular Monolith |
| Role | Spatie Laravel Permission 6.25 |
| Zona waktu | `Asia/Jakarta` |
| Locale | `id` |
| Mata uang | `IDR` |

## Fitur Sprint 03

- Login menggunakan email atau username, dengan opsi **Ingat saya** dan tombol tampil/sembunyikan password.
- Logout aman: sesi diinvalidasi dan token CSRF diregenerasi.
- Lupa password dan reset password berbasis token Laravel (berlaku 60 menit, sekali pakai).
- Dashboard dan seluruh halaman internal dilindungi middleware `auth`.
- Manajemen pengguna untuk Superadmin dan Admin LSP:
  - daftar pengguna dengan pencarian, filter role/status/mitra, sorting, dan pagination;
  - tambah, edit, detail, dan aktif/nonaktif akun;
  - penugasan role Spatie dan relasi mitra/TUK dengan validasi konsistensi.
- Profil pengguna: ubah nama, email, telepon, foto, dan password.
- Foto profil disimpan privat dan disajikan melalui route terautentikasi.
- Riwayat login berhasil, gagal, dan akun tidak aktif.
- Audit log untuk pembuatan pengguna, perubahan data/role, dan perubahan status.
- Guard: pengguna tidak dapat menonaktifkan diri sendiri; Superadmin aktif terakhir tidak dapat dinonaktifkan atau diturunkan role-nya.
- Command `app:bootstrap-superadmin` untuk membuat Superadmin pertama tanpa password default.

Dokumentasi:

- [Laporan Sprint 03](docs/sprint-reports/sprint-03-report.md)
- [Panduan Autentikasi](docs/user-guide/authentication.md)
- [Laporan Sprint 02](docs/sprint-reports/sprint-02-report.md)
- [ERD](docs/database/erd.md)
- [Database Dictionary](docs/database/database-dictionary.md)
- [Relasi & Integritas](docs/database/database-relationship.md)
- [Panduan Migration & Seeder](docs/database/database-migration-guide.md)

## Persyaratan

### Docker (disarankan)

- Docker Desktop / Docker Engine 24+
- Docker Compose v2
- Git

### Tanpa Docker

- PHP 8.3 dengan ekstensi `pdo_pgsql`, `pgsql`, `mbstring`, `intl`, `zip`, `openssl`, `bcmath`, `fileinfo`, `gd`
- Composer 2
- PostgreSQL 14+
- Node.js 22+ dan NPM 10+
- Git

> Proyek ini **tidak mendukung SQLite** sebagai database aplikasi maupun database test.

## Quick Start dengan Docker

1. Salin environment:

   ```bash
   cp .env.example .env
   ```

   Windows PowerShell:

   ```powershell
   Copy-Item .env.example .env
   ```

2. Isi `DB_PASSWORD` dengan password lokal yang kuat. Jangan commit `.env`.

3. Generate application key:

   ```bash
   docker compose run --rm --no-deps -e RUN_MIGRATIONS=false app php artisan key:generate
   ```

4. Build dan jalankan:

   ```bash
   docker compose up -d --build
   ```

5. Periksa status dan log:

   ```bash
   docker compose ps
   docker compose logs -f app
   ```

6. Buka aplikasi:

   - Landing page: <http://localhost:8080>
   - Login: <http://localhost:8080/login>
   - Dashboard: <http://localhost:8080/dashboard>
   - Health check: <http://localhost:8080/health>

7. Buat Superadmin pertama:

   ```bash
   docker compose exec app php artisan app:bootstrap-superadmin
   ```

8. Jalankan test:

   ```bash
   docker compose exec app php artisan test
   ```

Database test `sim_serti_komsindo_test` dibuat otomatis oleh script inisialisasi PostgreSQL saat volume pertama kali dibuat.

### Perintah Docker yang sering dipakai

```bash
docker compose up -d
docker compose down
docker compose down -v               # hapus volume (data hilang!)
docker compose logs -f app nginx
docker compose exec app php artisan migrate
docker compose exec app php artisan test
docker compose exec app php artisan tinker
docker compose --profile dev up -d node
```

Jangan memakai `migrate:fresh` pada database yang berisi data penting.

## Setup Tanpa Docker

1. Buat role dan database PostgreSQL:

   ```sql
   CREATE ROLE sim_serti_user LOGIN PASSWORD 'ganti-password-lokal';
   CREATE DATABASE sim_serti_komsindo OWNER sim_serti_user;
   CREATE DATABASE sim_serti_komsindo_test OWNER sim_serti_user;
   ```

2. Salin environment dan sesuaikan:

   ```dotenv
   APP_URL=http://127.0.0.1:8000
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_PASSWORD=ganti-password-lokal
   ```

3. Install dan siapkan aplikasi:

   ```bash
   composer install
   php artisan key:generate
   npm install
   npm run build
   php artisan migrate
   php artisan db:seed          # opsional: role + data pengembangan
   ```

4. Buat Superadmin pertama:

   ```bash
   php artisan app:bootstrap-superadmin
   ```

5. Jalankan server:

   ```bash
   php artisan serve
   ```

## Konfigurasi Environment

| Variable | Default | Keterangan |
| --- | --- | --- |
| `APP_NAME` | `SIM-SERTI KOMSINDO` | Nama aplikasi |
| `APP_ENV` | `local` | Environment Laravel |
| `APP_DEBUG` | `true` | Harus `false` di production |
| `APP_VERSION` | `1.0.0-sprint03` | Versi aplikasi |
| `APP_URL` | `http://localhost:8080` | URL aplikasi |
| `APP_TIMEZONE` | `Asia/Jakarta` | Zona waktu aplikasi |
| `APP_LOCALE` | `id` | Locale aplikasi |
| `DB_CONNECTION` | `pgsql` | Hanya PostgreSQL |
| `DB_HOST` | `postgres` | `127.0.0.1` untuk non-Docker |
| `DB_DATABASE` | `sim_serti_komsindo` | Nama database |
| `DB_USERNAME` | `sim_serti_user` | User database |
| `DB_PASSWORD` | *(wajib diisi)* | Jangan commit nilai asli |
| `SESSION_DRIVER` | `database` | Sesi disimpan di PostgreSQL |
| `CACHE_STORE` | `database` | Cache disimpan di PostgreSQL |
| `QUEUE_CONNECTION` | `database` | Antrean disimpan di PostgreSQL |
| `MAIL_MAILER` | `log` | Gunakan `smtp` di production |
| `LOGIN_LOG_RETENTION_DAYS` | `180` | Retensi riwayat login |

### Konfigurasi SMTP produksi

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS="no-reply@domain-resmi.go.id"
MAIL_FROM_NAME="${APP_NAME}"
```

> Pada `MAIL_MAILER=log`, tautan reset password ditulis ke `storage/logs/laravel.log`; email tidak benar-benar dikirim. Jangan klaim pengiriman email berhasil sebelum SMTP diuji.

## Routes

| Method | URI | Name | Keterangan |
| --- | --- | --- | --- |
| GET | `/` | `home` | Landing page / redirect ke dashboard jika login |
| GET | `/login` | `login` | Form login |
| POST | `/login` | `login.store` | Proses login |
| POST | `/logout` | `logout` | Logout (auth) |
| GET | `/forgot-password` | `password.request` | Form lupa password |
| POST | `/forgot-password` | `password.email` | Kirim tautan reset |
| GET | `/reset-password/{token}` | `password.reset` | Form reset password |
| POST | `/reset-password` | `password.store` | Simpan password baru |
| GET | `/dashboard` | `dashboard` | Dashboard AdminLTE (auth) |
| GET | `/profile` | `profile.show` | Profil pengguna (auth) |
| GET | `/profile/edit` | `profile.edit` | Form ubah profil (auth) |
| PUT | `/profile` | `profile.update` | Simpan profil (auth) |
| PUT | `/profile/password` | `profile.password.update` | Ubah password (auth) |
| GET | `/profile/photo` | `profile.photo` | Foto profil privat (auth) |
| GET | `/users` | `users.index` | Daftar pengguna (Superadmin/Admin LSP) |
| GET | `/users/create` | `users.create` | Form tambah pengguna |
| POST | `/users` | `users.store` | Simpan pengguna |
| GET | `/users/{user}` | `users.show` | Detail pengguna |
| GET | `/users/{user}/edit` | `users.edit` | Form edit pengguna |
| GET | `/users/{user}/photo` | `users.photo` | Foto pengguna (role berwenang) |
| PUT | `/users/{user}` | `users.update` | Perbarui pengguna |
| PATCH | `/users/{user}/status` | `users.status` | Aktif/nonaktif akun |
| GET | `/health` | `health` | Health check aplikasi + database |
| GET | `/api/v1/health` | `api.v1.health` | Health check API |

`/health` sengaja berada di luar middleware `web` agar tetap dapat melaporkan `503` saat database bermasalah. Endpoint tidak menampilkan kredensial atau detail error internal.

## Struktur Singkat

```text
app/
  Console/Commands/          # bootstrap-superadmin, prune-login-logs
  Enums/                     # UserRole, LoginStatus, enum domain
  Http/Controllers/          # Dashboard, Home, Health
  Models/                    # User, AuditLog, SystemSetting, FileAttachment
  Modules/UserManagement/
    Http/Controllers/        # Auth, Profile, User
    Http/Requests/           # Validasi form
    Services/                # LoginHistory, UserManagement, AuditLog
    Database/Migrations/     # Kolom auth + user_login_logs
    Models/                  # UserLoginLog, Assessor, AssessorScheme
    routes/web.php           # Route auth, profil, manajemen pengguna
  Providers/                 # AppServiceProvider, ModuleServiceProvider
database/
  migrations/                # Migration bawaan + Spatie
  seeders/                   # RoleSeeder, SystemSetting, DevelopmentData
docs/
  sprint-reports/
  user-guide/
  database/
resources/views/             # auth, profile, users, dashboard, components
tests/Feature/               # Auth, Database, Dashboard, Health, Home
```

`App\Providers\ModuleServiceProvider` memuat otomatis `routes/web.php`, `routes/api.php`, dan migration setiap modul. Lihat `app/Modules/README.md` untuk konvensi.

## Testing

```bash
php artisan test
```

atau di Docker:

```bash
docker compose exec app php artisan test
```

Test memakai PostgreSQL (`sim_serti_komsindo_test`), bukan SQLite. `tests/TestCase.php` mematikan Vite agar test tidak bergantung pada build frontend.

**Hasil verifikasi Sprint 03 (lokal):**

- `php artisan test`: **82 passed, 311 assertions**.
- `vendor/bin/pint --test`: passed.
- `npm run build`: berhasil.
- Migrasi Sprint 03 dan Spatie berhasil dijalankan pada database pengembangan dengan `migrate`, tanpa `migrate:fresh`.

> **Catatan verifikasi Docker:** Docker tidak terpasang pada mesin pengembangan Sprint 03, sehingga `docker compose up`, `ps`, dan eksekusi test di container belum dapat dijalankan. Konfigurasi Docker dipertahankan dari Sprint 01–02 dan harus diverifikasi pada mesin dengan Docker. Verifikasi fungsional dilakukan langsung dengan PHP 8.2.29 (Laragon), PostgreSQL 14.5, dan Node.js.

## Keamanan

- CSRF aktif; logout menggunakan POST.
- Session diregenerasi setelah login dan perubahan password; session diinvalidasi saat logout.
- Password di-hash; tidak pernah disimpan atau dicatat dalam plaintext.
- Login throttling 5 percobaan per identifier + IP.
- Validasi server-side melalui Form Request; mass assignment dibatasi `$fillable`.
- Blade escaping untuk mencegah XSS.
- Upload foto divalidasi MIME, ekstensi, dan ukuran; nama file acak; penyimpanan privat.
- Akun nonaktif tidak dapat login.
- Respons lupa password bersifat generik agar keberadaan akun tidak terungkap.
- Audit log append-only dan tidak menyimpan password/token.
- `.env` diabaikan Git; `.env.example` hanya placeholder.
- `SecurityHeaders` menambahkan `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, dan `Cross-Origin-Opener-Policy`. HSTS hanya saat production.

## Troubleshooting

### `SQLSTATE[08006] connection refused`

Pastikan PostgreSQL berjalan dan `DB_HOST` benar. Di Docker gunakan `postgres`; di host gunakan `127.0.0.1`.

### `could not find driver` untuk PostgreSQL

Aktifkan `pdo_pgsql` dan `pgsql`, lalu restart PHP.

### `Vite manifest not found`

```bash
npm install
npm run build
```

### Port 8080 atau 5433 sudah dipakai

Ubah `APP_PORT` atau `DB_PORT_HOST` pada `.env`, lalu jalankan ulang `docker compose up -d`.

### Tidak bisa login setelah seeding

Seeder tidak membuat akun default. Jalankan:

```bash
php artisan app:bootstrap-superadmin
```

### Lupa password tetapi email tidak masuk

Pada lokal, periksa `storage/logs/laravel.log` karena `MAIL_MAILER=log`. Untuk produksi, konfigurasikan SMTP dan uji pengiriman.

## Lisensi

Proprietary — LSP Komsindo. Seluruh hak dilindungi.
