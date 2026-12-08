# SIM-SERTI KOMSINDO

Sistem Informasi Manajemen Sertifikasi Kompetensi LSP Komsindo. Aplikasi web berbasis Laravel 12 untuk mengelola proses sertifikasi kompetensi secara terintegrasi, mulai dari mitra dan TUK, pendaftaran asesi, asesmen, keputusan, hingga sertifikat digital.

> **Status saat ini: Sprint 05 — Dashboard Multi-Role.**
> Sprint 01 menyiapkan fondasi aplikasi, Sprint 02 menambahkan skema PostgreSQL dan model domain, Sprint 03 menambahkan autentikasi aman, profil, riwayat login, serta manajemen pengguna, dan Sprint 04 menambahkan tujuh role inti, permission granular, policy, data scope, serta pengelolaan role/permission, dan Sprint 05 menambahkan tujuh dashboard role dengan statistik PostgreSQL, filter tanggal, grafik, aktivitas, progres sertifikasi, serta isolasi data per role.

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

## Fitur Sprint 05

- Tujuh dashboard role: `superadmin`, `admin_lsp`, `direktur`, `admin_mitra`, `admin_tuk`, `asesor`, dan `asesi`.
- `/dashboard` menjadi pintu masuk tunggal yang memilih dashboard sesuai role; route `/dashboard/{role}` dilindungi middleware `role`.
- KPI, grafik, dan tabel dihitung dari PostgreSQL dengan SQL agregasi; tanpa angka hardcoded.
- Filter tanggal: hari ini, 7 hari, 30 hari, bulan ini, tahun ini, dan rentang khusus tervalidasi (`Asia/Jakarta`).
- Grafik Chart.js: tren pendaftaran/asesmen/sertifikat, distribusi status, hasil K/BK, produktivitas mitra/TUK, dan rekomendasi asesor.
- Tabel aktivitas terbaru, jadwal terdekat, peserta, asesor, keputusan, sertifikat, dan progres sertifikasi asesi.
- Navigasi cepat berbasis permission; item tanpa route tampil nonaktif “Modul berikutnya”.
- Isolasi data: Admin Mitra (`mitra_id`), Admin TUK (`tuk_id`), Asesor (penugasan), dan Asesi (akun pribadi).
- Cache dashboard per role + scope + rentang dengan invalidasi otomatis saat data sumber berubah.
- Empty state “Data belum tersedia” tanpa membuat tabel duplikat.

### Fitur Sprint 04 yang Dipertahankan

- Tujuh role inti dengan guard `web`: `superadmin`, `admin_lsp`, `direktur`, `admin_mitra`, `admin_tuk`, `asesor`, dan `asesi`.
- 51 permission dengan pola `module.action`, dikelola melalui `PermissionCatalog`.
- Halaman pengelolaan role dan permission:
  - `/roles` — daftar role, jumlah permission, dan jumlah pengguna;
  - `/roles/{role}` — detail role dan daftar pengguna;
  - `/roles/{role}/permissions` — checkbox permission per modul;
  - `/permissions` — katalog permission dengan pencarian dan filter modul.
- Middleware granular `permission` pada dashboard, pengguna, role, dan permission.
- Policy untuk User, Mitra, TUK, Registration, Assessment, AssessmentSchedule, Certificate, dan Applicant.
- Data scope backend:
  - Admin Mitra hanya data `mitra_id` miliknya;
  - Admin TUK hanya data `tuk_id` miliknya;
  - Asesor hanya asesmen/jadwal yang ditugaskan;
  - Asesi hanya data pribadi miliknya.
- Sidebar dinamis berdasarkan permission dengan label dashboard per role.
- Proteksi role inti: tidak dapat diganti nama atau dihapus; Superadmin selalu memegang seluruh permission.
- Guard penugasan role: hanya pemegang `users.assign_role`; hanya Superadmin yang boleh memberikan role Superadmin.
- Audit log untuk pembuatan/perubahan/penghapusan role dan perubahan permission.
- Seeder idempoten: `RoleSeeder`, `PermissionSeeder`, `RolePermissionSeeder`, dan agregator `RbacSeeder`.

