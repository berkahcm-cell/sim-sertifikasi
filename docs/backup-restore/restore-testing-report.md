# Laporan Pengujian dan Simulasi Restore

**Tanggal pengujian:** 27 Desember 2026
**Lingkungan:** Windows 11, Laragon, PHP 8.2.29, PostgreSQL 14.5 lokal, Laravel 12, PHPUnit 11.5.58
**Database pengujian:** `sim_serti_komsindo_test` (RefreshDatabase) untuk feature test; cluster PostgreSQL sementara terisolasi untuk simulasi restore.

## Ringkasan Hasil

| Suite | Cakupan | Hasil |
| --- | --- | --- |
| `BackupCreationTest` | Backup database/file/full, manifest, checksum, enkripsi, deteksi korupsi, verifikasi manual, penolakan disk tidak dikenal, unduhan/audit | Lulus (7 tes) |
| `BackupAccessSecurityTest` | Matriks permission/role, 9 layar, sidebar, penolakan non-Superadmin, re-auth, konfirmasi, POST-only, token sekali pakai/kedaluwarsa, blokir restore aktif, penolakan checksum mismatch | Lulus |
| `BackupScheduleAutomationTest` | Jadwal default, `next_run_at` (harian/mingguan/bulanan/clamp/manual), eksekusi otomatis, notifikasi jadwal terlewat, CRUD/toggle/run-now/hapus + audit | Lulus (5 tes) |
| `BackupRetentionTest` | Default 7/28/365/0, pembersihan kedaluwarsa, perlindungan protected/restore aktif/backup valid terakhir, larangan hapus manual, konfirmasi nama, toggle proteksi, sinkronisasi jadwal, audit | Lulus (6 tes) |
| `BackupStorageTest` | Status disk lokal/eksternal, statistik/agregat, layar penyimpanan, update pengaturan/uji koneksi/audit, validasi disk | Lulus (3 tes) |
| `RestoreSimulationTest` | Simulasi full restore database+file terisolasi dengan enkripsi, safety backup, verifikasi konsistensi, audit/notifikasi tanpa rahasia | Lulus (1 tes, 60 asersi) |
| `AssessmentAdministrationRbacTest` | Regresi jumlah katalog/permission role setelah penambahan 10 permission backup | Lulus (1 tes, 175 asersi) |

Total suite `tests/Feature/BackupRestore`: **25 tes, 551 asersi, lulus** (dijalankan ulang setelah perbaikan terakhir).

## Simulasi Restore Nonproduksi

Tes `RestoreSimulationTest::test_nonproduction_full_restore_restores_database_and_files_with_safety_backup_and_verification` menjalankan simulasi berikut tanpa menyentuh database pengembangan/produksi:

1. Menjalankan cluster PostgreSQL sementara (`initdb -A trust`) pada direktori temp dan port acak; membuat database `simserti_source` dan `simserti_target`.
2. Menjalankan migrasi aplikasi pada `simserti_source`, menambah pengguna contoh, serta menyiapkan file pada root file uji.
3. Mengatur `BACKUP_SOURCE_CONNECTION=sim_source` dan `BACKUP_RESTORE_CONNECTION=sim_target`, membuat **full backup terenkripsi** dari database + file sumber.
4. Mengubah database sumber (rename pengguna, tambah pengguna) dan file sumber (ubah isi, hapus file nested) setelah backup.
5. Menjalankan `RestoreService::execute` ke `simserti_target` + root file uji.
6. Memverifikasi:
   - status restore `completed`, `verification_result.ok = true`, koneksi DB, jumlah user/migrasi, jumlah file restored = expected, konsistensi file `ok`;
   - database target berisi kondisi saat backup (1 pengguna, nama/email awal; pengguna pasca-backup tidak ada), sedangkan database sumber tetap utuh dengan perubahan pasca-backup;
   - file yang diubah/dihapus kembali ke kondisi backup;
   - safety backup dibuat, `trigger_type = safety`, `is_protected = true`, status `verified`, file tersimpan;
   - metadata internal target dipulihkan dari snapshot pra-restore (target staging kosong → tabel `backup_schedules` tetap 0, bukan menimpa metadata sumber);
   - maintenance mode tidak aktif setelah selesai;
   - audit `restore.start`, `restore.safety_backup`, `restore.completed` tercatat; notifikasi `restore.started` dan `restore.success` terkirim;
   - tidak ada password database, kunci enkripsi, atau data password pengguna pada riwayat restore, safety backup, notifikasi, dan audit log.
