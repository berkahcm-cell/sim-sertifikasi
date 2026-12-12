# Penomoran Pendaftaran

Dokumen ini menjelaskan pembuatan, format, dan pengamanan nomor pendaftaran Sprint 11.

## 1. Prinsip

Nomor pendaftaran:

- unik;
- tidak berasal dari ID database yang ditampilkan ke pengguna;
- aman terhadap pengiriman bersamaan;
- dibuat di dalam transaksi database;
- memiliki retry saat terjadi konflik unique;
- formatnya dapat dikonfigurasi;
- tidak berubah setelah dibuat, termasuk saat revisi.

## 2. Waktu Pembuatan

Nomor **tidak** dibuat saat draf disimpan. Nomor baru dibuat ketika Asesi mengirim pendaftaran.

Alasannya:

- draf boleh dibatalkan atau dihapus tanpa membuang nomor;
- nomor hanya diberikan kepada pendaftaran yang benar-benar dikirim;
- status draf dapat ditampilkan sebagai "Belum bernomor".

Jika pendaftaran berstatus `revision` lalu dikirim ulang, nomor lama dipertahankan.

## 3. Format Default

Format default:

```text
REG/{org}/{year}/{sequence}
```

Contoh:

```text
REG/KOM/2026/000001
```

Format contoh ini bukan standar resmi LSP dan dapat diubah.

## 4. Konfigurasi

Konfigurasi berada pada `config/sim_serti.php` dan dapat dioverride melalui environment:

| Environment | Default | Keterangan |
| --- | --- | --- |
| `REGISTRATION_NUMBER_FORMAT` | `REG/{org}/{year}/{sequence}` | Format nomor. |
| `REGISTRATION_NUMBER_PREFIX` | `REG` | Nilai token `{prefix}`. |
| `REGISTRATION_ORG_CODE` | `KOM` | Nilai token `{org}`. |
| `REGISTRATION_SEQUENCE_LENGTH` | `6` | Panjang urutan dengan leading zero. |
| `REGISTRATION_NUMBER_MAX_RETRIES` | `5` | Maksimal percobaan saat konflik unique. |

Token yang didukung:

- `{prefix}`
- `{org}`
- `{year}` (YYYY)
- `{month}` (MM)
- `{day}` (DD)
- `{sequence}` (wajib, harus di akhir format)

Jika `{sequence}` tidak ada atau tidak berada di akhir, generator melempar `InvalidArgumentException`.

## 5. Algoritma

`RegistrationNumberGenerator::generate()`:

1. Membuka transaksi database.
2. Merender bagian format sebelum `{sequence}`.
3. Mengambil PostgreSQL advisory transaction lock berdasarkan hash prefix.
4. Mencari nomor terakhir dengan prefix yang sama dan menghitung urutan berikutnya.
5. Membentuk kandidat dengan padding nol.
6. Memastikan kandidat belum dipakai; jika sudah, urutan dinaikkan.
7. Mengembalikan nomor.

Advisory lock dilewati pada driver non-PostgreSQL agar test/sqlite tidak gagal, tetapi produksi menggunakan PostgreSQL.

## 6. Pengamanan Konflik

Ada tiga lapisan:

1. **Transaksi** - pembuatan nomor dan penyimpanan pendaftaran berada dalam satu transaksi.
2. **Advisory lock** - mencegah dua request menghitung urutan yang sama pada PostgreSQL.
3. **Unique constraint + retry** - jika tetap terjadi konflik, `RegistrationService::submit()` menangkap `QueryException` dengan kode `23505` atau pesan `duplicate key`, lalu mengulang transaksi hingga `REGISTRATION_NUMBER_MAX_RETRIES`.

Nomor tidak pernah diubah saat:

- profil diperbarui;
- catatan pendaftaran diubah;
- admin meminta revisi;
- Asesi mengirim ulang setelah revisi.

## 7. Pengujian

Test yang mencakup penomoran:

- `applicant can create registration draft without number`
- `applicant can submit registration and receive unique number`
- `each submission receives a different number`
- `number generator retries after unique constraint conflict`
- `database rejects duplicate registration number`

Seluruh test tersebut lulus pada PostgreSQL.
