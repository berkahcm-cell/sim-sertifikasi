# Kebijakan Retensi Backup

Retensi menentukan berapa lama backup disimpan sebelum dihapus otomatis. Pengaturan disimpan di `system_settings` dan dapat diubah melalui **Backup & Restore → Pengaturan Retensi**.

## Default

| Kategori | Variabel lingkungan | Default |
| --- | --- | --- |
| Harian | `BACKUP_RETENTION_DAILY_DAYS` | 7 hari |
| Mingguan | `BACKUP_RETENTION_WEEKLY_DAYS` | 4 minggu (28 hari) |
| Bulanan | `BACKUP_RETENTION_MONTHLY_DAYS` | 12 bulan (365 hari) |
| Manual | `BACKUP_RETENTION_MANUAL_DAYS` | 0 (tidak dihapus otomatis) |

Batas validasi UI: harian/mingguan/bulanan 1–3650 hari; manual 0–3650 hari.

## Penentuan Umur Backup

Saat retensi dijalankan, umur dihitung dari `completed_at` (fallback `created_at`) terhadap `now() - retention_days`:

1. Bila record memiliki `retention_days` tersimpan (backup manual atau salinan jadwal saat backup dibuat), nilai itu yang dipakai.
2. Bila `null` dan trigger `scheduled` dengan jadwal terkait, memakai `retention_days` jadwal.
3. Bila trigger `safety`, memakai `daily_days` (minimal 1).
4. Selain itu memakai `manual_days`.

Backup berstatus `pending`/`running` tidak disentuh. Backup `failed` yang sudah kedaluwarsa dapat dihapus.

## Perlindungan Wajib

Retensi **tidak pernah** menghapus backup yang:

- **Protected** (`is_protected = true`) — termasuk safety backup sebelum restore yang otomatis ditandai protected.
- **Sedang dipakai restore aktif** — direferensikan oleh `restore_histories` berstatus `pending`/`running` sebagai `backup_record_id` atau `pre_restore_backup_id`.
- **Satu-satunya backup valid terakhir** — record `completed`/`verified` dengan verifikasi `pending`/`verified` tidak dihapus bila jumlah backup valid ≤ 1.
- Belum kedaluwarsa.

Setiap penghapusan otomatis dicatat ke audit log dengan aksi `retention.delete` dan metadata non-rahasia (UUID, nama, jenis, disk, ukuran, status). Ringkasan eksekusi dicatat `backup.retention.run` bila ada yang dihapus.

## Eksekusi

- Otomatis: `php artisan backup:prune` terjadwal harian 03:30 WIB (dapat juga dipicu dari tombol **Jalankan Retensi Sekarang** oleh Superadmin dengan `backup.manage_retention`).
- Menghapus record (soft delete) sekaligus file arsip dan sidecar manifest dari disk.
- Mengubah pengaturan retensi menyinkronkan `retention_days` pada jadwal dengan frekuensi `daily`, `weekly`, `monthly` dan dicatat `backup.retention.update`.

## Hapus Manual

Superadmin dengan `backup.delete` dapat menghapus backup dari Riwayat Backup, dengan syarat:

- mengetik nama backup sebagai konfirmasi (`confirm_name` harus sama dengan `backup_name`);
- backup tidak protected;
- tidak sedang dipakai restore aktif;
- bukan satu-satunya backup valid terakhir;
- tidak berstatus `pending`/`running`.

Hapus manual dicatat sebagai `backup.delete`; proteksi/pelepasan proteksi dicatat `backup.protect`/`backup.unprotect`.

## Praktik yang Disarankan

- Simpan salinan off-server (disk eksternal/S3) untuk backup bulanan atau safety backup penting sebelum retensi berjalan.
- Jangan menandai semua backup sebagai protected tanpa meninjau kapasitas penyimpanan.
- Tinjau backup `failed` dan kapasitas penyimpanan pada Dashboard Backup secara berkala.

## Pengujian

`BackupRetentionTest` memverifikasi default 7/28/365/0, pembersihan backup kedaluwarsa, perlindungan protected/restore aktif/backup valid terakhir, larangan hapus manual, konfirmasi nama, toggle proteksi, sinkronisasi retensi ke jadwal, serta audit log.
