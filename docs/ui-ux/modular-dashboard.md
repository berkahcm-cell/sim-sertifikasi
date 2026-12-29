# Dashboard Modular dan Navigasi Berkelompok

Dokumentasi implementasi Sprint UI/UX Dashboard Modular Card Icon SIM-SERTI KOMSINDO.

## 1. Ringkasan

Dashboard modular menambahkan lapisan UI/UX baru di atas dashboard role yang sudah ada tanpa menghapus
KPI, grafik, tabel, aktivitas, navigasi cepat, maupun test lama. Seluruh modul, kartu, halaman grup,
pencarian, dan sidebar membaca konfigurasi terpusat:

- `config/dashboard_modules.php` — definisi kelompok, submodul, ikon, deskripsi, route, permission,
  dan override per role.
- `App\Support\Navigation\ModuleRegistry` — memvalidasi route dan permission di backend, membentuk
  daftar grup yang dapat diakses, halaman grup, dan hasil pencarian.
- `App\Services\Dashboard\DashboardOverviewService` — menghitung statistik aktual, badge tindak lanjut,
  progres 10 tahap sertifikasi, dan data welcome dari database dengan `DataScope`.
- `App\Support\Rbac\MenuBuilder` — membangun section sidebar dari `ModuleRegistry` agar konsisten
  dengan kartu dashboard.

## 2. Struktur File

### Backend

| File | Fungsi |
|---|---|
| `config/dashboard_modules.php` | Registry konfigurasi grup dan submodul |
| `app/Support/Navigation/ModuleRegistry.php` | Resolusi permission, route, cache konfigurasi, grup, pencarian |
| `app/Services/Dashboard/DashboardOverviewService.php` | Statistik aktual, badge, progres sertifikasi, welcome |
| `app/Http/Controllers/Dashboard/ModuleGroupController.php` | Halaman grup modul `/dashboard/modules/{group}` |
| `app/Http/Controllers/Dashboard/ModuleSearchController.php` | Pencarian modul `/dashboard/modules/search` |
| `app/Support/Rbac/MenuBuilder.php` | Sidebar dari registry |
| `app/Http/Controllers/Dashboard/*DashboardController.php` | Menggabungkan data lama dengan `overview` |

### View dan Komponen Blade

| Komponen | File | Fungsi |
|---|---|---|
| `x-dashboard-stat-card` | `resources/views/components/dashboard-stat-card.blade.php` | Kartu statistik aktual |
| `x-module-group-card` | `resources/views/components/module-group-card.blade.php` | Kartu kelompok modul dengan jumlah submodul dan badge |
| `x-module-card` | `resources/views/components/module-card.blade.php` | Kartu submodul dengan ikon, deskripsi, dan status |
| `x-module-search` | `resources/views/components/module-search.blade.php` | Form pencarian modul |
| `x-sidebar-menu-group` | `resources/views/components/sidebar-menu-group.blade.php` | Grup sidebar AdminLTE 4 yang dapat dilipat |
| `x-dashboard-activity` | `resources/views/components/dashboard-activity.blade.php` | Aktivitas terbaru dari data aktual |
| `x-certification-progress` | `resources/views/components/certification-progress.blade.php` | Progres sertifikasi 10 tahap |

Partial dan view tambahan:

- `resources/views/dashboards/_overview.blade.php` — welcome, statistik, pencarian, kartu modul, progres,
  dan aktivitas yang disisipkan ke tujuh dashboard role.
- `resources/views/dashboard/modules/group.blade.php` — halaman kelompok modul.
- `resources/views/dashboard/modules/search.blade.php` — halaman hasil pencarian modul.
- `resources/views/components/sidebar.blade.php` — sidebar AdminLTE 4 dengan treeview berkelompok.
- `resources/css/app.css` — gaya kartu, pencarian, welcome, progres, dan sidebar.

## 3. Route

