# Troubleshooting Backup & Restore

## 1. Backup Gagal

| Gejala | Kemungkinan Penyebab | Tindakan |
| --- | --- | --- |
| `pg_dump`/`pg_restore` tidak ditemukan | Binary tidak di `PATH` | Set `BACKUP_PG_BIN` ke direktori `bin` PostgreSQL, bersihkan cache config |
| Koneksi database gagal saat backup | Kredensial/host salah atau DB tidak dapat diakses | Periksa koneksi `pgsql` dan `.env`; jangan tampilkan password di log |
| Versi client tidak kompatibel | `pg_dump` lebih lama dari server | Gunakan client PostgreSQL sesuai/lebih baru |
| Backup berstatus `corrupted` | Checksum/manifest tidak cocok atau arsip rusak | Periksa integritas penyimpanan, buat backup baru, jangan restore arsip rusak |
| Enkripsi tidak tersedia | `BACKUP_ENCRYPTION_KEY` kosong/tidak valid | Set kunci 32 byte sesuai `encryption-and-key-management.md` |
| Backup gagal karena disk penuh | Kapasitas tidak cukup / batas `min_free_bytes` | Kosongkan ruang, aktifkan disk eksternal, atau jalankan retensi |
| File tidak ikut ter-backup | Berada di luar `source_roots` atau di direktori dikecualikan | Pindahkan ke `storage/app/private`/`public`; periksa konfigurasi |

## 2. Jadwal Otomatis Tidak Berjalan

| Gejala | Kemungkinan Penyebab | Tindakan |
| --- | --- | --- |
| Tidak ada backup otomatis | Scheduler tidak berjalan | Jalankan `php artisan schedule:work`/cron atau service `scheduler` |
| Jadwal terlewat mengirim notifikasi | Scheduler mati > grace period (default 15 menit) | Hidupkan scheduler; periksa log; jadwal tetap dieksekusi saat `run-due` berikutnya |
| Backup terjadwal gagal | Enkripsi diminta tetapi kunci tidak ada, disk penuh, dsb. | Periksa notifikasi `backup.schedule_failed` dan log; perbaiki penyebab |
| Jadwal tidak dieksekusi ganda | Lock cache `backup:schedule:run-due` | Normal; tunggu proses selesai |
| Waktu jadwal meleset | Zona waktu | Pastikan `APP_TIMEZONE=Asia/Jakarta` dan konfigurasi jadwal WIB |

## 3. Restore

| Gejala | Kemungkinan Penyebab | Tindakan |
| --- | --- | --- |
| Tombol/route restore 403 | Bukan Superadmin atau permission jenis backup tidak dimiliki | Berikan permission `backup.restore_*` (atau `backup.manage`) pada role Superadmin |
| "Target environment restore tidak diizinkan" | Nilai tidak ada di `BACKUP_RESTORE_ALLOWED_ENVIRONMENTS` | Pilih environment yang diizinkan atau perbarui konfigurasi server dengan benar |
| "Database target restore tidak sesuai konfigurasi" | `BACKUP_RESTORE_TARGET_DATABASE` tidak sama dengan koneksi target | Sesuaikan koneksi database atau konfigurasi pin |
| Sesi otorisasi kedaluwarsa | Melewati TTL (default 10 menit) | Ulangi autentikasi ulang dari halaman tinjau restore |
| Preflight menolak checksum | Arsip berubah/rusak | Jangan paksa restore; gunakan backup lain yang valid |
| Restore gagal "Safety backup gagal dibuat" | Ruang disk/kredensial/masalah DB | Perbaiki penyebab; restore dibatalkan sebelum menimpa data |
| Restore gagal di tengah jalan | Error database/file setelah penimpaan | Periksa `error_message` riwayat restore; aplikasi dikembalikan dari maintenance; pulihkan dari safety backup bila perlu |
| "Terdapat proses restore lain yang belum selesai" | Restore lain masih `pending`/`running` | Tunggu atau selesaikan proses tersebut; jangan jalankan restore paralel |
| Restore file ditolak (traversal/symlink/rasio/jumlah file) | Arsip tidak aman atau melebihi batas | Periksa batas `BACKUP_RESTORE_MAX_*`; jangan gunakan arsip yang tidak aman |

## 4. Retensi dan Penghapusan

| Gejala | Kemungkinan Penyebab | Tindakan |
| --- | --- | --- |
| Backup lama tidak terhapus | `is_protected`, backup aktif, atau backup valid terakhir | Lepas proteksi bila sesuai; sistem sengaja melindungi |
| Backup manual tidak dihapus otomatis | `manual_days = 0` | Atur retensi manual bila memang diinginkan |
| Gagal hapus manual | Konfirmasi nama salah atau backup dilindungi | Masukkan nama backup persis; lepas proteksi bila perlu |

## 5. Docker (Ketika Tersedia)

| Gejala | Kemungkinan Penyebab | Tindakan |
| --- | --- | --- |
| Service scheduler/queue tidak jalan | Container exit | `docker compose logs scheduler queue`; periksa `DB_PASSWORD` dan dependensi sehat |
| Volume backup kosong di container lain | Volume tidak ter-mount | Pastikan anchor volume `backup_data` terpasang di service terkait |
| `pg_dump` versi beda | Client di image | Image runtime memasang `postgresql16-client`; cocokkan dengan server |
| Perubahan `.env` tidak terbaca | Config ter-cache | `php artisan optimize:clear` lalu restart service |

## 6. Diagnostik Aman

```bash
php artisan route:list --path=admin/backup
php artisan schedule:list
php artisan migrate:status
php artisan test tests/Feature/BackupRestore --compact
```

Lihat status backup/restore di UI, audit log, dan log aplikasi. Jangan pernah menyalin nilai `.env`, kunci enkripsi, atau kredensial ke tiket/log. Jangan menjalankan `migrate:fresh` atau `docker compose down -v` pada data pengguna.
