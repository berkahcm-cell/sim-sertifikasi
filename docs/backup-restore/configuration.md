# Konfigurasi Backup & Restore

Semua konfigurasi modul berada di `config/sim_serti.php` bagian `backup`, `config/filesystems.php` disk `backups`/`backup_external`/`backup_object`, dan environment `.env`. Jangan menuliskan nilai rahasia ke repository.

## 1. Variabel Environment Utama

| Variabel | Default | Keterangan |
| --- | --- | --- |
| `BACKUP_DISK` | `backups` | Disk default (`backups`, `backup_external`, `backup_object`) |
| `BACKUP_LOCAL_ROOT` | `storage/app/backups` | Root penyimpanan lokal privat, di luar `public` |
| `BACKUP_ENCRYPTION_KEY` | kosong | Kunci AES-256-GCM 32 byte; kosong = opsi enkripsi tidak tersedia |
| `BACKUP_ENCRYPTION_CHUNK_BYTES` | `1048576` | Ukuran chunk enkripsi |
| `BACKUP_PG_BIN` | kosong | Direktori binary `pg_dump`/`pg_restore`; bila kosong dicari di `PATH` dan lokasi umum |
| `BACKUP_PG_TIMEOUT` | `3600` | Timeout proses PostgreSQL (detik) |
| `BACKUP_RETENTION_DAILY_DAYS` | `7` | Retensi backup harian |
| `BACKUP_RETENTION_WEEKLY_DAYS` | `28` | Retensi backup mingguan |
| `BACKUP_RETENTION_MONTHLY_DAYS` | `365` | Retensi backup bulanan |
| `BACKUP_RETENTION_MANUAL_DAYS` | `0` | Retensi manual (`0` = tidak dihapus otomatis) |
| `BACKUP_CAPACITY_WARNING_PERCENT` | `85` | Ambang peringatan kapasitas disk |
| `BACKUP_MIN_FREE_BYTES` | `52428800` | Sisa ruang minimum (50 MB) |
| `BACKUP_MISSED_GRACE_MINUTES` | `15` | Toleransi jadwal terlewat sebelum notifikasi |
| `BACKUP_QUEUE_LARGE_BYTES` | `52428800` | Ambang ukuran backup besar untuk queue |
| `BACKUP_PER_PAGE` | `20` | Jumlah baris per halaman |
| `BACKUP_EMAIL_ENABLED` | `true` | Aktifkan notifikasi email backup |
| `BACKUP_EMAIL_TO` | `d32@alfath.ac.id` | Penerima email (dipisah koma; bisa diatur dari ApplicationSettings) |
| `BACKUP_EMAIL_ATTACH` | `true` | Lampirkan arsip pada email bila memungkinkan |
| `BACKUP_EMAIL_MAX_ATTACHMENT_BYTES` | `20971520` | Batas ukuran lampiran (20 MB) |

## 2. Konfigurasi Restore

| Variabel | Default | Keterangan |
| --- | --- | --- |
| `BACKUP_RESTORE_AUTH_TTL` | `10` | Masa berlaku otorisasi re-auth restore (menit) |
| `BACKUP_RESTORE_REASON_MIN_LENGTH` | `10` | Panjang minimal alasan restore |
| `BACKUP_RESTORE_MAINTENANCE` | `true` | Aktifkan maintenance mode selama restore |
| `BACKUP_RESTORE_CONNECTION` | kosong | Koneksi database khusus restore (opsional) |
| `BACKUP_RESTORE_TARGET_DATABASE` | kosong | Pin nama database target restore (opsional) |
| `BACKUP_RESTORE_ALLOWED_ENVIRONMENTS` | `production` | Daftar environment target yang diizinkan, dipisah koma |
| `BACKUP_RESTORE_MAX_FILES` | `10000` | Batas jumlah file saat restore file/full |
| `BACKUP_RESTORE_MAX_UNCOMPRESSED_BYTES` | `2147483648` | Batas total ukuran hasil ekstraksi (2 GB) |
| `BACKUP_RESTORE_MAX_COMPRESSION_RATIO` | `200` | Batas rasio kompresi (deteksi archive bomb) |
| `BACKUP_SAFETY_BACKUP_ENABLED` | `true` | Buat safety backup sebelum restore |
| `BACKUP_RESTORE_ASYNC` | `false` | Jalankan restore via queue worker |

Contoh pembatasan ketat untuk staging:

```dotenv
APP_ENV=staging
BACKUP_RESTORE_ALLOWED_ENVIRONMENTS=staging
BACKUP_RESTORE_TARGET_DATABASE=sim_serti_komsindo_staging
BACKUP_RESTORE_CONNECTION=pgsql_staging
```

Validasi target dilakukan dua lapis: UI hanya menampilkan environment yang diizinkan, dan server menolak nilai lain di controller serta `RestoreService`.

## 3. Penyimpanan Eksternal (S3-compatible)

| Variabel | Keterangan |
| --- | --- |
| `BACKUP_EXTERNAL_BUCKET`, `BACKUP_EXTERNAL_ENDPOINT`, `BACKUP_EXTERNAL_KEY`, `BACKUP_EXTERNAL_SECRET`, `BACKUP_EXTERNAL_REGION` | Disk `backup_external` |
| `BACKUP_OBJECT_*` | Disk `backup_object` (lihat `config/filesystems.php`) |

Kredensial tidak boleh ditulis di Compose/repo; gunakan `.env` atau secret manager.

## 4. Lokasi Penyimpanan Default

Migration Sprint 23B membuat entitas `Local Backup Storage` di tabel `backup_storage_locations`:

- `driver`: `local`
- `configuration.disk`: `backups`
- `configuration.visibility`: `private`
- `enabled`: `true`, `is_default`: `true`

Pengaturan lokasi dapat diubah lewat menu **Pengaturan Penyimpanan Backup** (`backup.manage_storage`).

## 5. Konfigurasi Retensi

Retensi tersimpan di `system_settings` dan dapat diubah di menu **Pengaturan Retensi**. Default: harian 7 hari, mingguan 28 hari, bulanan 365 hari, manual 0 (tidak dihapus otomatis). Perubahan retensi menyinkronkan jadwal terkait.

## 6. Konfigurasi Jadwal

- Zona waktu: `Asia/Jakarta` (tetap pada `sim_serti.backup.timezone`).
- Scheduler Laravel: `backup:run-due` tiap menit, `backup:prune` harian 03:30 WIB.
- Jadwal default di-seed: Database Harian 01:00 (7 hari), Full Mingguan Minggu 02:00 (28 hari), Full Bulanan tanggal 1 03:00 (365 hari), Backup Akhir Bulan hari terakhir 23:00 (365 hari).

## 7. Konfigurasi Email/Notifikasi

- Notifikasi in-app dikirim ke pengguna ber-permission terkait (viewer/managers).
- Email dikirim melalui `BackupNotificationService` bila diaktifkan; penerima mengikuti `BACKUP_EMAIL_TO` atau pengaturan aplikasi.
- Lampiran arsip hanya disertakan jika ukurannya di bawah `BACKUP_EMAIL_MAX_ATTACHMENT_BYTES`; jika lebih besar, email dikirim tanpa lampiran dengan catatan.
