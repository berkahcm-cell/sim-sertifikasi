# Portal Informasi Publik LSP KOMSINDO — Sprint 21B

Dokumentasi modul **Portal Informasi Publik** (`app/Modules/PublicPortal`) yang menyediakan informasi sertifikasi kompetensi tanpa login serta area pengelolaan konten dan publikasi bagi Admin LSP/Superadmin.

## Daftar Dokumen

| Dokumen | Isi |
| --- | --- |
| [architecture.md](architecture.md) | Arsitektur modul, pembagian controller/service, route, dan integrasi modul internal. |
| [public-pages.md](public-pages.md) | Halaman publik, data aktual yang ditampilkan, dan aturan visibilitas. |
| [scheme-and-schedule-publication.md](scheme-and-schedule-publication.md) | Publikasi skema, jadwal uji, kalender, status pendaftaran, dan pengaturan publikasi. |
| [ongoing-assessments.md](ongoing-assessments.md) | Halaman uji berlangsung, derivasi status waktu, dan perlindungan data pribadi asesi. |
| [guides-and-faq.md](guides-and-faq.md) | Panduan asesi, daftar isi, pencarian, FAQ, PDF, video, dan konten CMS. |
| [certificate-verification.md](certificate-verification.md) | Verifikasi sertifikat manual/QR, status berlaku, masking data, rate limit, dan log. |
| [admin-content-management.md](admin-content-management.md) | Pengelolaan panduan, FAQ, pengumuman, banner, publikasi, pengaturan, audit, dan riwayat. |
| [permissions-and-security.md](permissions-and-security.md) | RBAC, policy, sanitasi HTML/XSS, CSRF, header keamanan, dan prinsip minimisasi data. |
| [data-dictionary.md](data-dictionary.md) | Tabel baru, kolom tambahan, relasi, dan nilai status publikasi. |
| [sprint-21b-report.md](sprint-21b-report.md) | Laporan implementasi, hasil pengujian, batasan, dan tindak lanjut. |

## Prinsip Utama

1. **Data nyata, bukan data palsu.** Seluruh statistik, skema, jadwal, dan sertifikat berasal dari modul internal yang sudah ada (`SchemeManagement`, `Scheduling`, `Certification`, `ApplicationSettings` bila tersedia).
2. **Publikasi terkendali.** Skema hanya tampil bila aktif, terpublikasi, dan belum kedaluwarsa. Jadwal hanya tampil bila `is_public = true`, `public_published_at <= sekarang`, dan skemanya memenuhi syarat publik.
3. **Minimisasi data pribadi.** Halaman publik tidak menampilkan NIK, email, kontak, alamat asesi, hasil individual, atau dokumen internal. Verifikasi sertifikat hanya menampilkan nama pemegang yang disamarkan.
4. **Satu sistem registrasi.** Tombol pendaftaran publik mengarah ke route Sprint 21A `register.asesi.form` (`/register/asesi`), bukan sistem registrasi kedua.
5. **Pengelolaan terotorisasi dan teraudit.** Setiap perubahan konten/publikasi mencatat audit log dan riwayat publikasi.

## Cara Menjalankan Test

```bash
php artisan test tests/Feature/PublicPortal
```

Test menggunakan PostgreSQL database pengujian `sim_serti_komsindo_test`, `RefreshDatabase`, dan konfigurasi test di `phpunit.xml`.

## Catatan Lingkungan

- Target produksi: PHP 8.3, PostgreSQL, Laravel 12, AdminLTE 4/Bootstrap 5, Blade + Vite.
- Lingkungan lokal pengembangan saat implementasi memakai PHP 8.2.29 dan tetap kompatibel.
- Zona waktu aplikasi: `Asia/Jakarta`.
- Modul Application Settings Sprint 23A bersifat opsional bagi portal; bila kelasnya tersedia, identitas/logo dibaca dari layanan tersebut, dan bila belum tersedia portal memakai `system_settings`/config sebagai fallback.
