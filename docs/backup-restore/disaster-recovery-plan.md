# Rencana Pemulihan Bencana (Disaster Recovery Plan)

Rencana ini mencakup skenario kehilangan server, kerusakan database, kehilangan penyimpanan backup, dan kesalahan operator pada SIM-SERTI KOMSINDO.

## Tujuan dan Prinsip

- **RPO** bergantung pada frekuensi backup: dengan jadwal default, database harian 01:00 WIB, full mingguan Minggu 02:00 WIB, full bulanan tanggal 1 03:00 WIB. Semakin sering backup, semakin kecil potensi kehilangan data.
- **RTO** bergantung pada ukuran database/file dan kecepatan pemulihan; ukur saat simulasi restore nonproduksi.
- Selalu simpan salinan off-server (S3-compatible/disk terpisah) dan simpan `BACKUP_ENCRYPTION_KEY` terpisah dari arsip.
- Jangan gunakan `docker compose down -v` atau menghapus volume `pgdata`/`backup_data` sebagai langkah pemulihan.

## Skenario 1 — Kerusakan Database (korupsi/logical error)

1. Hentikan penulisan aplikasi (maintenance mode atau matikan service app sementara) agar kerusakan tidak menyebar.
2. Identifikasi backup valid terakhir: buka **Riwayat Backup** / **Verifikasi Backup**; bila perlu jalankan verifikasi manual.
3. Untuk investigasi tanpa menyentuh produksi, pulihkan backup ke database staging terisolasi terlebih dahulu (lihat [restore-testing-report.md](restore-testing-report.md)).
4. Restore ke database produksi melalui **Restore Data** oleh Superadmin: pilih backup, isi alasan, re-autentikasi, konfirmasi, eksekusi. Sistem otomatis membuat safety backup kondisi rusak (bila memungkinkan) dan memverifikasi hasil.
5. Verifikasi aplikasi, login, data kunci, dan file; matikan maintenance mode (otomatis di akhir proses).
6. Bila hasil restore tidak sesuai, restore dari safety backup.

## Skenario 2 — Kehilangan Server / Aplikasi

1. Siapkan server pengganti dengan PHP 8.2+, PostgreSQL (versi kompatibel dengan backup), ekstensi PHP (`zip`, `pdo_pgsql`, `openssl`), binary PostgreSQL client (`pg_dump`, `pg_restore`).
2. Deploy kode aplikasi versi yang kompatibel dengan backup (major version aplikasi sama; lihat validasi kompatibilitas restore).
3. Konfigurasikan environment: database, `BACKUP_ENCRYPTION_KEY` (dari cadangan kunci), kredensial storage eksternal bila ada.
4. Pulihkan database kosong lalu jalankan migrasi aplikasi (`php artisan migrate --force`) atau siapkan database target kosong.
5. Tempatkan arsip backup pada `storage/app/backups` (atau disk eksternal yang dikonfigurasi), pastikan permission dapat dibaca aplikasi.
6. Jalankan restore Full/Database melalui UI atau simulasikan dulu di staging. Verifikasi pasca-restore harus `ok`.
7. Aktifkan scheduler (`schedule:work`/cron) dan queue worker, lalu buat backup baru untuk memastikan sistem pulih.

## Skenario 3 — Kehilangan Penyimpanan Backup Lokal

1. Jangan menghapus metadata `backup_records` terlebih dahulu; catat backup yang terdampak.
2. Ambil salinan off-server terbaru (S3/bucket/disk eksternal) dan tempatkan pada disk `backups` atau arahkan ke disk eksternal.
3. Verifikasi backup yang tersedia; bila file lokal hilang, lakukan restore dari salinan eksternal atau buat backup baru setelah sistem stabil.
4. Bila tidak ada salinan off-server dan server masih berjalan, segera buat backup baru ke disk eksternal. Bila database juga hilang dan tidak ada salinan, pemulihan data tidak mungkin dilakukan — ini alasan rekomendasi salinan off-server wajib.

## Skenario 4 — Kunci Enkripsi Hilang

1. Cari cadangan kunci di password manager/brankas rahasia organisasi.
2. Pasang kembali `BACKUP_ENCRYPTION_KEY`, verifikasi arsip terenkripsi.
3. Bila kunci benar-benar hilang, arsip terenkripsi tidak dapat dipulihkan. Gunakan safety backup/backup tidak terenkripsi yang masih tersedia, atau backup dari server lain yang masih berjalan. Prosedur lengkap: [encryption-and-security.md](encryption-and-security.md).

## Skenario 5 — Restore Gagal / Salah Backup

- Validasi pra-restore mencegah backup rusak/tidak kompatibel diproses sebelum database disentuh.
- Safety backup otomatis dibuat sebelum restore dan dilindungi dari retensi; gunakan untuk kembali ke kondisi sebelumnya.
- Periksa **Riwayat Restore** untuk `verification_result`, `error_message`, dan `pre_restore_backup_id`.
- Bila aplikasi tertinggal dalam maintenance mode, jalankan `php artisan up` setelah database dipastikan sehat.

## Daftar Periksa Kesiapan

- [ ] `BACKUP_ENCRYPTION_KEY` tersimpan aman di luar server dan di luar folder arsip.
- [ ] Scheduler dan queue worker berjalan.
- [ ] Minimal satu backup harian berstatus `verified` setiap hari.
- [ ] Salinan off-server (S3/disk eksternal) terkonfigurasi dan diuji.
- [ ] Restore ke staging/nonproduksi diuji berkala; hasil dicatat.
- [ ] Prosedur darurat ini diketahui minimal dua Superadmin.
- [ ] Kapasitas penyimpanan backup dipantau (notifikasi `backup.storage_near_full`).
