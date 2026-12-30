# Kebijakan Retensi Backup (Sprint 23B)

Retensi menentukan berapa lama backup disimpan sebelum dihapus otomatis. Pengaturan disimpan di `system_settings` dan dapat diubah melalui **Backup & Restore → Pengaturan Retensi** (`/admin/backup/retensi`, permission `backup.manage_retention` atau `backup.manage`).

## 1. Default Retensi

| Kategori | Variabel lingkungan | Default |
| --- | --- | --- |
| Harian | `BACKUP_RETENTION_DAILY_DAYS` | 7 hari |
| Mingguan | `BACKUP_RETENTION_WEEKLY_DAYS` | 28 hari |
| Bulanan | `BACKUP_RETENTION_MONTHLY_DAYS` | 365 hari |
| Manual | `BACKUP_RETENTION_MANUAL_DAYS` | 0 (tidak dihapus otomatis) |

Nilai `0` pada retensi manual berarti backup manual tidak dihapus otomatis oleh `backup:prune`.

## 2. Aturan Perlindungan

`RetentionService::prune()` tidak pernah menghapus backup yang:

- `is_protected = true` (diproteksi manual atau safety backup).
- Sedang aktif/dalam proses (`pending`, `running`, `verifying`).
- Merupakan backup valid terakhir yang tersisa.
- Belum melewati masa retensi sesuai jenisnya.

Backup yang kedaluwarsa ditandai status `expired` sebelum file dihapus, lalu status menjadi `deleted` (soft delete/penghapusan arsip) dan audit log dicatat. Backup berstatus `corrupted` dan `expired` juga termasuk kandidat pembersihan bila memenuhi ketentuan retensi.

## 3. Penjadwalan

- `backup:prune` dijadwalkan harian pukul **03:30 Asia/Jakarta** oleh Laravel Scheduler (`routes/console.php`), dengan `withoutOverlapping(30)`.
- Dapat dijalankan manual:

```bash
php artisan backup:prune
```

atau melalui tombol **Jalankan Retensi** di UI (`POST /admin/backup/retensi/jalankan`).

## 4. Notifikasi dan Audit

- Setiap eksekusi retensi dicatat di audit log (`backup.retention.run`).
- Bila ada backup dihapus/dilewati, notifikasi `backup.retention_pruned` dikirim ke pengguna ber-permission backup.
- Perubahan pengaturan retensi melalui UI juga diaudit dan menyinkronkan jadwal terkait.

## 5. Praktik Operasional

- Sesuaikan retensi dengan kebijakan arsip organisasi dan kapasitas penyimpanan.
- Pastikan backup kritikal diproteksi (`is_protected`) sebelum periode retensi berakhir.
- Simpan salinan off-server secara berkala; retensi lokal tidak melindungi dari kehilangan server.
- Pantau kapasitas melalui dashboard/penyimpanan backup; ambang peringatan default 85%.
