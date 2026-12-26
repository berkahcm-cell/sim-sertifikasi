# Laporan Sprint 22 - Modul Laporan dan Rekapitulasi

**Tanggal:** 22 Desember 2026
**Versi aplikasi:** `1.0.0-sprint22`
**Status:** Modul laporan dan rekapitulasi selesai; pengujian terarah lulus 48/48 tes (1.301 asersi). Addendum Administrasi Asesmen dan Cetak Dokumen selesai; 24/24 skenario integrasi PostgreSQL lulus (2.350 asersi), termasuk ekspor DOCX dan penomoran halaman PDF terjamin, lihat bagian 10.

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
- DOCX tidak diimplementasikan pada modul laporan (hanya PDF/XLSX/CSV). Ekspor DOCX tersedia untuk dokumen modul Administrasi Asesmen melalui addendum (bagian 10).
- Penomoran halaman PDF modul laporan bergantung pada Dompdf; penomoran halaman PDF terjamin (`Halaman N dari M`) diterapkan pada dokumen addendum Administrasi Asesmen.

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

**Status:** selesai; pengujian integrasi PostgreSQL addendum lulus 24/24 skenario (4 + 10 + 6 + 4 tes, 2.350 asersi). Ekspor DOCX dan penomoran halaman PDF terjamin telah diimplementasikan; tanda tangan elektronik tersertifikasi tetap **BLOCKED** menunggu sertifikat/penyedia eksternal. Lihat [dokumentasi addendum](../certification-administration/assessment-administration-overview.md).

### Cakupan yang Diimplementasikan

- Modul baru `App\Modules\CertificationAdministration` dengan 5 migration aditif (6 tabel: `assessment_admin_templates`, `assessment_admin_number_sequences`, `assessment_admin_documents`, `assessment_admin_document_histories`, `assessment_admin_print_logs`, `assessment_admin_minutes`), 6 model, 4 support enum, 15 service, 3 policy, konfigurasi `config/sim_serti.php`, 12 controller, 72 named route berprefix `admin/administrasi-asesmen`, dan 23 berkas Blade.
- Sidebar **Administrasi Sertifikasi**: 14 item untuk Superadmin/Admin LSP, 9 item untuk Admin TUK, 11 item untuk Asesor; Direktur/Admin Mitra/Asesi tidak melihat grup.
- Dashboard 10 kartu metrik dari PostgreSQL nyata dan filter tervalidasi (periode, skema, mitra, TUK, asesor, status).
- Dokumen cetak/pratinjau/PDF/DOCX: daftar hadir asesi (Hadir/Terlambat/Tidak Hadir/Izin/Belum dikonfirmasi), daftar hadir asesor (penugasan valid), surat tugas asesor (penugasan valid, asesor hanya miliknya), dokumen persiapan blok A-I, 11 jenis formulir pelaksanaan dari snapshot instrumen, hasil asesmen individu + rekap per jadwal/TUK/skema tanpa mencampur APL-02, rekomendasi hanya hasil submitted, keputusan sertifikasi hanya final/diratifikasi berlaku.
- Berita acara berversi: draf dari data nyata, pratinjau, cetak draf tidak memfinalisasi, review, finalisasi bernomor atomik, imutabilitas final, revisi beralasan dengan riwayat dan supersede versi lama, arsip, riwayat cetak.
- Template 7 jenis: CRUD, pratinjau, logo privat, header/kop/footer, hingga 4 penandatangan, orientasi A4, aktivasi/nonaktivasi (satu aktif per jenis), versi otomatis.
- Penomoran per jenis/periode dengan transaksi PostgreSQL, `pg_advisory_xact_lock`, `lockForUpdate`, unique index, retry, dan pelewatan nomor yang sudah terpakai.
- Registry tunggal, rekapitulasi dokumen, riwayat cetak, label `DOKUMEN INTERNAL LSP KOMSINDO`, catatan bukan format resmi BNSP, auth scope anti-IDOR, serta log IP/user-agent ter-hash SHA-256.
- Ekspor DOCX native (OOXML/ZIP melalui `DocxDocumentService`, tanpa dependensi Composer baru) untuk seluruh dokumen printable melalui 10 route `/docx` tambahan: daftar hadir asesi/asesor, surat tugas, dokumen persiapan, formulir, berita acara, hasil individu/rekap, rekomendasi, dan keputusan. Mengikuti template aktif (kop, logo tertanam, footer, penandatangan, orientasi lanskap), label internal, header privat, dan aturan izin/scope/state yang sama; log memakai `format=docx`, `action=docx`, audit `assessment_admin.docx`.
- Penomoran halaman PDF terjamin: setelah render Dompdf, teks `Halaman {PAGE_NUM} dari {PAGE_COUNT}` digambar pada setiap halaman (font DejaVu Sans) untuk semua dokumen PDF addendum.
- RBAC: 23 permission `assessment-admin.*` baru, katalog menjadi 252. Superadmin 252, Admin LSP 221, Admin TUK 65 (12 baru), Asesor 71 (16 baru), Direktur 80, Admin Mitra 59, Asesi 40.

### Pengujian Addendum

```text
tests/Feature/CertificationAdministration/AssessmentAdministrationRbacTest.php ............... 4 tes
tests/Feature/CertificationAdministration/AssessmentAdministrationDocumentsTest.php .......... 10 tes
tests/Feature/CertificationAdministration/AssessmentAdministrationMinutesTemplatesTest.php .. 6 tes
tests/Feature/CertificationAdministration/AssessmentAdministrationDocxOptionalTest.php ...... 4 tes
Total addendum: 24 tes, 2.350 asersi (PostgreSQL, RefreshDatabase)
Regresi terarah (Reports, RBAC, Sidebar, DataScope, Decisions, Certificates, Payments): 130 tes, 2.802 asersi lulus
```

Verifikasi tambahan: `composer validate`, `php artisan migrate --force` (5 migration aditif), `php artisan view:cache`, `npm run build`, dan `route:list --name=assessment-admin` (72 route).

### Kendala dan Pekerjaan Belum Selesai

- Docker CLI tidak tersedia lokal; verifikasi Docker Compose **BLOCKED**.
- Template/logo/nomor lisensi/penandatangan resmi LSP/BNSP tidak tersedia; digunakan label dan layout internal.
- Tanda tangan elektronik tersertifikasi **BLOCKED**: sertifikat, penyedia, dan kredensial eksternal belum tersedia; sistem tidak memalsukan atau mengklaim tanda tangan tersertifikasi.
- Ekspor DOCX modul laporan terpisah (di luar addendum Administrasi Asesmen) tidak diimplementasikan; yang tersedia hanya PDF/XLSX/CSV.
- Validasi kompatibilitas DOCX di Microsoft Word/LibreOffice belum dilakukan dalam lingkungan pengujian otomatis; pengujian saat ini memvalidasi struktur ZIP/OOXML, entri wajib, XML valid, header privat, dan teks dokumen.

### Dokumentasi Addendum

13 dokumen di `docs/certification-administration/`: `assessment-administration-overview.md`, `permissions-and-scope.md`, `data-model-and-migrations.md`, `dashboard-and-filters.md`, `attendance-documents.md`, `assignment-and-preparation-documents.md`, `forms-and-results-documents.md`, `recommendations-and-decisions.md`, `assessment-minutes.md`, `document-templates.md`, `numbering-and-registry.md`, `print-history-security.md`, `testing-and-limitations.md`.
