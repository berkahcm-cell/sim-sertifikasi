# Laporan Sprint 22 - Modul Laporan dan Rekapitulasi

**Tanggal:** 22 Desember 2026
**Versi aplikasi:** `1.0.0-sprint22`
**Status:** Modul laporan dan rekapitulasi selesai; pengujian terarah lulus 48/48 tes (1.301 asersi). Addendum Administrasi Asesmen dan Cetak Dokumen dibahas pada bagian terpisah di bawah.

## 1. Kondisi Awal

- HEAD Git saat mulai: `4864155` (Sprint 20) dengan Sprint 21 sudah di-commit pada `a26a2b8`.
- Modul operasional Sprint 11-21 sudah menyediakan data asesi, pendaftaran, APL-01/APL-02, Mitra, TUK, asesor, jadwal, pelaksanaan, hasil, keputusan, sertifikat, dan keuangan.
- Belum ada dashboard rekapitulasi lintas modul, halaman laporan baca-saja, filter global terpadu, maupun ekspor laporan privat dengan audit.
- Katalog permission sebelum sprint: 214.

## 2. Audit dan Kesenjangan

| Area | Temuan |
| --- | --- |
| Rekapitulasi | Belum ada halaman laporan lintas modul; data hanya tersedia per modul. |
| Filter | Belum ada filter global (periode, skema, Mitra, TUK, asesor, status) dengan validasi server. |
| Ekspor | Belum ada ekspor PDF/XLSX/CSV terpusat; beberapa modul hanya punya CSV/PDF lokal. |
| Audit | Belum ada pencatatan buka/ekspor laporan tanpa PII. |
| RBAC | Belum ada permission laporan granular maupun policy laporan. |
| Dashboard | Belum ada ringkasan angka lintas modul sesuai permission. |

## 3. Fitur yang Diimplementasikan

1. **Katalog laporan** (`Support/ReportCatalog.php`): 13 kunci laporan (12 halaman + 2 tab keuangan) dengan slug, kolom, filter status, permission, dan route.
2. **Dashboard laporan** (`Services/DashboardReportService.php`): kartu ringkasan per laporan yang hanya muncul bila pengguna memiliki permission terkait; angka dari PostgreSQL aktual dengan scope/filter sama.
3. **12 halaman laporan**: Asesi, Pendaftaran, APL-01, APL-02, Mitra, TUK, Kinerja Asesor, Pelaksanaan & Hasil Asesmen, Keputusan Sertifikasi, Sertifikat, dan Keuangan (tab Rekap/Invoice/Pembayaran).
4. **Filter global terpadu** (`Filters/ReportFilterService.php`): periode, tahun/bulan, skema, Mitra, TUK, asesor, status, pencarian, pengurutan, paginasi; seluruh parameter divalidasi server-side dan tidak dapat memperluas scope.
5. **Scope server-side**: semua kueri dimulai dari `DataScope`; ID filter di luar scope ditolak.
6. **Ekspor privat** (`Exports/*`): PDF (Dompdf A4 landscape), XLSX (PhpSpreadsheet, sheet `Laporan` + `Ringkasan`), dan CSV (UTF-8 BOM + proteksi formula); header `private, no-store`, nama berkas `laporan-{slug}-{from}-{to}-{Ymd-His}.{ext}`.
7. **Audit buka/ekspor** (`Services/ReportAuditService.php`): `report.open` dan `report.export` ke `audit_logs` tanpa NIK, nama, isi baris, atau istilah pencarian; riwayat ekspor di `/admin/reports/exports`.
8. **RBAC**: 15 permission laporan baru + 2 warisan, policy `ReportPolicy`, dan grup sidebar **Laporan dan Rekapitulasi** berisi 12 item.
9. **Konsistensi domain**: APL-02 K/BK tetap penilaian mandiri; rekomendasi asesor terpisah dari keputusan; hanya pembayaran `verified` dihitung penerimaan; invoice `cancelled` dikecualikan; statistik keputusan hanya `is_current` final; statistik sertifikat mengikuti status aktual.
10. **Label internal**: seluruh dokumen dan PDF diberi label `DOKUMEN INTERNAL LSP KOMSINDO` dan catatan bukan dokumen resmi BNSP.

