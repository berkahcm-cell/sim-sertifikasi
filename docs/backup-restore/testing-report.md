# Laporan Pengujian Backup & Restore (Sprint 23B)

## 1. Lingkungan Pengujian

| Item | Nilai |
| --- | --- |
| Tanggal | 30 Desember 2026 |
| OS | Windows 11 (Laragon) |
| PHP | 8.2.29 (`C:\laragon\bin\php\php-8.2.29\php.exe`) |
| Framework | Laravel 12.75.0 |
| Database | PostgreSQL; database uji `sim_serti_komsindo_test` |
| Queue / Cache | `database` |
| Zona waktu | `Asia/Jakarta` |
| DOCKER CLI | Tidak tersedia — verifikasi Docker hanya statis |
| Target container | PHP 8.3 FPM Alpine, PostgreSQL 16 Alpine (`Dockerfile`/`docker-compose.yml`) |

Seluruh feature test dijalankan **berurutan (tidak paralel)**. Restore simulation memakai cluster PostgreSQL sementara terisolasi dan database terpisah; tidak menggunakan `migrate:fresh` pada data pengguna.

## 2. Ringkasan Hasil Suite `tests/Feature/BackupRestore`

| Suite | Cakupan | Hasil |
| --- | --- | --- |
| `BackupCreationTest` (7) | Backup database/file/full, manifest, checksum, enkripsi AES-256-GCM, deteksi korupsi + notifikasi, verifikasi manual, penolakan disk tidak dikenal | Lulus |
| `BackupAccessSecurityTest` (3) | 16 permission & role matrix, Admin LSP/Direktur monitoring-only, route legacy + alias `/admin/backup`, detail backup, restore Superadmin re-auth/konfirmasi/POST-only, penolakan checksum mismatch | Lulus |
| `BackupEmailDeliveryTest` (4) | Email backup sukses dengan lampiran, skip saat nonaktif, arsip besar tanpa lampiran + catatan, email gagal tanpa lampiran | Lulus |
| `BackupRetentionTest` (6) | Default 7/28/365/manual 0, prune + perlindungan backup, backup valid terakhir, hapus manual, konfirmasi nama/proteksi, update retensi + audit + notifikasi `backup.retention_pruned` | Lulus |
| `BackupScheduleAutomationTest` (6) | Jadwal default WIB, perhitungan `next_run_at`, eksekusi jatuh tempo, notifikasi terlewat, jadwal akhir bulan, CRUD/toggle/run-now + audit | Lulus |
| `BackupStorageTest` (3) | Status/statistik penyimpanan lokal & eksternal, tampilan index, update + uji koneksi teraudit | Lulus |
| `RestoreSimulationTest` (1) | Full restore nonproduksi terisolasi: database + file, safety backup, verifikasi pasca-restore | Lulus |
| `Sprint23BBackupHardeningTest` (7) | Skema & lokasi default, metadata record, konfigurasi privat & default restore, restore file tanpa mengubah database, penolakan target environment (service + HTTP), keamanan ZIP (traversal, symlink, archive bomb, batas file), permission restore granular per jenis, notifikasi verifikasi sukses/jadwal gagal/retensi | Lulus |

Total: **37 tes lulus**, 0 gagal (722 assertion).

### Catatan Iterasi

- Eksekusi suite penuh pertama: 36 lulus, 1 gagal (`BackupRetentionTest` — notifikasi `backup.retention_pruned` tidak muncul).
- Akar masalah: `RetentionService` mendeklarasikan dependency `BackupNotificationService` dengan default `null`, sehingga container Laravel mengisi `null` dan notifikasi retensi tidak pernah dikirim.
- Perbaikan: dependency dijadikan wajib (non-nullable) dan pemanggilan notifikasi langsung.
- Verifikasi ulang: `BackupRetentionTest` 6 tes lulus (55 assertion), dilanjutkan eksekusi ulang suite penuh (37 lulus).

## 3. Perbaikan Menu Superadmin

- Item **Backup & Restore** berada di grup **Administrasi Sistem** pada `config/dashboard_modules.php`.
- Permission item menerima `backup.view` atau `backup.manage`.
- Pola aktif `admin.backup*` sehingga item tersorot untuk `/admin/backup` maupun `/admin/backup-restore`.
- `BackupAccessSecurityTest` memverifikasi menu sidebar muncul untuk Superadmin.

## 4. Navigasi Cepat Dashboard

- Seluruh tautan **Navigasi Cepat** pada dashboard tujuh role kini mengarah ke route modul yang tersedia (termasuk Backup & Restore dan Pengaturan Aplikasi untuk Superadmin).
- Shortcut yang sebelumnya berstatus "Modul berikutnya" telah dipetakan ke route aktif; parameter TUK untuk fasilitas/dokumen memakai `tuk_id` pengguna.
- Verifikasi: `tests/Feature/Dashboard/DashboardRoleTest.php` — `test_quick_navigation_links_point_to_available_modules_for_every_role` lulus (59 assertion).

## 5. Pemeriksaan Statis

- Lint PHP (`php -l`) seluruh file modul BackupRestore, tes, dan konfigurasi terkait: tidak ada syntax error.
- `php artisan route:list --path=admin/backup`: 58 route (29 route × 2 prefix: legacy `/admin/backup-restore` dan alias `/admin/backup`).
- `php artisan schedule:list`: `backup:run-due` setiap menit dan `backup:prune` harian 03:30 WIB terdaftar.
- Review diff: tidak ada file `.env`/kunci/kredensial yang ditambahkan ke repository.

## 6. Batasan dan Belum Tercakup

1. **Docker runtime tidak diuji** karena Docker CLI tidak tersedia. Yang diverifikasi hanya konfigurasi statis (`Dockerfile`, `docker-compose.yml`, entrypoint, Nginx, php.ini, init script). Checklist runtime tersedia di `docker-configuration.md`.
2. **Versi PHP lokal 8.2.29** berbeda dari image Docker (PHP 8.3). Pengujian ulang pada container PHP 8.3 disarankan saat Docker tersedia.
3. **Restore produksi tidak dijalankan** dalam pengujian ini. Simulasi restore hanya pada cluster/database terisolasi nonproduksi.
4. **Pengujian beban/ukuran besar** (database/file produksi) belum dilakukan; batas `restore_max_*` diuji dengan arsip sintetis.

## 7. Cara Menjalankan Ulang

```bash
# pastikan database uji terisolasi siap dan tidak menjalankan tes paralel
php artisan test tests/Feature/BackupRestore --compact
```

Untuk lingkungan Docker (saat tersedia):

```bash
docker compose exec app php artisan test tests/Feature/BackupRestore --compact
```
