# Panduan Migration dan Seeder — SIM-SERTI KOMSINDO

Panduan ini berlaku untuk PostgreSQL 16 (Docker) dan PostgreSQL 14+ (pengembangan lokal). Semua migration domain berada di `app/Modules/*/Database/Migrations` dan dimuat otomatis oleh `ModuleServiceProvider`.

## 1. Prasyarat

- PHP 8.3 dengan ekstensi `pdo_pgsql`, `pgsql`, `mbstring`, `intl`, `zip`, `openssl`, `bcmath`, dan `fileinfo`.
- Composer 2.
- PostgreSQL 14+ (disarankan 16).
- Docker Compose v2 jika memakai jalur Docker.

Pastikan `.env` berisi kredensial database. Jangan commit `.env`.

```dotenv
DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=sim_serti_komsindo
DB_USERNAME=sim_serti_user
DB_PASSWORD=ubah_dengan_password_kuat
```

Untuk pengembangan lokal tanpa Docker, gunakan `DB_HOST=127.0.0.1` dan `DB_PORT=5432`.

## 2. Menjalankan Migration

### Dengan Docker Compose

Nama service aplikasi adalah `app`, web server `nginx`, dan database `postgres`.

```bash
docker compose up -d
docker compose ps
docker compose exec app php artisan migrate:status
docker compose exec app php artisan migrate
```

Jika container belum dibuat:

```bash
docker compose up -d --build
```

Migration dijalankan otomatis oleh `docker/php/entrypoint.sh` saat `RUN_MIGRATIONS=true` (default). Perintah manual di atas berguna untuk memeriksa status atau menjalankan migration baru.

### Tanpa Docker

```bash
php artisan migrate:status
php artisan migrate
```

Di Windows dengan beberapa versi PHP, pastikan binary yang dipakai memiliki `pdo_pgsql`:

```powershell
$php = 'C:\laragon\bin\php\php-8.2.29\php.exe'
& $php artisan migrate
```

## 3. Menjalankan Seeder

```bash
docker compose exec app php artisan db:seed
```

Atau seeder tertentu:

```bash
docker compose exec app php artisan db:seed --class=SystemSettingSeeder
docker compose exec app php artisan db:seed --class=DevelopmentDataSeeder
```

Seeder bersifat idempotent (memakai `updateOrCreate`), sehingga aman dijalankan ulang. `DatabaseSeeder` memanggil:

1. `SystemSettingSeeder` — identitas aplikasi dan pengaturan dasar.
2. `DevelopmentDataSeeder` — mitra, TUK, skema, unit, elemen, KUK, instrumen, dan asesor contoh bertanda `DEV`.

Tidak ada akun pengguna default yang dibuat. Provisioning akun dan role menjadi fokus Sprint 04.

## 4. Melihat Status dan Struktur Database

```bash
# Status migration
docker compose exec app php artisan migrate:status

# Ringkasan database
docker compose exec app php artisan db:show

# Daftar tabel
docker compose exec app php artisan db:table --json

# Masuk ke psql
docker compose exec postgres psql -U sim_serti_user -d sim_serti_komsindo
```

Query psql yang berguna:

```sql
\dt
\d+ tuks
\d+ registrations
SELECT conname, contype FROM pg_constraint WHERE conrelid = 'tuks'::regclass;
SELECT indexname, indexdef FROM pg_indexes WHERE tablename = 'tuks';
```

## 5. Rollback

Rollback satu batch terakhir:

```bash
docker compose exec app php artisan migrate:rollback
```

Rollback beberapa langkah:

```bash
docker compose exec app php artisan migrate:rollback --step=5
```

Rollback semua migration:

```bash
docker compose exec app php artisan migrate:reset
```

> **Peringatan:** `migrate:fresh`, `migrate:reset`, dan `db:wipe` menghapus data. Jangan jalankan pada database produksi atau database berisi data penting tanpa persetujuan dan backup.

## 6. Database Pengujian

Pengujian memakai PostgreSQL, bukan SQLite. Konfigurasi ada di `phpunit.xml`:

```xml
<env name="DB_CONNECTION" value="pgsql"/>
<env name="DB_DATABASE" value="sim_serti_komsindo_test"/>
```

Buat database test sekali:

```bash
docker compose exec postgres psql -U sim_serti_user -d postgres \
  -c 'CREATE DATABASE sim_serti_komsindo_test OWNER sim_serti_user;'
```

Jalankan test:

```bash
docker compose exec app php artisan test
```

Laravel `RefreshDatabase` akan menjalankan migration pada database test. Ini aman karena database test terpisah dari database aplikasi.

## 7. Urutan Migration

Migration domain menggunakan nama berurutan `2026_02_01_000001` sampai `2026_02_01_000036`:

| Urutan | Domain | Tabel utama |
| --- | --- | --- |
| 000001–000010 | Organisasi & akses | `mitras`, `tuks`, `assessors`, `assessor_schemes`, kolom organisasi `users` |
| 000003–000007 | Skema & kompetensi | `schemes`, `competency_units`, `competency_elements`, `performance_criteria`, `assessment_instruments` |
| 000011–000017 | Asesi & pendaftaran | `applicants`, `registrations`, APL-01/APL-02, dokumen, verifikasi |
| 000018–000021 | Penjadwalan | `assessment_schedules`, pivot peserta/asesor, kehadiran |
| 000022–000026 | Asesmen | `assessments`, item, bukti, hasil, rekomendasi |
| 000027–000030 | Keputusan & sertifikat | `certification_decisions`, template, sertifikat, verifikasi |
| 000031–000033 | Pembayaran & notifikasi | `payments`, `payment_transactions`, `notifications` |
| 000034–000036 | Audit & sistem | `audit_logs`, `system_settings`, `file_attachments` |

> Catatan: `assessment_instruments` (000007) sengaja dibuat setelah unit/elemen karena mereferensikannya. Urutan ini sudah diuji pada PostgreSQL.

## 8. Troubleshooting

| Gejala | Penyebab umum | Solusi |
| --- | --- | --- |
| `could not find driver` | Ekstensi `pdo_pgsql` tidak aktif | Aktifkan di `php.ini` atau gunakan PHP yang tepat |
| `SQLSTATE[08006]` | PostgreSQL belum berjalan / host salah | Cek `docker compose ps`, `DB_HOST`, port |
| `password authentication failed` | `DB_PASSWORD` tidak cocok | Samakan `.env` dengan service PostgreSQL |
| `relation already exists` | Migration dijalankan dua kali / DB tidak bersih | Cek `migrate:status`, jangan asal `migrate:fresh` |
| `duplicate key ... tuks_mitra_id_unique` | Mencoba membuat TUK kedua untuk mitra | Gunakan TUK yang sudah ada atau mitra lain |
| `certificate ... competent` (LogicException) | Membuat sertifikat dari keputusan belum kompeten | Selesaikan keputusan kompeten terlebih dahulu |

## 9. Checklist Sebelum Deploy

- [ ] `APP_ENV=production`, `APP_DEBUG=false`.
- [ ] `DB_PASSWORD` kuat dan hanya ada di environment/secret.
- [ ] Backup database sebelum migration.
- [ ] Jalankan `php artisan migrate --force`.
- [ ] Jalankan seeder hanya jika memang dibutuhkan (`SystemSettingSeeder`), bukan `DevelopmentDataSeeder`.
- [ ] Periksa `php artisan migrate:status`.
- [ ] Jalankan `php artisan test` pada database test.
