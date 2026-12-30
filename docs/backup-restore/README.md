# Modul Backup & Restore (Sprint 23B)

Dokumentasi operasional modul **Backup & Restore** pada SIM-SERTI KOMSINDO. Modul berada di menu **Pengaturan Aplikasi → Backup & Restore** dan dapat diakses melalui `/admin/backup` (alias kompatibilitas: `/admin/backup-restore`).

## 1. Ringkasan Fitur

- Backup **Database** (PostgreSQL `pg_dump --format=custom`), **File** (ZIP storage aplikasi), dan **Full** (database + file + manifest).
- Manifest dan checksum SHA-256 per komponen/paket, status verifikasi, deteksi `corrupted`.
- Enkripsi opsional **AES-256-GCM** dengan kunci di environment terpisah.
- Penyimpanan privat (`storage/app/backups`) dengan lokasi penyimpanan terkelola (`backup_storage_locations`).
- Jadwal otomatis (harian/mingguan/bulanan/akhir bulan) dengan lock anti-overlap, notifikasi, dan retensi.
- Restore **database, file, dan full** ter-staging: khusus Superadmin, autentikasi ulang, konfirmasi akhir POST, safety backup, maintenance mode, validasi target environment/database, validasi keamanan arsip, verifikasi pasca-restore, audit log.
- RBAC granular 16 permission `backup.*`; Admin LSP/Direktur hanya monitoring.

## 2. Layar dan Permission

| Layar | Route utama | Permission |
| --- | --- | --- |
| Dashboard Backup | `GET /admin/backup` | `backup.view` / `backup.manage` |
| Buat Backup Baru | `GET/POST /admin/backup/buat` | `backup.create`, `backup.create_database`, `backup.create_files`, `backup.create_full`, atau `backup.manage` (sesuai jenis) |
| Riwayat Backup | `GET /admin/backup/riwayat` | `backup.view_history` / `backup.manage` |
| Detail Backup | `GET /admin/backup/riwayat/{id}` | `backup.view`, `backup.view_history`, atau `backup.manage` |
| Unduh Backup | `GET /admin/backup/riwayat/{id}/unduh` | `backup.download` / `backup.manage` |
| Verifikasi Backup | `GET /admin/backup/verifikasi` | `backup.verify` / `backup.manage` |
| Jadwal Backup | `/admin/backup/jadwal` | `backup.manage_schedule` / `backup.manage` |
| Pengaturan Retensi | `/admin/backup/retensi` | `backup.manage_retention` / `backup.manage` |
| Restore Data | `/admin/backup/restore` | Superadmin + `backup.restore_database`, `backup.restore_files`, `backup.restore_full`, atau `backup.manage` (sesuai jenis backup) |
| Riwayat Restore | `GET /admin/backup/riwayat-restore` | `backup.view_history` / `backup.manage` |
| Penyimpanan Backup | `/admin/backup/penyimpanan` | `backup.manage_storage` / `backup.manage` |

Seluruh aksi perubahan memakai `POST`/`PUT`/`DELETE` dengan CSRF. Restore tidak pernah dieksekusi melalui `GET`.

## 3. Role Matrix Backup

| Role | Permission |
| --- | --- |
| Superadmin | Seluruh 16 permission `backup.*` |
| Admin LSP | `backup.view`, `backup.view_history` |
| Direktur | `backup.view`, `backup.view_history` |
| Role lain | Tidak ada |

## 4. Jenis Backup

- **Database** — `pg_dump --format=custom` ke `database.dump`, dipulihkan dengan `pg_restore`.
- **File** — arsip ZIP file dari `storage/app/private` dan `storage/app/public`, mengecualikan folder backup, `storage/framework`, `storage/logs`, cache/temp, `public`, `node_modules`, `.git`.
- **Full** — ZIP berisi `database.dump`, `files.zip`, dan `manifest.json` dengan checksum SHA-256 per komponen dan paket.

Status backup: `pending`, `running`, `verifying`, `completed`, `verified`, `failed`, `corrupted`, `expired`, `deleted`.

## 5. Perintah Artisan

```bash
php artisan backup:run-due   # dijadwalkan setiap menit (Asia/Jakarta) oleh scheduler
php artisan backup:prune     # dijadwalkan harian 03:30 (Asia/Jakarta)
```

