# Modul Pembayaran, Invoice, dan Tarif Sertifikasi

Dokumen ini menjelaskan modul **Pembayaran, Invoice, dan Tarif Sertifikasi** (Sprint 21) pada SIM-SERTI KOMSINDO.

## Tujuan

Modul ini menangani biaya sertifikasi, invoice, pembayaran manual, verifikasi Admin LSP, pembayaran sebagian, pembatalan/pengembalian dana, payment gateway opsional, riwayat transaksi, laporan keuangan, dan notifikasi terkait pembayaran. Seluruh nominal dihitung dari data PostgreSQL yang tersimpan; tidak ada angka contoh atau data palsu pada laporan.

Modul tidak mengubah keputusan kompetensi atau menerbitkan sertifikat. Pembayaran hanya memengaruhi status tagihan.

## Ruang Lingkup

- **Tarif sertifikasi** per skema dan opsional per Mitra, dengan periode berlaku dan riwayat yang tidak dapat diubah setelah dipakai invoice.
- **Invoice** dengan nomor unik, snapshot item/tarif, status, jatuh tempo, pembatalan, cetak, PDF, dan ekspor CSV.
- **Pembayaran manual** transfer bank, tunai (bila diaktifkan), dan metode lain, termasuk unggah bukti privat.
- **Verifikasi Admin LSP** dengan alur `submitted → under_review → verified/rejected`.
- **Pembayaran sebagian** bila diaktifkan, dengan batas minimum.
- **Pembatalan dan pengembalian dana** dengan alasan, riwayat, dan audit.
- **Payment gateway opsional** yang provider-agnostik, dengan webhook bertanda tangan HMAC dan idempoten.
- **Pusat notifikasi dan preferensi pengguna** (lihat `docs/notifications/`).
- **Dashboard dan laporan keuangan** yang dibatasi `DataScope`.

## Struktur Modul

```text
app/Modules/Payments/
├── Contracts/PaymentGatewayInterface.php
├── Database/Migrations/
├── Gateways/HmacPaymentGateway.php
├── Gateways/NullPaymentGateway.php
├── Http/Controllers/Admin/
├── Http/Controllers/My/
├── Http/Controllers/PaymentWebhookController.php
├── Models/
├── Services/
└── routes/{web,api}.php
```

Model pembayaran utama tetap `App\Modules\PaymentManagement\Models\Payment` (warisan Sprint 11) dan diperluas secara aditif. Model baru berada di `App\Modules\Payments\Models`.

## Tabel Utama

| Tabel | Keterangan |
| --- | --- |
| `certification_fees` | Tarif sertifikasi per skema/Mitra dan periode berlaku. |
| `invoices` | Header invoice dan status tagihan. |
| `invoice_items` | Snapshot item dan nominal invoice. |
| `invoice_histories` | Riwayat aksi/status invoice. |
| `payments` | Diperluas dengan nomor pembayaran, relasi invoice, metode, status baru, verifikasi, dan audit. |
| `payment_proofs` | Bukti pembayaran privat dan checksum. |
| `payment_histories` | Riwayat aksi/status pembayaran. |
| `payment_gateway_transactions` | Transaksi gateway dan kunci idempotensi webhook. |
| `payment_settings` | Rekening LSP, jatuh tempo, kebijakan tunai/parsial. |
| `notifications` | Diperluas dengan `event_key`, `category`, `url`, dan `email_status`. |
| `notification_preferences` | Preferensi kanal dan kategori per pengguna. |

Detail kolom ada di [Data Dictionary Pembayaran](payment-data-dictionary.md).

## Halaman dan Route

Semua route admin memakai `auth`, middleware role, permission, policy, dan `DataScope`.

| Area | Prefix | Keterangan |
| --- | --- | --- |
| Tarif | `/admin/certification-fees` | Lihat, buat, ubah, aktif/nonaktif, hapus tarif yang belum dipakai. |
| Pengaturan | `/admin/payment-settings` | Rekening dan kebijakan pembayaran LSP. |
| Invoice | `/admin/invoices` | Daftar, buat, ubah draf, terbitkan, batalkan, cetak, PDF, ekspor. |
| Pembayaran | `/admin/payments` | Daftar, catat, review, verifikasi, tolak, batalkan, refund, bukti, kuitansi. |
| Keuangan | `/admin/keuangan` | Dashboard dan ekspor laporan keuangan. |
| Portal saya | `/payments/my` | Invoice dan pembayaran milik Asesi/Admin Mitra/Admin TUK/Direktur sesuai scope. |
| Webhook | `POST /api/payments/webhook/{provider?}` | Webhook gateway tanpa sesi/CSRF. |

## Alur Ringkas

1. Admin LSP membuat tarif efektif untuk skema (opsional override Mitra).
2. Invoice dibuat manual atau otomatis saat pendaftaran diajukan bila tarif tersedia.
3. Invoice diterbitkan; notifikasi `invoice.issued` dikirim ke Asesi.
4. Asesi atau Admin Mitra mencatat pembayaran dan mengunggah bukti, atau Admin LSP mencatat tunai.
5. Admin LSP memulai review lalu memverifikasi atau menolak dengan alasan.
6. Hanya pembayaran `verified` yang dihitung sebagai penerimaan dan dapat melunasi invoice.
7. Pembayaran terverifikasi tidak dapat dihapus; koreksi dilakukan melalui refund atau pembatalan yang diizinkan.

## Dokumen Terkait

- [Alur Pembayaran dan Status](payment-workflow.md)
- [Pengelolaan Tarif Sertifikasi](certification-fee-management.md)
- [Pengelolaan Invoice](invoice-management.md)
- [Data Dictionary Pembayaran](payment-data-dictionary.md)
- [Matriks Permission Pembayaran](payment-permission-matrix.md)
- [Bukti Pembayaran dan Keamanan](payment-proof-and-security.md)
- [Dashboard dan Laporan Keuangan](finance-dashboard-and-reports.md)
- [Laporan Sprint 21](../sprint-reports/sprint-21-report.md)
