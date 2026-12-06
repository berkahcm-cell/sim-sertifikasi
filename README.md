# SIM-SERTI KOMSINDO

Sistem Informasi Manajemen Sertifikasi Kompetensi LSP Komsindo. Aplikasi web berbasis Laravel 12 untuk mengelola proses sertifikasi kompetensi secara terintegrasi, mulai dari mitra dan TUK, pendaftaran asesi, asesmen, keputusan, hingga sertifikat digital.

> **Status saat ini: Sprint 02 — Database Design, Migration & Eloquent Models.**
> Sprint 01 menyiapkan fondasi aplikasi. Sprint 02 menambahkan skema PostgreSQL, relasi, model, factory, seeder, dan pengujian integritas database. Fitur UI/business logic tetap dikerjakan pada sprint berikutnya.

## Ringkasan Sprint 01

| Komponen | Implementasi |
| --- | --- |
| Backend | Laravel 12.75, PHP 8.3 (Docker), PHP 8.2+ kompatibel |
| Database | PostgreSQL, tanpa SQLite |
| UI | AdminLTE 4.10.4, Bootstrap 5.3.9, Bootstrap Icons |
| Asset build | Vite 7, Node.js 22 |
| Web server | Nginx 1.27 + PHP-FPM |
| Container | Docker multi-stage + Docker Compose |
| Arsitektur | Modular Monolith, 11 modul inti + PaymentManagement (Sprint 02) |
| Zona waktu | `Asia/Jakarta` |
| Locale | `id` |
| Mata uang | `IDR` |

## Ringkasan Sprint 02 — Database Foundation

| Komponen | Implementasi |
| --- | --- |
| Tabel domain | 35 tabel baru + `users` yang diperluas (total 36 tabel inti) |
| Relasi | Foreign key, unique constraint, index, dan kebijakan `ON DELETE` |
| One-to-one Mitra–TUK | Dijamin `UNIQUE (tuks.mitra_id)` dan FK `RESTRICT` |
| Status | 14 PHP enum pada `app/Enums` |
| Model | Eloquent model per domain di `app/Modules/*/Models`, plus model infrastruktur di `app/Models` |
| Factory & seeder | Factory untuk entitas utama; seeder idempotent bertanda `DEV` |
| Pengujian | PostgreSQL: migration, FK, unique, relasi, seeder, dan aturan sertifikat |
| Dokumentasi | ERD, dictionary, relationship, dan migration guide di `docs/database` |

Dokumentasi database:

- [ERD (Mermaid)](docs/database/erd.md)
- [Database Dictionary](docs/database/database-dictionary.md)
- [Relasi & Integritas](docs/database/database-relationship.md)
- [Panduan Migration & Seeder](docs/database/database-migration-guide.md)
- [Laporan Sprint 02](docs/sprint-reports/sprint-02-report.md)

## Fitur yang Tersedia

- Landing page responsif dengan identitas SIM-SERTI KOMSINDO.
- Dashboard AdminLTE 4 dengan sidebar, navbar, breadcrumb, page header, flash message, content wrapper, dan footer.
- Placeholder modul sesuai roadmap.
- `GET /` — landing page, atau redirect ke dashboard jika pengguna sudah terautentikasi.
- `GET /dashboard` — dashboard awal.
- `GET /health` — status aplikasi dan database dalam JSON, tanpa kredensial.
- `GET /api/v1/health` — health endpoint untuk API.
- Modul auto-discovery melalui `ModuleServiceProvider`.
- Skema database Sprint 02: mitra, TUK, asesor, skema, kompetensi, asesi, pendaftaran, APL, dokumen, jadwal, asesmen, keputusan, sertifikat, pembayaran, notifikasi, audit, pengaturan, dan berkas.
- Eloquent model dengan relasi, cast enum, scope, dan soft delete selektif.
- Factory dan seeder data pengembangan yang idempotent.
- Security headers, proteksi CSRF bawaan Laravel, konfigurasi Nginx aman, dan feature test.
- PostgreSQL health check, named volume, retry startup, dan health check Docker.
- Feature test berjalan dengan PostgreSQL, termasuk pengujian integritas database.

## Persyaratan

### Menjalankan dengan Docker (disarankan)

- Docker Desktop / Docker Engine 24+
- Docker Compose v2
- Git

### Menjalankan tanpa Docker (opsional, untuk pengembangan lokal)

