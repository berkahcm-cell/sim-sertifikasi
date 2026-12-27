# Modul Backup & Restore (Sprint 23A)

Dokumentasi operasional modul **Backup & Restore** pada SIM-SERTI KOMSINDO. Modul berada di menu **Pengaturan Aplikasi → Backup & Restore** dan hanya dapat diakses oleh role internal (`superadmin`, `admin_lsp`, `direktur`) sesuai permission `backup.*`.

## Layar

| Layar | Route | Permission utama |
| --- | --- | --- |
| Dashboard Backup | `GET /admin/backup-restore` | `backup.view` |
| Buat Backup Baru | `GET/POST /admin/backup-restore/buat` | `backup.create` |
| Riwayat Backup | `GET /admin/backup-restore/riwayat` | `backup.view_history` |
| Jadwal Backup Otomatis | `/admin/backup-restore/jadwal` | `backup.manage_schedule` |
| Restore Data | `/admin/backup-restore/restore` | `backup.restore` (Superadmin) |
| Verifikasi Backup | `/admin/backup-restore/verifikasi` | `backup.verify` |
| Pengaturan Retensi | `/admin/backup-restore/retensi` | `backup.manage_retention` |
| Riwayat Restore | `GET /admin/backup-restore/riwayat-restore` | `backup.view_history` |
| Pengaturan Penyimpanan Backup | `/admin/backup-restore/penyimpanan` | `backup.manage_storage` |

Seluruh aksi perubahan memakai `POST`, `PUT`, atau `DELETE` dengan CSRF. Restore tidak pernah dieksekusi melalui `GET`.

## Jenis Backup

- **Database** — `pg_dump` format custom PostgreSQL (`database.dump`) yang dapat dipulihkan dengan `pg_restore`.
- **File** — arsip ZIP file aplikasi pada root yang dikonfigurasi (`storage/app/private`, `storage/app/public`), mengecualikan folder backup, cache, temp, log, `public`, `node_modules`, dan `.git`.
- **Full** — paket ZIP berisi `database.dump` + `files.zip` + `manifest.json` dengan checksum SHA-256 per komponen dan checksum paket.

Setiap backup memiliki UUID unik, manifest, checksum, status (`pending`, `running`, `completed`, `failed`, `verified`), metadata, dan audit log.

## Konfigurasi Lingkungan

| Variabel | Default | Keterangan |
| --- | --- | --- |
| `BACKUP_DISK` | `backups` | Disk default (`backups`, `backup_external`, `backup_object`). |
| `BACKUP_LOCAL_ROOT` | `storage/app/backups` | Direktori lokal privat di luar `public`. |
| `BACKUP_ENCRYPTION_KEY` | kosong | Kunci AES-256-GCM (32 byte base64/hex/mentah). Wajib untuk enkripsi; jangan disimpan bersama arsip. |
| `BACKUP_ENCRYPTION_CHUNK_BYTES` | `1048576` | Ukuran blok enkripsi. |
| `BACKUP_PG_BIN` | kosong | Direktori binary PostgreSQL (`pg_dump`, `pg_restore`, `pg_ctl`). Bila kosong dicari di `PATH` lalu lokasi umum (Laragon, Program Files, `/usr/lib/postgresql/*/bin`). |
| `BACKUP_RETENTION_DAILY_DAYS` | `7` | Retensi harian. |
| `BACKUP_RETENTION_WEEKLY_DAYS` | `28` | Retensi mingguan. |
| `BACKUP_RETENTION_MONTHLY_DAYS` | `365` | Retensi bulanan. |
| `BACKUP_RETENTION_MANUAL_DAYS` | `0` | Retensi manual (`0` = tidak dihapus otomatis). |
| `BACKUP_CAPACITY_WARNING_PERCENT` | `85` | Ambang peringatan kapasitas. |
| `BACKUP_EXTERNAL_*` | kosong | Kredensial S3-compatible untuk `backup_external`. |
| `BACKUP_OBJECT_*` | kosong | Kredensial S3-compatible untuk `backup_object`. |
| `BACKUP_MISSED_GRACE_MINUTES` | `15` | Toleransi jadwal terlewat sebelum notifikasi. |
| `BACKUP_RESTORE_AUTH_TTL` | `10` | Masa berlaku otorisasi restore (menit). |
| `BACKUP_RESTORE_ASYNC` | `false` | Jalankan restore melalui queue worker. |
| `BACKUP_SAFETY_BACKUP_ENABLED` | `true` | Buat safety backup sebelum restore. |

## Perintah Artisan

```bash
php artisan backup:run-due     # dijadwalkan setiap menit (Asia/Jakarta)
php artisan backup:prune       # dijadwalkan harian 03:30 (Asia/Jakarta)
```

Pastikan scheduler berjalan (`php artisan schedule:work`, cron `schedule:run`, atau service `scheduler` pada Docker Compose) dan queue worker aktif (`php artisan queue:work` atau service `queue`) agar backup/restore besar dan notifikasi queue terproses.

## Panduan Dokumentasi

- [Arsitektur Backup](backup-architecture.md)
- [Backup Database](database-backup.md)
- [Backup File](file-backup.md)
- [Full Backup](full-backup.md)
- [Jadwal Otomatis](automated-schedule.md)
- [Kebijakan Retensi](retention-policy.md)
- [Enkripsi dan Keamanan](encryption-and-security.md)
- [Prosedur Restore](restore-procedure.md)
- [Rencana Pemulihan Bencana](disaster-recovery-plan.md)
- [Docker & PostgreSQL](docker-postgresql-backup.md)
- [Laporan Pengujian Restore](restore-testing-report.md)
