# Backup Database

Backup database membuat dump PostgreSQL format **custom** (`pg_dump -Fc`) sehingga dapat dipulihkan dengan `pg_restore` tanpa bergantung pada `psql` scripting.

## Prasyarat

- Koneksi database aplikasi ber-driver `pgsql` dan terkonfigurasi lengkap (`host`, `port`, `database`, `username`, `password`).
- Binary `pg_dump` dan `pg_restore` tersedia. Lokasi dapat diatur lewat `BACKUP_PG_BIN`; bila kosong aplikasi mencari di `PATH`, lalu lokasi umum:
  - Windows/Laragon: `C:\laragon\bin\postgresql\*\bin`
  - Windows: `C:\Program Files\PostgreSQL\*\bin`
  - Linux: `/usr/lib/postgresql/*/bin`, `/usr/local/bin`, `/usr/bin`
- Versi `pg_dump` sebaiknya sama atau lebih baru dari versi server PostgreSQL. Untuk restore, `pg_restore` tidak boleh lebih lama dari versi PostgreSQL saat backup (divalidasi pada preflight restore).
- Koneksi backup dapat diarahkan ke koneksi lain melalui `BACKUP_SOURCE_CONNECTION` (default koneksi aplikasi). Fitur ini dipakai untuk pengujian terisolasi.

## Membuat Backup Database

1. Buka **Pengaturan Aplikasi → Backup & Restore → Buat Backup Baru**.
2. Pilih jenis **Database**, isi nama (opsional; dibuat otomatis bila kosong), deskripsi, lokasi penyimpanan, centang enkripsi (opsional) dan verifikasi otomatis (default aktif).
3. Simpan. Bila queue non-sync aktif dan estimasi ukuran database ≥ `BACKUP_QUEUE_LARGE_BYTES`, job di-dispatch ke queue; selain itu proses berjalan sinkron. Pastikan queue worker aktif bila memilih opsi queue.
4. Status dan hasil muncul pada **Riwayat Backup**.

## Isi Paket

Paket ZIP berisi:

- `manifest.json` — schema version, UUID, waktu, versi aplikasi, versi PostgreSQL, jenis, daftar komponen, checksum komponen, status verifikasi.
- `database.dump` — dump custom `pg_dump`.

Checksum paket akhir (SHA-256) disimpan pada `backup_records.checksum`. Sidecar `<arsip>.manifest.json` ditulis di samping arsip.

## Detail Teknis

- Perintah dijalankan dengan array argumen Symfony Process (tanpa shell): `pg_dump --format=custom --no-owner --no-privileges --file=<path> --host=... --port=... --username=... --dbname=...`.
- Password hanya diteruskan melalui environment proses anak `PGPASSWORD`; tidak pernah ditulis ke argumen, log, audit, atau pesan error.
- Pesan error disanitasi sebelum disimpan/ditampilkan.
- Backup database **tidak** memuat file aplikasi; gunakan File atau Full untuk file.

## Verifikasi

- Verifikasi otomatis setelah backup membuka arsip, memeriksa checksum file terhadap record, memvalidasi field manifest, memeriksa keberadaan dan SHA-256 `database.dump`, serta bila terenkripsi mendekripsi ke file sementara.
- Verifikasi manual tersedia di layar **Verifikasi Backup** atau tombol verifikasi pada riwayat.
- Checksum mendeteksi kerusakan/ubahan file, tetapi **bukan** enkripsi atau tanda tangan digital.

## Restore Database

Restore database hanya untuk Superadmin melalui prosedur di [restore-procedure.md](restore-procedure.md). Restore database tidak memulihkan file aplikasi.

## Pengujian

`tests/Feature/BackupRestore/BackupCreationTest.php` membuat backup database nyata pada PostgreSQL pengujian, memeriksa manifest/checksum, deteksi file rusak, enkripsi tanpa kebocoran kunci, verifikasi manual, dan unduhan. `RestoreSimulationTest.php` menguji restore database+file penuh ke cluster PostgreSQL sementara nonproduksi.