- PHP 8.3 dengan ekstensi `pdo_pgsql`, `pgsql`, `mbstring`, `intl`, `zip`, `openssl`, `bcmath`, `fileinfo`
- Composer 2
- PostgreSQL 14+
- Node.js 22+ dan NPM 10+
- Git

> Proyek ini **tidak mendukung SQLite** sebagai database aplikasi maupun database test.

## Quick Start dengan Docker

1. Masuk ke direktori proyek dan buat file environment:

   ```bash
   cp .env.example .env
   ```

   Di Windows PowerShell:

   ```powershell
   Copy-Item .env.example .env
   ```

2. Ganti `DB_PASSWORD` pada `.env` dengan password lokal yang kuat. Nilai ini dipakai oleh service PostgreSQL dan aplikasi. **Jangan commit file `.env`.**

3. Generate application key:

   ```bash
   docker compose run --rm --no-deps -e RUN_MIGRATIONS=false app php artisan key:generate
   ```

4. Build dan jalankan seluruh service:

   ```bash
   docker compose up -d --build
   ```

   Service `assets` akan menjalankan `npm ci` dan `npm run build` satu kali. Service ini berstatus `exited (0)` setelah selesai — ini normal. Aplikasi menunggu service `assets` selesai dan PostgreSQL sehat sebelum start.

5. Periksa status service:

   ```bash
   docker compose ps
   docker compose logs -f app
   ```

6. Buka aplikasi:

   - Landing page: <http://localhost:8080>
   - Dashboard: <http://localhost:8080/dashboard>
   - Health check: <http://localhost:8080/health>
   - PostgreSQL dari host: `localhost:5433` (dapat diubah melalui `DB_PORT_HOST`)

7. Jalankan test di dalam container:

   ```bash
   docker compose exec app php artisan test
   ```

Database test `sim_serti_komsindo_test` dibuat otomatis oleh script inisialisasi PostgreSQL saat volume pertama kali dibuat.

### Perintah Docker yang sering dipakai

```bash
docker compose up -d                 # start
docker compose down                  # stop (volume tetap)
docker compose down -v               # stop dan hapus volume (data hilang!)
docker compose logs -f app nginx     # lihat log
docker compose exec app php artisan migrate
docker compose exec app php artisan migrate:fresh --seed   # HANYA database kosong/development
docker compose exec app php artisan db:seed
docker compose exec app php artisan test
docker compose exec app php artisan tinker
docker compose --profile dev up -d node   # Vite dev server di port 5173
```

## Setup Tanpa Docker

1. Buat role dan database PostgreSQL:

   ```sql
   CREATE ROLE sim_serti_user LOGIN PASSWORD 'ganti-password-lokal';
   CREATE DATABASE sim_serti_komsindo OWNER sim_serti_user;
   CREATE DATABASE sim_serti_komsindo_test OWNER sim_serti_user;
   ```

2. Salin environment dan sesuaikan untuk host lokal:

   ```bash
   cp .env.example .env
   ```

   Ubah minimal nilai berikut:

   ```dotenv
   APP_URL=http://127.0.0.1:8000
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_PASSWORD=ganti-password-lokal
   ```

3. Install dependency dan siapkan aplikasi:

   ```bash
   composer install
   php artisan key:generate
   npm install
   npm run build
   php artisan migrate
   ```

   Opsional untuk data pengembangan (mitra, TUK, skema contoh bertanda `DEV`):

   ```bash
   php artisan db:seed
   ```

4. Jalankan server:

   ```bash
   php artisan serve
   ```

5. Buka <http://127.0.0.1:8000>.

## Konfigurasi Environment

| Variable | Default | Keterangan |
| --- | --- | --- |
| `APP_NAME` | `SIM-SERTI KOMSINDO` | Nama aplikasi |
| `APP_ENV` | `local` | Environment Laravel |
| `APP_DEBUG` | `true` | Harus `false` di production |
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

Docker Compose meng-override `DB_HOST` menjadi `postgres` dan `APP_URL` menjadi `http://localhost:8080` (dapat diubah dengan `DOCKER_APP_URL`).

## Struktur Proyek

