# Laporan Sprint 21B — Portal Informasi Publik LSP KOMSINDO

**Tanggal:** 28 Desember 2026  
**Status:** Implementasi dan pengujian selesai.  
**Commit:** `feat(public-portal): implement public certification information portal` (commit Sprint 21B; hash final dicantumkan pada laporan akhir).

## 1. Ringkasan

Sprint 21B menambahkan portal informasi publik tanpa login di `app/Modules/PublicPortal` yang terintegrasi dengan data internal aplikasi (skema, penjadwalan, sertifikat, pengaturan). Portal mencakup beranda, profil LSP, skema sertifikasi, jadwal uji, uji berlangsung, panduan asesi, pengumuman, cek sertifikat, serta area pengelolaan konten dan publikasi untuk Admin LSP/Superadmin. Sprint 21A tetap dipertahankan; seluruh tombol pendaftaran mengarah ke `/register/asesi` yang sudah ada.

## 2. Fitur yang Diselesaikan

### 2.1 Halaman Publik
- Beranda dengan identitas/logo dan statistik aktual (skema aktif, jadwal publik mendatang, asesmen berlangsung), banner, skema unggulan, jadwal mendatang, pengumuman, dan panduan.
- Profil LSP dengan identitas dan statistik aktual.
- `/skema-sertifikasi`: daftar dengan pencarian, filter kategori, pagination; detail unit/elememen/KUK, persyaratan aktif, biaya publik yang berlaku, TUK/mitra dari jadwal publik, dan info pendaftaran.
- `/jadwal-uji`: kalender bulanan + daftar, filter skema/TUK/tanggal/bulan, status pendaftaran publik, detail dengan kontrol tampilan mitra/nomor/asesor.
- `/uji-berlangsung`: status waktu aktual (Belum dimulai, Sedang berlangsung, Selesai, Ditunda, Dibatalkan), tanpa data pribadi asesi/hasil individual, nama asesor hanya bila diizinkan.
- `/panduan-asesi`: pencarian, filter kategori, daftar isi otomatis, video, unduh PDF, FAQ dengan pencarian.
- `/pengumuman`: daftar/detail pengumuman aktif.
- `/cek-sertifikat`: verifikasi manual nomor dan QR, status Valid/Aktif, Kedaluwarsa, Ditangguhkan, Dicabut, Belum Diterbitkan, Tidak ditemukan; masking nama; rate limit; log hash.

### 2.2 Area Admin
- Dashboard portal (`public_portal.view`).
- CRUD panduan (termasuk unggah PDF), FAQ, pengumuman, banner dengan status draft/published/unpublished/terjadwal.
- Publikasi/tarik skema dan pengaturan publikasi jadwal (termasuk dari halaman detail jadwal di modul Scheduling).
- Pengaturan portal: sakelar uji berlangsung dan pendaftaran publik.
- Sanitasi HTML, CSRF, validasi request, audit log, dan riwayat publikasi.
- RBAC 7 permission baru; Admin LSP mendapat seluruh permission portal; Superadmin otomatis semua.

### 2.3 Database
- Tabel baru: `public_guides`, `public_faqs`, `public_announcements`, `public_banners`, `public_publication_histories`.
- Kolom tambahan: `assessment_schedules` (`is_public`, `public_published_at`, `show_schedule_number_public`, `show_mitra_public`, `show_assessor_public`) dan `certification_fees` (`is_public`).
- Seeder migration konten awal: 10 panduan dan 8 FAQ.

### 2.4 Integrasi dan Kompatibilitas
- Memakai ulang `Scheme::published()` dan `CertificateVerificationService`.
- Route `/verify` dan `/verify/{token}` serta test sertifikat lama tetap berjalan.
- `CertificateVerificationService::present()` ditambah `issuer_name` secara aditif.
- Identitas portal memakai Application Settings bila tersedia dan fallback `system_settings`/config.
- Root `/` dikelola modul portal; pengguna login diarahkan ke dashboard.
- `SecurityHeaders` mengizinkan kamera hanya di `/cek-sertifikat`.

## 3. Pengujian

### 3.1 Test fitur baru

`tests/Feature/PublicPortal` — **22 tes, 340 asersi, lulus**:

