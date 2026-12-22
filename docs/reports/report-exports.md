# Ekspor Laporan (PDF, XLSX, CSV)

Ekspor memakai kueri, filter, dan scope yang sama dengan halaman laporan. Tidak ada endpoint ekspor publik dan tidak ada jalur yang melewati permission laporan.

## Format

| Format | Library | MIME | Ekstensi |
| --- | --- | --- | --- |
| PDF | `dompdf/dompdf` | `application/pdf` | `.pdf` |
| XLSX | `phpoffice/phpspreadsheet` | `application/vnd.openxmlformats-officedocument.spreadsheetml.sheet` | `.xlsx` |
| CSV | native stream | `text/csv; charset=UTF-8` | `.csv` |

## Route

Setiap laporan memiliki route ekspor:

```text
GET /admin/reports/{slug}/export?format=pdf|xlsx|csv
```

Contoh: `/admin/reports/keuangan/invoice/export?format=xlsx&date_from=2026-12-01&date_to=2026-12-31`.

## Permission

Ekspor memerlukan:

1. Permission laporan (mis. `reports.finance.view`).
2. Permission format (`reports.export.pdf`, `reports.export.xlsx`, atau `reports.export.csv`).
3. Scope data yang sama dengan halaman.

Policy `ReportPolicy::exportReport()` memeriksa keduanya. Format di luar daftar ditolak.

## Nama Berkas

```text
laporan-{slug}-{from}-{to}-{Ymd-His}.{ext}
```

Slug dengan `/` diganti `-`, mis. `laporan-keuangan-invoice-2026-12-01-2026-12-31-20261222-101500.xlsx`.

## Header Respons

Semua ekspor mengirim:

- `Content-Type` sesuai format.
- `Content-Disposition: attachment; filename="..."`.
- `Cache-Control: private, no-store, max-age=0`.
- `Pragma: no-cache`.
- `X-Content-Type-Options: nosniff`.
- `Content-Length` (kecuali streaming yang tidak menghitung panjang).

Tidak ada URL publik, signed URL, atau penyimpanan berkas ekspor di disk publik.

## PDF

- Template Blade `resources/views/reports/pdf.blade.php`.
- Ukuran A4 landscape, margin aman.
- Header organisasi, label `DOKUMEN INTERNAL LSP KOMSINDO`, periode, filter, dan waktu cetak.
- Logo hanya dimuat dari path lokal yang dikonfigurasi (`reports.logo_path`); URL remote dan path traversal ditolak.
- NIK disamarkan.
- Footer berisi catatan internal dan bukan dokumen resmi BNSP.

## XLSX

- Sheet `Laporan` berisi data; sheet `Ringkasan` berisi metadata, filter, total, dan waktu ekspor.
- Header dibekukan pada baris 2 (`freezePane('A2')`).
- AutoFilter pada rentang header.
- Tanggal memakai format tanggal Excel; uang memakai `"Rp"#,##0`; integer memakai `#,##0`.
- Karakter kontrol yang ditolak writer dibersihkan.
- Total dihitung dari seluruh baris sebelum proyeksi kolom, sehingga invoice `cancelled` tetap dikecualikan walau kolom status tidak dipilih.

## CSV

- UTF-8 dengan BOM agar terbaca benar di Excel.
- Pemisah koma, baris header, nilai sesuai kolom terpilih.
- Formula injection dicegah: string yang diawali `=`, `+`, `-`, `@`, tab, atau CR diberi awalan apostrof.
- Nilai numerik asli tidak diubah.

## Batas dan Perilaku

- `reports.export_max_rows` (default 5000) membatasi jumlah baris. Bila terlampaui, ekspor dipotong dan audit mencatat `truncated: true`.
- Ekspor besar tidak dijalankan di queue; batas aman mencegah permintaan yang menghabiskan memori.
- Data kosong tetap menghasilkan berkas valid dengan header dan catatan "Tidak ada data".
- Kolom dapat dipilih melalui parameter `columns[]`; kolom yang tidak valid ditolak. Total tetap dihitung dari data penuh.

## Audit

Setiap ekspor menulis `report.export` ke `audit_logs` dengan metadata aman:

- kunci/slug laporan, periode, filter (ID dan status),
- format, kolom terpilih, jumlah baris, status terpotong,
- penanda `search_applied` (tanpa istilah pencarian).

Tidak ada NIK, nama asesi, isi baris, atau isi dokumen di audit log.

## Pengujian

`tests/Feature/Reports/ReportsExportTest.php` memverifikasi header privat, nama berkas, BOM CSV, proteksi formula, sheet XLSX, freeze/autofilter, format tanggal/uang, total keuangan, logo opsional, metadata, subset kolom, kesamaan scope dengan halaman, validasi, tab keuangan, audit tanpa PII, pemotongan, dan data kosong.