```text
.
├── app/
│   ├── Enums/                  # 14 enum status domain
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── DashboardController.php
│   │   │   ├── HealthController.php
│   │   │   └── HomeController.php
│   │   └── Middleware/SecurityHeaders.php
│   ├── Models/                 # User + model infrastruktur (audit, setting, file)
│   ├── Modules/
│   │   ├── UserManagement/     # User, Assessor, AssessorScheme
│   │   ├── PartnerManagement/  # Mitra
│   │   ├── TUKManagement/      # Tuk
│   │   ├── SchemeManagement/   # Scheme, CompetencyUnit/Element, KUK, Instrumen
│   │   ├── ApplicantManagement/# Applicant
│   │   ├── Registration/       # Registration, APL-01, APL-02, Dokumen
│   │   ├── Assessment/         # Assessment, item, bukti, hasil, rekomendasi
│   │   ├── Scheduling/         # Jadwal, pivot peserta/asesor, kehadiran
│   │   ├── Certification/      # Keputusan, sertifikat, template, verifikasi
│   │   ├── Reporting/          # Audit log, system setting, file attachment
│   │   ├── Notification/       # Notification
│   │   └── PaymentManagement/  # Payment, PaymentTransaction
│   ├── Providers/
│   │   ├── AppServiceProvider.php
│   │   └── ModuleServiceProvider.php
│   └── Support/Models/ModuleModel.php
├── bootstrap/
├── config/
│   ├── app.php
│   ├── database.php
│   └── sim_serti.php
├── database/
│   ├── factories/              # Factory entitas utama
│   ├── migrations/             # Migration bawaan Laravel
│   └── seeders/                # SystemSettingSeeder, DevelopmentDataSeeder
├── docs/
│   ├── database/
│   │   ├── erd.md
│   │   ├── database-dictionary.md
│   │   ├── database-relationship.md
│   │   └── database-migration-guide.md
│   └── sprint-reports/
│       └── sprint-02-report.md
├── docker/
│   ├── nginx/default.conf
│   ├── php/entrypoint.sh
│   ├── php/php.ini
│   └── postgres/init/01-create-test-database.sh
├── public/
│   └── favicon.svg
├── resources/
│   ├── css/app.css
│   ├── js/
│   │   ├── app.js
│   │   └── adminlte.js
│   └── views/
│       ├── components/
│       │   ├── breadcrumb.blade.php
│       │   ├── content-wrapper.blade.php
│       │   ├── flash.blade.php
│       │   ├── footer.blade.php
│       │   ├── navbar.blade.php
│       │   ├── page-header.blade.php
│       │   └── sidebar.blade.php
│       ├── layouts/
│       │   ├── app.blade.php
│       │   └── guest.blade.php
│       ├── dashboard.blade.php
│       └── home.blade.php
├── routes/
│   ├── api.php
│   ├── console.php
│   ├── health.php
│   └── web.php
├── tests/
│   └── Feature/
│       ├── Database/
│       │   ├── ConstraintTest.php
│       │   ├── MigrationTest.php
│       │   ├── RelationshipTest.php
│       │   └── SeederTest.php
│       ├── DashboardTest.php
│       ├── HealthTest.php
│       ├── HomeTest.php
│       └── SecurityHeadersTest.php
├── .dockerignore
├── .env.example
├── .gitignore
├── Dockerfile
├── docker-compose.yml
├── package.json
├── phpunit.xml
├── README.md
└── vite.config.js
```

Setiap modul memiliki direktori `Http/Controllers`, `Http/Requests`, `Models`, `Policies`, `Services`, `Database/Migrations`, `Database/Seeders`, dan `routes`. Lihat `app/Modules/README.md` untuk konvensi.

## Arsitektur Modular

`App\Providers\ModuleServiceProvider` memindai `app/Modules` secara otomatis dan:

- Memuat `routes/web.php` modul dengan middleware `web`.
- Memuat `routes/api.php` modul dengan prefix `/api` dan middleware `api`.
- Memuat migration dari `Database/Migrations`.

Dengan demikian, Sprint 02 dan seterusnya dapat menambahkan domain tanpa mengubah file routing pusat.

## Routes

| Method | URI | Name | Keterangan |
| --- | --- | --- | --- |
| GET | `/` | `home` | Landing page / redirect ke dashboard jika login |
| GET | `/dashboard` | `dashboard` | Dashboard AdminLTE |
| GET | `/health` | `health` | Health check aplikasi + database |
| GET | `/api/v1/health` | `api.v1.health` | Health check API |

