# Laporan Keuangan

Laporan keuangan Sprint 22 bersifat baca-saja dan konsisten dengan `PaymentReportService` Sprint 21. Modul ini tidak membuat tabel keuangan baru.

## Halaman

| Halaman | Route | Isi |
| --- | --- | --- |
| Rekap Keuangan | `/admin/reports/keuangan` | Ringkasan tagihan, penerimaan, piutang, status, dan tren. |
| Invoice | `/admin/reports/keuangan/invoice` | Daftar invoice dan total. |
| Pembayaran | `/admin/reports/keuangan/pembayaran` | Daftar pembayaran dan status verifikasi. |

Tab keuangan dipilih lewat `report_type` pada halaman induk; nilai di luar tab keuangan ditolak.

## Definisi Angka

### Total Ditagihkan

- Jumlah `invoices.total_amount`.
- **Invoice `cancelled` dikecualikan.**
- Invoice draft/issued/partially_paid/paid/overdue dihitung sesuai statusnya.
- Total dihitung dari seluruh baris sebelum proyeksi kolom ekspor.

### Penerimaan Terverifikasi

- Hanya `payments.payment_status = verified`.
- Pending, submitted, under_review, rejected, cancelled, dan refunded **tidak** dihitung sebagai penerimaan.
- Pembayaran yang masih menunggu verifikasi ditampilkan terpisah sebagai "menunggu verifikasi".

### Piutang

```text
piutang = total invoice (non-cancelled) - pembayaran terverifikasi
```

Nilai tidak pernah negatif pada tampilan rekap; kelebihan bayar ditampilkan terpisah bila ada.

### Jatuh Tempo

- Invoice dengan `due_date` sebelum hari ini dan belum lunas.
- Status `overdue` mengikuti penandaan Sprint 21; laporan tidak mengubah status.

### Rekap Bulanan

- Dikelompokkan berdasarkan bulan `invoice_date`/`payment_date` dalam `Asia/Jakarta`.
- Bulan tanpa transaksi ditampilkan nol agar tren tidak menyesatkan.

## Status

- Invoice: `InvoiceStatus` (draft, issued, partially_paid, paid, overdue, cancelled).
- Pembayaran: `PaymentRecordStatus` (pending, submitted, under_review, verified, rejected, cancelled, refunded).
- Metode: `PaymentMethod` dengan fallback kolom warisan `method`.

## Scope

- Superadmin/Admin LSP/Direktur: seluruh LSP.
- Admin Mitra: invoice/pembayaran mitranya.
- Admin TUK: invoice/pembayaran TUK-nya.
- Asesor: tidak memiliki akses.
- Asesi: tidak memiliki akses modul laporan; portal pembayaran terpisah tetap ada.

## Ekspor

- PDF, XLSX, CSV dengan filter dan scope yang sama.
- Nama berkas menyertakan slug (`keuangan`, `keuangan-invoice`, `keuangan-pembayaran`).
- Total pada XLSX dihitung dari data penuh; kolom status boleh tidak dipilih tanpa mengubah pengecualian invoice cancelled.
- Audit mencatat format, periode, filter, jumlah baris, dan status terpotong tanpa nominal per transaksi.

## Integrasi

- `Invoice`, `Payment`, `CertificationFee` dari Sprint 21.
- `DataScope::invoices()` dan `DataScope::payments()`.
- `PaymentReportService` tetap dipertahankan untuk `/admin/keuangan`; laporan Sprint 22 tidak menduplikasi route atau tabel tersebut.

## Pengujian

Fixture laporan keuangan:

- Total ditagihkan Rp1.000.000 (invoice non-cancelled).
- Penerimaan terverifikasi Rp400.000.
- Pembayaran pending Rp500.000 (tidak dihitung penerimaan).
- Piutang Rp600.000.
- Invoice cancelled Rp750.000 tidak masuk total.

Test memverifikasi angka ini pada halaman dan ekspor, termasuk saat kolom status tidak dipilih.
