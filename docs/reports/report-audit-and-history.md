# Audit dan Riwayat Ekspor Laporan

Modul laporan memakai tabel `audit_logs` yang sudah ada (append-only). Tidak ada tabel audit khusus laporan dan tidak ada data pribadi yang disalin ke log.

## Event

| Action | Kapan | Entity |
| --- | --- | --- |
| `report.open` | Halaman laporan/dashboard dibuka. | `report` |
| `report.export` | Ekspor PDF/XLSX/CSV berhasil dibuat. | `report` |

`AuditLogService::recordEvent()` adalah metode aditif yang memungkinkan audit tanpa model entitas. Metode lama `record()` tidak berubah sehingga pemanggil Sprint 03-21 tetap kompatibel.

## Metadata yang Dicatat

`new_values` berisi:

- `report_key`, `report_slug`
- `from`, `to`, `year`, `month`
- `filters.scheme_id`, `filters.mitra_id`, `filters.tuk_id`, `filters.assessor_id`
- `filters.status`, `filters.report_type`, `filters.extra`
- `filters.search_applied` (boolean, **bukan** istilah pencarian)
- `filters.sort`, `filters.direction`, `filters.page`, `filters.per_page`
- untuk ekspor: `format`, `columns`, `row_count`, `truncated`

## Metadata yang Tidak Dicatat

- NIK atau nomor identitas.
- Nama asesi/asesor.
- Isi baris laporan.
- Istilah pencarian.
- Isi dokumen atau berkas.
- Kredensial atau token.

## Riwayat Ekspor

Halaman `/admin/reports/exports` (permission `reports.dashboard.view`, role Superadmin/Admin LSP/Direktur) menampilkan:

- waktu ekspor,
- pengguna,
- laporan,
- format,
- periode,
- jumlah baris,
- status terpotong,
- filter ringkas (ID/status).

Halaman ini hanya membaca `audit_logs` dengan `action = report.export` dan `entity_type = report`. Tidak ada endpoint untuk mengubah atau menghapus audit.

## Audit Log Append-Only

Model `AuditLog` menolak update dan delete melalui `LogicException`. Ini berlaku juga untuk event laporan. Retensi mengikuti kebijakan audit global; tidak ada pembersihan khusus laporan.

## Penanganan Kegagalan

- Ekspor yang gagal validasi tidak menulis `report.export`.
- Buka halaman yang gagal otorisasi tidak menulis `report.open`.
- Kegagalan rendering PDF tidak boleh menandai ekspor berhasil; audit ditulis setelah konten berhasil dibuat.

## Pengujian

`ReportsExportTest` memeriksa bahwa audit ekspor tersimpan, metadata tidak memuat NIK/nama/istilah pencarian, dan riwayat ekspor dapat diakses hanya oleh peran berwenang.
