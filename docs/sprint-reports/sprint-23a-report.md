# Laporan Sprint 23A - Modul Backup & Restore

**Tanggal:** 27 Desember 2026
**Versi aplikasi:** `1.0.0-sprint23a`
**Status:** Modul Backup & Restore selesai diimplementasikan. Suite `tests/Feature/BackupRestore` lulus 25 tes / 551 asersi (termasuk simulasi restore full nonproduksi terisolasi). Verifikasi runtime Docker Compose dan restore ke server staging terpisah masih **terblokir** (lihat bagian 9).

## 1. Kondisi Awal

- HEAD Git: `ded8ce1` (Sprint 22 selesai).
- Katalog permission sebelum sprint: 252.
- Belum ada modul backup/restore, jadwal otomatis, kebijakan retensi, verifikasi integritas, enkripsi arsip, maupun prosedur restore terverifikasi.

## 2. Audit dan Kesenjangan

| Area | Temuan |
| --- | --- |
| Backup | Belum ada backup database/file/full, manifest, checksum, UUID, atau enkripsi. |
| Jadwal | Belum ada jadwal otomatis dengan zona waktu Asia/Jakarta. |
| Retensi | Belum ada kebijakan retensi/proteksi backup. |
| Restore | Belum ada alur restore aman dengan re-autentikasi, maintenance mode, dan safety backup. |
| Penyimpanan | Belum ada pengaturan disk privat/eksternal maupun status kapasitas. |
| RBAC/Audit/Notifikasi | Belum ada permission `backup.*`, policy, audit, atau notifikasi backup. |
| Docker | Belum ada PostgreSQL client di image, volume backup persisten, service scheduler/queue. |

## 3. Fitur yang Diimplementasikan

1. **Modul `app/Modules/BackupRestore`**: migration aditif `backup_records`, `backup_schedules`, `restore_histories`; enums; model (`BackupRecord` soft delete); policy; 6 controller; 11 Blade view; 28 route `admin.backup-restore.*`.
2. **Backup Database/File/Full**: `pg_dump` custom format, arsip ZIP file aplikasi dengan pengecualian direktori sensitif/regenerable, manifest lengkap (UUID, waktu, versi aplikasi/PostgreSQL, komponen, SHA-256, status verifikasi), paket ZIP + sidecar manifest.
3. **Verifikasi**: checksum file dan komponen, validasi manifest, dekripsi uji, deteksi korupsi, kompatibilitas versi aplikasi dan PostgreSQL saat preflight restore.
4. **Enkripsi AES-256-GCM**: amplop `SBR1`, chunk 1 MiB, nonce acak per file, kunci dari `BACKUP_ENCRYPTION_KEY` (tidak disimpan/ditampilkan/dicatat).
5. **Jadwal otomatis**: default Database harian 01:00 WIB (retensi 7), Full mingguan Minggu 02:00 WIB (28), Full bulanan tanggal 1 03:00 WIB (365); `backup:run-due` tiap menit dan `backup:prune` harian 03:30 WIB; notifikasi jadwal terlewat.
6. **Retensi**: default 7/28/365 hari dan manual 0; melindungi backup protected, backup restore aktif, dan backup valid terakhir; hapus manual wajib konfirmasi nama; audit setiap penghapusan.
7. **Restore aman**: hanya Superadmin; GET hanya ringkasan/preflight; POST otorisasi dengan re-autentikasi password, alasan minimal 10 karakter, checkbox konfirmasi, token session sekali pakai ber-TTL; POST eksekusi dengan lock, pemeriksaan duplikasi, maintenance mode, safety backup protected, snapshot metadata target, `pg_restore` transaksi tunggal, verifikasi pasca-restore database+file, audit dan notifikasi.
8. **Penyimpanan**: disk `backups` privat di `storage/app/backups`, `backup_external` dan `backup_object` S3-compatible via Laravel Filesystem; status koneksi/kapasitas/statistik; uji koneksi; rekomendasi salinan off-server.
9. **Notifikasi**: `backup.success`, `backup.failed`, `backup.verification_failed`, `backup.storage_near_full`, `backup.schedule_missed`, `restore.started`, `restore.success`, `restore.failed` tanpa secret/isi backup.
10. **RBAC**: 10 permission `backup.*`; Superadmin semua, Admin LSP 4 (view/history/create/download), Direktur 2 (view/history), role lain tidak ada akses.
11. **Docker**: runtime memasang `postgresql16-client` + `tzdata`, `storage/app/backups`; Compose menambahkan volume `backup_data`, service `scheduler` dan `queue`, environment backup via env.
12. **Dokumentasi**: 12 dokumen di `docs/backup-restore/`.

