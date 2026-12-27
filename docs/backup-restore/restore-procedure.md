# Prosedur Restore Data

Restore memulihkan kondisi aplikasi dari backup **Database** atau **Full** ke database aktif. Restore hanya untuk **Superadmin** dan tidak pernah dijalankan lewat `GET`.

> **Peringatan:** Restore menimpa data setelah waktu backup. Semua transaksi/data yang dibuat setelah backup akan hilang. Lakukan restore hanya setelah memahami dampaknya dan pastikan backup yang dipilih valid.

## Ringkasan UI

Layar **Restore Data** menampilkan daftar backup yang dapat direstore, tanggal, jenis, versi aplikasi, ukuran, jumlah komponen, status verifikasi, dan hasil preflight (manifest, checksum, kompatibilitas). Backup yang rusak/tidak valid ditandai dan tombol restore dinonaktifkan.

## Praktik Aman Sebelum Restore

1. Pastikan tidak ada pengguna aktif bertransaksi; jadwalkan pada jam sepi.
2. Siapkan salinan arsip backup di lokasi aman (off-server) sebelum memulai.
3. Pastikan `pg_restore` tersedia dan kompatibel dengan versi PostgreSQL backup (tidak lebih lama).
4. Untuk uji coba, lakukan lebih dulu ke **staging/nonproduksi** yang terisolasi. Lihat [restore-testing-report.md](restore-testing-report.md).
5. Jangan pernah menjalankan `docker compose down -v` sebagai bagian dari prosedur backup/restore.

## Langkah Restore

1. **Pilih backup** di **Backup & Restore → Restore Data**, buka detail ringkasan backup. Periksa hasil preflight: manifest, checksum, kompatibilitas versi.
2. **Form Otorisasi (POST)** — isi:
   - password akun Superadmin saat ini (re-autentikasi),
   - alasan restore (minimal 10 karakter),
   - centang konfirmasi bahwa data setelah backup akan hilang.
   Sistem memvalidasi password, preflight, lalu membuat token otorisasi sekali pakai di session (berlaku `BACKUP_RESTORE_AUTH_TTL`, default 10 menit).
3. **Halaman Konfirmasi** menampilkan ulang ringkasan backup, dampak, dan peringatan kehilangan data.
4. **Eksekusi (POST)** — sistem memeriksa token, menolak bila ada restore aktif/duplikat, membuat `restore_histories` status `pending`, lalu:
   - menjalankan `ExecuteRestoreJob` bila `BACKUP_RESTORE_ASYNC=true` dan queue non-sync (pastikan worker aktif), atau sinkron bila tidak.
5. **Pemantauan**: lihat **Riwayat Restore** untuk status `running` → `completed`/`failed`, hasil verifikasi, dan safety backup.

## Tahapan Internal `RestoreService::execute`

1. Ambil lock cache `backup:restore:execute` (mencegah restore bersamaan).
2. Pastikan riwayat masih `pending` dan tidak ada restore lain `pending`/`running`.
3. Perbarui status `running`, catat audit `restore.start`, kirim notifikasi `restore.started`.
4. Validasi ulang preflight (`manifest`, checksum file, komponen, kompatibilitas versi aplikasi dan PostgreSQL). Gagal → restore dibatalkan.
5. **Safety backup** (default aktif, `BACKUP_SAFETY_BACKUP_ENABLED=true`): membuat backup penuh/database kondisi terkini dengan trigger `safety`, terverifikasi, lalu ditandai `protected`. Bila gagal, restore dibatalkan.
6. Ambil snapshot tabel metadata target (`backup_schedules`, `backup_records`, `restore_histories`, `audit_logs`) agar riwayat/audit target tidak tertimpa data lama dari backup.
7. Unduh arsip ke direktori sementara, verifikasi SHA-256 file, dekripsi bila terenkripsi.
8. Ekstrak `database.dump` (dan `files.zip` untuk Full; file diekstrak ke root terkonfigurasi dengan validasi path).
9. Aktifkan **maintenance mode** (`php artisan down --secret=...`).
10. Jalankan `pg_restore --clean --if-exists --no-owner --no-privileges --single-transaction --exit-on-error` ke database target.
11. Pulihkan snapshot metadata target, reset sequence yang relevan.
12. **Verifikasi pasca-restore**: koneksi database, tabel `users`/`migrations` ada, jumlah migrasi > 0, jumlah file hasil restore sama dengan manifest (`file_count`), dan konsistensi `file_attachments` dengan file di penyimpanan. Gagal → status `failed`.
13. Matikan maintenance mode (selalu di blok `finally`), hapus file sementara, lepas lock.
14. Catat `restore.completed`/`restore.failed`, kirim notifikasi `restore.success`/`restore.failed`, perbarui riwayat (dan sinkronkan status ke koneksi target bila berbeda).

## Setelah Restore

- Periksa login aplikasi, data terbaru, dan file/unduhan.
- Periksa **Riwayat Restore** untuk hasil verifikasi.
- Bila restore gagal di tengah jalan, aplikasi dikembalikan dari maintenance mode; periksa `error_message` dan pertimbangkan restore dari **safety backup** yang dibuat sebelum restore.
- Simpan safety backup sampai sistem dinyatakan stabil.

## Jika Restore Gagal atau Aplikasi Tidak Dapat Diakses

- Restore yang gagal karena validasi pra-restore tidak mengubah database.
- Kegagalan saat `pg_restore` dibungkus transaksi tunggal (`--single-transaction`), sehingga perubahan database dibatalkan.
- Bila aplikasi masih maintenance, jalankan `php artisan up` setelah memastikan database siap, atau pulihkan dari safety backup melalui prosedur yang sama.
- Notifikasi `restore.failed` dan audit `restore.failed` memuat pesan error tersanitasi (tanpa password/kunci).

## Keamanan

- Hanya Superadmin; tidak ada restore untuk Admin LSP/Direktur/role lain.
- Re-autentikasi, konfirmasi eksplisit, alasan wajib, dan token sekali pakai.
- Tidak ada input shell bebas; argumen process disusun sebagai array.
- Restore berjalan dengan lock dan pemeriksaan duplikasi; tidak dapat dipicu ulang dari halaman konfirmasi tanpa otorisasi baru.
