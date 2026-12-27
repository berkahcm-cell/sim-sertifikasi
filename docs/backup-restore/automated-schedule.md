# Jadwal Backup Otomatis

Jadwal backup disimpan pada tabel `backup_schedules` dan dijalankan oleh Laravel Scheduler. Seluruh waktu memakai zona waktu **Asia/Jakarta (WIB)**.

## Jadwal Default (Seeder/Migration)

| Nama | Jenis | Frekuensi | Waktu WIB | Retensi |
| --- | --- | --- | --- | --- |
| Backup Database Harian | Database | Harian | 01:00 | 7 hari |
| Full Backup Mingguan | Full | Mingguan (Minggu) | 02:00 | 28 hari |
| Full Backup Bulanan | Full | Bulanan (tanggal 1) | 03:00 | 365 hari |

Frekuensi yang didukung: `daily`, `weekly`, `monthly`, dan `manual` (tanpa jadwal otomatis). Untuk `weekly`, `day_of_week` 0 = Minggu … 6 = Sabtu. Untuk `monthly`, `day_of_month` 1–31; bila bulan lebih pendek, tanggal di-clamp ke hari terakhir bulan tersebut.

## Pengelolaan Jadwal

Superadmin dengan permission `backup.manage_schedule` dapat:

- membuat, mengubah, mengaktifkan/menonaktifkan, menghapus jadwal;
- menjalankan jadwal secara manual (**Jalankan Sekarang**), yang membuat backup dengan trigger `manual` dan mengaitkan `backup_schedule_id`;
- melihat riwayat eksekusi terbaru per jadwal, `last_run_at`, dan `next_run_at`.

Mengubah/menonaktifkan jadwal menghitung ulang `next_run_at`; jadwal nonaktif memiliki `next_run_at = null`. Semua aksi dicatat ke audit log (`backup.schedule.create`, `.update`, `.activate`, `.deactivate`, `.run_now`, `.delete`). Menghapus jadwal tidak menghapus riwayat backup; `backup_schedule_id` pada record menjadi `null`.

## Eksekusi oleh Scheduler

`routes/console.php`:

```php
Schedule::command('backup:run-due')->everyMinute()->timezone('Asia/Jakarta')->withoutOverlapping(30);
Schedule::command('backup:prune')->dailyAt('03:30')->timezone('Asia/Jakarta')->withoutOverlapping(30);
```

`backup:run-due` memanggil `BackupSchedulerService::runDue()`:

1. Mengambil lock cache agar tidak ada eksekusi ganda.
2. Untuk setiap jadwal aktif dengan `next_run_at <= sekarang`:
   - bila keterlambatan melebihi `BACKUP_MISSED_GRACE_MINUTES` (default 15 menit), mengirim notifikasi `backup.schedule_missed` terlebih dahulu;
   - membuat backup sesuai jenis/disk/enkripsi/verifikasi/retensi jadwal dengan trigger `scheduled`;
   - memperbarui `last_run_at` dan menghitung `next_run_at` berikutnya.
3. Kegagalan satu jadwal tidak menghentikan jadwal lain dan tercatat pada record backup (`failed`) serta notifikasi.

## Prasyarat Produksi

Scheduler harus benar-benar berjalan:

- **Docker Compose:** service `scheduler` menjalankan `php artisan schedule:work`.
- **Server biasa:** cron `* * * * * cd /path/app && php artisan schedule:run >> /dev/null 2>&1`, atau `php artisan schedule:work` di bawah process supervisor.
- **Queue:** bila `QUEUE_CONNECTION` bukan `sync`, jalankan `php artisan queue:work` (Docker: service `queue`) agar `RunBackupJob`/`ExecuteRestoreJob` dan notifikasi queue terproses.

## Pengujian

`BackupScheduleAutomationTest` memverifikasi jadwal default, perhitungan `next_run_at` (harian, mingguan, bulanan, clamp tanggal 31, manual), eksekusi otomatis, notifikasi jadwal terlewat, serta CRUD/toggle/run-now/hapus via HTTP dan audit log.
