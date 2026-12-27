# Backup File

Backup file mengarsipkan file aplikasi pada root yang dikonfigurasi ke dalam `files.zip`, lalu dibungkus bersama manifest dalam paket ZIP backup.

## Root dan Pengecualian

Root default (`config/sim_serti.php` → `backup.source_roots`):

- `storage/app/private`
- `storage/app/public`

Direktori yang dikecualikan (`excluded_directories`): `storage/app/backups`, `storage/framework`, `storage/logs`, `storage/app/private/backups`, serta secara umum direktori cache/temp, `public`, `node_modules`, `.git`, dan folder arsip backup. Tujuannya mencegah backup merekam dirinya sendiri atau file yang dapat diregenerasi.

Struktur entri di dalam `files.zip` menggunakan awalan `roots/{index}/...` sesuai urutan root, sehingga restore dapat mengembalikan file ke lokasi semula tanpa menimpa path di luar root.

## Membuat Backup File

1. Buka **Buat Backup Baru**, pilih jenis **File**.
2. Isi nama, deskripsi, lokasi penyimpanan, opsi enkripsi dan verifikasi.
3. Simpan. Proses membuat arsip file sementara, menghitung jumlah file dan ukuran, menyusun manifest, membungkus paket, dan bila diminta mengenkripsi.

## Batasan

- Backup file **tidak** dapat direstore melalui modul ini sebagai restore mandiri; restore hanya mendukung backup Database atau Full. Untuk memulihkan file secara penuh gunakan Full Backup. Backup file tetap berguna untuk arsip dan verifikasi integritas file.
- File sementara (`temp`), cache, log, `public`, `node_modules`, `.git`, dan direktori backup tidak disertakan.
- Perubahan file saat backup berjalan dapat menghasilkan snapshot yang tidak sepenuhnya konsisten secara aplikasi; lakukan backup file pada jam sepi.

## Verifikasi

Verifikasi memeriksa checksum paket, manifest, keberadaan `files.zip`, checksum komponen, dan integritas isi ZIP (jumlah/ukuran file) menggunakan `inspect($record, false)`. Verifikasi pra-restore hanya berlaku untuk Database/Full.

## Pengujian

`BackupCreationTest::test_file_backup_packages_only_configured_files_and_excludes_temp` membuat file pada root uji, menjalankan backup file, memverifikasi manifest dan memastikan file di luar root/tereksklusi tidak ikut serta.
