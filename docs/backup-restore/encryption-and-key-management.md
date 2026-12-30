# Enkripsi dan Manajemen Kunci

## 1. Ringkasan

Modul Backup & Restore mendukung enkripsi arsip dengan **AES-256-GCM** menggunakan `openssl_encrypt`/`openssl_decrypt`. Enkripsi bersifat opsional per backup/jadwal dan hanya tersedia bila `BACKUP_ENCRYPTION_KEY` dikonfigurasi.

## 2. Format Enkripsi

- Algoritma: `aes-256-gcm` (`config('sim_serti.backup.encryption_cipher')`).
- Ukuran chunk: `BACKUP_ENCRYPTION_CHUNK_BYTES` (default 1 MB).
- Envelope streaming:
  ```text
  "SBR1" (4 byte) | base nonce (12 byte) |
  berulang: [panjang payload 4 byte big-endian][ciphertext | tag GCM 16 byte]
  ```
- Hasil disimpan dengan ekstensi `.zip.enc`; plaintext `.zip` dihapus setelah enkripsi.
- Versi enkripsi dicatat di `backup_records.encryption_version` (saat ini `v1`).

## 3. Konfigurasi Kunci

`BACKUP_ENCRYPTION_KEY` harus merepresentasikan **32 byte** (256-bit). Format yang diterima:

- Base64 standar dari 32 byte acak.
- Hex 64 karakter (32 byte).
- String mentah 32 byte.

Contoh pembuatan kunci (jangan disimpan di repo):

```bash
php -r 'echo base64_encode(random_bytes(32)), PHP_EOL;'
```

Isi ke `.env`/secret manager server:

```dotenv
BACKUP_ENCRYPTION_KEY=<nilai-base64-32-byte>
```

Jika nilai tidak valid atau kosong, enkripsi tidak tersedia; UI menampilkan peringatan dan backup tanpa enkripsi tetap memiliki checksum SHA-256.

## 4. Manajemen Kunci

Prinsip:

1. **Simpan terpisah dari arsip.** Jangan menyimpan kunci di folder backup, disk backup, database, log, atau repository.
2. **Gunakan secret manager/offline vault.** Idealnya kunci berada di secret manager (Vault, AWS Secrets Manager, dsb.) atau media offline terenkripsi untuk cadangan kunci.
3. **Batasi akses.** Hanya operator berwenang yang dapat membaca kunci.
4. **Rotasi.** Untuk rotasi, buat kunci baru dan simpan kunci lama selama masih ada arsip lama yang memerlukannya. Saat ini dekripsi menggunakan kunci aktif; arsip lama yang dienkripsi dengan kunci sebelumnya harus didekripsi/dibackup ulang sebelum kunci lama dihapus.
5. **Jangan pernah mencatat nilai kunci** ke log, audit, notifikasi, atau pesan error. Tes `BackupCreationTest` memverifikasi kunci tidak tersimpan/dicatat.

## 5. Risiko dan Prosedur Darurat

- **Kunci hilang**: arsip `.zip.enc` tidak dapat dipulihkan. Tidak ada mekanisme backdoor. Pastikan salinan kunci aman tersedia di lokasi terpisah.
- **Kunci bocor**: segera rotasi kunci, buat ulang backup terenkripsi dengan kunci baru, dan nonaktifkan arsip lama sesuai prosedur.
- **Arsip tidak terenkripsi**: tetap dilindungi checksum untuk integritas, tetapi tidak bersifat rahasia; gunakan disk privat dan kontrol akses.

Dokumentasi ini tidak memuat nilai kunci atau kredensial apa pun.
