# Verifikasi Sertifikat Publik

## 1. Route

| Route | Keterangan |
| --- | --- |
| `GET /cek-sertifikat` (`public.certificates.index`) | Form verifikasi manual nomor sertifikat; menampilkan hasil bila parameter `number` dikirim. |
| `GET /cek-sertifikat/{token}` (`public.certificates.show`) | Verifikasi token QR; 404 + pesan tidak ditemukan untuk token tidak valid/tidak dikenal. |
| `GET /verify` dan `GET /verify/{token}` | Route lama dari modul Sertifikat tetap dipertahankan dan berfungsi. |

Kedua kelompok route memakai `CertificateVerificationService` yang sama, sehingga aturan status, masking, dan log konsisten.

## 2. Status Efektif

Status ditentukan dari status sertifikat, tanggal kedaluwarsa, dan status publikasi:

| Kondisi | Label portal |
| --- | --- |
| Aktif dan masih berlaku | Valid / Aktif |
| Melewati `valid_until` | Kedaluwarsa |
| Ditangguhkan | Ditangguhkan |
| Dicabut | Dicabut |
| Belum diterbitkan | Belum Diterbitkan |
| Nomor/token tidak dikenal | Tidak ditemukan |

Sertifikat yang dicabut, ditangguhkan, kedaluwarsa, belum diterbitkan, atau tidak ditemukan **tidak pernah** dianggap valid. Sertifikat yang belum dipublikasikan juga tidak valid.

## 3. Informasi yang Ditampilkan

Hanya ringkasan minimal:
- nomor sertifikat;
- nama pemegang yang disamarkan (format inisial + masking, mis. `B*** R***`);
- skema;
- tanggal terbit dan berlaku sampai;
- nama LSP penerbit;
- status efektif dan keterangan;
- waktu verifikasi.

Tidak ditampilkan: NIK, email, alamat, kontak, nomor dokumen internal, atau data pribadi lain. Pengujian memastikan NIK/email/nama lengkap tidak muncul di respons.

## 4. Token QR

- Token diverifikasi dengan regex `^[A-Za-z0-9_-]{16,100}$`.
- Token tidak valid/tidak dikenal tidak dicatat sebagai verifikasi dan tidak membocorkan apakah token mirip dengan data lain.
- QR pada sertifikat adalah tautan verifikasi resmi, bukan tanda tangan digital. Hal ini dinyatakan pada halaman hasil.
- Kamera untuk pemindaian QR diizinkan hanya pada path `/cek-sertifikat` melalui `SecurityHeaders`: `Permissions-Policy: camera=(self), microphone=(), geolocation=()`. Path lain tetap `camera=()`.

## 5. Anti-Enumerasi dan Rate Limiting

- Throttle `certificate-verification` membatasi jumlah percobaan per IP per menit.
- Batas diambil dari `config('sim_serti.certificate_verification_rate_limit', 30)`.
- Permintaan melebihi batas mendapat HTTP 429 dan tidak menambah log verifikasi.
- Nomor/token tidak dikenal tidak membuat log verifikasi baru.

## 6. Log Verifikasi

- Verifikasi yang valid dicatat pada `certificate_verifications` (tabel modul Sertifikat).
- `verification_code` berisi hash `sha256(rawTokenAtauNomor . '|' . config('app.key'))`, bukan nilai mentah.
- Log menyimpan `certificate_id`, IP, user-agent, dan hasil sesuai implementasi layanan lama.
- Jumlah log sebanding dengan verifikasi valid, bukan dengan percobaan enumerasi.

## 7. Pengujian

`PublicCertificatePortalTest` mencakup:
- status Valid/Aktif, Kedaluwarsa, Ditangguhkan, Dicabut, Belum Diterbitkan, Tidak ditemukan;
- ringkasan minimal, masking nama, dan nama penerbit;
- token QR dan kompatibilitas route `/verify`;
- token dicabut/ditangguhkan tidak pernah valid;
- rate limit per IP dan jumlah log yang proporsional.