`/health` sengaja didaftarkan di luar middleware `web` agar tetap dapat melaporkan status `503` ketika database atau session store bermasalah. Endpoint ini tidak menampilkan kredensial, host, nama user, atau detail error internal.

Contoh respons:

```json
{
    "status": "ok",
    "application": "SIM-SERTI KOMSINDO",
    "version": "1.0.0-sprint02",
    "environment": "local",
    "timestamp": "2026-12-06T08:17:15+07:00",
    "checks": {
        "database": {
            "status": "ok",
            "latency_ms": 39.62
        }
    }
}
```

Jika database tidak tersedia, endpoint mengembalikan HTTP `503` dengan `status: degraded` dan `checks.database.status: error`.

## Docker

### Services

| Service | Image | Peran |
| --- | --- | --- |
| `app` | build dari `Dockerfile` (`php:8.3-fpm-alpine`) | PHP-FPM, Laravel, Composer, migrasi |
| `nginx` | `nginx:1.27-alpine` | Web server, reverse proxy ke PHP-FPM |
| `postgres` | `postgres:16-alpine` | Database utama dan test, persistent volume |
| `assets` | `node:22-alpine` | `npm ci` + `npm run build` satu kali saat startup |
| `node` | `node:22-alpine` | Vite dev server opsional (profile `dev`) |

### Alur startup

1. PostgreSQL start dan lolos `pg_isready`.
2. `assets` membangun aset Vite ke `public/build`.
3. `app` menunggu PostgreSQL, menjalankan migrasi bila `RUN_MIGRATIONS=true`, lalu start PHP-FPM.
4. `nginx` start setelah `app` sehat.
5. Health check Nginx memanggil `/health`.

Tidak ada ketergantungan pada urutan startup yang rapuh: Compose memakai `depends_on` dengan kondisi sehat/selesai, dan entrypoint memiliki retry loop koneksi database.

### Volume

- `pgdata` — data PostgreSQL.
- `vendor` — dependency Composer agar tidak tertimpa bind mount source.
- `storage` — log, cache, session, dan file privat Laravel.

### Keamanan Docker

- Tidak ada password produksi di repository; nilai diambil dari `.env`.
- `.env`, `vendor`, `node_modules`, log, dan build assets tidak masuk image.
- Nginx memblokir dotfile (termasuk `.env`), tidak mengeksekusi PHP dari direktori writable, dan menyembunyikan versi Nginx.
- PHP `expose_php=Off`, `display_errors=Off`.

## Testing

```bash
php artisan test
```

atau di Docker:

```bash
docker compose exec app php artisan test
```

Test menggunakan PostgreSQL (`sim_serti_komsindo_test`), bukan SQLite. `tests/TestCase.php` mematikan resolusi Vite agar test tidak bergantung pada hasil build frontend.

Cakupan test Sprint 01:

- Landing page untuk guest.
- Redirect pengguna terautentikasi ke dashboard.
- Dashboard memakai layout AdminLTE dan menampilkan placeholder modul.
- Health endpoint normal, struktur JSON, timezone `+07:00`, dan tidak membocorkan kredensial.
- Health endpoint mengembalikan `503` saat database tidak tersedia.
- API health endpoint.
- Security headers pada respons web dan health.

**Hasil verifikasi Sprint 01 (lingkungan lokal):**

- `php artisan test`: **11 passed, 68 assertions**.
- `GET /`, `GET /dashboard`, `GET /health`: HTTP 200.
- Lighthouse dashboard: Accessibility 100, Best Practices 100, SEO 100.
- Lighthouse landing page: Accessibility 100, Best Practices 100, SEO 100.
- `php artisan route:list`: 4 route terdaftar.
- Migration bawaan Laravel berhasil di PostgreSQL.
- Build Vite berhasil.

> **Catatan verifikasi:** Docker tidak terpasang pada mesin implementasi Sprint 01 ini, sehingga `docker compose build/up` belum dapat dieksekusi. Konfigurasi Docker telah disusun dan diperiksa secara statis, tetapi harus diverifikasi pada mesin dengan Docker sebelum diterima sebagai lolos uji Docker. Verifikasi fungsional Laravel, PostgreSQL, Vite, dan UI dilakukan langsung menggunakan PHP 8.2.29, PostgreSQL 14.5, dan Node.js 26 yang tersedia di lingkungan tersebut. Runtime Docker tetap PHP 8.3 dan PostgreSQL 16.

