# Laporan Sprint 05 — Dashboard Multi-Role

Tanggal penyelesaian: 8 Desember 2026

## 1. Status

Sprint 05 **selesai secara fungsional** untuk lingkungan pengembangan lokal berbasis PostgreSQL. Tujuh dashboard role, filter tanggal, grafik, tabel aktivitas, progres sertifikasi, navigasi cepat, isolasi data, dan pengujian telah diimplementasikan. Verifikasi runtime Docker belum dilakukan karena Docker tidak tersedia pada mesin pengembangan.

Tidak ada `migrate:fresh` dan tidak ada database yang dihapus. Sprint 05 tidak menambah tabel baru; seluruh data dibaca dari skema Sprint 01–04.

## 2. Temuan Audit Singkat

| Area | Temuan | Tindakan |
| --- | --- | --- |
| Dashboard lama | Satu halaman statis untuk semua role, tanpa statistik nyata. | Diganti dispatch per role dan tujuh dashboard. |
| Statistik | Belum ada agregasi database. | KPI/chart dihitung dengan SQL PostgreSQL. |
| Filter tanggal | Belum ada. | `DateRange` dengan allow-list dan validasi. |
| Grafik | Belum ada library. | Chart.js 4.x melalui npm + Vite. |
| Isolasi data | `DataScope` tersedia dari Sprint 04. | Dipakai oleh dashboard mitra/TUK/asesor/asesi. |
| Cache | Belum ada. | Cache per scope + versi data, invalidasi event model. |
| Route role | Hanya `/dashboard`. | Ditambah tujuh route role dengan middleware `role:`. |
| Model `Tuk` | Import `AssessmentSchedule` memakai namespace salah (laten). | Diperbaiki ke `App\Modules\Scheduling\Models\AssessmentSchedule`. |
| Docker | Tidak tersedia di mesin pengembangan. | Tidak diklaim terverifikasi. |

## 3. Implementasi

### 3.1 Routing dan Controller

- `/dashboard` tetap menjadi pintu masuk tunggal; `DashboardController` memilih dashboard berdasarkan role efektif.
- Route role: `/dashboard/superadmin`, `/dashboard/admin-lsp`, `/dashboard/direktur`, `/dashboard/admin-mitra`, `/dashboard/admin-tuk`, `/dashboard/asesor`, `/dashboard/asesi`.
- Semua route memakai `auth` + `permission:dashboard.view`; route role menambahkan `role:{role}` sehingga role lain mendapat 403.
- Tujuh controller invokable memanggil service masing-masing dengan `DateRange` hasil validasi request.

### 3.2 Service dan Agregasi

- `DashboardService` menyediakan helper `monthlySeries`, `enumDistribution`, `groupedChart`, `chart`, `table`, `badge`, `activities`, `date`, `dateTime`, dan `shortcut`.
- Tujuh service role menyusun KPI, chart, tabel, aktivitas, progres, dan aksi cepat dari query nyata.
- Statistik memakai `COUNT`, `GROUP BY`, dan `TO_CHAR` PostgreSQL; tidak ada angka hardcoded.
- Tabel recent activity dibatasi 6–8 baris; relasi dimuat dengan eager loading.
- Bulan tanpa data diisi nol agar label grafik konsisten.
- Distribusi enum selalu menampilkan seluruh status.

### 3.3 Filter Tanggal

`DateRange` mendukung `today`, `7_days`, `30_days`, `this_month`, `this_year` (default), dan `custom`.

- `filter` divalidasi dengan allow-list.
- Rentang khusus wajib dua tanggal dan `end_date >= start_date`.
- Zona waktu `Asia/Jakarta`, format internal `Y-m-d`, tampilan `dd-mm-yyyy`.
- Filter diterapkan konsisten ke KPI, chart, dan tabel tanpa melebarkan data scope.

### 3.4 Cache

- `DashboardCache` memakai key `dashboard:{scope}:{dashboard}:{filter}:{from}:{to}:v{version}`.
- Scope membedakan global, mitra, TUK, asesor, dan asesi sehingga tidak ada kebocoran cache antar tenant.
- `DashboardCache::touch()` dipanggil pada event `saved` dan `deleted` seluruh model sumber.
- TTL melalui `sim_serti.dashboard_cache_ttl` (`DASHBOARD_CACHE_TTL`, default 300 detik).

