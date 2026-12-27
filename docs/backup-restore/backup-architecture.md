# Arsitektur Modul Backup & Restore

## Komponen

| Komponen | Lokasi | Tanggung jawab |
| --- | --- | --- |
| Migration | `app/Modules/BackupRestore/Database/Migrations/2026_12_27_000001_create_backup_restore_tables.php` | Tabel `backup_records`, `backup_schedules`, `restore_histories`. Aditif, tidak menghapus data. |
| Model | `app/Modules/BackupRestore/Models/*` | `BackupRecord` (soft delete), `BackupSchedule`, `RestoreHistory`. |
| Controller | `app/Modules/BackupRestore/Http/Controllers/*` | 6 controller: Dashboard, Backup, Restore, Schedule, Retention, Storage. |
| Policy | `app/Modules/BackupRestore/Policies/BackupPolicy.php` | Otorisasi granular permission `backup.*`; restore hanya Superadmin. |
| BackupService | `Services/BackupService.php` | Orkestrasi create/run, manifest, packaging, checksum, enkripsi, verifikasi, audit, notifikasi, dispatch `RunBackupJob`. |
| DatabaseBackupService | `Services/DatabaseBackupService.php` | `pg_dump` custom format dan `pg_restore` melalui Symfony `Process` array argumen. Password via environment anak `PGPASSWORD`, tidak pernah di argumen/command line. |
| FileBackupService | `Services/FileBackupService.php` | Arsip ZIP file aplikasi dan ekstraksi restore dengan proteksi path traversal. |
| BackupVerifierService | `Services/BackupVerifierService.php` | Pemeriksaan checksum file, manifest, komponen, kompatibilitas versi aplikasi/PostgreSQL, dekripsi uji. |
| BackupEncryptionService | `Services/BackupEncryptionService.php` | AES-256-GCM per chunk dengan header `SBR1`, nonce unik per file. |
| BackupStorageService | `Services/BackupStorageService.php` | Validasi disk whitelist, status koneksi/kapasitas, statistik, transfer file. |
| BackupSettingsService | `Services/BackupSettingsService.php` | Pengaturan retensi dan penyimpanan di `system_settings`. |
| BackupSchedulerService | `Services/BackupSchedulerService.php` | Perhitungan `next_run_at` (Asia/Jakarta) dan eksekusi jadwal jatuh tempo. |
| RetentionService | `Services/RetentionService.php` | Pembersihan retensi, proteksi, larangan hapus backup valid terakhir/aktif restore, hapus manual. |
| RestoreService | `Services/RestoreService.php` | Preflight, safety backup, snapshot metadata, maintenance mode, restore DB+file, verifikasi pasca-restore, audit. |
| BackupNotificationService | `Services/BackupNotificationService.php` | Notifikasi melalui modul Notification, tanpa rahasia/isi backup. |
| Job | `Jobs/RunBackupJob.php`, `Jobs/ExecuteRestoreJob.php` | Eksekusi backup/restore asinkron di queue. |
| Command | `Console/Commands/RunDueBackupsCommand.php`, `PruneBackupsCommand.php` | `backup:run-due`, `backup:prune`. |
| View | `resources/views/backup-restore/*` | 11 Blade view (9 layar + partial). |

## Alur Backup

1. Pengguna mengisi formulir: nama, jenis, deskripsi, lokasi penyimpanan (whitelist disk), enkripsi, verifikasi otomatis.
2. `BackupService::create` memvalidasi disk, memeriksa ketersediaan binary PostgreSQL dan kunci enkripsi bila dipilih, membuat record `pending` dengan UUID, lalu mencatat audit `backup.create`.
3. Bila queue tersedia dan backup besar (estimasi ≥ `BACKUP_QUEUE_LARGE_BYTES`, default 50 MB) atau opsi queue dipilih, `RunBackupJob` di-dispatch. Bila tidak, `BackupService::run` dijalankan sinkron.
4. `run` mengubah status `running`, membuat dump database dan/atau arsip file di direktori sementara, menyusun manifest, membungkus paket ZIP, memverifikasi checksum internal, mengenkripsi bila diminta, menulis arsip + sidecar manifest ke disk, menghitung checksum SHA-256 file akhir.
5. Bila `verify_after`, `BackupVerifierService` memverifikasi arsip tersimpan dan mengubah status menjadi `verified` (atau `failed` bila verifikasi gagal). Audit `backup.verify.success`/`backup.verify.failed`, `backup.completed`/`backup.failed`, dan notifikasi dikirim.

