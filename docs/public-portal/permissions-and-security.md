# Permission, Keamanan, dan Privasi

## 1. Permission Baru

Grup katalog: `public_portal` (label **Portal Informasi Publik**).

| Permission | Fungsi |
| --- | --- |
| `public_portal.view` | Melihat dashboard dan data publikasi portal. |
| `public_portal.manage-guides` | Mengelola panduan asesi. |
| `public_portal.manage-faqs` | Mengelola FAQ. |
| `public_portal.manage-announcements` | Mengelola pengumuman. |
| `public_portal.manage-banners` | Mengelola banner. |
| `public_portal.manage-publications` | Mempublikasikan skema dan jadwal. |
| `public_portal.manage-settings` | Mengelola pengaturan publikasi portal. |

### Matriks Role

| Role | Permission portal |
| --- | --- |
| Superadmin | Seluruh permission katalog (otomatis). |
| Admin LSP | Ketujuh permission `public_portal.*`. |
| Role lain | Tidak diberikan secara default; dapat diberikan melalui manajemen role. |

Seeder `PermissionSeeder` dan `RolePermissionSeeder` menyinkronkan katalog/matriks; test RBAC dan seeder tetap lulus.

## 2. Policy

- `PublicContentPolicy` terdaftar untuk `PublicGuide`, `PublicFaq`, `PublicAnnouncement`, dan `PublicBanner` di `AppServiceProvider`.
- `create`, `update`, `delete`, dan `publish` memetakan model ke permission `manage-*` masing-masing.
- `PublicContentPolicy::create()` menerima instance model dari controller (`new PublicGuide`, dst.) agar tipe konten dapat ditentukan; ini menghindari hilangnya argumen class-string pada resolusi policy Laravel.
- `AssessmentSchedulePolicy::publishPublicly()` mensyaratkan manager + `public_portal.manage-publications` + hak lihat jadwal.
- Route admin juga dilindungi middleware `permission:...` sebagai lapisan pertahanan berlapis.

## 3. Sanitasi dan XSS

- Konten HTML CMS disimpan setelah `HtmlSanitizer::clean()`.
- Elemen berbahaya dan isinya dibuang; atribut `on*`, `srcdoc`, `formaction`, `xlink:href`, dan `javascript:` dihapus.
- Blade melakukan escaping output standar; konten HTML tersanitasi dirender pada halaman detail sesuai allowlist.
- URL CTA banner dibatasi regex `^(https?://|/|#)`.
- Warna latar banner dibatasi pola warna/gradient yang aman.
- Unggahan PDF dibatasi validasi dan disimpan di disk privat; unduhan melalui controller yang memeriksa status publik panduan.

## 4. CSRF, Session, dan Header

- Middleware web Laravel menyediakan CSRF token dan session.
- `SecurityHeaders` menetapkan `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy`, `Cross-Origin-Opener-Policy`, dan `Permissions-Policy`.
- `Permissions-Policy` kamera hanya `camera=(self)` pada `/cek-sertifikat`; path lain `camera=()`.

## 5. Rate Limiting

- `/cek-sertifikat` dan `/cek-sertifikat/{token}` memakai `throttle:certificate-verification`.
- Batas per IP per menit dari `sim_serti.certificate_verification_rate_limit` (default 30).
- Percobaan melebihi batas mendapat 429 tanpa menambah log verifikasi.

## 6. Perlindungan Data Pribadi

Prinsip minimisasi data diterapkan pada semua halaman publik:
- Tidak ada NIK, email, kontak, alamat, atau dokumen identitas asesi.
- Nama pemegang sertifikat disamarkan (`B*** R***`).
- Nama asesor hanya tampil bila `show_assessor_public = true`.
- Nama Mitra hanya tampil bila `show_mitra_public = true`.
- Nomor jadwal hanya tampil bila `show_schedule_number_public = true`.
- Data skema internal (unit nonaktif, persyaratan nonaktif, biaya nonpublik, skema draft/kedaluwarsa) tidak pernah dikirim ke tampilan publik.

## 7. Token dan Log Verifikasi

- Token QR divalidasi formatnya sebelum pencarian.
- Token/nomor mentah tidak disimpan di log verifikasi; yang disimpan adalah hash SHA-256 dengan `APP_KEY`.
- Nomor/token tidak dikenal tidak dicatat dan tidak membocorkan keberadaan data (pesan seragam “Tidak ditemukan”).
- QR bukan tanda tangan digital; halaman hasil menjelaskan hal ini.

## 8. Pengujian Keamanan

Cakupan test:
- guest/unauthorized ditolak;
- sanitasi XSS pada panduan dan pengumuman;
- masking dan ketiadaan PII pada verifikasi serta uji berlangsung;
- status dicabut/ditangguhkan tidak valid;
- rate limit dan hash log;
- header keamanan tetap lulus `SecurityHeadersTest`.
