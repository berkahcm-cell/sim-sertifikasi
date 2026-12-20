# Verifikasi Publik Sertifikat

## 1. Endpoint

| Method | URL | Name | Keterangan |
| --- | --- | --- | --- |
| GET | `/verify` | `verify.index` | Form verifikasi nomor sertifikat dan hasil pencarian melalui query `?number=`. |
| GET | `/verify/{token}` | `verify.show` | Halaman hasil dari QR Code; token tidak dikenal mengembalikan 404. |

Kedua endpoint berada di grup middleware `throttle:certificate-verification`,
tanpa autentikasi, dan menggunakan layout guest. Token dibatasi pola
`[A-Za-z0-9_-]+` pada route.

## 2. Rate limiting

Rate limiter `certificate-verification` didaftarkan di `AppServiceProvider`
berdasarkan IP klien dengan batas `config('sim_serti.certificate_verification_rate_limit')`
(default 30 per menit). Permintaan melebihi batas menerima **429**. Pengujian
otomatis membuktikan permintaan valid yang berhasil dibatasi dan tidak dicatat
melebihi batas.

## 3. Data yang ditampilkan

Halaman publik hanya menampilkan ringkasan minimal:

- Nomor sertifikat dan status efektif (label Indonesia).
- Nama pemegang yang disamarkan per kata (`B*** S***`).
- Nama dan kode skema.
- Tanggal terbit, berlaku mulai, berlaku sampai (tanggal WIB).
- Pemberitahuan verifikasi dari pengaturan.
- Penanda valid/tidak valid.

Tidak ditampilkan: NIK, alamat, email, telepon, tanggal lahir, nomor keputusan,
nomor pendaftaran, data mitra/TUK internal, token mentah, atau data internal
lain. Template tidak memuat data pribadi tambahan.

## 4. Status efektif

`CertificateVerificationService::effectiveStatus()` menghitung status efektif:
sertifikat `issued`/`active` yang `valid_until`-nya sudah lewat dianggap
`expired` meskipun belum diproses command. Sertifikat valid hanya bila status
efektif `issued` atau `active`.

Status lain (`suspended`, `revoked`, `expired`, `replaced`) ditampilkan sebagai
tidak valid dengan label masing-masing.

## 5. Pencatatan verifikasi

Setiap verifikasi yang menemukan sertifikat (berdasarkan token maupun nomor)
mencatat baris `certificate_verifications`:

- `certificate_id`.
- `result` = status efektif.
- `verification_code` = SHA-256 dari `token mentah | APP_KEY` (untuk verifikasi
  nomor: `nomor sertifikat | APP_KEY`); token/nomor mentah tidak disimpan.
- `ip_hash` dan `user_agent_hash` = SHA-256 (tidak menyimpan IP/User-Agent asli).
- `verified_at` WIB.

Token tidak dikenal tidak mencatat baris dan mengembalikan halaman 404 ramah.
Nomor tidak dikenal pada form menampilkan pesan bahwa sertifikat tidak
ditemukan (200) tanpa membocorkan daftar sertifikat.

Riwayat verifikasi hanya dapat dilihat pengguna dengan permission
`certificates.view-verifications` dan scope akses sertifikat yang sesuai; data
dimuat secara kondisional hanya bila permission tersebut dimiliki.

## 6. Praktik keamanan

- Token acak 24 byte dari `random_bytes` (48 karakter hex) dan unik pada kolom
  `verification_token`; bukan kode berurutan.
- Pencarian nomor dibatasi panjang masukan (maks 120 karakter) dan tidak
  menerima wildcard/LIKE.
- Semua keluaran Blade di-escape; tidak ada `{!! !!}` dari input pengguna.
- Tidak memerlukan sesi sehingga cocok untuk pemindaian QR dari perangkat luar;
  rate limiter tetap membatasi penyalahgunaan per IP.
- Route publik tidak pernah memuat data PII di respons selain nama tersamar.