Pastikan scheduler (`php artisan schedule:work`, cron `schedule:run`, atau service `scheduler` Docker) dan queue worker (`php artisan queue:work` atau service `queue`) berjalan.

## 6. Variabel Lingkungan Penting

| Variabel | Default | Keterangan |
| --- | --- | --- |
| `BACKUP_DISK` | `backups` | Disk default (`backups`, `backup_external`, `backup_object`) |
| `BACKUP_LOCAL_ROOT` | `storage/app/backups` | Root penyimpanan lokal privat di luar `public` |
| `BACKUP_ENCRYPTION_KEY` | kosong | Kunci AES-256-GCM 32 byte; wajib untuk enkripsi |
| `BACKUP_PG_BIN` | kosong | Direktori binary PostgreSQL (`pg_dump`, `pg_restore`, `pg_ctl`) |
| `BACKUP_RETENTION_DAILY_DAYS` | `7` | Retensi harian |
| `BACKUP_RETENTION_WEEKLY_DAYS` | `28` | Retensi mingguan |
| `BACKUP_RETENTION_MONTHLY_DAYS` | `365` | Retensi bulanan |
| `BACKUP_RETENTION_MANUAL_DAYS` | `0` | Retensi manual (`0` = tidak dihapus otomatis) |
| `BACKUP_RESTORE_ALLOWED_ENVIRONMENTS` | `production` | Environment target restore yang diizinkan (pisah koma) |
| `BACKUP_RESTORE_TARGET_DATABASE` | kosong | Pin nama database target restore (opsional) |
| `BACKUP_RESTORE_MAX_FILES` | `10000` | Batas jumlah file restore file/full |
| `BACKUP_RESTORE_MAX_UNCOMPRESSED_BYTES` | `2147483648` | Batas ukuran hasil ekstraksi (2 GB) |
| `BACKUP_RESTORE_MAX_COMPRESSION_RATIO` | `200` | Batas rasio kompresi (archive bomb) |
| `BACKUP_SAFETY_BACKUP_ENABLED` | `true` | Safety backup sebelum restore |
| `BACKUP_RESTORE_AUTH_TTL` | `10` | TTL otorisasi re-auth restore (menit) |
| `BACKUP_RESTORE_MAINTENANCE` | `true` | Maintenance mode selama restore |
| `BACKUP_RESTORE_ASYNC` | `false` | Jalankan restore via queue worker |

Detail lengkap ada di `configuration.md`.

## 7. Panduan Dokumentasi Sprint 23B

- [Audit Proyek](project-audit.md)
- [Arsitektur](architecture.md)
- [Instalasi](installation.md)
- [Konfigurasi](configuration.md)
- [Prosedur Backup](backup-procedure.md)
- [Prosedur Restore](restore-procedure.md)
- [Enkripsi dan Manajemen Kunci](encryption-and-key-management.md)
- [Kebijakan Retensi](retention-policy.md)
- [Rencana Pemulihan Bencana](disaster-recovery.md)
- [Konfigurasi Docker](docker-configuration.md)
- [Keamanan](security.md)
- [Troubleshooting](troubleshooting.md)
- [Laporan Pengujian](testing-report.md)

## 8. Dokumen Referensi Tambahan (Sprint 23A)

Dokumen berikut dipertahankan sebagai referensi teknis tambahan dan sebagian masih menggunakan penamaan/permission Sprint 23A:

- [Arsitektur Backup (23A)](backup-architecture.md)
- [Backup Database (23A)](database-backup.md)
- [Backup File (23A)](file-backup.md)
- [Full Backup (23A)](full-backup.md)
- [Jadwal Otomatis (23A)](automated-schedule.md)
- [Enkripsi dan Keamanan (23A)](encryption-and-security.md)
- [Docker & PostgreSQL (23A)](docker-postgresql-backup.md)
- [Laporan Pengujian Restore (23A)](restore-testing-report.md)

## 9. Batasan Verifikasi

- Pengujian lokal dijalankan pada PHP 8.2.29 dengan PostgreSQL lokal dan database uji `sim_serti_komsindo_test`.
- Docker CLI tidak tersedia pada lingkungan pengembangan ini; konfigurasi Docker (PHP 8.3) diverifikasi secara statis dan belum diuji runtime. Lihat `docker-configuration.md` dan `testing-report.md`.
- Jangan menjalankan `migrate:fresh` pada data pengguna dan jangan menjalankan `docker compose down -v`.
