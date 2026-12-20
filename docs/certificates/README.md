# Sertifikat Digital dan Verifikasi QR Code (Sprint 20)

Modul `app/Modules/Certificates/` mengelola penerbitan sertifikat digital PDF,
QR Code, siklus hidup, penggantian, template berversi, pengaturan/penomoran,
dan halaman verifikasi publik pada SIM-SERTI KOMSINDO.

## Prinsip utama

- Sertifikat hanya diterbitkan dari **keputusan sertifikasi final `competent`
  yang sedang berlaku dan terotorisasi** melalui 12 pemeriksaan kelayakan.
- Nomor sertifikat unik dibuat dalam transaksi terkunci PostgreSQL dengan
  format dan kebijakan reset yang dapat diatur Superadmin.
- Snapshot data dibekukan saat penerbitan dan menjadi satu-satunya sumber
  dokumen. PDF dikunci dengan SHA-256 (`pdf_hash`) dan tidak pernah dibuat ulang
  secara diam-diam.
- QR Code SVG mengarah ke `/verify/{token}` memakai token acak 48 karakter hex
  yang tidak dapat ditebak.
- Halaman verifikasi publik dibatasi rate limiter per IP, tanpa login, dan hanya
  menampilkan ringkasan minimal tanpa PII atau data internal.
- Seluruh aksi pengelolaan melewati autentikasi, permission, policy, dan
  `DataScope` (anti-IDOR). Riwayat siklus hidup bersifat append-only.

## Status sertifikat

`not_issued`, `issued`, `active`, `suspended`, `revoked`, `expired`, `replaced`.

Sertifikat dianggap valid untuk verifikasi publik bila status efektifnya
`issued` atau `active` dan masa berlaku belum lewat.

## Alur singkat

1. Admin LSP/Superadmin memeriksa kelayakan (`GET /certificates/eligibility`)
   atau langsung menerbitkan melalui `POST /certificates/issue`.
2. `CertificateIssuanceService` mengunci pendaftaran, mengevaluasi ulang 12
   pemeriksaan, membuat nomor unik, snapshot, token/URL verifikasi, QR, riwayat,
   audit, lalu PDF immutable.
3. Admin LSP/Superadmin mengaktifkan, menangguhkan, mengaktifkan kembali,
   mencabut, atau mengajukan/menyetujui penggantian sesuai transisi status.
4. Command terjadwal `certificates:expire` (harian 00:10) menandai sertifikat
   terbit/aktif yang melewati `valid_until` sebagai kedaluwarsa.
5. Publik memverifikasi melalui `/verify` (nomor sertifikat) atau
   `/verify/{token}` (QR).

## Struktur modul

| Bagian | Lokasi |
| --- | --- |
| Controller | `app/Modules/Certificates/Http/Controllers/` |
| Request validasi | `app/Modules/Certificates/Http/Requests/` |
| Service | `app/Modules/Certificates/Services/` |
| DTO | `app/Modules/Certificates/DTO/CertificateEligibilityResult.php` |
| Route | `app/Modules/Certificates/routes/web.php` |
| Migration | `app/Modules/Certificates/Database/Migrations/` |
| Model/enum | `app/Modules/Certification/Models/`, `app/Enums/` |
| Policy | `app/Policies/CertificatePolicy.php`, `CertificateTemplatePolicy.php` |
| View | `resources/views/certificates/` |
| Test | `tests/Feature/Certificates/CertificateTest.php` |

## Placeholder yang belum diisi

Data resmi LSP (nama, alamat, kontak, situs web, logo/latar, penandatangan,
nomor rekening, kredensial gateway) tidak disertakan. Nilai default berasal dari
`config/sim_serti.php` / `.env.example` dengan label `DRAFT TEMPLATE` dan dapat
diubah Superadmin melalui halaman pengaturan dan template.

## Dokumentasi

- [Kelayakan dan Penerbitan](certificate-issuance-and-eligibility.md)
- [Penomoran dan Pengaturan](certificate-numbering-and-settings.md)
- [Siklus Hidup, Kedaluwarsa, dan Penggantian](certificate-lifecycle-and-replacement.md)
- [Verifikasi Publik](certificate-verification-public.md)
- [Matriks Permission](certificate-permission-matrix.md)
- [Keamanan dan Imutabilitas](certificate-security-and-immutability.md)
- [Kamus Data](certificate-data-dictionary.md)
