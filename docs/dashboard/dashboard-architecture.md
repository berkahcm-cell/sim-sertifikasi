# Arsitektur Dashboard SIM-SERTI KOMSINDO

Dokumen ini menjelaskan arsitektur dashboard multi-role Sprint 05. Seluruh angka dashboard berasal dari database PostgreSQL; tidak ada statistik hardcoded.

## 1. Tujuan

- Menyediakan satu titik masuk `/dashboard` yang menampilkan dashboard sesuai role pengguna.
- Menyediakan route khusus per role agar dapat ditautkan langsung dan tetap dilindungi role middleware.
- Menjaga isolasi data: dashboard mitra, TUK, asesor, dan asesi hanya menampilkan data miliknya.
- Menyajikan KPI, grafik, tabel aktivitas, progres sertifikasi, dan navigasi cepat yang konsisten di desktop, tablet, dan mobile.

## 2. Alur Request

```text
GET /dashboard[/{role}]
        │
        ├── middleware auth
        ├── middleware permission:dashboard.view
        ├── middleware role:{role}   (khusus route per role)
        │
        ▼
Dashboard\{Role}DashboardController::__invoke
        │
        ├── DateRange::fromRequest($request)   # validasi filter tanggal
        ▼
App\Services\Dashboard\{Role}DashboardService::data($user, $range)
        │
        ├── DashboardCache::remember(scope, range, role, closure)
        ├── DataScope (untuk role mitra/TUK/asesor/asesi)
        ├── Query agregasi PostgreSQL
        ▼
View dashboards/{role}.blade.php
        │
        ├── <x-dashboard.filter>
        ├── <x-dashboard.kpi-card>
        ├── <x-dashboard.chart-card>
        ├── <x-dashboard.data-table>
        ├── <x-dashboard.recent-activity>
        ├── <x-dashboard.progress-timeline>
        └── <x-dashboard.quick-action>
```

`/dashboard` memakai `DashboardController` yang membaca role efektif pengguna lalu memanggil controller role melalui `app()->call(...)`. Route `/dashboard/{role}` memakai middleware `role:` sehingga pengguna tidak dapat membuka dashboard role lain.

## 3. Komponen Utama

| Komponen | Lokasi | Tanggung jawab |
| --- | --- | --- |
| `DashboardController` | `app/Http/Controllers/Dashboard/` | Dispatch `/dashboard` berdasarkan role efektif. |
| `DateRange` | `app/Services/Dashboard/DateRange.php` | Value object filter tanggal tervalidasi. |
| `DashboardCache` | `app/Services/Dashboard/DashboardCache.php` | Cache per role + scope + rentang + versi data. |
| `DashboardService` | `app/Services/Dashboard/DashboardService.php` | Helper agregasi, chart, tabel, badge, aktivitas, shortcut. |
| `{Role}DashboardService` | `app/Services/Dashboard/` | Query dan susunan data khusus tiap role. |
| `{Role}DashboardController` | `app/Http/Controllers/Dashboard/` | Membangun `DateRange` dan merender view role. |
| Blade components | `resources/views/components/dashboard/` | Komponen UI yang dapat dipakai ulang, bebas query. |
| Partial dashboard | `resources/views/dashboards/` | Menyusun KPI, chart, tabel, progres, aktivitas, dan aksi cepat. |
| Chart.js entry | `resources/js/dashboard-charts.js` | Inisialisasi canvas dari data JSON server. |

## 4. Filter Tanggal

Nilai yang didukung (`DateRange::FILTERS`):

- `today` — hari ini.
- `7_days` — 7 hari terakhir termasuk hari ini.
- `30_days` — 30 hari terakhir termasuk hari ini.
- `this_month` — awal sampai akhir bulan berjalan.
- `this_year` — awal sampai akhir tahun berjalan (default).
- `custom` — rentang `start_date` sampai `end_date`.

Aturan:

- Tanggal memakai zona waktu `Asia/Jakarta`.
- Format internal `Y-m-d`, ditampilkan `dd-mm-yyyy`.
- `filter` divalidasi dengan allow-list; nilai asing ditolak.
- Rentang khusus wajib mengisi kedua tanggal dan `end_date >= start_date`.
- Rentang yang sedang berjalan memakai akhir periode; filter bergulir memakai akhir hari ini.
- Filter diterapkan pada query KPI, chart, dan tabel yang relevan, tanpa melebarkan `DataScope`.

