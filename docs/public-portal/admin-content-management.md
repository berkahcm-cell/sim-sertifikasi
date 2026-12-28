# Manajemen Konten dan Publikasi Admin

## 1. Akses Area Admin

Prefix: `/admin/portal-publik`, middleware `auth` dan permission Spatie. Tamu diarahkan ke login; pengguna tanpa role/permission mendapat 403. Menu sidebar **PORTAL PUBLIK** tampil sesuai permission pengguna.

## 2. Modul Pengelolaan

| Layar | Route utama | Permission | Fitur |
| --- | --- | --- | --- |
| Dashboard Portal | `admin.public-portal.dashboard` | `public_portal.view` | Ringkasan jumlah konten/publikasi dan tautan cepat. |
| Panduan Asesi | `admin.public-portal.guides.*` | `public_portal.manage-guides` | CRUD, unggah PDF, publish/unpublish, sanitasi HTML, audit, riwayat. |
| FAQ | `admin.public-portal.faqs.*` | `public_portal.manage-faqs` | CRUD, publish/unpublish, audit, riwayat. |
| Pengumuman | `admin.public-portal.announcements.*` | `public_portal.manage-announcements` | CRUD, unggulan, masa kedaluwarsa, publish/unpublish, sanitasi, audit, riwayat. |
| Banner | `admin.public-portal.banners.*` | `public_portal.manage-banners` | CRUD, masa tayang, warna latar tervalidasi, CTA tervalidasi, publish/unpublish, audit, riwayat. |
| Publikasi Skema & Jadwal | `admin.public-portal.publications.*` | `public_portal.manage-publications` | Publikasi/tarik skema; atur publikasi jadwal dan flag tampilan. |
| Pengaturan Portal | `admin.public-portal.settings.*` | `public_portal.manage-settings` | Sakelar uji berlangsung dan pendaftaran publik. |

Modul penjadwalan juga menyediakan form publikasi pada detail jadwal (`assessment-schedules.publication.update`) dengan permission dan layanan yang sama.

## 3. Status Publikasi

Nilai `status`: `draft`, `published`, `unpublished`.

- **Draft**: belum tampil di publik.
- **Published**: tampil bila `published_at` null atau sudah tercapai. Jika `published_at` di masa depan, konten berstatus terjadwal dan belum tampil.
- **Unpublished**: ditarik dari publik; `published_at` dikosongkan saat disimpan.
- Saat status `published` disimpan tanpa `published_at`, sistem mengisi waktu sekarang (`Asia/Jakarta`).

Publikasi melalui tombol publish mengisi `published_at` dengan waktu saat ini. Unpublish mengubah status menjadi `unpublished` tanpa menghapus konten.

## 4. Validasi dan Sanitasi

- Semua form admin memakai FormRequest (`GuideRequest`, `FaqRequest`, `AnnouncementRequest`, `BannerRequest`, `SchedulePublicationRequest`, `PortalSettingsRequest`).
- Konten HTML panduan dan pengumuman melewati `HtmlSanitizer`.
- URL video/CTA dibatasi skema yang aman (`http/https`, path relatif, atau anchor).
- `background_color` banner dibatasi regex warna/gradient aman dan panjang maksimum 255.
- Unggah PDF panduan divalidasi tipe/ukuran dan disimpan di disk privat `local`.
- CSRF token aktif pada seluruh form POST/PUT/DELETE melalui middleware web.

## 5. Audit Log

Setiap aksi mencatat `audit_logs` melalui `AuditLogService`, antara lain:
- `public_portal.guide.created/updated/published/unpublished/deleted`
- `public_portal.faq.*`
- `public_portal.announcement.*`
- `public_portal.banner.*`
- `public_portal.scheme.published/unpublished`
- `public_portal.schedule.updated`
- `public_portal.settings.updated`

## 6. Riwayat Publikasi

Tabel `public_publication_histories` mencatat tipe (`guide`, `faq`, `announcement`, `banner`, `scheme`, `schedule`, `settings`), id terkait (bila ada), aksi, status lama/baru, catatan, aktor, dan waktu. Riwayat tetap ada meskipun konten dihapus (ID konten disimpan, tanpa foreign key).

## 7. Pengujian Admin

`PublicPortalAdminTest` memverifikasi:
- redirect tamu dan 403 untuk pengguna tanpa permission;
- semua halaman admin dapat dirender Admin LSP;
- CRUD panduan dengan sanitasi XSS, unggah PDF, publish/unpublish, hapus, audit, dan riwayat;
- CRUD FAQ, pengumuman, banner, sanitasi, dan audit;
- publikasi/tarik skema, penolakan skema draft, publikasi jadwal dan flag tampilan, efek ke halaman publik;
- route publikasi di modul penjadwalan memakai aturan yang sama;
- pengaturan portal mengubah perilaku halaman publik dan tercatat di audit/riwayat.