| Suite | Tes | Cakupan |
| --- | --- | --- |
| `PublicPortalTest` | 10 | Beranda (data nyata/logo/privasi), banner/pengumuman aktif, skema (filter/pagination/detail publik), jadwal (kalender/filter/status/detail/pengaturan), uji berlangsung (status waktu/privasi/pengaturan), panduan (pencarian/TOC/FAQ/PDF), profil, redirect pengguna login. |
| `PublicPortalAdminTest` | 7 | Tamu/unauthorized, render semua halaman Admin LSP, CRUD panduan + sanitasi + PDF + audit + riwayat, CRUD FAQ/pengumuman/banner + sanitasi + audit, publikasi skema/jadwal, route publikasi modul penjadwalan, pengaturan portal. |
| `PublicCertificatePortalTest` | 5 | Semua status verifikasi dan tidak pernah valid untuk status tidak valid, ringkasan minimal + masking + hash log, token QR + route `/verify` lama, dicabut/ditangguhkan tidak valid, rate limit per IP. |

Skenario wajib yang tercakup antara lain: akses publik tanpa login, data aktual beranda, filter skema, detail skema tanpa dokumen internal, filter/kalender jadwal, status jadwal, detail jadwal dan pengaturan publikasi, privasi uji berlangsung, asesor hanya bila publik, panduan/FAQ/PDF, profil, registrasi ke route 21A, verifikasi semua status, QR/token, rate limit/anti-enumerasi, RBAC admin, CRUD/sanitasi/audit, publikasi skema/jadwal, pengaturan portal, dan kompatibilitas route lama.

### 3.2 Regresi modul terdampak

| Suite | Hasil |
| --- | --- |
| `tests/Feature/HomeTest.php` + `tests/Feature/SecurityHeadersTest.php` | 4 tes, 19 asersi, lulus |
| `tests/Feature/Certificates/CertificateTest.php` | 27 tes, 502 asersi, lulus |
| `tests/Feature/AssessmentScheduling/AssessmentSchedulingTest.php` | 26 tes, 105 asersi, lulus |
| `tests/Feature/Rbac` + `tests/Feature/Database/SeederTest.php` | 35 tes, 408 asersi, lulus |

Validasi tambahan: `php -l` berkas modul, `migrate:fresh` database uji PostgreSQL, dan route list portal (39 route admin + route publik) berhasil.

## 4. Yang Belum Dikerjakan / Keterbatasan

- Verifikasi runtime di Docker Compose/staging tidak dijalankan pada lingkungan lokal ini.
- Verifikasi QR melalui kamera perangkat bergantung pada dukungan browser/HTTPS dan diuji pada level header/permission serta route token; pemindaian kamera fisik tidak diotomatiskan.
- Unggah gambar banner berupa input path/URL (belum ada unggah berkas gambar khusus banner).
- Pencarian panduan/FAQ memakai pencarian teks database sederhana, bukan full-text search khusus.
- Konten awal panduan/FAQ adalah konten contoh yang sesuai fitur aktual dan dapat disunting admin.
- Modul Application Settings Sprint 23A berada di working tree terpisah dan tidak di-commit pada Sprint 21B; portal tetap berjalan dengan fallback.
- `pass.txt` tidak pernah dibaca, di-stage, atau di-commit.

## 5. Catatan Teknis dan Risiko

- Kolom `background_color` banner diperlebar menjadi 255 dan divalidasi regex aman agar gradient CSS dapat dipakai tanpa risiko injeksi.
- Policy `PublicContentPolicy` menerima instance model pada aksi create karena Laravel menghapus argumen class-string sebelum memanggil policy; controller sudah disesuaikan.
- Perhitungan status jadwal/berlangsung memakai `now('Asia/Jakarta')` dan dapat diuji dengan `Carbon::setTestNow()`.
- Throttle verifikasi sertifikat memakai konfigurasi yang sama dengan modul sertifikat lama.
- Riwayat publikasi tidak memakai foreign key polimorfik agar catatan tetap ada setelah penghapusan konten.

## 6. Rencana Tindak Lanjut

1. Uji asap (smoke test) portal pada lingkungan Docker/staging dengan HTTPS dan kamera perangkat.
2. Integrasikan penuh identitas/logo Application Settings setelah Sprint 23A di-commit.
3. Bila diperlukan, tambahkan unggah gambar banner dan pencarian full-text untuk panduan.
