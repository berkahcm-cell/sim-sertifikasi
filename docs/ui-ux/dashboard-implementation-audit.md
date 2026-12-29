# Audit Implementasi Dashboard Modular SIM-SERTI KOMSINDO

Tanggal audit: 30 Desember 2026

## 1. Ruang Lingkup

Audit dilakukan sebelum perubahan UI/UX untuk memetakan kondisi aktual aplikasi terhadap kebutuhan
Sprint UI/UX Dashboard Modular Card Icon. Cakupan audit:

- PRD dan dokumentasi modul yang tersedia.
- Struktur direktori `app/Modules`, `app/Services/Dashboard`, `app/Support/Rbac`, dan controller dashboard.
- Route web/API dan permission middleware.
- Dashboard tujuh role yang sudah ada beserta service, view, dan test.
- Layout AdminLTE 4, navbar, sidebar, breadcrumb, CSS, JavaScript, dan konfigurasi Vite.
- Spatie RBAC: role, permission, `RolePermissionMatrix`, `MenuBuilder`, dan `DataScope`.

## 2. Arsitektur yang Ditemukan

- Framework: Laravel 12, PHP 8.2 lokal, PostgreSQL, Blade, AdminLTE 4, Bootstrap 5, Bootstrap Icons, Vite.
- Arsitektur: Modular Monolith dengan modul di `app/Modules/*` dan route yang didaftarkan oleh service provider modul.
- Dashboard lama:
  - `/dashboard` (`dashboard`) melakukan dispatch berdasarkan role.
  - Tujuh route role: `dashboard.superadmin`, `dashboard.admin-lsp`, `dashboard.direktur`,
    `dashboard.admin-mitra`, `dashboard.admin-tuk`, `dashboard.asesor`, `dashboard.asesi`.
  - Semua route dashboard dilindungi `auth`, `permission:dashboard.view`, dan `role:<role>`.
  - Setiap role memakai service turunan `DashboardService` dan view di `resources/views/dashboards`.
- RBAC:
  - Spatie Permission dengan katalog terpusat `App\Support\Rbac\PermissionCatalog`.
  - Matriks default ada di `RolePermissionMatrix` dan di-seed oleh `RbacSeeder`.
  - `DataScope` menyediakan query builder yang sudah dibatasi untuk mitra, TUK, asesor, dan asesi.
  - `MenuBuilder` sebelumnya membangun sidebar datar berdasarkan role/permission.
- Layout:
  - `layouts/app.blade.php` memakai AdminLTE `layout-fixed`, `app-sidebar`, navbar, dan `app-content`.
  - Navbar sudah memiliki tombol notifikasi, identitas pengguna, role, avatar, menu profil, dan logout.
  - Halaman memakai `x-page-header` dan `x-breadcrumb`.
- Aset:
  - Tema navy/putih sudah ada di `resources/css/app.css` dengan variabel `--sim-primary` dan `--sim-surface`.
  - JavaScript minimal saat ini hanya inisialisasi tooltip dan terjemahan skip link AdminLTE.

## 3. Inventaris Route dan Permission

Total route bernama yang terdaftar: 633 route. Route GET tanpa parameter: 188 route. Route tersebut
menjadi sumber kebenaran untuk pemetaan kartu modul. Ringkasan route utama per kelompok:

| Kelompok | Route pokok | Permission utama |
|---|---|---|
| Data Master | `mitras.index`, `tuks.index`, `assessors.index`, `applicants.index` | `mitras.view`, `tuks.view`, `assessors.view`, `applicants.view` |
| Skema Sertifikasi | `schemes.index`, `competency-units.index` | `schemes.view`, `competency_units.view` |
| Pendaftaran Sertifikasi | `registrations.index`, `apl01.index`, `apl02.index`, `registrations.my.*`, `apl02.my.index` | `registrations.view`, `apl01.view`, `apl02.view` |
| Pelaksanaan Asesmen | `assessment-schedules.*`, `assessor-assignments.*`, `assessment-instruments.index`, `assessment-executions.*`, `assessment-results.*` | permission jadwal, penugasan, instrumen, pelaksanaan, dan hasil |
| Administrasi Asesmen | `admin.assessment-admin.*` | `assessment-admin.*` |
| Keputusan dan Sertifikat | `admin.assessment-admin.recommendations.index`, `certification-decisions.index`, `certificates.issue.form`, `certificates.index`, `verify.index` | `assessment-admin.recommendations.view`, `certification-decision.view`, `certificates.issue`, `certificates.view` |
| Keuangan | `admin.certification-fees.index`, `admin.invoices.index`, `admin.payments.index`, `payments.my.*`, `admin.finance.index`, `admin.payment-settings.edit` | `certification-fees.view`, `invoices.view`, `payments.view`, `payment-reports.view`, `payment-settings.view` |
| Komunikasi WhatsApp | `whatsapp.dashboard`, `whatsapp.send.index`, `whatsapp.progress.index`, `whatsapp.templates.index`, `whatsapp.history.index`, `whatsapp.sender.edit` | `whatsapp.view`, `whatsapp.template.view`, `whatsapp.history.view` |
| Laporan | `admin.reports.*` | `reports.*.view` |
| Portal Publik | `public.*` dan `admin.public-portal.*` | publik terbuka dan `public_portal.*` |
| Administrasi Sistem | `users.index`, `roles.index`, `permissions.index`, `admin.application-settings.dashboard`, `admin.backup-restore.dashboard` | `users.view`, `roles.view`, `permissions.view`, `settings.view`, `backup.view` |

Permission yang sudah ada tidak diubah karena seluruh route aktual sudah memiliki middleware yang sesuai
dengan matriks role.