## Security Foundation

- CSRF middleware Laravel tetap aktif.
- `SecurityHeaders` middleware menambahkan `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, dan `Cross-Origin-Opener-Policy`. HSTS hanya ditambahkan saat `APP_ENV=production`.
- `.env` diabaikan Git dan tidak dimasukkan ke image Docker.
- Debug detail tidak ditampilkan saat production (`APP_DEBUG=false`).
- Health endpoint hanya mengembalikan status, versi, timestamp, dan latency database.
- Nginx menolak akses ke dotfile dan tidak mengeksekusi PHP dari `storage` atau `bootstrap/cache`.
- Tidak ada kredensial yang ditulis di source code, README, atau file konfigurasi yang di-commit.

## Acceptance Criteria Sprint 01

| Kriteria | Status | Catatan |
| --- | --- | --- |
| Laravel 12 berjalan | ✅ | Diverifikasi lokal |
| Dockerfile tersedia | ✅ | Build belum dieksekusi (Docker tidak tersedia) |
| Docker Compose berjalan tanpa error | ⚠️ | Konfigurasi tersedia, belum dieksekusi |
| PostgreSQL terkoneksi | ✅ | Diverifikasi lokal |
| Nginx melayani aplikasi | ⚠️ | Konfigurasi tersedia, belum dieksekusi |
| AdminLTE 4 terintegrasi | ✅ | Diverifikasi melalui render dan Lighthouse |
| Dashboard awal tampil | ✅ | Diverifikasi HTTP dan browser |
| Struktur modular tersedia | ✅ | 11 modul |
| Environment configuration tersedia | ✅ | `.env.example` |
| Health endpoint berjalan | ✅ | 200 normal, 503 saat DB down |
| Testing berhasil | ✅ | 11 passed, 68 assertions |
| README lengkap | ✅ | Dokumen ini |
| Tidak ada credential sensitif | ✅ | `.env` diabaikan Git |

## Troubleshooting

### `SQLSTATE[08006] connection refused`

Pastikan PostgreSQL berjalan dan `DB_HOST` benar. Di Docker gunakan `postgres`; di host gunakan `127.0.0.1`.

### `could not find driver` untuk PostgreSQL

Aktifkan `pdo_pgsql` dan `pgsql` pada `php.ini`, lalu restart PHP/Nginx.

### `Vite manifest not found`

Jalankan:

```bash
npm install
npm run build
```

Di Docker, pastikan service `assets` selesai tanpa error:

```bash
docker compose logs assets
```

### Port 8080 atau 5433 sudah dipakai

Ubah pada `.env`:

```dotenv
APP_PORT=8081
DB_PORT_HOST=5434
```

lalu jalankan ulang `docker compose up -d`.

### Test gagal karena database test tidak ada

Buat database test:

```sql
CREATE DATABASE sim_serti_komsindo_test OWNER sim_serti_user;
```

Atau reset volume Docker (data akan hilang):

```bash
docker compose down -v
docker compose up -d --build
```

### Perubahan CSS/JS tidak terlihat di Docker

Jalankan ulang build aset:

```bash
docker compose run --rm assets
```

atau untuk mode development gunakan profile `dev` dan Vite dev server.

## Rekomendasi Sprint 02

1. Susun ERD final dan migration PostgreSQL untuk `users`, `mitras`, `tuks`, `assessors`, `schemes`, unit kompetensi, dan entitas pendukung.
2. Terapkan constraint penting sejak awal, terutama `tuks.mitra_id` unik dan foreign key.
3. Tambahkan index untuk kolom filter (`status`, tanggal, `mitra_id`, `tuk_id`, `scheme_id`).
4. Gunakan enum/domain status terpisah untuk pendaftaran, jadwal, asesmen, rekomendasi, keputusan, dan sertifikat.
5. Buat seeder data referensi minimal dan factory untuk pengujian.
6. Tambahkan integration test migration dan constraint database.
7. Verifikasi `docker compose up -d --build`, restart container, dan persistensi data pada mesin dengan Docker sebelum memulai Sprint 02.
8. Siapkan keputusan final mengenai format nomor registrasi, nomor sertifikat, dan masa berlaku sertifikat bersama LSP.

## Lisensi

Proprietary — LSP Komsindo. Seluruh hak dilindungi.
