# Pengelolaan Invoice

## Tujuan

Invoice mencatat tagihan sertifikasi untuk satu pendaftaran. Invoice menyimpan snapshot item dan nominal sehingga tarif yang berubah di kemudian hari tidak mengubah tagihan lama.

## Nomor Invoice

- Format default: `INV/{tahun}/{urutan 6 digit}`, contoh `INV/2026/000001`.
- Prefix dan panjang urutan dapat dikonfigurasi melalui `INVOICE_NUMBER_PREFIX` dan `INVOICE_NUMBER_SEQUENCE_LENGTH`.
- Nomor dibuat di dalam transaksi database dengan PostgreSQL advisory lock.
- Unique index `invoice_number` menjadi pengaman terakhir; service mencoba ulang hingga `invoice_number_max_retries`.
- Nomor invoice lama tidak pernah dipakai ulang.

## Pembuatan Invoice

### Otomatis

Saat pendaftaran diajukan dan tarif efektif tersedia, invoice draf dibuat otomatis. Jika invoice non-cancelled sudah ada, invoice tersebut dikembalikan tanpa membuat duplikat.

### Manual

Admin LSP membuat invoice dari pendaftaran berstatus `submitted`, `under_review`, atau `verified` dalam `DataScope`. Admin dapat menentukan tanggal invoice, jatuh tempo, diskon, biaya tambahan, dan catatan.

Jatuh tempo default berasal dari `payment_settings.due_days` (default 7 hari). Jatuh tempo tidak boleh sebelum tanggal invoice.

## Item dan Snapshot

Setiap invoice memiliki minimal satu item saat diterbitkan. Item default berasal dari tarif efektif:

- `fee_id` merujuk tarif.
- `description` = nama tarif.
- `quantity` = 1.
- `unit_price` dan `subtotal` = nominal tarif.
- `metadata` menyimpan snapshot nama, nominal, dan periode tarif.

Item kustom dapat dikirim melalui service dengan `quantity`, `unit_price`, dan deskripsi. Total dihitung:

```text
subtotal = Σ (quantity × unit_price)
total    = max(0, subtotal − discount + additional_fee)
```

Diskon dan biaya tambahan tidak boleh negatif; diskon tidak boleh melebihi subtotal.

## Status dan Transisi

| Aksi | Prasyarat | Efek |
| --- | --- | --- |
| `issue` | Status `draft`, memiliki item | Menjadi `issued`, mengisi `issued_at`, mengirim `invoice.issued`. |
| `updateDraft` | Status `draft` | Hanya draf yang dapat diubah; dapat mengganti item dan total. |
| `cancel` | Bukan `paid`/`cancelled`, belum ada pembayaran terverifikasi | Menjadi `cancelled`, menyimpan alasan minimal 5 karakter. |
| `recalculateStatus` | Dipanggil setelah verifikasi/penolakan/refund | Menyesuaikan `issued`, `partially_paid`, `overdue`, atau `paid`. |
| `markOverdue` | Status `issued`/`partially_paid` dan lewat jatuh tempo | Menjadi `overdue`; aman dipanggil berulang. |

Invoice `paid` tidak dapat dibatalkan. Invoice dengan pembayaran terverifikasi harus melalui refund terlebih dahulu.

## Daftar dan Filter

Halaman `/admin/invoices` mendukung filter:

- Pencarian nomor invoice, nama Asesi, atau nomor pendaftaran.
- Status invoice.
- Skema.
- Rentang tanggal invoice.

Daftar menampilkan total, status, Asesi, skema, Mitra, TUK, dan jumlah pembayaran terverifikasi.

## Cetak, PDF, dan Ekspor

- Pratinjau cetak: `/admin/invoices/{invoice}/print`.
- PDF: `/admin/invoices/{invoice}/pdf` dengan header `private, no-store` dan `nosniff`.
- Ekspor CSV: `/admin/invoices/export`, maksimal 10.000 baris, mengikuti filter dan scope.
- PDF memuat rekening LSP dari `payment_settings`, instruksi pembayaran, dan label internal. Template resmi/logo/tanda tangan LSP belum tersedia sehingga tidak dikarang.

## Riwayat dan Audit

Setiap aksi penting dicatat pada `invoice_histories`:

- `created`, `updated`, `issued`, `cancelled`, `overdue`, `status_synced`.

Audit log mencatat `invoice.created`, `invoice.updated`, `invoice.issued`, dan `invoice.cancelled` tanpa data sensitif.

## Scoping

| Role | Cakupan |
| --- | --- |
| Superadmin / Admin LSP / Direktur | Seluruh invoice. |
| Admin Mitra | Invoice dengan `mitra_id` miliknya atau pendaftaran pada Mitra tersebut. |
| Admin TUK | Invoice dengan `tuk_id` miliknya atau pendaftaran pada TUK tersebut. |
| Asesi | Hanya invoice milik pendaftarannya sendiri. |
| Asesor | Tidak memiliki akses invoice. |

Semua akses objek memakai policy `InvoicePolicy` dan `DataScope::invoices`. ID invoice dari browser tidak dapat membuka milik pihak lain.

## Batasan

- Template invoice resmi LSP belum tersedia; PDF adalah dokumen internal yang dapat dicetak.
- Belum ada integrasi e-Faktur/pajak.
- Nomor invoice mengikuti konfigurasi dan tidak terikat format resmi tertentu.