## 4. Peta Role dan Permission

| Role | Cakupan data | Kelompok modul yang dapat diakses |
|---|---|---|
| Superadmin | Global | Seluruh kelompok dan submodul aktif |
| Admin LSP | Global LSP | Data Master, Skema, Pendaftaran, Pelaksanaan, Administrasi Asesmen, Keputusan, Keuangan, WhatsApp, Laporan, Portal Publik, Administrasi Sistem terbatas |
| Direktur | Global (read-only sesuai permission) | Data Master, Skema, Pendaftaran, Pelaksanaan, Keputusan, Keuangan (lihat), Laporan, Portal Publik terbatas, Backup |
| Admin Mitra | `mitra_id` sendiri | Data Master terbatas, Pendaftaran, Pelaksanaan, Keputusan, Keuangan terbatas, Laporan terbatas |
| Admin TUK | `tuk_id` sendiri | Data Master terbatas, Pendaftaran, Pelaksanaan, Administrasi Asesmen terbatas, Keputusan, Keuangan terbatas, Laporan terbatas |
| Asesor | Jadwal/asesmen yang ditugaskan | Skema, Data Master terbatas, Pendaftaran, Pelaksanaan (penugasan sendiri), Administrasi Asesmen terbatas, Laporan terbatas, WhatsApp terbatas |
| Asesi | Data milik sendiri | Data Master (profil sendiri), Skema, Pendaftaran sendiri, Pelaksanaan, Keputusan & Sertifikat sendiri, Keuangan sendiri |

## 5. Dashboard Lama dan Kontrak Test

Dashboard lama memiliki KPI, grafik, tabel, aktivitas, navigasi cepat, dan progres sertifikasi.
Test yang sudah ada masih mengharapkan teks lama seperti `Total Pengguna`, `Distribusi Pengguna per Role`,
`Pendaftaran Baru`, `Persentase Kompeten`, `Ringkasan Kinerja Mitra`, `Progres Sertifikasi`,
`Riwayat Pendaftaran`, `Navigasi Cepat`, dan `Periode`. Selain itu:

- `SidebarTest` mengharapkan label `Dashboard Mitra`, `Profil Mitra Saya`, `Data Peserta`,
  `Audit Log`, `Dashboard Asesi`, dan `Pendaftaran Saya` serta URL permission yang sesuai.
- `ReportsRbacTest` mengharapkan section sidebar bernama persis `Laporan dan Rekapitulasi` dengan
  jumlah dan urutan item tertentu untuk setiap role, dan Asesi tidak melihat teks tersebut di dashboard.
- `DashboardRoleTest` memverifikasi scoping data mitra, TUK, asesor, dan asesi serta data KPI aktual.

Karena itu implementasi modular ditambahkan sebagai lapisan baru di atas dashboard lama tanpa menghapus
konten, partial, atau label lama yang masih diuji.

## 6. Kebutuhan yang Belum Tersedia di Aplikasi

Beberapa item desain tidak memiliki route atau modul aktual dan tidak boleh dibuat sebagai tautan palsu:

- **Audit Log**: permission `audit_logs.view` ada, tetapi tidak ada route halaman audit log. Item sidebar
  ditampilkan nonaktif dengan keterangan `Dalam Pengembangan`.
- **Galeri Kegiatan** pada Portal Publik: tidak ada route aktual.
- **Route index mandiri Elemen Kompetensi dan Kriteria Unjuk Kerja**: data dikelola melalui halaman
  `competency-units.index`; tidak ada route GET terpisah.
- **Riwayat Transaksi Keuangan**: tidak ada route terpisah; riwayat pembayaran/invoice dipetakan ke
  halaman pembayaran dan invoice aktual.
- **API khusus dashboard modular**: tidak diperlukan; dashboard memakai route web yang ada.

Item yang tidak tersedia tidak dihitung sebagai submodul aktif dan tidak ditautkan ke route yang tidak ada.

## 7. Risiko dan Keputusan Teknis

- Menu dan kartu modul harus berasal dari satu konfigurasi terpusat agar sidebar, kartu, halaman grup,
  dan pencarian selalu konsisten.
- Pemeriksaan permission harus dilakukan di backend melalui `ModuleRegistry`, bukan hanya menyembunyikan
  elemen di frontend. Akses langsung ke halaman grup tanpa submodul yang diizinkan harus menghasilkan 403.
- Statistik harus memakai `DataScope` dan query agregat langsung ke PostgreSQL, tanpa data dummy.
- Progress sertifikasi harus memisahkan rekomendasi asesor dari keputusan sertifikasi final.
- Perubahan CSS/JS harus mempertahankan AdminLTE 4, Bootstrap 5, dan pipeline Vite yang sudah ada.
- Perubahan Sprint 21C dan pekerjaan sebelumnya yang belum di-commit harus dipertahankan; `pass.txt`
  tidak boleh dibaca, di-stage, atau di-commit.

## 8. Kesimpulan Audit

Aplikasi sudah memiliki fondasi route, permission, data scoping, dan dashboard per role yang memadai.
Implementasi yang diperlukan adalah:

1. Registry modul terpusat berbasis konfigurasi dan permission.
2. Service overview dashboard untuk statistik aktual, grup modul, progress, dan badge.
3. Halaman grup modul dan pencarian modul dengan otorisasi backend.
4. Komponen Blade reusable dan integrasi ke tujuh dashboard tanpa menghapus konten lama.
5. Sidebar AdminLTE 4 yang dapat dilipat dan konsisten dengan registry.
6. Test fitur untuk akses, permission, scoping, route, pencarian, dan statistik aktual.
