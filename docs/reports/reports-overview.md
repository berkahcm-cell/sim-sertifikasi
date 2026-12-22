# Modul Laporan dan Rekapitulasi - Ringkasan

Modul `app/Modules/Reports` menyediakan dashboard dan 12 halaman laporan baca-saja untuk kebutuhan internal LSP KOMSINDO. Semua data berasal dari PostgreSQL aktual melalui model domain yang sudah ada; modul ini tidak membuat tabel laporan, tidak menyalin data domain, dan tidak pernah mengubah data operasional.

## Tujuan

- Menyediakan rekapitulasi asesi, pendaftaran, APL-01, APL-02, Mitra, TUK, kinerja asesor, pelaksanaan/hasil asesmen, keputusan sertifikasi, sertifikat, dan keuangan.
- Menjaga konsistensi definisi status dengan modul sumber (Sprint 11-21).
- Menerapkan scope server-side per peran sehingga Admin Mitra/TUK/Asesor tidak dapat membuka data di luar kewenangannya.
- Menyediakan ekspor PDF, XLSX, dan CSV yang privat, terekam audit, serta bebas PII berlebih.

## Batasan Penting

- Laporan **tidak** mengubah data. Tidak ada endpoint tulis di modul ini.
- Laporan tidak mengklaim format resmi BNSP/LSP. Semua dokumen diberi label `DOKUMEN INTERNAL LSP KOMSINDO`.
- APL-02 K/BK adalah **penilaian mandiri Asesi**, bukan hasil asesmen resmi.
- Rekomendasi asesor ditampilkan terpisah dari keputusan sertifikasi resmi.
- Hanya pembayaran berstatus `verified` yang dihitung sebagai penerimaan.
- Invoice `cancelled` tidak dihitung dalam total tagihan.
- Hanya keputusan `is_current = true` dengan status final kompeten/belum kompeten yang masuk statistik keputusan final.
- Statistik sertifikat mengikuti status aktual sertifikat, bukan sekadar keputusan kompeten.

## Struktur Modul

| Komponen | Lokasi | Tanggung jawab |
| --- | --- | --- |
| Katalog | `Support/ReportCatalog.php` | Metadata 13 kunci laporan, slug, kolom, filter status, permission, route. |
| Query | `Queries/*` | Kueri agregat per domain dengan scope dan filter. |
| Filter | `Filters/ReportFilter.php`, `ReportFilterService.php` | Validasi dan normalisasi filter global. |
| Service | `Services/ReportService.php` | Orkestrasi data, statistik, total, dan data ekspor. |
| Dashboard | `Services/DashboardReportService.php` | Kartu ringkasan sesuai permission pengguna. |
| Ekspor | `Exports/*` | CSV, XLSX (PhpSpreadsheet), PDF (Dompdf), sanitasi, header privat. |
| Audit | `Services/ReportAuditService.php` | `report.open`/`report.export` di `audit_logs` tanpa PII. |
| Policy | `Policies/ReportPolicy.php` | Permission per laporan, format ekspor, dan riwayat. |
| Route | `routes/web.php` | 28 route terautentikasi di bawah `admin/reports`. |
| View | `resources/views/reports/*` | Dashboard, halaman laporan, PDF, riwayat ekspor. |

## Alur Permintaan

1. Middleware `auth` + `role` internal memblokir Asesi dari modul laporan.
2. Middleware `permission` memeriksa permission laporan/format.
3. `ReportRequestResolver` menentukan laporan efektif (termasuk tab keuangan).
4. `ReportFilterService` memvalidasi periode, filter, dan scope.
5. Query domain menerapkan `DataScope` lalu mempersempit dengan filter pengguna.
6. `ReportService` menyusun baris, statistik, dan total.
7. Buka halaman dicatat sebagai `report.open`; ekspor dicatat sebagai `report.export`.

## Integrasi Modul Sumber

- **Sprint 11/11A**: `Applicant`, profil, NIK masking.
- **Sprint 12-14**: `Registration`, `Apl01Form`, `Apl02Form`, `Apl02Answer`.
- **Sprint 15-16**: `AssessmentSchedule`, `ScheduleApplicant`, `ScheduleAssessor`.
- **Sprint 17**: `Assessment` (pelaksanaan), instrumen dan bukti.
- **Sprint 18**: `AssessmentResult`, detail K/BK, rekomendasi asesor.
- **Sprint 19**: `CertificationDecision`, versi dan status final.
- **Sprint 20**: `Certificate`, status siklus hidup.
- **Sprint 21**: `Invoice`, `Payment`, `CertificationFee`.

## Konfigurasi

`config/sim_serti.php` bagian `reports`:

- `timezone` (`Asia/Jakarta`)
- `max_range_days` (default 366)
- `per_page` (default 20)
- `export_max_rows` (default 5000)
- `logo_path` (opsional, lokal)
- `organization_name`, `organization_address`, `organization_contact`
- `internal_label` (`DOKUMEN INTERNAL LSP KOMSINDO`)

## Dokumen Terkait

- [Kamus Data Laporan](report-data-dictionary.md)
- [Filter dan Periode](report-filters-and-periods.md)
- [Ekspor](report-exports.md)
- [Audit dan Riwayat](report-audit-and-history.md)
- [Permission](report-permissions.md)
- [Laporan Keuangan](financial-reports.md)
- [Kinerja dan Skalabilitas](report-performance-and-scaling.md)
- [Keterbatasan](report-limitations.md)