Route baru terdaftar di `routes/web.php` di bawah prefix `dashboard` dengan middleware
`auth` dan `permission:dashboard.view`:

| Method | URI | Name | Keterangan |
|---|---|---|---|
| GET | `/dashboard/modules/search` | `dashboard.modules.search` | Pencarian modul terfilter permission |
| GET | `/dashboard/modules/{group}` | `dashboard.modules.show` | Halaman kelompok modul |

Aturan akses:

- Grup yang tidak dikenal menghasilkan **404**.
- Grup yang dikenal tetapi pengguna tidak memiliki satu pun submodul aktif di dalamnya menghasilkan **403**.
- Setiap submodul aktif selalu memiliki URL route nyata; item yang belum tersedia ditandai
  `Dalam Pengembangan` dan tidak dapat diklik.

## 4. Kelompok Modul

Kelompok dan urutan kartu berasal dari `config/dashboard_modules.php`:

1. **Data Master** — mitra, TUK, asesor, asesi, import asesor/asesi.
2. **Skema Sertifikasi** — skema sertifikasi dan unit kompetensi.
3. **Pendaftaran Sertifikasi** — registrasi asesi, data pendaftaran, APL-01, APL-02, verifikasi administrasi.
4. **Pelaksanaan Asesmen** — jadwal, penugasan asesor, instrumen, pelaksanaan, hasil asesmen.
5. **Administrasi Asesmen** — dashboard administrasi, dokumen, daftar hadir, surat tugas, dokumen persiapan,
   formulir, berita acara, hasil, rekomendasi, keputusan, rekapitulasi dokumen, template, riwayat cetak.
6. **Keputusan dan Sertifikat** — rekomendasi asesor, keputusan sertifikasi, penerbitan, sertifikat, verifikasi.
7. **Keuangan** — tarif sertifikasi, invoice, pembayaran, rekapitulasi pembayaran, pengaturan pembayaran.
8. **Komunikasi WhatsApp** — dashboard, kirim notifikasi, progress, template, riwayat, nomor pengirim.
9. **Laporan dan Rekapitulasi** — dashboard laporan dan 11 laporan operasional/keuangan.
10. **Portal Publik** — halaman publik dan pengelolaan konten portal.
11. **Administrasi Sistem** — pengguna, role, permission, pengaturan aplikasi, backup, dan placeholder
    Audit Log (`Dalam Pengembangan`).

## 5. Pemetaan Role dan Permission

Visibilitas ditentukan oleh `ModuleRegistry` menggunakan permission Spatie pengguna, termasuk override
role untuk route/label yang berbeda:

| Role | Perilaku utama |
|---|---|
| Superadmin | Melihat seluruh modul aktif dan placeholder Audit Log |
| Admin LSP | Modul operasional LSP, administrasi asesmen, laporan, WhatsApp, portal publik, pengguna/role/permission, backup |
| Direktur | Modul monitoring sesuai permission read-only, laporan lengkap, backup |
| Admin Mitra | Data Master terbatas, Pendaftaran, Pelaksanaan, Keputusan, Keuangan (invoice/pembayaran sendiri), 9 laporan operasional |
| Admin TUK | Data Master terbatas, Pendaftaran, Pelaksanaan, Administrasi Asesmen terbatas, Keputusan, Keuangan terbatas, 9 laporan operasional |
| Asesor | Skema, Data Master terbatas, Pendaftaran, Pelaksanaan dengan route `my` untuk penugasan/pelaksanaan/hasil, Administrasi Asesmen terbatas, laporan asesor/asesmen, WhatsApp terbatas |
| Asesi | Profil sendiri, skema, pendaftaran/APL sendiri, jadwal/hasil sendiri, keputusan/sertifikat sendiri, invoice/pembayaran sendiri, portal publik; tidak melihat laporan internal atau administrasi sistem |

Contoh override penting:

