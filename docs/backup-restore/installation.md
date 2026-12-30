# Instalasi dan Persiapan Modul Backup & Restore

## 1. Prasyarat Server

- PHP 8.2+ (image Docker produksi memakai PHP 8.3 FPM Alpine). Ekstensi wajib: `pdo_pgsql`, `pgsql`, `zip`, `openssl`, `mbstring`, `intl`.
- PostgreSQL 14–16 (image Docker: `postgres:16-alpine`).
- Binary PostgreSQL client `pg_dump` dan `pg_restore` sesuai versi server. Pada Docker sudah dipasang `postgresql16-client`.
- Composer dependencies dan aset Vite (Docker build menanganinya).
- Ekstensi PHP `zip` untuk manipulasi arsip backup.

## 2. Langkah Instalasi Lokal (Non-Docker)

1. Pastikan `.env` memiliki koneksi PostgreSQL yang valid:
   ```dotenv
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=sim_serti_komsindo
   DB_USERNAME=...
   DB_PASSWORD=...
   APP_TIMEZONE=Asia/Jakarta
   ```
2. Tentukan lokasi binary PostgreSQL bila tidak ada di `PATH`:
   ```dotenv
   BACKUP_PG_BIN=C:\laragon\bin\postgresql\14\bin
   ```
3. Siapkan kunci enkripsi 32 byte (lihat `encryption-and-key-management.md`) pada environment server, bukan di repository:
   ```dotenv
   BACKUP_ENCRYPTION_KEY=<32-byte-acak-base64>
   ```
4. Jalankan migration secara aditif (JANGAN gunakan `migrate:fresh` pada data pengguna):
   ```bash
   php artisan migrate --force
   ```
   Migration modul terdaftar melalui service provider modul. Migration Sprint 23B membuat `backup_storage_locations` dan menambah/backfill kolom.
5. Seed RBAC agar 16 permission `backup.*` dan role matrix baru tersinkron:
   ```bash
   php artisan db:seed --class=RbacSeeder --force
   ```
6. Pastikan direktori penyimpanan privat tersedia dan dapat ditulis user web:
   ```text
   storage/app/backups  (izin 0770, di luar public/)
   ```
7. Bersihkan cache konfigurasi/view setelah perubahan `.env`:
   ```bash
   php artisan optimize:clear
   ```
8. Jalankan scheduler dan queue worker (cron/systemd atau `schedule:work` dan `queue:work`).

## 3. Instalasi Docker

Lihat `docker-configuration.md`. Singkatnya:

```bash
cp .env.example .env
# isi DB_PASSWORD, BACKUP_ENCRYPTION_KEY, dll.
docker compose up -d --build
```

Service `app` menjalankan migration saat `RUN_MIGRATIONS=true`. Service `scheduler`, `queue`, `nginx`, dan `postgres` disediakan Compose.

## 4. Verifikasi Pasca-Instalasi

```bash
php artisan route:list --path=admin/backup
php artisan schedule:list
php artisan migrate:status
php artisan test tests/Feature/BackupRestore --compact
```

Di UI, login sebagai Superadmin lalu buka `/admin/backup` (alias `/admin/backup-restore`):

1. Pastikan dashboard menampilkan lokasi penyimpanan default dan ringkasan.
2. Buat backup database kecil dan pastikan berstatus `verified` (bila verifikasi otomatis aktif).
3. Unduh arsip melalui tombol ber-otorisasi dan pastikan file berada di `storage/app/backups` (bukan `public`).
4. Pastikan halaman jadwal menampilkan 4 jadwal default.

## 5. Catatan Lingkungan Pengembangan Ini

- Runtime lokal yang terverifikasi: PHP 8.2.29, PostgreSQL lokal, Laravel 12.75.0, `Asia/Jakarta`.
- Docker CLI tidak tersedia pada lingkungan pengembangan ini sehingga instalasi Docker belum diuji runtime; lihat batasan di `docker-configuration.md`.
- Jangan menjalankan `migrate:fresh` pada database pengguna. Untuk pengujian gunakan database uji terisolasi `sim_serti_komsindo_test`.

## 6. Troubleshooting Instalasi

- `pg_dump`/`pg_restore` tidak ditemukan: set `BACKUP_PG_BIN` atau pastikan binary ada di `PATH`.
- Error izin direktori backup: perbaiki kepemilikan `storage/app/backups` ke user PHP-FPM (`www-data` di Docker).
- Permission baru belum muncul: jalankan ulang `RbacSeeder` dan `php artisan permission:cache-reset`.
- Container scheduler/queue tidak berjalan: periksa `docker compose ps` dan log service terkait (bila Docker tersedia).
