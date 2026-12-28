# Arsitektur Modul Portal Publik

## 1. Lokasi dan Struktur

Modul berada di `app/Modules/PublicPortal/` dan dimuat otomatis oleh `ModuleServiceProvider` (route `routes/web.php` dan migration di `Database/Migrations`).

```
app/Modules/PublicPortal/
├── Database/Migrations/
├── Enums/PublicationStatus.php
├── Http/Controllers/
│   ├── Admin/       (dashboard, guide, FAQ, pengumuman, banner, publikasi, pengaturan)
│   └── Public/      (home, profil, skema, jadwal, uji berlangsung, panduan, pengumuman, sertifikat)
├── Http/Requests/   (validasi form admin, publikasi jadwal, pengaturan)
├── Models/          (PublicGuide, PublicFaq, PublicAnnouncement, PublicBanner, PublicPublicationHistory)
│   └── Concerns/HasPublicationStatus.php
├── Policies/PublicContentPolicy.php
├── Services/
│   ├── PublicPortalService.php
│   ├── PublicPortalIdentityService.php
│   ├── PublicContentService.php
│   ├── PublicPublicationService.php
│   ├── HtmlSanitizer.php
├── routes/web.php
└── resources (view berada di resources/views/public-portal dan layouts/public.blade.php)
```

## 2. Pemisahan Tanggung Jawab

| Komponen | Tanggung Jawab |
| --- | --- |
| `PublicPortalService` | Query data publik: beranda, daftar/detail skema, kalender/daftar/detail jadwal, uji berlangsung, panduan/FAQ, pengaturan portal, identitas. |
| `PublicPortalIdentityService` | Mengambil identitas LSP/aplikasi dan URL logo dari Application Settings (bila ada) dengan fallback `system_settings`/config. |
| `PublicContentService` | CRUD panduan, FAQ, pengumuman, banner; sanitasi HTML; unggah PDF panduan; publish/unpublish; audit dan riwayat. |
| `PublicPublicationService` | Publikasi/tarik skema, pengaturan publikasi jadwal, sakelar publikasi uji berlangsung/pendaftaran; audit dan riwayat. |
| `HtmlSanitizer` | Membersihkan HTML CMS dari script/event handler/URL berbahaya dengan allowlist tag artikel. |
| `HasPublicationStatus` | Scope `publiclyVisible`, `scheduled`, `active`/masa tayang, dan status publikasi efektif. |
| `PublicContentPolicy` | Otorisasi per jenis konten berdasarkan permission `public_portal.manage-*`. |

## 3. Integrasi Modul Internal

- **SchemeManagement (`Scheme`)**: memakai scope `published()` yang sudah ada (status Active, `is_active`, `published_at` tidak null, dan `effective_until` belum lewat). Relasi baru `certificationFees()` dan `publicCertificationFees()` ditambahkan secara aditif.
- **Scheduling (`AssessmentSchedule`)**: kolom publikasi baru dan method `publiclyVisible()`, `publicRegistrationStatus()`, `registrationIsOpen()`, `ongoingStatus()`.
- **Certification (`Certificate`)**: verifikasi memakai ulang `CertificateVerificationService` yang sudah ada. Route `/verify` dan `/verify/{token}` tetap dipertahankan; route portal `/cek-sertifikat` membungkus service yang sama.
- **Payments (`CertificationFee`)**: kolom `is_public` dan scope `public()` untuk membatasi tampilan biaya publik.
- **Application Settings (opsional)**: identitas dan logo portal mengikuti layanan aplikasi jika tersedia; fallback ke `system_settings`/config agar modul tetap berjalan mandiri.
- **Registration Sprint 21A**: seluruh tautan pendaftaran memakai `route('register.asesi.form')`. Tidak ada alur pendaftaran baru di portal.

## 4. Route Utama

### Publik (tanpa login)

| Method | Path | Name |
| --- | --- | --- |
| GET | `/` | `home` |
| GET | `/profil-lsp` | `public.profile` |
| GET | `/skema-sertifikasi` | `public.schemes.index` |
| GET | `/skema-sertifikasi/{scheme}` | `public.schemes.show` |
| GET | `/jadwal-uji` | `public.schedules.index` |
| GET | `/jadwal-uji/{schedule}` | `public.schedules.show` |
| GET | `/uji-berlangsung` | `public.ongoing` |
| GET | `/panduan-asesi` | `public.guides.index` |
| GET | `/panduan-asesi/{slug}/pdf` | `public.guides.pdf` |
| GET | `/panduan-asesi/{slug}` | `public.guides.show` |
| GET | `/pengumuman` | `public.announcements.index` |
| GET | `/pengumuman/{slug}` | `public.announcements.show` |
| GET | `/cek-sertifikat` | `public.certificates.index` |
| GET | `/cek-sertifikat/{token}` | `public.certificates.show` |

Route `home` menggantikan route `/` lama di `routes/web.php`; pengguna terautentikasi yang membuka `/` diarahkan ke dashboard oleh controller beranda.

### Admin (`/admin/portal-publik`, middleware `auth` + permission)

- Dashboard: `public_portal.view`.
- Panduan: `public_portal.manage-guides`.
- FAQ: `public_portal.manage-faqs`.
- Pengumuman: `public_portal.manage-announcements`.
- Banner: `public_portal.manage-banners`.
- Publikasi skema/jadwal: `public_portal.manage-publications`.
- Pengaturan portal: `public_portal.manage-settings`.

Di modul penjadwalan juga tersedia `POST /admin/assessment-schedules/{schedule}/publikasi` (`assessment-schedules.publication.update`) dengan permission `public_portal.manage-publications` dan policy `publishPublicly`.

## 5. Layout dan Tampilan

- Portal publik memakai layout tersendiri `resources/views/layouts/public.blade.php`, bukan layout dashboard admin.
- Seluruh halaman publik memakai Bahasa Indonesia dan format tanggal/waktu `Asia/Jakarta`.
- Tautan “Daftar Asesi” pada navigasi publik hanya ditampilkan bila pengaturan `public_portal_registration_enabled` aktif.
- Area admin memakai layout AdminLTE aplikasi dan menu sidebar bagian **PORTAL PUBLIK**.

## 6. Alur Data Ringkas

1. Admin mengisi/menyunting konten di area admin.
2. `PublicContentService`/`PublicPublicationService` memvalidasi, menyimpan, mencatat audit log, dan riwayat publikasi.
3. `PublicPortalService` membaca hanya data yang lolos filter publik (status, waktu publikasi, masa berlaku, scope skema).
4. Controller publik merender view Blade tanpa membawa data internal/PII.