### 3.5 Tampilan

- Komponen Blade reusable: KPI card, chart card, data table, recent activity, progress timeline, quick action, status badge, empty state, filter.
- Partial dashboard: `_kpis`, `_charts`, `_tables`, `_activity-actions`, `_progress`.
- Tujuh view role: `superadmin`, `admin-lsp`, `direktur`, `admin-mitra`, `admin-tuk`, `asesor`, `asesi`.
- Layout AdminLTE 4 dipertahankan; grid Bootstrap responsif untuk ponsel, tablet, dan desktop.
- Chart.js diinisialisasi dari atribut `data-*` JSON yang di-escape.
- Empty state “Data belum tersedia” tampil saat data kosong atau role belum terhubung ke entitas.

### 3.6 Isolasi Data

- Admin Mitra: `DataScope::registrations` + filter `mitra_id` untuk sertifikat, keputusan, dan jadwal.
- Admin TUK: `DataScope::schedules` + filter `tuk_id` untuk peserta, asesor, dan asesmen.
- Asesor: penugasan `assessor_id` melalui `schedule_assessors` dan asesmen.
- Asesi: `applicant.user_id` untuk pendaftaran, jadwal, dan sertifikat.
- Role tenant tanpa relasi valid mendapat query nol baris (fail closed).
- Parameter URL hanya memilih rentang tanggal; tidak dapat memperluas cakupan data.

## 4. File Baru

### Service dan Controller

- `app/Services/Dashboard/DateRange.php`
- `app/Services/Dashboard/DashboardCache.php`
- `app/Services/Dashboard/DashboardService.php`
- `app/Services/Dashboard/SuperadminDashboardService.php`
- `app/Services/Dashboard/AdminLspDashboardService.php`
- `app/Services/Dashboard/DirekturDashboardService.php`
- `app/Services/Dashboard/AdminMitraDashboardService.php`
- `app/Services/Dashboard/AdminTukDashboardService.php`
- `app/Services/Dashboard/AsesorDashboardService.php`
- `app/Services/Dashboard/AsesiDashboardService.php`
- `app/Http/Controllers/Dashboard/DashboardController.php`
- `app/Http/Controllers/Dashboard/SuperadminDashboardController.php`
- `app/Http/Controllers/Dashboard/AdminLspDashboardController.php`
- `app/Http/Controllers/Dashboard/DirekturDashboardController.php`
- `app/Http/Controllers/Dashboard/AdminMitraDashboardController.php`
- `app/Http/Controllers/Dashboard/AdminTukDashboardController.php`
- `app/Http/Controllers/Dashboard/AsesorDashboardController.php`
- `app/Http/Controllers/Dashboard/AsesiDashboardController.php`

### View dan Frontend

- `resources/views/dashboards/superadmin.blade.php`
- `resources/views/dashboards/admin-lsp.blade.php`
- `resources/views/dashboards/direktur.blade.php`
- `resources/views/dashboards/admin-mitra.blade.php`
- `resources/views/dashboards/admin-tuk.blade.php`
- `resources/views/dashboards/asesor.blade.php`
- `resources/views/dashboards/asesi.blade.php`
- `resources/views/dashboards/_kpis.blade.php`
- `resources/views/dashboards/_charts.blade.php`
- `resources/views/dashboards/_tables.blade.php`
- `resources/views/dashboards/_activity-actions.blade.php`
- `resources/views/dashboards/_progress.blade.php`
- `resources/views/components/dashboard/kpi-card.blade.php`
- `resources/views/components/dashboard/chart-card.blade.php`
- `resources/views/components/dashboard/data-table.blade.php`
- `resources/views/components/dashboard/recent-activity.blade.php`
- `resources/views/components/dashboard/progress-timeline.blade.php`
- `resources/views/components/dashboard/quick-action.blade.php`
- `resources/views/components/dashboard/status-badge.blade.php`
- `resources/views/components/dashboard/empty-state.blade.php`
- `resources/views/components/dashboard/filter.blade.php`
- `resources/js/dashboard-charts.js`

### Dokumentasi dan Test

- `docs/sprint-reports/sprint-05-report.md`
- `docs/dashboard/dashboard-architecture.md`
- `docs/dashboard/dashboard-role-specification.md`
- `docs/dashboard/dashboard-data-dictionary.md`
- `tests/Feature/Dashboard/DashboardRoleTest.php`

