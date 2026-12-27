# Full Backup

Full Backup menggabungkan dump database PostgreSQL dan arsip file aplikasi dalam satu paket ZIP yang konsisten dengan manifest dan checksum.

## Isi Paket

- `manifest.json`:
  - `schema_version` (1)
  - `backup_uuid`, `backup_name`
  - `backup_type` (`full`)
  - `created_at` (ISO-8601)
  - `application_version`, `database_version`
  - `encryption` (`none` atau `aes-256-gcm`)
  - `checksum_algorithm` (`sha256`)
  - `file_size`
  - `components`: `database` (`database.dump`, ukuran, SHA-256, format `pg_dump_custom`, versi DB) dan `files` (`files.zip`, ukuran, SHA-256, jumlah file, daftar root)
  - `checksum` komponen (SHA-256 dari baris `path:sha256:size`)
  - `verification_status`
- `database.dump` — dump custom PostgreSQL.
- `files.zip` — file aplikasi dengan struktur `roots/{index}/...`.

## Alur Pembuatan

1. Formulir **Buat Backup Baru** → jenis **Full**, pilih disk, enkripsi, verifikasi.
2. `BackupService::run` membuat `database.dump` dan `files.zip` di direktori sementara.
3. Menyusun manifest, membungkus paket dengan `ZipArchive` (komponen disimpan tanpa kompresi ganda), menghitung checksum komponen dan paket.
4. Enkripsi AES-256-GCM bila dipilih; file akhir berekstensi `.zip.enc` (non-enkripsi `.zip`). Sidecar manifest ditulis di samping arsip.
5. Verifikasi otomatis (bila aktif) memvalidasi checksum, manifest, komponen, dan kompatibilitas; status menjadi `verified` atau `failed`.
6. Audit dan notifikasi dicatat.

## Konsistensi Database + File

Database dan file diambil berurutan dalam satu proses backup. Untuk aplikasi yang menerima transaksi saat backup, hentikan sementara penulisan atau jalankan pada jam sepi agar snapshot database dan file konsisten. Pada restore full, database dipulihkan lalu file diekstrak, diikuti verifikasi pasca-restore.

## Restore

Restore Full hanya untuk Superadmin dan mencakup database + file. Lihat [restore-procedure.md](restore-procedure.md). Pada simulasi nonproduksi, restore full memulihkan data database dan file ke kondisi saat backup, membuat safety backup, serta lolos verifikasi konsistensi.

## Pengujian

- `BackupCreationTest::test_full_backup_contains_database_and_files_components`
- `BackupCreationTest::test_encrypted_backup_requires_correct_key_and_never_leaks_it`
- `RestoreSimulationTest::test_nonproduction_full_restore_restores_database_and_files_with_safety_backup_and_verification`
