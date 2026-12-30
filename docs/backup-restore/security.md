# Keamanan Backup & Restore (Sprint 23B)

## 1. Model Akses dan RBAC

Modul menggunakan 16 permission `backup.*`:

- `backup.view`, `backup.view_history`
- `backup.create`, `backup.create_database`, `backup.create_files`, `backup.create_full`
- `backup.download`, `backup.verify`, `backup.delete`
- `backup.manage_schedule`, `backup.manage_retention`, `backup.manage_storage`
- `backup.restore_database`, `backup.restore_files`, `backup.restore_full`
- `backup.manage` (wildcard seluruh fungsi backup/restore)

Role matrix:

| Role | Permission backup |
| --- | --- |
| Superadmin | Seluruh 16 permission |
| Admin LSP | `backup.view`, `backup.view_history` (monitoring) |
| Direktur | `backup.view`, `backup.view_history` (monitoring) |
| Role lain | Tidak ada |

Semua route berada di bawah middleware `auth` dan `role:superadmin|admin_lsp|direktur`, ditambah middleware permission granular. `backup.manage` diterima sebagai wildcard. Controller tetap memanggil policy (`BackupPolicy`) untuk otorisasi per aksi dan per record.

## 2. Keamanan Restore

- Hanya **Superadmin**; policy memeriksa role dan permission sesuai jenis backup.
- **Autentikasi ulang** password saat ini; sesi otorisasi bertoken acak 64 karakter, terikat pengguna dan record, kedaluwarsa setelah TTL (default 10 menit), dan dihapus setelah sekali pakai.
- **Konfirmasi eksplisit** dan eksekusi hanya `POST` dengan CSRF. Tidak ada eksekusi restore via `GET`.
- **Target tervalidasi**: environment harus ada di `restore_allowed_environments`; database target dapat dipin dengan `restore_target_database`.
- **Preflight**: checksum, manifest, komponen, kompatibilitas client. Checksum mismatch ditolak.
- **Safety backup** otomatis dan diproteksi sebelum menimpa data.
- **Maintenance mode** selama restore; dipulihkan di `finally`.
- **Lock global** dan deteksi restore aktif lain; riwayat hanya dapat diproses sekali.
- **Verifikasi pasca-restore** dan audit log lengkap (`restore.start`, `restore.safety_backup`, `restore.completed`, `restore.failed`).

## 3. Keamanan Pemrosesan File dan Arsip

- Penyimpanan arsip di disk privat di luar `public`; unduhan melalui controller ber-otorisasi (`backup.download`/`backup.manage`).
- Restore file menolak path traversal, symlink, archive bomb (rasio kompresi), ukuran terekstrak berlebih, dan jumlah file berlebih.
- Ekstraksi ke direktori staging terisolasi sebelum penyalinan ke target.
- Komponen arsip diverifikasi terhadap manifest dan checksum SHA-256.
- Nama file arsip dalam respons unduhan dibentuk aman dari metadata record.

## 4. Keamanan Proses PostgreSQL

- `pg_dump`/`pg_restore` dijalankan melalui Symfony `Process` dengan array argumen (tanpa shell interpolation/input pengguna mentah).
- Kredensial database dikirim melalui file `PGPASSFILE` sementara berizin ketat; `PGPASSWORD` dihapus dari environment proses anak; file dibersihkan di `finally`.
- Timeout proses dikonfigurasi (`BACKUP_PG_TIMEOUT`).
- Error disanitasi sebelum dicatat/ditampilkan (`DatabaseBackupService::sanitize`).

## 5. Enkripsi dan Rahasia

- AES-256-GCM chunked untuk arsip; plaintext dihapus setelah enkripsi.
- `BACKUP_ENCRYPTION_KEY` tidak pernah disimpan di record, log, audit, atau notifikasi (diverifikasi tes).
- Kunci dan kredensial disimpan di environment/secret manager, bukan repository.
- Dokumentasi ini tidak memuat nilai rahasia.

## 6. Notifikasi, Audit, dan Integritas

- Audit log mencatat aksi backup, verifikasi, unduh, hapus, jadwal, retensi, penyimpanan, dan restore.
- Notifikasi in-app/email untuk sukses, gagal, verifikasi gagal/sukses, jadwal terlewat/gagal, retensi, restore mulai/sukses/gagal.
- Status `corrupted` menandai backup yang gagal verifikasi sehingga tidak dapat direstore atau dianggap valid.

## 7. Daftar Periksa Operasional

- [ ] `BACKUP_ENCRYPTION_KEY` diatur dan disimpan terpisah dari arsip.
- [ ] `.env` tidak dapat diakses publik (`APP_DEBUG=false` di produksi, Nginx menolak hidden file).
- [ ] Hanya Superadmin yang memiliki permission restore/pengelolaan; Admin LSP/Direktur hanya monitoring.
- [ ] Scheduler dan queue berjalan; backup rutin terverifikasi.
- [ ] Salinan off-server tersedia dan diuji restore.
- [ ] Audit log dipantau untuk aksi backup/restore yang tidak wajar.
