# Konfigurasi Docker untuk Backup & Restore

> **Status verifikasi:** konfigurasi Docker telah ditulis dan ditinjau secara **statis**, tetapi **belum diverifikasi runtime** pada lingkungan pengembangan ini karena Docker CLI tidak tersedia (`docker` tidak dikenali). Lakukan verifikasi pada lingkungan Docker sebelum mengandalkan prosedur ini di produksi.

## 1. File Terkait

- `Dockerfile`: multi-stage (assets, vendor, runtime PHP 8.3 FPM Alpine). Runtime memasang `postgresql16-client` (`pg_dump`/`pg_restore`), `su-exec`, `tzdata`, dan membuat `storage/app/backups`.
- `docker/php/entrypoint.sh`: membuat direktori storage termasuk `storage/app/backups` dengan izin `0770`; menjalankan migration bila `RUN_MIGRATIONS=true`; caching Laravel di produksi.
- `docker/php/php.ini`: timezone `Asia/Jakarta`, `memory_limit=256M`, upload 20M, ekstensi zip/opcache.
- `docker/nginx/default.conf`: root `public`, menolak hidden file dan eksekusi PHP di `storage`/`bootstrap/cache`.
- `docker/postgres/init/01-create-test-database.sh`: membuat database uji terisolasi.
- `docker-compose.yml`: orkestrasi service.

## 2. Service Docker Compose

| Service | Image / Build | Peran | Catatan Backup & Restore |
| --- | --- | --- | --- |
| `app` | build `Dockerfile` target `runtime` | PHP-FPM aplikasi | Menjalankan migration bila `RUN_MIGRATIONS=true`; mount volume `backup_data` |
| `scheduler` | image aplikasi | `schedule:work` | Menjalankan `backup:run-due` tiap menit dan `backup:prune` harian 03:30 WIB |
| `queue` | image aplikasi | `queue:work --sleep=3 --tries=1 --timeout=3600` | Memproses job backup/restore besar dan notifikasi |
| `nginx` | `nginx:1.27-alpine` | Reverse proxy web | Hanya `public/` yang di-serve; `storage/app/backups` tidak terekspos |
| `postgres` | `postgres:16-alpine` | Database | Volume `pgdata`; port host default `5433` |
| `assets` | `node:22-alpine` | One-shot build aset | Menyelesaikan `npm run build` sebelum app start |
| `node` (profil `dev`) | `node:22-alpine` | Vite dev server opsional | Profil `dev` |

## 3. Volume

| Volume | Mount | Fungsi |
| --- | --- | --- |
| `pgdata` | `/var/lib/postgresql/data` | Data PostgreSQL — **jangan dihapus** |
| `storage` | `/var/www/html/storage` | Storage Laravel |
| `backup_data` | `/var/www/html/storage/app/backups` | Arsip backup privat, dipakai bersama `app`, `scheduler`, `queue` |
| `vendor` | `/var/www/html/vendor` | Dependensi Composer |

Semua service aplikasi berbagi anchor `x-app-environment` dan `x-app-volumes` sehingga `BACKUP_*` dan path volume backup konsisten.

## 4. Environment Penting di Compose

- `DB_PASSWORD` wajib dari `.env` (`${DB_PASSWORD:?Set DB_PASSWORD in .env}`); tidak ada password literal di Compose.
- `BACKUP_DISK`, `BACKUP_ENCRYPTION_KEY`, `BACKUP_RETENTION_*`, `BACKUP_EXTERNAL_*` diteruskan dari `.env`.
- `BACKUP_PG_BIN` dapat dikosongkan karena `pg_dump`/`pg_restore` tersedia di `PATH` image runtime.
- Untuk restore target terbatas, tambahkan `BACKUP_RESTORE_ALLOWED_ENVIRONMENTS`, `BACKUP_RESTORE_TARGET_DATABASE`, `BACKUP_RESTORE_CONNECTION` bila diperlukan.

## 5. Perintah Aman

```bash
docker compose up -d --build
docker compose ps
docker compose logs --tail=100 app scheduler queue
docker compose exec app php artisan migrate:status
docker compose exec app php artisan route:list --path=admin/backup
docker compose exec app php artisan schedule:list
```

Backup manual melalui UI/Artisan di container:

```bash
docker compose exec -u www-data app php artisan backup:run-due
docker compose exec -u www-data app php artisan backup:prune
```

> **Larangan:** jangan menjalankan `docker compose down -v` atau menghapus volume `pgdata`/`backup_data`, karena akan menghapus data dan arsip backup.

## 6. Checklist Verifikasi Saat Docker Tersedia

1. `docker compose build` sukses (PHP 8.3, ekstensi zip/pgsql, `postgresql16-client`).
2. `docker compose up -d` sehat: `app`, `postgres`, `nginx` healthy; `scheduler` dan `queue` berjalan.
3. `docker compose exec app php -v` menunjukkan PHP 8.3.
4. Buat backup database dari UI; file muncul di volume `backup_data` dan tidak dapat diakses via URL publik.
5. Scheduler menjalankan `backup:run-due` dan `backup:prune` sesuai jadwal WIB.
6. Queue worker memproses job dan notifikasi.
7. Simulasi restore pada database/lingkungan nonproduksi terisolasi.
8. Setelah verifikasi, catat hasil pada `testing-report.md`.

## 7. Batasan Verifikasi Lokal

Pada lingkungan pengembangan Sprint 23B, Docker CLI tidak tersedia sehingga poin-poin pada bagian 6 **belum dijalankan**. Semua pengujian otomatis dijalankan pada PHP 8.2.29 lokal dengan PostgreSQL lokal. Image Docker menargetkan PHP 8.3; perbedaan versi ini dicatat sebagai batasan.
