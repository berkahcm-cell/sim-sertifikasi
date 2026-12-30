# Prosedur Backup

## 1. Akses

Menu berada di **Pengaturan Aplikasi → Backup & Restore**, dapat diakses melalui `/admin/backup` (alias `/admin/backup-restore`).

| Jenis backup | Permission buat |
| --- | --- |
| Database | `backup.create_database` (atau `backup.create` / `backup.manage`) |
| File | `backup.create_files` (atau `backup.create` / `backup.manage`) |
| Full | `backup.create_full` (atau `backup.create` / `backup.manage`) |

Hanya Superadmin yang secara default memiliki permission pembuatan/pengelolaan. Admin LSP dan Direktur hanya monitoring (`backup.view`, `backup.view_history`).

## 2. Membuat Backup Manual

1. Buka **Buat Backup Baru** (`GET /admin/backup/buat`).
2. Pilih jenis backup: Database, File, atau Full.
3. Isi nama, deskripsi opsional, dan disk penyimpanan (`backups` privat, atau disk eksternal yang dikonfigurasi).
4. Pilih opsi enkripsi (tersedia bila `BACKUP_ENCRYPTION_KEY` terkonfigurasi) dan verifikasi otomatis.
5. Kirim formulir (`POST`). Sistem membuat record, menjalankan backup, menghitung manifest/checksum, menyimpan arsip, dan melakukan verifikasi bila diminta.
6. Pantau status di **Riwayat Backup** (`GET /admin/backup/riwayat`) atau halaman detail (`/admin/backup/riwayat/{id}`).

Status yang mungkin: `pending`, `running`, `verifying`, `completed`, `verified`, `failed`, `corrupted`, `expired`, `deleted`.

## 3. Jenis Backup

### Database
- `pg_dump --format=custom` ke `database.dump`, dapat dipulihkan dengan `pg_restore`.
- Kredensial DB dikirim melalui file `PGPASSFILE` sementara berizin ketat; `PGPASSWORD` tidak diwariskan ke proses anak.
- Versi client divalidasi agar kompatibel dengan server.

### File
- Mengarsipkan file dari root terkonfigurasi (`storage/app/private`, `storage/app/public`) ke `files.zip` dalam paket ZIP beserta manifest.
- Direktori dikecualikan: folder backup, `storage/framework`, `storage/logs`, `storage/app/private/backups`, cache/temp, `public`, `node_modules`, `.git`.

### Full
- Menggabungkan `database.dump`, `files.zip`, dan `manifest.json` dalam satu paket ZIP konsisten.
- Manifest memuat `schema_version`, identitas backup, waktu, versi aplikasi/database, daftar komponen, ukuran, dan SHA-256 per komponen serta checksum paket.

## 4. Enkripsi

- Jika dipilih, paket disimpan sebagai `.zip.enc` dengan AES-256-GCM (format amplop `SBR1`, chunked).
- Plaintext `.zip` tidak ditinggalkan di disk.
- Checksum SHA-256 tetap dihitung untuk verifikasi integritas, tetapi checksum bukan enkripsi.
- Detail format dan manajemen kunci: `encryption-and-key-management.md`.

## 5. Verifikasi

- Verifikasi otomatis berjalan setelah backup bila `verify_after` aktif.
- Verifikasi manual tersedia di **Verifikasi Backup** atau tombol **Verifikasi Integritas** di halaman detail (`POST /admin/backup/riwayat/{id}/verifikasi`).
- Verifikasi memeriksa keberadaan arsip, checksum, manifest, dan komponen. Kegagalan menandai status `corrupted` dan mengirim notifikasi `verification_failed`.
- Verifikasi sukses mengirim notifikasi `verification_success`.

## 6. Mengunduh dan Menghapus

- Unduh arsip (`backup.download` atau `backup.manage`) melalui route ber-otorisasi; file tidak dapat diakses langsung dari web.
- Hapus backup (`backup.delete` atau `backup.manage`) memerlukan konfirmasi nama backup dan ditolak untuk backup `protected`, backup aktif, atau backup valid terakhir.
- Proteksi/lepas proteksi tersedia di halaman detail.

## 7. Backup Otomatis

- Jadwal dikelola di **Jadwal Backup** (`/admin/backup/jadwal`) dengan permission `backup.manage_schedule`.
- Scheduler menjalankan `backup:run-due` setiap menit (Asia/Jakarta) dengan lock anti-overlap.
- Jadwal terlewat mengirim notifikasi `schedule_missed`; kegagalan eksekusi mengirim `schedule_failed`.
- Lihat `automated-schedule.md` untuk jadwal default dan detail teknis.

## 8. Retensi

- Kebijakan default: harian 7 hari, mingguan 28 hari, bulanan 365 hari, manual tidak dibatasi (`0`).
- `backup:prune` berjalan harian 03:30 WIB dan dapat dijalankan manual dari UI (`backup.manage_retention`).
- Backup `is_protected`, backup aktif, dan backup valid terakhir tidak pernah dihapus.

## 9. Praktik Operasional

- Simpan salinan arsip di lokasi off-server (S3-compatible/server terpisah) secara berkala.
- Simpan `BACKUP_ENCRYPTION_KEY` terpisah dari arsip dan dari server aplikasi bila memungkinkan.
- Periksa dashboard untuk backup gagal/corrupted, kapasitas penyimpanan, dan jadwal.
- Uji restore secara berkala pada lingkungan nonproduksi terisolasi (lihat `restore-procedure.md`).
