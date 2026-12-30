# Rencana Pemulihan Bencana (Disaster Recovery)

Dokumen ini mencakup skenario kehilangan server, kerusakan database, kehilangan penyimpanan backup, dan kesalahan operator pada SIM-SERTI KOMSINDO.

## 1. Tujuan dan Prinsip

- **RPO** bergantung pada frekuensi backup: default database harian 01:00 WIB, full mingguan Minggu 02:00 WIB, full bulanan tanggal 1 03:00 WIB, backup akhir bulan 23:00 WIB. Semakin sering backup, semakin kecil potensi kehilangan data.
- **RTO** bergantung pada ukuran database/file dan kecepatan pemulihan; ukur saat simulasi restore nonproduksi.
- Simpan salinan off-server (S3-compatible/disk/server terpisah) dan simpan `BACKUP_ENCRYPTION_KEY` terpisah dari arsip.
- Jangan gunakan `docker compose down -v` atau menghapus volume `pgdata`/`backup_data` sebagai langkah pemulihan.
- Restore hanya oleh Superadmin via alur aplikasi (autentikasi ulang + konfirmasi POST) atau prosedur DBA terkontrol.

## 2. Skenario 1 — Kerusakan Database (logical error/korupsi)

1. Hentikan perubahan data (maintenance mode) bila aplikasi masih berjalan.
2. Identifikasi backup terakhir yang valid dan tidak terpengaruh (halaman **Riwayat Backup**, status `verified`, preflight lolos).
3. Bila memungkinkan, buat backup/safety backup kondisi terkini untuk investigasi.
4. Jalankan alur **Restore Data** untuk backup database/full yang dipilih.
5. Verifikasi pasca-restore: login, data kunci, laporan, dan log.
6. Nonaktifkan maintenance mode, catat insiden, dan analisis akar masalah.

## 3. Skenario 2 — Kehilangan Server/Storage

1. Siapkan server baru dengan versi aplikasi dan PostgreSQL yang sesuai.
2. Pulihkan database dan file dari salinan off-server terbaru.
3. Untuk arsip terenkripsi, sediakan `BACKUP_ENCRYPTION_KEY` dari lokasi aman terpisah.
4. Letakkan arsip di disk backup (`storage/app/backups` atau disk eksternal terkonfigurasi), lalu jalankan restore melalui aplikasi atau `pg_restore` terkontrol.
5. Pastikan izin direktori `storage` dan konfigurasi `.env` benar sebelum mengaktifkan layanan.

## 4. Skenario 3 — Kehilangan Penyimpanan Backup Lokal

1. Jangan menimpa arsip yang tersisa.
2. Ambil salinan dari penyimpanan eksternal/off-site.
3. Periksa integritas checksum SHA-256 dan manifest sebelum digunakan.
4. Pertimbangkan mengaktifkan `backup_external`/`backup_object` sebagai disk default.

## 5. Skenario 4 — Kesalahan Operator (restore/hapus tidak sengaja)

- Hapus backup manual memerlukan konfirmasi nama dan ditolak untuk backup protected/aktif/valid terakhir.
- Restore otomatis membuat safety backup yang diproteksi (bila `safety_backup_enabled=true`); gunakan safety backup tersebut untuk kembali ke kondisi sebelumnya.
- Semua aksi tercatat di audit log dan riwayat restore (`safety_backup_id`, `approved_by`, `verification_result`).

## 6. Prosedur Latihan Berkala

- Minimal lakukan simulasi restore pada lingkungan nonproduksi terisolasi secara berkala.
- Uji pemulihan arsip terenkripsi dengan kunci dari lokasi cadangan.
- Ukur waktu restore dan verifikasi hasil.
- Dokumentasikan hasil pada laporan pengujian.

## 7. Kontak dan Eskalasi

- Tentukan penanggung jawab aplikasi, DBA, dan keamanan informasi.
- Simpan kontak dan prosedur eskalasi di luar sistem yang mungkin terdampak bencana.
