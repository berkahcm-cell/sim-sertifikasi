# Enkripsi dan Keamanan Backup

## Enkripsi AES-256-GCM

Opsi enkripsi pada formulir backup atau jadwal menghasilkan file arsip terenkripsi berekstensi `.zip.enc` (plaintext `.zip` tidak disimpan pada disk). Algoritma: **AES-256-GCM** melalui `openssl_encrypt`/`openssl_decrypt`.

Format amplop:

```text
"SBR1" (4 byte) | base nonce (12 byte) |
berulang: [panjang payload 4 byte big-endian][ciphertext | tag GCM 16 byte]
```

- Setiap file memakai base nonce acak 12 byte; nonce per chunk diturunkan dari base nonce dan indeks chunk.
- AAD (*additional authenticated data*) = `SBR1:<index>`.
- Ukuran chunk default 1 MiB (`BACKUP_ENCRYPTION_CHUNK_BYTES`, minimal 64 KiB), sehingga file besar tidak dimuat seluruhnya ke memori.
- Tag GCM mendeteksi perubahan ciphertext/header; dekripsi gagal dengan pesan aman bila ciphertext tidak valid atau kunci salah.

## Kunci Enkripsi

Kunci dibaca dari environment `BACKUP_ENCRYPTION_KEY` (tidak pernah disimpan bersama arsip, tidak ditampilkan di UI, tidak ditulis ke log/audit/notifikasi). Format yang diterima:

- `base64:<base64 32 byte>` — disarankan;
- 64 karakter hex;
- 32 byte mentah;
- string base64 32 byte tanpa prefiks.

Contoh membuat kunci acak 32 byte:

```bash
php -r "echo 'base64:'.base64_encode(random_bytes(32)), PHP_EOL;"
```

Bila kunci belum diatur, opsi enkripsi ditolak/tidak tersedia dan backup terenkripsi tidak dapat dibuat atau direstore. Kunci yang sama harus tersedia pada saat verifikasi restore.

### Pemulihan Kunci (Key Recovery)

1. **Simpan cadangan kunci di luar server** (password manager organisasi atau brankas rahasia terpisah dari lokasi arsip) dengan prosedur akses terbatas. Jangan simpan di repositori Git, `.env` yang di-commit, atau folder backup.
2. Bila `.env` hilang namun cadangan kunci ada, pasang kembali `BACKUP_ENCRYPTION_KEY` di environment aplikasi, lalu jalankan verifikasi backup untuk memastikan kunci cocok.
3. Bila kunci hilang permanen, arsip terenkripsi **tidak dapat dipulihkan** (tidak ada backdoor). Gunakan backup tidak terenkripsi/salinan safety backup lain yang tersedia, atau lakukan backup ulang dari sistem yang masih berjalan.
4. Rotasi kunci belum otomatis: untuk mengganti kunci, buat backup baru dengan kunci baru setelah proses restore/verifikasi selesai. Dekripsi arsip lama memerlukan kunci lama.
5. Uji pemulihan kunci secara berkala di lingkungan nonproduksi: dekripsi arsip dengan kunci dari cadangan, lalu verifikasi checksum.

## Integritas dan Batasannya

- Manifest memuat SHA-256 setiap komponen; record memuat SHA-256 file arsip akhir.
- Verifikasi memeriksa checksum file, konsistensi manifest, checksum komponen, dan (untuk restore) kompatibilitas versi aplikasi/PostgreSQL.
- Checksum **bukan** enkripsi dan **bukan** tanda tangan digital; checksum tidak melindungi kerahasiaan. Untuk mencegah perubahan berbahaya oleh pihak yang dapat menulis ke penyimpanan dan metadata, gunakan enkripsi dan kontrol akses penyimpanan.
- Verifikasi sebelum restore dan sebelum ekstraksi wajib lolos; backup rusak ditolak dan menghasilkan notifikasi `backup.verification_failed`.

## Keamanan Restore

- Hanya **Superadmin** dengan permission `backup.restore`; route berada di balik `auth`, `role:superadmin|admin_lsp|direktur`, dan policy.
- Wajib **re-autentikasi** password saat ini, alasan tertulis minimal 10 karakter, dan checkbox konfirmasi.
- Token otorisasi sekali pakai disimpan di session dengan masa berlaku (`BACKUP_RESTORE_AUTH_TTL`, default 10 menit) dan dihapus setelah eksekusi atau kedaluwarsa.
- Restore tidak pernah dijalankan melalui `GET`; form konfirmasi hanya `GET`, eksekusi `POST`.
- Lock cache `backup:restore:execute` dan pemeriksaan restore aktif mencegah restore bersamaan/duplikat.
- Maintenance mode aktif selama restore dan selalu dimatikan di blok `finally`.
- Path dan argumen divalidasi; `pg_restore` dijalankan dengan array argumen tanpa input shell bebas. Password DB hanya lewat environment proses anak.
- Metadata tabel riwayat tidak menyimpan password, kunci, atau isi backup. Pesan error disanitasi dari secret umum sebelum disimpan/ditampilkan.

## RBAC

10 permission `backup.*`:

| Permission | Superadmin | Admin LSP | Direktur |
| --- | :---: | :---: | :---: |
| `backup.view` | ✓ | ✓ | ✓ |
| `backup.view_history` | ✓ | ✓ | ✓ |
| `backup.create` | ✓ | ✓ | — |
| `backup.download` | ✓ | ✓ | — |
| `backup.verify` | ✓ | — | — |
| `backup.delete` | ✓ | — | — |
| `backup.manage_schedule` | ✓ | — | — |
| `backup.manage_retention` | ✓ | — | — |
| `backup.restore` | ✓ | — | — |
| `backup.manage_storage` | ✓ | — | — |

Admin Mitra, Admin TUK, Asesor, dan Asesi tidak memiliki permission backup (endpoint mengembalikan 403). Policy `BackupPolicy` ditegakkan bersama permission route dan pengecekan role.

## Notifikasi

Notifikasi modul Notification kategori `backup`, hanya kepada pengguna aktif dengan `backup.view`, tanpa secret/isi backup:

`backup.success`, `backup.failed`, `backup.verification_failed`, `backup.storage_near_full`, `backup.schedule_missed`, `restore.started`, `restore.success`, `restore.failed`.

## Pengujian Keamanan

`BackupAccessSecurityTest`, `BackupCreationTest` (enkripsi, deteksi korupsi, tidak ada kebocoran kunci/password), dan `RestoreSimulationTest` (tidak ada password/rahasia pada riwayat, notifikasi, audit, maupun backup).