### Fitur Sprint 03 yang Dipertahankan

- Login email/username, logout aman, lupa/reset password.
- Manajemen pengguna dengan pencarian, filter, sorting, pagination, dan validasi mitra/TUK.
- Profil pengguna dan foto privat.
- Riwayat login dan audit log pengguna.
- Command `app:bootstrap-superadmin`.

Dokumentasi:

- [Laporan Sprint 05](docs/sprint-reports/sprint-05-report.md)
- [Arsitektur Dashboard](docs/dashboard/dashboard-architecture.md)
- [Spesifikasi Dashboard per Role](docs/dashboard/dashboard-role-specification.md)
- [Kamus Data Dashboard](docs/dashboard/dashboard-data-dictionary.md)
- [Laporan Sprint 04](docs/sprint-reports/sprint-04-report.md)
- [Arsitektur RBAC](docs/security/rbac-architecture.md)
- [Matriks Role & Permission](docs/security/role-permission-matrix.md)
- [Panduan Pengelolaan Role & Permission](docs/user-guide/role-permission-management.md)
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
| `APP_VERSION` | `1.0.0-sprint05` | Versi aplikasi |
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
| `DASHBOARD_CACHE_TTL` | `300` | TTL cache dashboard (detik) |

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
| GET | `/dashboard` | `dashboard` | Dashboard sesuai role (auth + `dashboard.view`) |
| GET | `/dashboard/superadmin` | `dashboard.superadmin` | Dashboard Superadmin (`role:superadmin`) |
| GET | `/dashboard/admin-lsp` | `dashboard.admin-lsp` | Dashboard Admin LSP (`role:admin_lsp`) |
| GET | `/dashboard/direktur` | `dashboard.direktur` | Dashboard Direktur (`role:direktur`) |
| GET | `/dashboard/admin-mitra` | `dashboard.admin-mitra` | Dashboard Admin Mitra (`role:admin_mitra`) |
| GET | `/dashboard/admin-tuk` | `dashboard.admin-tuk` | Dashboard Admin TUK (`role:admin_tuk`) |
| GET | `/dashboard/asesor` | `dashboard.asesor` | Dashboard Asesor (`role:asesor`) |
| GET | `/dashboard/asesi` | `dashboard.asesi` | Dashboard Asesi (`role:asesi`) |
| GET | `/profile` | `profile.show` | Profil pengguna (auth) |
| GET | `/profile/edit` | `profile.edit` | Form ubah profil (auth) |
| PUT | `/profile` | `profile.update` | Simpan profil (auth) |
| PUT | `/profile/password` | `profile.password.update` | Ubah password (auth) |
| GET | `/profile/photo` | `profile.photo` | Foto profil privat (auth) |
| GET | `/users` | `users.index` | Daftar pengguna (`users.view`) |
| GET | `/users/create` | `users.create` | Form tambah pengguna (`users.create`) |
| POST | `/users` | `users.store` | Simpan pengguna (`users.create`) |
| GET | `/users/{user}` | `users.show` | Detail pengguna (`users.view` + policy) |
| GET | `/users/{user}/edit` | `users.edit` | Form edit pengguna (`users.update` + policy) |
| GET | `/users/{user}/photo` | `users.photo` | Foto pengguna (`users.view` + policy) |
| PUT | `/users/{user}` | `users.update` | Perbarui pengguna (`users.update` + `users.assign_role` bila role berubah) |
| PATCH | `/users/{user}/status` | `users.status` | Aktif/nonaktif akun (`users.update` + policy) |
| GET | `/roles` | `roles.index` | Daftar role (`roles.view`) |
| GET | `/roles/create` | `roles.create` | Form tambah role (`roles.create`) |
| POST | `/roles` | `roles.store` | Simpan role (`roles.create`) |
| GET | `/roles/{role}` | `roles.show` | Detail role (`roles.view`) |
| GET | `/roles/{role}/edit` | `roles.edit` | Edit role (`roles.update`) |
| PUT | `/roles/{role}` | `roles.update` | Perbarui role (`roles.update`) |
| GET | `/roles/{role}/permissions` | `roles.permissions.edit` | Atur permission role (`roles.update`) |
| PUT | `/roles/{role}/permissions` | `roles.permissions.update` | Simpan permission role (`roles.update`) |
| DELETE | `/roles/{role}` | `roles.destroy` | Hapus role kustom (`roles.delete`) |
| GET | `/permissions` | `permissions.index` | Katalog permission (`permissions.view`) |
| GET | `/health` | `health` | Health check aplikasi + database |
| GET | `/api/v1/health` | `api.v1.health` | Health check API |