## 5. File Diubah

- `routes/web.php` — delapan route dashboard.
- `app/Providers/AppServiceProvider.php` — registrasi invalidasi cache dashboard.
- `app/Modules/TUKManagement/Models/Tuk.php` — perbaikan import `AssessmentSchedule`.
- `config/sim_serti.php` — versi `1.0.0-sprint05` dan `dashboard_cache_ttl`.
- `resources/views/components/sidebar.blade.php` — label Sprint 05.
- `resources/css/app.css` — gaya quick action, empty state, timeline, chart wrapper.
- `vite.config.js` — input `dashboard-charts.js`.
- `resources/views/layouts/app.blade.php` — `@stack('scripts')` sudah tersedia; tidak berubah.
- `package.json`, `package-lock.json` — `chart.js` 4.x.
- `tests/Feature/DashboardTest.php` — ekspektasi dashboard baru.
- `README.md` — status, fitur, route, versi, hasil verifikasi.
- `.env`, `.env.example` — `APP_VERSION=1.0.0-sprint05`.

## 6. Pengujian

Perintah:

```bash
php artisan test
```

Hasil akhir:

```text
Tests: 128 passed (540 assertions)
Duration: 73.98s
```

Cakupan baru Sprint 05 (`tests/Feature/Dashboard/DashboardRoleTest.php`):

- Render tujuh dashboard dengan data nyata.
- Isolasi Admin Mitra (registrasi/peserta mitra lain tidak terlihat).
- Isolasi Admin TUK (peserta TUK lain tidak terlihat).
- Isolasi Asesor (asesi di luar penugasan tidak terlihat).
- Dashboard Asesi menampilkan progres dan riwayat pribadi.
- Role tidak dapat membuka dashboard role lain (403).
- Empty state saat tidak ada data atau role belum terhubung.
- Filter tanggal mengubah statistik (hari ini, 30 hari, tahun ini, custom).
- Validasi rentang khusus yang terbalik.
- Agregasi grafik bulanan sesuai jumlah registrasi.
- Distribusi role Superadmin sesuai jumlah pengguna aktual.
- KPI Admin Mitra tidak memasukkan mitra lain.

Pemeriksaan tambahan:

- `php artisan route:list --except-vendor`: **41 route** terdaftar, termasuk 8 route dashboard.
- `vendor/bin/pint` pada file Sprint 05: berhasil (beberapa perbaikan otomatis).
- `npm run build`: berhasil; chunk `dashboard-charts` dihasilkan.
- `php -l` pada seluruh file PHP baru: tanpa syntax error.
- Tidak memakai `migrate:fresh`.

## 7. Kendala dan Pekerjaan Tertunda

1. **Docker tidak tersedia.** `docker compose up`, `docker compose ps`, dan test di container tidak dapat dijalankan. Verifikasi dilakukan langsung dengan PHP 8.2.29, PostgreSQL 14.5, dan Node.js.
2. **Modul operasional belum memiliki route.** Navigasi cepat menampilkan item nonaktif “Modul berikutnya” bila route belum ada; tautan akan aktif otomatis saat modul dibuat.
3. **Data pengembangan kosong.** Database pengembangan hanya berisi role dan permission; dashboard menampilkan empty state sampai data operasional diisi.
4. **Screenshot UI belum tersedia.** Halaman dapat diakses manual pada server lokal.
5. **Export laporan belum ada.** Permission `reports.export` tersedia; proteksi endpoint harus ditambahkan saat endpoint dibuat.

## 8. Kesimpulan

Sprint 05 memenuhi acceptance criteria yang dapat diuji pada lingkungan lokal: tujuh dashboard role dengan data PostgreSQL nyata, filter tanggal tervalidasi, grafik Chart.js, tabel aktivitas dan progres, navigasi cepat berbasis permission, cache aman per tenant, isolasi data lintas mitra/TUK/asesor/asesi, empty state, serta pengujian positif dan negatif. Tidak ada regresi pada 114 pengujian Sprint 01–04; total pengujian menjadi 128 dan seluruhnya lulus. Sprint 05 siap di-commit dengan pesan `feat(dashboard): implement multi-role dashboards`.