## 4. Migration dan Tabel

Modul laporan **tidak membuat tabel baru**. Seluruh data dibaca dari tabel domain yang sudah ada. Tidak ada migration aditif maupun destruktif pada sprint ini untuk modul laporan.

## 5. Route

28 route terdaftar di bawah `admin/reports` (middleware `auth`, `role` internal, `permission`):

| Area | Route |
| --- | --- |
| Dashboard | `GET /admin/reports` (`admin.reports.dashboard`) |
| Riwayat ekspor | `GET /admin/reports/exports` |
| Asesi | `GET /admin/reports/asesi`, `.../asesi/export` |
| Pendaftaran | `GET /admin/reports/pendaftaran`, `.../pendaftaran/export` |
| APL-01 | `GET /admin/reports/apl-01`, `.../apl-01/export` |
| APL-02 | `GET /admin/reports/apl-02`, `.../apl-02/export` |
| Mitra | `GET /admin/reports/mitra`, `.../mitra/export` |
| TUK | `GET /admin/reports/tuk`, `.../tuk/export` |
| Kinerja Asesor | `GET /admin/reports/kinerja-asesor`, `.../kinerja-asesor/export` |
| Pelaksanaan & Hasil | `GET /admin/reports/pelaksanaan-asesmen`, `.../pelaksanaan-asesmen/export` |
| Keputusan | `GET /admin/reports/keputusan-sertifikasi`, `.../keputusan-sertifikasi/export` |
| Sertifikat | `GET /admin/reports/sertifikat`, `.../sertifikat/export` |
| Keuangan | `GET /admin/reports/keuangan`, `.../keuangan/export` |
| Invoice | `GET /admin/reports/keuangan/invoice`, `.../invoice/export` |
| Pembayaran | `GET /admin/reports/keuangan/pembayaran`, `.../pembayaran/export` |

## 6. Permission

15 permission baru: `reports.dashboard.view`, `reports.applicants.view`, `reports.registrations.view`, `reports.apl01.view`, `reports.apl02.view`, `reports.mitra.view`, `reports.tuk.view`, `reports.assessors.view`, `reports.assessments.view`, `reports.decisions.view`, `reports.certificates.view`, `reports.finance.view`, `reports.export.pdf`, `reports.export.xlsx`, `reports.export.csv`; ditambah warisan `reports.view` dan `reports.export`. Katalog total menjadi **229**.

Baseline role: Superadmin/Admin LSP/Direktur 17; Admin Mitra/Admin TUK 13 (scope `mitra_id`/`tuk_id`); Asesor 6 (scope penugasan); Asesi tidak memiliki akses.

## 7. Hasil Pengujian

```text
tests/Feature/Reports/ReportsModuleTest.php ....... 23 tes
tests/Feature/Reports/ReportsExportTest.php ....... 12 tes
tests/Feature/Reports/ReportsRbacTest.php ......... 12 tes
Total: 48 tes, 1.301 asersi, ~261 detik (PostgreSQL)
```

Regresi terarah (82 tes, 1.478 asersi): `SidebarTest`, `RbacSeederTest`, `DataScopeTest`, `CertificationDecisionTest`, `PaymentModuleTest`, `CertificateTest` — seluruhnya lulus.

## 8. Kendala

- Docker CLI tidak tersedia lokal; verifikasi Docker Compose **BLOCKED**.
- Template/logo/nomor lisensi resmi LSP/BNSP tidak tersedia; digunakan label internal.
- DOCX tidak diimplementasikan (hanya PDF/XLSX/CSV).
- Penomoran halaman PDF bergantung pada Dompdf dan belum dijamin untuk semua tata letak.

## 9. Dokumentasi

- `docs/reports/reports-overview.md`
- `docs/reports/report-data-dictionary.md`
- `docs/reports/report-filters-and-periods.md`
- `docs/reports/report-exports.md`
- `docs/reports/report-audit-and-history.md`
- `docs/reports/report-permissions.md`
- `docs/reports/financial-reports.md`
- `docs/reports/report-performance-and-scaling.md`
- `docs/reports/report-limitations.md`

## 10. Addendum - Administrasi Asesmen dan Cetak Dokumen

_Diisi setelah implementasi addendum._