## Alur Restore

1. `GET /restore` dan `GET /restore/{record}` hanya menampilkan informasi, ringkasan dampak, dan hasil preflight (manifest, checksum, kompatibilitas). Tidak ada perubahan data pada `GET`.
2. `POST /restore/{record}/otorisasi`: hanya Superadmin, wajib password saat ini (`Hash::check`), alasan minimal 10 karakter, dan checkbox konfirmasi. Preflight harus valid. Sistem menyimpan token otorisasi sekali pakai di session dengan TTL `BACKUP_RESTORE_AUTH_TTL` menit.
3. `GET /restore/{record}/konfirmasi`: menampilkan ulang peringatan kehilangan data; memeriksa token masih valid.
4. `POST /restore/{record}/eksekusi`: memerlukan token sekali pakai, menolak bila ada restore aktif/duplikat, membuat `restore_histories` berstatus `pending`, lalu menjalankan `ExecuteRestoreJob` (bila `BACKUP_RESTORE_ASYNC` dan queue non-sync) atau `RestoreService::execute` sinkron.
5. `RestoreService::execute` mengambil lock cache `backup:restore:execute`, memvalidasi ulang preflight, membuat safety backup (protected, terverifikasi) bila diaktifkan, mengambil snapshot tabel metadata, mengaktifkan maintenance mode, menjalankan `pg_restore --clean --if-exists --no-owner --no-privileges --single-transaction --exit-on-error`, memulihkan snapshot metadata target, mengekstrak file (full), melakukan verifikasi pasca-restore (koneksi DB, jumlah user/migrasi, jumlah file), mematikan maintenance mode di blok `finally`, mencatat audit dan notifikasi.

## Tabel Metadata

- `backup_records`: UUID, nama, jenis, disk/path, ukuran, checksum, status, verifikasi, enkripsi, manifest path, versi aplikasi/PostgreSQL, trigger (`manual`, `scheduled`, `safety`), jadwal terkait, retensi, status proteksi, pembuat, waktu mulai/selesai/verifikasi, pesan error, soft delete.
- `backup_schedules`: nama, jenis, frekuensi (`daily`, `weekly`, `monthly`, `manual`), waktu eksekusi, hari, retensi, disk, enkripsi, verifikasi, notifikasi, aktif, `last_run_at`, `next_run_at`, pembuat.
- `restore_histories`: backup terkait, jenis restore (`database`, `full`), pemohon, alasan, status, safety backup, hasil verifikasi (JSON), pesan error, mulai/selesai.

Tidak ada password, kunci enkripsi, atau isi backup yang disimpan pada tabel riwayat.

## Status

- Backup: `pending` → `running` → `completed` → `verified`; atau `failed`.
- Verifikasi: `pending`, `verified`, `failed`.
- Restore: `pending`, `running`, `completed`, `failed`.

## Penyimpanan

- `backups` (lokal privat): `storage/app/backups`, di luar `public`.
- `backup_external` dan `backup_object`: S3-compatible melalui Laravel Filesystem, aktif bila bucket/key/secret tersedia.
- Rekomendasi salinan off-server ditampilkan pada layar Pengaturan Penyimpanan; modul tidak mengklaim telah menyalin otomatis kecuali pengguna memilih disk eksternal.