## 4. Permission

10 permission baru: `backup.view`, `backup.create`, `backup.download`, `backup.verify`, `backup.delete`, `backup.manage_schedule`, `backup.manage_retention`, `backup.restore`, `backup.view_history`, `backup.manage_storage`.

Katalog total menjadi **262**. Baseline role: Superadmin 262, Admin LSP 225, Direktur 82, Admin Mitra 59, Admin TUK 65, Asesor 71, Asesi 40. `AssessmentAdministrationRbacTest` diperbarui dan lulus (1 tes, 175 asersi).

## 5. Route dan Layar

9 layar di bawah `/admin/backup-restore`: Dashboard, Buat Backup Baru, Riwayat Backup, Jadwal Backup Otomatis, Restore Data, Verifikasi Backup, Pengaturan Retensi, Riwayat Restore, Pengaturan Penyimpanan Backup. Total 28 route terdaftar (termasuk aksi POST/PUT/DELETE dan unduhan).

## 6. Pengujian

```text
tests/Feature/BackupRestore (25 tes, 551 asersi, lulus)
- BackupCreationTest ................ 7 tes
- BackupAccessSecurityTest .......... 3 tes
- BackupScheduleAutomationTest ...... 5 tes
- BackupRetentionTest ............... 6 tes
- BackupStorageTest ................. 3 tes
- RestoreSimulationTest ............. 1 tes (60 asersi)
tests/Feature/CertificationAdministration/AssessmentAdministrationRbacTest.php
- 1 tes, 175 asersi, lulus
```

Simulasi restore nonproduksi menggunakan cluster PostgreSQL 14.5 sementara terisolasi (`initdb -A trust`, port acak), database `simserti_source`/`simserti_target`, full backup terenkripsi, perubahan data/file pasca-backup, lalu restore ke target. Hasil diverifikasi: database dan file kembali ke kondisi backup, safety backup protected/verified, verifikasi pasca-restore `ok`, maintenance mode mati, audit dan notifikasi tercatat tanpa password/kunci.

## 7. Dokumentasi

Seluruh dokumen di `docs/backup-restore/`:

`README.md`, `backup-architecture.md`, `database-backup.md`, `file-backup.md`, `full-backup.md`, `automated-schedule.md`, `retention-policy.md`, `encryption-and-security.md`, `restore-procedure.md`, `disaster-recovery-plan.md`, `docker-postgresql-backup.md`, `restore-testing-report.md`.

Dokumen terkait diperbarui: `docs/security/role-permission-matrix.md`, `docs/certification-administration/permissions-and-scope.md`, `docs/certification-administration/testing-and-limitations.md`.

## 8. Migration

Migration aditif `app/Modules/BackupRestore/Database/Migrations/2026_12_27_000001_create_backup_restore_tables.php` membuat `backup_schedules`, `backup_records`, `restore_histories` beserta jadwal default. Tidak ada tabel/data lama yang dihapus.

## 9. Keterbatasan dan Blocker Jujur

| Area | Status |
| --- | --- |
| Verifikasi runtime Docker Compose | **BLOCKED** — Docker CLI tidak tersedia di lingkungan pengembangan lokal. Konfigurasi ditulis dan ditinjau statis; checklist verifikasi ada di `docs/backup-restore/docker-postgresql-backup.md`. |
| Restore full ke server staging terpisah | **BELUM DIJALANKAN / BLOCKED** — server staging tidak tersedia. Bukti pengganti: simulasi restore full terisolasi yang lulus. |
| PostgreSQL 16 & storage S3 nyata | Belum diuji end-to-end; lokal memakai PostgreSQL 14.5 dan storage eksternal belum dikonfigurasi. |
| Restore asinkron via queue worker nyata | Jalur `ExecuteRestoreJob` tersedia, tetapi tes berjalan sinkron (`QUEUE_CONNECTION=sync`). |

## 10. Rekomendasi Tindak Lanjut

1. Jalankan checklist Docker pada mesin dengan Docker CLI dan PostgreSQL 16.
2. Lakukan restore full ke staging terisolasi dan catat hasil pada `restore-testing-report.md`.
3. Isi `BACKUP_ENCRYPTION_KEY` produksi, simpan cadangannya di luar server, serta konfigurasikan storage eksternal/off-server.
4. Uji restore asinkron dengan queue worker aktif.