- Admin Mitra: `Data Mitra` → `Profil Mitra Saya`, `Master Asesi` → `Data Peserta`,
  `Data Pendaftaran` → `Pendaftaran Peserta`, invoice/pembayaran memakai route `payments.my.*`.
- Admin TUK: `Data TUK` → `Profil TUK Saya`, invoice/pembayaran memakai route `payments.my.*`.
- Asesor: `Penugasan Asesor` → `Penugasan Saya` dengan route `assessor-assignments.my.index`,
  pelaksanaan dan hasil memakai route `*.my.index` dengan permission `*-assigned`/`*-own`.
- Asesi: `Data Saya` memakai `applicant.profile.edit`, pendaftaran memakai `registrations.my.index`,
  APL-02 memakai `apl02.my.index`, jadwal memakai `assessment-schedules.my.index`.

Statistik dashboard memakai `DataScope` sehingga Admin Mitra, Admin TUK, Asesor, dan Asesi hanya
melihat data dalam lingkupnya. Rekomendasi asesor dihitung terpisah dari keputusan sertifikasi final.

## 6. Pencarian Modul

`ModuleSearchController` menerima parameter `q` (maksimal 100 karakter) dan memanggil
`ModuleRegistry::search()`. Pencarian mencocokkan nama submodul, deskripsi, nama kategori, dan slug
kelompok. Hasil hanya berisi submodul aktif yang boleh diakses pengguna. Jika tidak ada hasil,
halaman menampilkan pesan kosong.

## 7. Menambah Kelompok atau Submodul Baru

1. Tambahkan definisi kelompok pada `config/dashboard_modules.php` bagian `groups` dengan `label`,
   `description`, `icon`, dan `variant`.
2. Tambahkan item pada bagian `items` dengan `group`, `label`, `description`, `icon`, `route`,
   `permission`, dan `active`.
3. Pastikan route dengan nama tersebut benar-benar ada dan memiliki middleware permission yang sesuai.
4. Jika label/route/permission berbeda untuk role tertentu, tambahkan `role_overrides` dengan key
   value role (`superadmin`, `admin_lsp`, `direktur`, `admin_mitra`, `admin_tuk`, `asesor`, `asesi`).
5. Jalankan test dashboard modular. Sidebar, kartu dashboard, halaman grup, dan pencarian akan otomatis
   mengikuti konfigurasi baru.
6. Jika memperbarui konfigurasi saat cache aktif, bersihkan cache aplikasi atau naikkan versi cache pada
   `ModuleRegistry::CACHE_KEY`.

## 8. Optimasi

- Konfigurasi registry di-cache sebagai array selama satu jam.
- Statistik memakai query `COUNT` agregat dengan builder `DataScope`, bukan memuat seluruh model.
- Aktivitas dan data lama tetap memakai eager loading yang sudah ada pada service dashboard.
- Tidak ada dependency JavaScript baru; interaksi treeview memakai AdminLTE 4 dan Bootstrap 5 yang sudah
  terpasang melalui Vite.

## 9. Hasil Test

Test baru berada di `tests/Feature/Dashboard/ModularDashboardTest.php` dan telah dijalankan dengan hasil:

- `php artisan test tests/Feature/Dashboard/ModularDashboardTest.php`: **7 passed (456 assertions)**.
- Rangkaian test lama yang terkait (`DashboardTest`, `DashboardRoleTest`, `SidebarTest`, `ReportsRbacTest`):
  **31 passed** pada eksekusi yang sama.

Cakupan test baru:

- dashboard terbuka untuk tujuh role;
- kartu dan sidebar hanya menampilkan modul yang diizinkan;
- seluruh submodul aktif memiliki route nyata dan halaman grup dapat dibuka;
- pencarian modul terfilter permission;
- akses langsung grup tanpa permission menghasilkan 403 dan grup tidak dikenal 404;
- statistik aktual serta isolasi data Mitra, TUK, Asesor, dan Asesi;
- halaman modul lama tetap dapat dibuka.
