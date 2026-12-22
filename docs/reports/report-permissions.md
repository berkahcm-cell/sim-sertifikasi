# Permission dan Scope Laporan

Modul laporan menambahkan 15 permission baru dan mempertahankan dua permission warisan. Katalog total setelah Sprint 22 (modul laporan) adalah **229** permission.

## Permission

| Permission | Fungsi |
| --- | --- |
| `reports.view` | Warisan: melihat laporan. |
| `reports.export` | Warisan: mengekspor laporan. |
| `reports.dashboard.view` | Dashboard laporan dan riwayat ekspor. |
| `reports.applicants.view` | Laporan asesi. |
| `reports.registrations.view` | Laporan pendaftaran. |
| `reports.apl01.view` | Laporan APL-01. |
| `reports.apl02.view` | Laporan APL-02. |
| `reports.mitra.view` | Laporan Mitra. |
| `reports.tuk.view` | Laporan TUK. |
| `reports.assessors.view` | Laporan kinerja asesor. |
| `reports.assessments.view` | Laporan pelaksanaan dan hasil asesmen. |
| `reports.decisions.view` | Laporan keputusan sertifikasi. |
| `reports.certificates.view` | Laporan sertifikat. |
| `reports.finance.view` | Laporan keuangan (rekap, invoice, pembayaran). |
| `reports.export.pdf` | Ekspor PDF. |
| `reports.export.xlsx` | Ekspor XLSX. |
| `reports.export.csv` | Ekspor CSV. |

## Baseline Role

| Role | Permission laporan |
| --- | --- |
| Superadmin | 17 (semua). |
| Admin LSP | 17 (semua). |
| Direktur | 17 (semua). |
| Admin Mitra | 13: dashboard, asesi, pendaftaran, APL-01, APL-02, Mitra, TUK, asesmen, sertifikat, `reports.view`, dan 3 format ekspor. |
| Admin TUK | 13: sama dengan Admin Mitra, scope `tuk_id`. |
| Asesor | 6: dashboard, kinerja asesor, asesmen, 3 format ekspor. |
| Asesi | Tidak ada akses modul laporan internal. |

Admin Mitra/TUK tidak menerima laporan asesor, keputusan sertifikasi, atau keuangan LSP. Asesor tidak menerima laporan keuangan, keputusan, sertifikat, atau data lintas penugasan.

## Policy

`App\Modules\Reports\Policies\ReportPolicy`:

- `viewDashboard()`: `reports.dashboard.view`.
- `viewReport($user, $key)`: permission katalog laporan.
- `exportReport($user, $key, $format)`: permission laporan + permission format.
- `viewExportHistory()`: role Superadmin/Admin LSP/Direktur + `reports.dashboard.view`.

Route memakai middleware `auth`, `role`, dan `permission`. Policy dipakai untuk aturan tambahan dan riwayat.

## Scope

Semua query dimulai dari `DataScope`:

- Superadmin/Admin LSP/Direktur: LSP-wide.
- Admin Mitra: `mitra_id`.
- Admin TUK: `tuk_id`.
- Asesor: penugasan/jadwal/asesmen miliknya.
- Asesi: tidak diizinkan.

Filter ID di luar scope ditolak. Policy dan scope tidak dapat dilewati lewat parameter request.

## Sidebar

Grup `Laporan dan Rekapitulasi` berisi 12 item:

1. Dashboard Laporan
2. Laporan Asesi
3. Laporan Pendaftaran
4. Laporan APL-01
5. Laporan APL-02
6. Laporan Mitra
7. Laporan TUK
8. Laporan Asesor
9. Laporan Asesmen
10. Laporan Keputusan Sertifikasi
11. Laporan Sertifikat
12. Laporan Keuangan

Item disembunyikan bila pengguna tidak memiliki permission. Riwayat ekspor dapat diakses dari dashboard.

## Pengujian

`tests/Feature/Reports/ReportsRbacTest.php` memverifikasi akses per peran, penolakan Asesi, pembatasan format ekspor, scope Mitra/TUK/Asesor, dan riwayat ekspor.