7. Menghentikan cluster sementara dan membersihkan direktori temp di `tearDown()`.

**Keterbatasan simulasi:** simulasi memakai PostgreSQL 14.5 lokal (bukan PostgreSQL 16), koneksi `-A trust` tanpa password (karena role lokal tidak memiliki hak `CREATEDB`), dan dijalankan pada satu host pengembangan. Simulasi ini membuktikan alur restore full database+file, enkripsi, safety backup, dan verifikasi konsistensi, tetapi **bukan** pengganti uji restore pada server staging/produksi yang sebenarnya.

## Yang Belum Diverifikasi (Blocker Jujur)

| Area | Status | Alasan / tindak lanjut |
| --- | --- | --- |
| Restore full ke server **staging** terpisah | **Belum dijalankan / terblokir** | Server staging tidak tersedia pada lingkungan ini. Simulasi terisolasi di atas menjadi bukti pengganti sementara. Jalankan prosedur [restore-procedure.md](restore-procedure.md) di staging sebelum go-live. |
| Verifikasi runtime **Docker Compose** (service `app`, `scheduler`, `queue`, volume `backup_data`, `postgres:16-alpine`, `postgresql16-client`) | **Belum diverifikasi / terblokir** | Docker CLI tidak tersedia di lingkungan pengembangan. Konfigurasi telah ditulis dan ditinjau statis; jalankan checklist di [docker-postgresql-backup.md](docker-postgresql-backup.md). |
| Backup/restore dengan PostgreSQL 16 | Belum diuji langsung | Lokal memakai PostgreSQL 14.5. Kompatibilitas client/server divalidasi oleh preflight; uji ulang di container/stack PostgreSQL 16. |
| S3-compatible storage eksternal nyata | Belum diuji end-to-end | Feature test menguji status "belum dikonfigurasi" dan penolakan disk tidak dikenal. Uji koneksi/unggah/unduh dengan kredensial nyata di staging. |
| Restore asinkron via queue worker nyata | Belum diuji end-to-end | Tes berjalan dengan `QUEUE_CONNECTION=sync`; jalur dispatch `ExecuteRestoreJob` ada namun perlu diuji dengan worker aktif dan `BACKUP_RESTORE_ASYNC=true` di staging. |

## Cara Menjalankan Ulang Pengujian

```powershell
& "C:\laragon\bin\php\php-8.2.29\php.exe" vendor\bin\phpunit tests\Feature\BackupRestore --colors=never
```

Prasyarat: `.env.testing`/phpunit mengarah ke database uji PostgreSQL, binary PostgreSQL (`pg_dump`, `pg_restore`, `initdb`, `pg_ctl`) tersedia di PATH/Laragon, dan ekstensi PHP `zip`, `pdo_pgsql`, `openssl` aktif. Tes tidak boleh dijalankan terhadap database produksi.

## Checklist Go-Live yang Disarankan

- [ ] Jalankan `php artisan migrate --force` (migrasi aditif `backup_*`).
- [ ] Isi `BACKUP_ENCRYPTION_KEY` dan simpan cadangannya di luar server.
- [ ] Pastikan scheduler dan queue worker aktif.
- [ ] Buat backup database, file, dan full; verifikasi semuanya `verified`.
- [ ] Uji restore database dan full di staging terisolasi; catat hasil.
- [ ] Verifikasi storage eksternal dan salinan off-server.
- [ ] Verifikasi Docker Compose di stack uji.