`/health` sengaja berada di luar middleware `web` agar tetap dapat melaporkan `503` saat database bermasalah. Endpoint tidak menampilkan kredensial atau detail error internal.

## Struktur Singkat

```text
app/
  Console/Commands/          # bootstrap-superadmin, prune-login-logs
  Enums/                     # UserRole, LoginStatus, enum domain
  Http/Controllers/          # Home, Health, Dashboard dispatch
  Http/Controllers/Dashboard/ # Tujuh controller dashboard role
  Models/                    # User, AuditLog, SystemSetting, FileAttachment
  Policies/                  # User, Mitra, TUK, Registration, Assessment, dll.
  Services/Dashboard/        # DateRange, DashboardCache, tujuh service role
  Support/Rbac/              # PermissionCatalog, RolePermissionMatrix, DataScope, MenuBuilder
  Modules/UserManagement/
    Http/Controllers/        # Auth, Profile, User, Role, Permission
    Http/Requests/           # Validasi form dan role/permission
    Services/                # LoginHistory, UserManagement, RoleManagement, AuditLog
    Database/Migrations/     # Kolom auth + user_login_logs
    Models/                  # UserLoginLog, Assessor, AssessorScheme
    routes/web.php           # Route auth, profil, pengguna, role, permission
  Providers/                 # AppServiceProvider, ModuleServiceProvider
database/
  migrations/                # Migration bawaan + Spatie
  seeders/                   # Role, Permission, RolePermission, Rbac, SystemSetting, DevelopmentData
docs/
  sprint-reports/
  dashboard/
  security/
  user-guide/
  database/
resources/views/             # auth, profile, users, roles, permissions, dashboards, components
tests/Feature/               # Auth, Database, Dashboard, Health, Home, Rbac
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

**Hasil verifikasi Sprint 05 (lokal):**

- `php artisan test`: **128 passed, 540 assertions**.
- `vendor/bin/pint` pada file Sprint 05: berhasil.
- `npm run build`: berhasil; chunk `dashboard-charts` dihasilkan.
- `php artisan db:seed --class=RbacSeeder --force`: berhasil; 7 role, 51 permission, tanpa duplikasi.
- `php artisan route:list --except-vendor`: 41 route terdaftar, termasuk 8 route dashboard.
- Tidak memakai `migrate:fresh`.

> **Catatan verifikasi Docker:** Docker tidak terpasang pada mesin pengembangan Sprint 05, sehingga `docker compose up`, `ps`, dan eksekusi test di container belum dapat dijalankan. Konfigurasi Docker dipertahankan dari Sprint 01–04 dan harus diverifikasi pada mesin dengan Docker. Verifikasi fungsional dilakukan langsung dengan PHP 8.2.29 (Laragon), PostgreSQL 14.5, dan Node.js.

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
- RBAC berbasis Spatie: route dijaga middleware `permission`, record dijaga policy, dan query dibatasi `DataScope`.
- Dashboard memakai `DataScope` yang sama; filter tanggal tidak dapat memperluas cakupan data.
- Cache dashboard memakai key berisi role, scope tenant, rentang, dan versi data; perubahan sumber meminvalidasi cache.
- Akses lintas mitra/TUK/penugasan/akun ditolak dengan 403, termasuk melalui manipulasi ID (IDOR) dan URL dashboard role lain.
- Role inti tidak dapat diganti nama atau dihapus; Superadmin selalu memegang seluruh permission.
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
