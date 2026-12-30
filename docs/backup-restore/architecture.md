# Arsitektur Teknis Backup & Restore (Sprint 23B)

## 1. Komponen Utama

| Komponen | Lokasi | Tanggung jawab |
| --- | --- | --- |
| Migration awal | `app/Modules/BackupRestore/Database/Migrations/2026_12_27_000001_create_backup_restore_tables.php` | Tabel dasar `backup_records`, `backup_schedules`, `restore_histories` |
| Migration Sprint 23B | `app/Modules/BackupRestore/Database/Migrations/2026_12_30_000001_extend_backup_restore_for_sprint_23b.php` | `backup_storage_locations`, kolom baru, backfill, lokasi default |
| Model | `Models/BackupRecord.php`, `BackupSchedule.php`, `RestoreHistory.php`, `BackupStorageLocation.php` | Relasi, cast, hook metadata/status/kode |
| Enum | `Enums/BackupStatus.php`, `BackupType.php`, `RestoreStatus.php`, `BackupFrequency.php`, `VerificationStatus.php` | Status, jenis backup, pemetaan permission |
| Controller | `Http/Controllers/{Dashboard,Backup,Restore,Schedule,Retention,Storage}Controller.php` | HTTP, validasi request, otorisasi policy, respons |
| Policy | `Policies/BackupPolicy.php` | Otorisasi granular dan restore berbasis record |
| Routing | `routes/web.php` | Dua prefix route: `/admin/backup-restore` dan `/admin/backup` |
| BackupService | `Services/BackupService.php` | Orkestrasi pembuatan, eksekusi, manifest, checksum, enkripsi, verifikasi, audit, notifikasi, dispatch job |
| DatabaseBackupService | `Services/DatabaseBackupService.php` | `pg_dump --format=custom`, `pg_restore`, file password sementara, validasi kompatibilitas client |
| FileBackupService | `Services/FileBackupService.php` | Pengarsipan file, ekstraksi aman dan restore file ter-staging |
| RestoreService | `Services/RestoreService.php` | Preflight, safety backup, maintenance mode, lock, eksekusi restore database/file/full, verifikasi pasca-restore |
| BackupVerifierService | `Services/BackupVerifierService.php` | Verifikasi checksum/manifest/komponen, status `corrupted` |
| BackupEncryptionService | `Services/BackupEncryptionService.php` | Enkripsi/dekripsi streaming AES-256-GCM |
| BackupStorageService | `Services/BackupStorageService.php` | Disk privat, statistik kapasitas, health check |
| BackupSchedulerService | `Services/BackupSchedulerService.php` | Perhitungan `next_run_at`, lock, eksekusi jadwal jatuh tempo, notifikasi jadwal terlewat/gagal |
| RetentionService | `Services/RetentionService.php` | Pembersihan berdasarkan retensi dengan perlindungan backup |
| BackupNotificationService | `Services/BackupNotificationService.php` | Notifikasi database + email (opsional) |
| Console | `Console/Commands/RunDueBackupsCommand.php`, `PruneBackupsCommand.php` | `backup:run-due`, `backup:prune` |

## 2. Alur Backup

1. Pengguna/penjadwal memanggil `BackupService::create()` lalu `BackupService::run()`.
2. Record `backup_records` dibuat dengan UUID, kode `BK-*`, scope, metadata storage, status `pending`.
3. Status menjadi `running`; lock backup diambil (mencegah duplikasi).
4. Sesuai jenis:
   - `database`: `pg_dump --format=custom` ke `database.dump`.
   - `file`: paket ZIP file dari `source_roots`.
   - `full`: gabungan `database.dump`, `files.zip`, `manifest.json`.
5. Manifest dan checksum SHA-256 dihitung.
6. Bila enkripsi diminta, paket dienkripsi AES-256-GCM (`.zip.enc`) dan plaintext dihapus.
7. Paket disimpan ke disk privat melalui `BackupStorageService`; kolom `archive_*`, `checksum_sha256`, `encryption_enabled`, `encryption_version`, `duration_seconds`, dan status diisi.
8. Verifikasi otomatis (bila diaktifkan) memeriksa checksum/manifest/komponen; kegagalan menandai `corrupted` dan mengirim notifikasi.
9. Audit log dan notifikasi sukses/gagal dibuat.

## 3. Alur Restore

1. **Daftar**: hanya backup usable (`completed`/`verified`) yang ditampilkan.
2. **Tinjau**: `preflight()` memeriksa keberadaan arsip, checksum, manifest, komposisi, versi aplikasi/database, kompatibilitas `pg_restore`, dan kapabilitas target (fallback checksum).
3. **Otorisasi ulang**: Superadmin memasukkan password saat ini, alasan (min. 10 karakter), dan `target_environment`; server memvalidasi environment terhadap `restore_allowed_environments`.
4. **Konfirmasi**: halaman konfirmasi akhir; eksekusi hanya via `POST /restore/{id}/eksekusi`.
5. **Eksekusi** (`RestoreService::execute()`):
   - Validasi ulang environment target dan backup dapat direstore.
   - Ambil lock restore global (`Cache::lock`) dan cegah restore aktif lain.
   - Maintenance mode (bila `restore_maintenance=true`).
   - Safety backup otomatis sebelum menimpa (bila `safety_backup_enabled=true`).
   - Penyiapan direktori sementara, dekripsi bila perlu, verifikasi checksum.
   - Restore database (`pg_restore` ke database target) dan/atau file (ekstraksi ke staging, validasi keamanan, lalu penyalinan ke target).
   - Verifikasi pasca-restore (koneksi `select 1`, jumlah file, metadata).
   - Status riwayat `completed`/`failed`, audit log, notifikasi; maintenance mode dimatikan dan lock dilepas di `finally`.

## 4. Skema Data

### `backup_storage_locations`
`id`, `name` (unik), `driver`, `configuration` (jsonb), `enabled`, `is_default`, timestamps. Seed default: `Local Backup Storage`, disk `backups`, visibility `private`.

### `backup_records` (kolom Sprint 23B)
`backup_code`, `backup_scope`, `storage_location_id`, `archive_path`, `archive_filename`, `archive_size`, `checksum_sha256`, `encryption_enabled`, `encryption_version`, `database_name`, `database_version`, `application_version`, `duration_seconds`, `triggered_by`, `schedule_id`, `created_by`, `verified_at`, `verification_message`, `retention_days`, `is_protected`, `metadata`, `deleted_at`.

### `backup_schedules` (kolom Sprint 23B)
`schedule_time`, `enabled`, `storage_location_id`, `retention_daily`, `retention_weekly`, `retention_monthly`, `notification_emails` (bila ada), `last_run_at`, `next_run_at`.

### `restore_histories` (kolom Sprint 23B)
`restore_code`, `target_environment`, `approved_by`, `duration_seconds`, `safety_backup_id`, `verification_result`, `error_message`, `started_at`, `completed_at`.

## 5. Keamanan Lapisan

- Autentikasi + role internal (`superadmin|admin_lsp|direktur`) di grup route.
- Middleware permission granular (OR pipe) + pengecekan policy di controller.
- `backup.manage` bertindak sebagai wildcard.
- Restore hanya Superadmin dan hanya jenis backup yang permission-nya dimiliki.
- CSRF pada semua request perubahan; restore tidak pernah `GET`.
- Audit log untuk aksi penting (create, verify, delete, restore, retensi, jadwal, storage, unduh).
- Penyimpanan privat di luar `public`; akses unduh melalui controller ber-otorisasi.