## 5. Strategi Query dan Kinerja

- Statistik dihitung dengan agregasi SQL (`COUNT`, `GROUP BY`, `TO_CHAR`) di PostgreSQL, bukan di PHP atau Blade.
- Grafik bulanan mengisi bulan tanpa data dengan nol agar label konsisten.
- Distribusi enum selalu menampilkan seluruh status yang dikenal, termasuk nol.
- Tabel recent activity dibatasi 6–8 baris teratas.
- Relasi yang dipakai tabel dimuat dengan eager loading (`with`) untuk menghindari N+1.
- Tidak ada query di dalam file Blade; seluruh data disiapkan service.

## 6. Cache

`DashboardCache` memakai key:

```text
dashboard:{scope}:{dashboard}:{filter}:{from}:{to}:v{version}
```

- `scope` membedakan `global`, `mitra:{id}`, `tuk:{id}`, `assessor:{id}`, dan `asesi:{user_id}` sehingga cache tidak bocor antar tenant.
- `version` adalah kunci global `dashboard:data-version`.
- Setiap model sumber dashboard (`User`, `Mitra`, `Tuk`, `Scheme`, `Assessor`, `Applicant`, `Registration`, `Apl01Form`, `Apl01Document`, `DocumentVerification`, `Apl02Form`, `AssessmentSchedule`, `ScheduleApplicant`, `ScheduleAssessor`, `Assessment`, `AssessmentResult`, `AssessorRecommendation`, `CertificationDecision`, `Certificate`) memicu `DashboardCache::touch()` pada event `saved` dan `deleted`.
- TTL diatur melalui `sim_serti.dashboard_cache_ttl` (`DASHBOARD_CACHE_TTL`, default 300 detik).

Karena versi berubah saat data berubah, perubahan sumber langsung membuat cache lama tidak terpakai meskipun TTL belum habis.

## 7. Keamanan dan Isolasi Data

- Semua route dashboard memerlukan `auth`, `permission:dashboard.view`, dan untuk route per role juga `role:{role}`.
- Dashboard role tenant dimulai dari `DataScope`:
  - `admin_mitra` → `mitra_id` pengguna.
  - `admin_tuk` → `tuk_id` pengguna.
  - `asesor` → penugasan `assessor_id` pada asesmen/jadwal.
  - `asesi` → `applicant.user_id` pengguna.
- Pengguna tenant tanpa relasi valid mendapat query nol baris (fail closed).
- Parameter URL hanya memilih rentang tanggal; parameter tidak dapat memperluas cakupan data.
- Tidak ada data pribadi yang ditampilkan pada halaman publik.

## 8. Chart.js

- `chart.js` 4.x diinstal melalui npm dan dimasukkan sebagai input Vite `resources/js/dashboard-charts.js`.
- Server mengirim `labels` dan `datasets` sebagai atribut data JSON yang di-escape.
- Tipe chart yang dipakai: `line`, `bar`, dan `doughnut`.
- Bila total data nol, komponen menampilkan empty state “Data belum tersedia” alih-alih canvas kosong.
- Grafik responsif dengan `maintainAspectRatio: false` dan tinggi minimum yang ditetapkan komponen.

## 9. Responsivitas

- Kartu KPI memakai grid Bootstrap: 1 kolom di ponsel, 2 di tablet, 3–4 di desktop.
- Grafik 1 kolom di bawah `lg`, 2 kolom di desktop.
- Tabel dibungkus `.table-responsive`.
- Filter tanggal menumpuk vertikal di layar kecil dan menyamping di desktop.
- Komponen menggunakan kelas utilitas Bootstrap 5 dan gaya `sim-*` pada `resources/css/app.css`.

## 10. Batasan

- Modul operasional (mitra, TUK, pendaftaran, jadwal, asesmen, sertifikat) belum memiliki route CRUD; navigasi cepat menampilkan item nonaktif dengan label “Modul berikutnya” bila route belum tersedia.
- Verifikasi runtime Docker belum dilakukan karena Docker tidak tersedia pada mesin pengembangan.
