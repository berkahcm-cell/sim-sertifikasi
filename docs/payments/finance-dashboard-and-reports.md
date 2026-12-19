# Dashboard dan Laporan Keuangan

## Tujuan

Dashboard keuangan memberikan ringkasan tagihan dan penerimaan berdasarkan data PostgreSQL nyata. Semua angka mengikuti `DataScope` pengguna dan tidak memakai data contoh.

## Halaman

| Route | Permission | Keterangan |
| --- | --- | --- |
| `GET /admin/keuangan` | `payment-reports.view` | Ringkasan dan tabel pembayaran terbaru. |
| `GET /admin/keuangan/export` | `payment-reports.export` | Ekspor CSV pembayaran. |

## Metrik Dashboard

`PaymentReportService::dashboard` menghitung:

| Metrik | Rumus |
| --- | --- |
| `invoiced` | Total `total_amount` invoice non-cancelled. |
| `collected` | Total pembayaran `verified`. |
| `pending` | Total pembayaran `pending`, `submitted`, `under_review`. |
| `refunded` | Total pembayaran `refunded`. |
| `outstanding` | Σ max(0, total invoice − pembayaran verified) untuk invoice non-cancelled. |
| `due_soon` | Invoice issued/partially_paid/overdue dengan jatuh tempo ≤ 7 hari ke depan. |
| `overdue` | Jumlah invoice berstatus `overdue`. |
| `total_invoices` | Jumlah invoice dalam scope. |
| `total_payments` | Jumlah pembayaran dalam scope. |
| `verified_payments` | Jumlah pembayaran verified. |
| `invoice_status_counts` | Distribusi status invoice. |
| `payment_status_counts` | Distribusi status pembayaran. |
| `payment_method_counts` | Distribusi metode pembayaran. |
| `monthly_collected` | Total verified per bulan (`YYYY-MM`). |
| `recent_payments` | 10 pembayaran terbaru. |

Pembayaran `pending`, `submitted`, dan `under_review` tidak pernah masuk `collected` atau `outstanding` sebagai pelunasan.

## Filter

- Rentang tanggal invoice/pembayaran.
- Skema.
- Mitra.
- TUK.
- Status invoice.
- Status dan metode pembayaran.
- Pencarian nomor invoice, nomor pembayaran, referensi transaksi, atau nama Asesi.

Filter diterapkan setelah query di-scope, sehingga tidak dapat memperluas akses.

## Ekspor

- Format CSV pembayaran.
- Maksimal 10.000 baris per ekspor (query laporan dibatasi 10.000).
- Kolom: nomor pembayaran, invoice, Asesi, tanggal, metode, nominal, status, referensi.
- Header `Content-Type: text/csv; charset=UTF-8`.
- Tabel pembayaran dan invoice pada halaman dashboard masing-masing ditampilkan maksimal 100 baris terbaru.

## Scoping Laporan

| Role | Cakupan |
| --- | --- |
| Superadmin / Admin LSP | Seluruh data. |
| Direktur | Seluruh data (baca dan ekspor). |
| Admin Mitra | Invoice/pembayaran Mitra sendiri. Tidak memiliki `payment-reports.view` default. |
| Admin TUK | Invoice/pembayaran TUK sendiri. Tidak memiliki `payment-reports.view` default. |
| Asesor / Asesi | Tidak memiliki akses laporan keuangan. |

## Integritas Data

- Laporan membaca tabel `invoices`, `payments`, dan relasinya; tidak menyimpan angka agregat terpisah yang dapat basi.
- Status invoice disinkronkan saat verifikasi/penolakan/refund dan oleh command `app:send-invoice-due-soon` untuk overdue.
- Semua nominal memakai `decimal(15,2)` dan dibulatkan dua desimal.
- Tanggal mengikuti `Asia/Jakarta`.

## Penggunaan

1. Login sebagai Admin LSP atau Direktur.
2. Buka **Keuangan** pada sidebar.
3. Pilih filter yang diperlukan.
4. Periksa kartu ringkasan, distribusi status, tren bulanan, dan tabel pembayaran terbaru.
5. Gunakan tombol ekspor untuk mengunduh CSV sesuai filter dan scope.

## Batasan

- Belum ada grafik interaktif atau ekspor PDF laporan keuangan.
- Belum ada rekonsiliasi bank otomatis.
- Laporan mengikuti data yang tersimpan; koreksi harus melalui alur pembayaran/refund yang tercatat.
