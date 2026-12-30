# Prosedur Restore Data (Sprint 23B)

Restore memulihkan data dari backup berstatus **usable** (`completed`/`verified`). Restore hanya dapat dilakukan oleh **Superadmin** yang memiliki permission sesuai jenis backup, melalui autentikasi ulang dan konfirmasi eksplisit. Restore tidak pernah dijalankan melalui `GET`.

> **Peringatan:** Restore menimpa database dan/atau file setelah waktu backup. Semua perubahan setelah backup akan hilang kecuali sudah tercakup safety backup. Pahami dampaknya dan pastikan backup valid.

## 1. Jenis Restore dan Permission

| Jenis backup | `restore_type` | Permission (selain `backup.manage`) |
| --- | --- | --- |
| Database | `database` | `backup.restore_database` |
| File | `file` | `backup.restore_files` |
| Full | `full` | `backup.restore_full` |

Aturan otorisasi:

- Pengguna harus memiliki role `superadmin`.
- Policy `restore` memeriksa `$backupRecord->backup_type` dan mencocokkannya dengan permission di atas; `backup.manage` diterima sebagai wildcard.
- Route memiliki middleware permission gabungan, tetapi controller tetap memanggil `Gate::authorize('restore', $backupRecord)` untuk otorisasi per-record.

## 2. Prasyarat

- Backup berstatus `completed` atau `verified`, tidak `corrupted`/`expired`/`deleted`.
- Checksum dan manifest valid (preflight).
- Environment target termasuk dalam `BACKUP_RESTORE_ALLOWED_ENVIRONMENTS`.
- Bila `BACKUP_RESTORE_TARGET_DATABASE` diisi, database koneksi target harus sama persis dengan nilai tersebut.
- `pg_restore` tersedia dan kompatibel dengan versi PostgreSQL backup.
- Tidak ada proses restore lain yang `pending`/`running`.

## 3. Alur UI

1. Buka **Restore Data** (`GET /admin/backup/restore`). Daftar menampilkan backup database, file, dan full yang usable beserta preflight.
2. Pilih **Tinjau Restore** (`GET /admin/backup/restore/{id}`). Halaman menampilkan manifest, checksum (fallback `checksum_sha256`), kompatibilitas versi, dampak per jenis backup, dan form otorisasi.
3. Isi:
   - **Target Environment** (hanya pilihan yang diizinkan konfigurasi).
   - **Alasan Restore** (minimal 10 karakter default).
   - **Password saat ini** untuk autentikasi ulang.
   - Centang konfirmasi eksplisit risiko.
4. Kirim `POST /admin/backup/restore/{id}/otorisasi`. Server memvalidasi password, backup, preflight, dan environment; sesi otorisasi disimpan dengan token acak dan TTL (`BACKUP_RESTORE_AUTH_TTL`, default 10 menit).
5. Halaman **Konfirmasi Akhir** (`GET /admin/backup/restore/{id}/konfirmasi`) menampilkan ringkasan termasuk target environment. Tekan tombol konfirmasi untuk mengirim `POST /admin/backup/restore/{id}/eksekusi` dengan token otorisasi.
6. Token dihapus dari sesi setelah dipakai (sekali pakai). Jika kedaluwarsa atau tidak cocok, ulangi otorisasi.
7. Pantau status pada **Riwayat Restore** (`GET /admin/backup/riwayat-restore`).

## 4. Tahapan Eksekusi Server

`RestoreService::execute()` melakukan:

1. Lock global `backup:restore:execute` (mencegah restore paralel) dan pemeriksaan restore aktif.
2. Validasi ulang status record dan `target_environment` terhadap konfigurasi.
3. Pemeriksaan pra-restore (`BackupVerifierService::inspect`) atas arsip, checksum, manifest.
4. **Safety backup** otomatis (default aktif) dengan jenis yang sesuai backup yang direstore (database/file/full), diverifikasi, dan ditandai `is_protected`; disimpan di `safety_backup_id`/`pre_restore_backup_id`. Jika safety backup gagal, restore dibatalkan.
5. Snapshot metadata database (untuk database/full) agar metadata restore tetap sinkron setelah restore.
6. Unduh arsip ke direktori sementara, verifikasi checksum, dekripsi bila terenkripsi.
7. Ekstrak komponen (`database.dump`, `files.zip`) ke direktori sementara.
8. Aktifkan maintenance mode (`php artisan down --secret=...`) bila `BACKUP_RESTORE_MAINTENANCE=true`.
9. Restore file (jika termasuk): ekstraksi `files.zip` ke area staging dengan validasi keamanan, lalu penyalinan ke root target.
10. Restore database (jika termasuk): `pg_restore` ke database target, lalu sinkronisasi metadata.
11. Verifikasi pasca-restore: koneksi database (`select 1`), jumlah file yang dipulihkan sesuai manifest, hasil dicatat di `verification_result`.
12. Status `completed`, durasi, audit log `restore.completed`, notifikasi `restore.success`; atau status `failed`, `error_message`, audit `restore.failed`, notifikasi `restore.failed`.
13. `finally`: matikan maintenance mode, hapus direktori sementara, lepas lock.

Jika `BACKUP_RESTORE_ASYNC=true` dan queue bukan `sync`/`null`, eksekusi di-dispatch ke `ExecuteRestoreJob` dan pengguna memantau Riwayat Restore.

## 5. Keamanan Restore File

`FileBackupService::restoreArchive()` menolak:

- Path traversal (`../`, absolute path di luar root).
- Symlink (terdeteksi dari atribut eksternal ZIP Unix).
- Archive bomb: rasio kompresi melebihi `BACKUP_RESTORE_MAX_COMPRESSION_RATIO` (default 200).
- Total ukuran terekstrak melebihi `BACKUP_RESTORE_MAX_UNCOMPRESSED_BYTES` (default 2 GB).
- Jumlah file melebihi `BACKUP_RESTORE_MAX_FILES` (default 10000).

Ekstraksi dilakukan ke direktori staging terisolasi; file baru disalin ke target setelah seluruh validasi lolos. Database tidak disentuh pada restore file.

## 6. Praktik Aman

- Lakukan restore pada lingkungan nonproduksi terisolasi terlebih dahulu untuk menguji prosedur.
- Jangan menjalankan restore saat jam sibuk; umumkan maintenance bila perlu.
- Pastikan safety backup tersedia dan ruang disk cukup (minimal sebesar data saat ini + arsip backup).
- Jangan menonaktifkan `safety_backup_enabled` di produksi kecuali keadaan darurat yang disetujui.
- Jangan menghapus volume database atau menjalankan `docker compose down -v` sebagai langkah pemulihan.
- Setelah restore, periksa login, data kunci, file dokumen, dan log aplikasi.

## 7. Pemulihan Jika Restore Gagal

1. Status riwayat menjadi `failed` dan `error_message` berisi ringkasan error yang sudah disanitasi.
2. Aplikasi dikembalikan dari maintenance mode oleh `finally`.
3. Jika safety backup berhasil dibuat (`safety_backup_id`), pertimbangkan restore dari safety backup tersebut melalui alur yang sama.
4. Jika database target rusak dan tidak dapat diakses, lakukan pemulihan manual menggunakan `pg_restore` dari safety backup/arsip dengan bantuan DBA, lalu perbaiki penyebab kegagalan sebelum mencoba ulang.
