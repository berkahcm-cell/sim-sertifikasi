# Audit Proyek — Sprint 23B Backup & Restore

Dokumen ini merangkum hasil audit modul Backup & Restore sebelum dan sesudah pengerasan Sprint 23B.

## 1. Lingkungan Audit

| Item | Nilai |
| --- | --- |
| Aplikasi | SIM-SERTI KOMSINDO (Laravel 12.75.0) |
| Runtime lokal | PHP 8.2.29 (`C:\laragon\bin\php\php-8.2.29\php.exe`) |
| Database | PostgreSQL, koneksi `pgsql`; database uji `sim_serti_komsindo_test` |
| Queue / Cache | `database` |
| Zona waktu | `Asia/Jakarta` |
| Locale | `id` |
| Docker CLI lokal | Tidak tersedia (`docker` tidak dikenali) |
| Target Docker | PHP 8.3 FPM Alpine, PostgreSQL 16 Alpine |

Catatan: spesifikasi Sprint 23B menyebut PHP 8.3/Docker. Runtime lokal yang tersedia adalah PHP 8.2.29, sedangkan `Dockerfile` menargetkan PHP 8.3. Semua pengujian lokal dijalankan pada PHP 8.2.29. Verifikasi runtime Docker belum dapat dilakukan karena Docker CLI tidak tersedia; konfigurasi Docker hanya diverifikasi secara statis.

## 2. Kondisi Awal Modul (Sprint 23A)

Modul awal memiliki:

- Tabel `backup_records`, `backup_schedules`, `restore_histories`.
- 28 route backup di `/admin/backup-restore`.
- Layanan backup database (`pg_dump` custom format), file, full, enkripsi AES-256-GCM, checksum SHA-256, manifest, verifikasi, retensi, jadwal, notifikasi, dan restore database/full.
- Scheduler `backup:run-due` setiap menit dan `backup:prune` harian 03:30 WIB.
- 10 permission `backup.*` dengan Admin LSP masih dapat membuat/mengunduh backup.

## 3. Temuan dan Perbaikan Sprint 23B

| Area | Temuan | Perbaikan |
| --- | --- | --- |
| Katalog permission | Belum granular per jenis backup; restore hanya satu permission | 16 permission `backup.*` termasuk `create_database/files/full`, `restore_database/files/full`, `manage`, `view_history`, `manage_storage` |
| Role matrix | Admin LSP masih dapat membuat/mengunduh backup | Admin LSP dan Direktur hanya monitoring (`backup.view`, `backup.view_history`); role lain tidak mendapat permission backup |
| Alias route | Hanya `/admin/backup-restore` | Ditambah alias `/admin/backup` dengan nama route `admin.backup.*`; route lama tetap untuk kompatibilitas |
| Skema | Belum ada tabel lokasi penyimpanan dan kolom metadata Sprint 23B | Migration aditif `2026_12_30_000001_extend_backup_restore_for_sprint_23b.php` membuat `backup_storage_locations` dan menambah/backfill kolom pada tiga tabel lama |
| Lokasi penyimpanan | Konfigurasi disk tersebar, belum ada entitas lokasi default | Lokasi default `Local Backup Storage` (driver `local`, disk `backups`, visibilitas `private`) di-seed migration |
| Restore file | Belum ada restore file mandiri | `RestoreService` dan `FileBackupService` mendukung restore `file` dengan staging terisolasi, validasi path, symlink, rasio kompresi, jumlah file, dan ukuran |
| Keamanan arsip | Ekstraksi ZIP belum memvalidasi traversal/symlink/archive bomb secara eksplisit | Validasi ketat sebelum ekstraksi + batas `restore_max_files`, `restore_max_uncompressed_bytes`, `restore_max_compression_ratio` |
| Target restore | Belum ada validasi environment target dan database target | Validasi `restore_allowed_environments` (default `production`) dan pin opsional `restore_target_database` |
| Kredensial PostgreSQL | Password DB berpotensi berada di environment proses anak | Menggunakan file `PGPASSFILE` sementara dengan izin ketat, menghapus `PGPASSWORD` dari environment anak, membersihkan file di `finally` |
| Otorisasi restore | Restore hanya berbasis permission global | `Gate::authorize('restore', $backupRecord)` memeriksa Superadmin + permission sesuai jenis backup (`backup.manage` sebagai wildcard) |
| Status backup | Belum membedakan backup rusak/kedaluwarsa | `BackupStatus` diperluas: `pending`, `running`, `verifying`, `completed`, `verified`, `failed`, `corrupted`, `expired`, `deleted` |
| Detail backup | Belum ada halaman detail/manifest | Route `history.show` dan view `show.blade.php` |
| Notifikasi | Belum ada notifikasi verifikasi sukses, jadwal gagal, retensi | Ditambah `verificationSucceeded`, `scheduleFailed`, `retentionPruned`; perbaikan pembentukan URL route berdampingan |
| UI | Tombol/aksi belum granular; statistik dashboard terbatas | Navigasi, kartu menu, tabel, dan aksi disesuaikan permission; statistik corrupted/jadwal/restore/penyimpanan ditambah |
| Dokumentasi | README masih Sprint 23A, permission lama | README dan dokumen operasional Sprint 23B diperbarui |

## 4. Kompatibilitas Data

Migration bersifat aditif:

- Tidak menghapus tabel/kolom lama.
- Kolom baru diisi/backfill dari data yang ada.
- Model tetap mempertahankan kolom Sprint 23A (`backup_type`, `status`, `storage_disk`, `storage_path`, `checksum`, `file_size`, `verification_status`, `restore_type`, dan lain-lain) melalui accessor/append atau sinkronisasi saat pembuatan record.
- Route dan nama route lama `/admin/backup-restore` tetap tersedia.

## 5. Risiko dan Batasan Tersisa

1. **Verifikasi Docker runtime belum dilakukan** karena Docker CLI tidak tersedia. Konfigurasi Compose, Dockerfile, entrypoint, dan Nginx telah ditinjau statis.
2. **Perbedaan versi PHP lokal (8.2.29) vs image (8.3)**. Pengujian lokal lulus di 8.2.29; pengujian ulang di container PHP 8.3 disarankan saat Docker tersedia.
3. **Restore bersifat destruktif** dan menimpa data setelah waktu backup. Kontrol yang tersedia: khusus Superadmin, permission granular, autentikasi ulang, konfirmasi akhir POST, safety backup, maintenance mode, lock, preflight checksum/manifest, audit log, dan riwayat restore.
4. **Kunci enkripsi di luar arsip**: kehilangan `BACKUP_ENCRYPTION_KEY` membuat arsip terenkripsi tidak dapat dipulihkan. Kunci harus disimpan di secret manager/offline terpisah.
5. **Penyimpanan lokal tidak off-site**: salinan off-server tetap diperlukan untuk disaster recovery.

## 6. Ringkasan Verifikasi

- `Sprint23BBackupHardeningTest`: 7 tes lulus (89 assertion), mencakup skema/lokasi default, metadata record, konfigurasi privat, restore file tanpa mengubah database, penolakan environment target, keamanan arsip ZIP, permission restore granular, serta notifikasi verifikasi/jadwal/retensi.
- Lint PHP seluruh file modul dan tes: bersih.
- Status pengujian lengkap suite BackupRestore dirujuk pada `testing-report.md`.
