# Docker dan PostgreSQL: Backup & Restore

Dokumen ini menjelaskan konfigurasi Docker Compose untuk modul Backup & Restore serta langkah aman backup/restore PostgreSQL pada lingkungan Docker.

> **Status verifikasi:** konfigurasi Docker telah ditulis dan ditinjau secara statis, tetapi **belum diverifikasi runtime** pada lingkungan pengembangan ini karena Docker CLI tidak tersedia. Jalankan pemeriksaan pada bagian [Verifikasi di Lingkungan Docker](#verifikasi-di-lingkungan-docker) sebelum mengandalkan prosedur ini di produksi.

## Perubahan Konfigurasi

- **Dockerfile**: image runtime memasang `postgresql16-client` (menyediakan `pg_dump`/`pg_restore` versi 16) dan `tzdata`, serta membuat direktori `storage/app/backups`.
- **docker/php/entrypoint.sh**: memastikan `storage/app/backups` ada dengan izin `0770`.
- **docker-compose.yml**:
  - Environment aplikasi dibagikan melalui anchor `x-app-environment` (termasuk `BACKUP_*`); tidak ada password yang ditulis literal di Compose, `DB_PASSWORD` diwajibkan dari `.env`.
  - Volume `backup_data` di-mount ke `/var/www/html/storage/app/backups` agar arsip tidak hanya berada di layer container dan tidak berada di `public`.
  - Service `app` tetap menjalankan migrasi (bila `RUN_MIGRATIONS=true`).
  - Service `scheduler` menjalankan `php artisan schedule:work` sebagai `www-data` (`su-exec`), menjalankan `backup:run-due` setiap menit dan `backup:prune` harian 03:30 Asia/Jakarta.
  - Service `queue` menjalankan `php artisan queue:work --sleep=3 --tries=1 --timeout=3600` sebagai `www-data` untuk backup/restore besar dan notifikasi queue.
  - Service `scheduler` dan `queue` bergantung pada `app` sehat dan `postgres` sehat, memakai volume yang sama (`backup_data`, `storage`, kode).

## Kompatibilitas PostgreSQL

- Service database memakai `postgres:16-alpine`.
- Aplikasi memasang `postgresql16-client`, sehingga `pg_dump`/`pg_restore` mayor 16 kompatibel dengan server 16.
- Validasi restore menolak backup yang versi PostgreSQL-nya lebih baru dari `pg_restore` klien.
-Untuk server PostgreSQL di luar Docker (mis. 14/16), pastikan `BACKUP_PG_BIN` menunjuk direktori client dengan mayor yang sesuai/lebih baru dari server.

## Variabel Environment Penting

Isi di `.env` (jangan di-commit):

```dotenv
DB_DATABASE=sim_serti_komsindo
DB_USERNAME=sim_serti_user
DB_PASSWORD=<rahasia>
BACKUP_ENCRYPTION_KEY=base64:<32-byte-base64>
BACKUP_DISK=backups
BACKUP_RETENTION_DAILY_DAYS=7
BACKUP_RETENTION_WEEKLY_DAYS=28
BACKUP_RETENTION_MONTHLY_DAYS=365
# Opsional storage eksternal S3-compatible
# BACKUP_EXTERNAL_BUCKET=
# BACKUP_EXTERNAL_ENDPOINT=
# BACKUP_EXTERNAL_KEY=
# BACKUP_EXTERNAL_SECRET=
```

Jangan menuliskan password database pada command line, riwayat shell, Dockerfile, atau file Compose. Aplikasi meneruskan password ke `pg_dump`/`pg_restore` hanya melalui environment proses anak (`PGPASSWORD`).

## Menjalankan Service

```bash
docker compose up -d --build
docker compose ps
docker compose logs -f scheduler queue
```

Jangan gunakan `docker compose down -v` pada prosedur backup/restore karena akan menghapus volume (`pgdata`, `backup_data`, `storage`, `vendor`).

## Backup via Docker

**Cara yang disarankan:** gunakan UI aplikasi (**Backup & Restore → Buat Backup Baru** atau jadwal otomatis). Proses berjalan di container `app`/`queue` dan menulis ke volume `backup_data` (atau disk eksternal).

**Verifikasi manual (opsional) dari host/container** — hanya untuk pemeriksaan, tanpa menulis password di command line:

```bash
# Di dalam container app (password sudah tersedia sebagai env DB_PASSWORD; jangan echo password)
docker compose exec app sh -lc 'pg_dump --version && pg_restore --version && php artisan backup:run-due'
```

Untuk dump manual di luar aplikasi, gunakan file `.pgpass` atau environment sementara, bukan argumen `--password`/`PGPASSWORD=...` yang tercatat di riwayat shell.

## Restore via Docker

1. Pastikan service `app`, `queue`, dan `postgres` sehat.
2. Untuk restore asinkron, set `BACKUP_RESTORE_ASYNC=true` dan pastikan service `queue` berjalan (`docker compose logs queue`).
3. Lakukan prosedur UI [restore-procedure.md](restore-procedure.md) sebagai Superadmin. Aplikasi menjalankan `pg_restore` di dalam container dengan `postgres:16` yang kompatibel, mengaktifkan maintenance mode, dan memverifikasi hasil.
4. Setelah restore, cek `docker compose ps`, `docker compose logs app queue`, dan login aplikasi. Bila restore gagal dan aplikasi masih maintenance, jalankan:

```bash
docker compose exec app php artisan up
```

5. Jangan menghapus/mengganti volume database untuk "memperbaiki" restore. Bila perlu kembali ke kondisi sebelum restore, gunakan safety backup melalui UI.

## Lokasi Arsip dan Keamanan Volume

- Volume `backup_data` dipasang pada `/var/www/html/storage/app/backups`; direktori ini berada di luar `public` dan tidak dilayani nginx (`public` di-mount read-only ke nginx).
- Salin arsip secara berkala ke penyimpanan off-server (S3/disk terpisah) melalui fitur disk eksternal atau proses backup host. Jangan mengandalkan satu volume Docker sebagai satu-satunya salinan.
- Akses volume terbatas pada container aplikasi/scheduler/queue; pertimbangkan enkripsi backup (`BACKUP_ENCRYPTION_KEY` disimpan terpisah dari volume backup).

## Verifikasi di Lingkungan Docker

Jalankan pada mesin yang memiliki Docker:

```bash
docker compose config -q
docker compose up -d --build
docker compose exec app pg_dump --version
docker compose exec app php artisan about
# Buat backup database/full melalui UI atau:
docker compose exec app php artisan backup:run-due
# Periksa file arsip pada volume backup
docker compose exec app ls -lh storage/app/backups
# Simulasikan restore hanya pada stack nonproduksi, lalu:
docker compose logs --tail=100 app queue scheduler
```

Hal yang perlu dipastikan saat verifikasi runtime:

- `docker compose config` valid dan tidak memuat password literal.
- `backup_data` terisi arsip setelah backup dan bertahan setelah `docker compose restart`.
- Scheduler memicu `backup:run-due` dan queue memproses `RunBackupJob`/`ExecuteRestoreJob`.
- Restore pada stack uji berhasil dan aplikasi kembali normal.

Sampai verifikasi tersebut dijalankan, dokumentasikan statusnya sebagai **belum terverifikasi runtime**.
