# Matriks Permission Pembayaran

## Permission Baru (Sprint 21)

| Grup | Permission | Keterangan |
| --- | --- | --- |
| Tarif | `certification-fees.view` | Melihat tarif dalam scope. |
| Tarif | `certification-fees.create` | Menambah tarif. |
| Tarif | `certification-fees.update` | Mengubah tarif yang belum dipakai. |
| Tarif | `certification-fees.deactivate` | Menonaktifkan/mengaktifkan/menghapus tarif yang belum dipakai. |
| Invoice | `invoices.view` | Melihat invoice. |
| Invoice | `invoices.create` | Membuat invoice. |
| Invoice | `invoices.update` | Mengubah draf invoice. |
| Invoice | `invoices.issue` | Menerbitkan invoice. |
| Invoice | `invoices.cancel` | Membatalkan invoice. |
| Invoice | `invoices.print` | Cetak/PDF invoice dan kuitansi. |
| Invoice | `invoices.export` | Ekspor daftar invoice. |
| Pembayaran | `payments.view` | Melihat pembayaran. |
| Pembayaran | `payments.create` | Mencatat pembayaran. |
| Pembayaran | `payments.submit` | Mengajukan pembayaran/bukti. |
| Pembayaran | `payments.verify` | Memverifikasi pembayaran. |
| Pembayaran | `payments.reject` | Menolak pembayaran. |
| Pembayaran | `payments.cancel` | Membatalkan pembayaran belum terverifikasi. |
| Pembayaran | `payments.refund` | Mencatat pengembalian dana. |
| Pembayaran | `payments.print` | Cetak/PDF kuitansi. |
| Pembayaran | `payments.export` | Ekspor data pembayaran. |
| Pengaturan | `payment-settings.view` | Melihat pengaturan pembayaran. |
| Pengaturan | `payment-settings.update` | Mengubah pengaturan pembayaran. |
| Laporan | `payment-reports.view` | Melihat dashboard/laporan keuangan. |
| Laporan | `payment-reports.export` | Ekspor laporan keuangan. |
| Notifikasi | `notifications.view` | Melihat pusat notifikasi. |
| Notifikasi | `notifications.preferences` | Mengelola preferensi notifikasi. |

Katalog permission bertambah 26 menjadi **200**.

## Baseline Role

| Permission | SA | LSP | DIR | MIT | TUK | ASR | ASI |
| --- | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| `certification-fees.view` | ✓ | ✓ | ✓ | — | — | — | — |
| `certification-fees.create` | ✓ | ✓ | — | — | — | — | — |
| `certification-fees.update` | ✓ | ✓ | — | — | — | — | — |
| `certification-fees.deactivate` | ✓ | ✓ | — | — | — | — | — |
| `invoices.view` | ✓ | ✓ | ✓ | ✓ | ✓ | — | ✓ |
| `invoices.create` | ✓ | ✓ | — | — | — | — | — |
| `invoices.update` | ✓ | ✓ | — | — | — | — | — |
| `invoices.issue` | ✓ | ✓ | — | — | — | — | — |
| `invoices.cancel` | ✓ | ✓ | — | — | — | — | — |
| `invoices.print` | ✓ | ✓ | ✓ | ✓ | ✓ | — | ✓ |
| `invoices.export` | ✓ | ✓ | — | — | — | — | — |
| `payments.view` | ✓ | ✓ | ✓ | ✓ | ✓ | — | ✓ |
| `payments.create` | ✓ | ✓ | — | ✓ | — | — | ✓ |
| `payments.submit` | ✓ | ✓ | — | ✓ | — | — | ✓ |
| `payments.verify` | ✓ | ✓ | — | — | — | — | — |
| `payments.reject` | ✓ | ✓ | — | — | — | — | — |
| `payments.cancel` | ✓ | ✓ | — | — | — | — | — |
| `payments.refund` | ✓ | ✓ | — | — | — | — | — |
| `payments.print` | ✓ | ✓ | ✓ | ✓ | ✓ | — | ✓ |
| `payments.export` | ✓ | ✓ | — | — | — | — | — |
| `payment-settings.view` | ✓ | ✓ | ✓ | — | — | — | — |
| `payment-settings.update` | ✓ | ✓ | — | — | — | — | — |
| `payment-reports.view` | ✓ | ✓ | ✓ | — | — | — | — |
| `payment-reports.export` | ✓ | ✓ | ✓ | — | — | — | — |
| `notifications.view` | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `notifications.preferences` | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |

Keterangan: SA = Superadmin, LSP = Admin LSP, DIR = Direktur, MIT = Admin Mitra, TUK = Admin TUK, ASR = Asesor, ASI = Asesi. Superadmin selalu memperoleh seluruh permission katalog.

## Scoping Data (`DataScope`)

| Role | Tarif | Invoice | Pembayaran |
| --- | --- | --- | --- |
| Superadmin | Semua. | Semua. | Semua. |
| Admin LSP | Semua. | Semua. | Semua. |
| Direktur | Semua (baca). | Semua (baca). | Semua (baca). |
| Admin Mitra | Tarif global + Mitra sendiri. | `mitra_id` sendiri atau pendaftaran Mitra sendiri. | Mengikuti invoice/pendaftaran Mitra sendiri. |
| Admin TUK | Tidak ada. | `tuk_id` sendiri atau pendaftaran TUK sendiri. | Mengikuti invoice/pendaftaran TUK sendiri. |
| Asesor | Tidak ada. | Tidak ada. | Tidak ada. |
| Asesi | Tarif aktif (bila diberi akses). | Hanya milik pendaftarannya sendiri. | Hanya milik pendaftarannya sendiri. |

Filter tanggal, skema, Mitra, TUK, status, metode, dan pencarian selalu diterapkan di atas query yang sudah di-scope.

## Policy

| Policy | Ability | Aturan |
| --- | --- | --- |
| `CertificationFeePolicy` | `viewAny`, `view`, `create`, `update`, `deactivate`, `delete` | Permission + scope; delete hanya bila belum dipakai. |
| `InvoicePolicy` | `viewAny`, `view`, `create`, `update`, `issue`, `cancel`, `print`, `export`, `viewHistory` | Permission + scope; update/issue hanya draf; cancel bukan lunas/batal; riwayat bukan Asesi. |
| `PaymentPolicy` | `viewAny`, `view`, `create`, `submit`, `payInvoice`, `uploadProof`, `verify`, `reject`, `cancel`, `refund`, `print`, `export`, `downloadProof` | Permission + scope; verify/reject/refund bukan Asesi; bukti harus milik pembayaran. |
| `PaymentSettingPolicy` | `view`, `update` | Permission saja; pengaturan bersifat LSP-wide. |

## Middleware dan Pembatasan Route Admin

Route admin pembayaran memakai:

```php
Route::middleware(['auth', 'role:superadmin|admin_lsp|direktur|admin_mitra|admin_tuk'])
```

Tujuannya memastikan Asesi tidak dapat memanggil endpoint admin meskipun memiliki `invoices.print` atau `payments.print` untuk portal sendiri. Portal Asesi berada di `/payments/my` dan tetap memakai policy/scope.

## Perlindungan IDOR dan Pemisahan Tugas

- Route model binding memakai `whereNumber`.
- Semua aksi memanggil `Gate::authorize` sebelum mengubah data.
- Verifikasi/penolakan hanya untuk Admin LSP dan Superadmin melalui permission + policy.
- Admin Mitra tidak dapat memverifikasi pembayaran meskipun melihat invoice Mitra-nya.
- Admin TUK hanya membaca; tidak memiliki permission verifikasi atau pengelolaan tarif.
- Asesor tidak memiliki permission finansial.
- Asesi hanya dapat melihat/mengajukan pembayaran atas invoice miliknya; ID invoice/pembayaran pihak lain menghasilkan 403.
- Bukti pembayaran tidak dapat diunduh lintas pembayaran; policy memeriksa relasi `payment_id`.
- Webhook tidak memakai sesi/CSRF dan tidak pernah mempercayai redirect browser.

## Permission yang Wajib Dikombinasikan

| Permission | Pemeriksaan tambahan |
| --- | --- |
| `invoices.view`, `invoices.print`, `payments.view`, `payments.print` | `DataScope` dan policy objek. |
| `invoices.update`, `invoices.issue`, `invoices.cancel` | Status invoice dan scope. |
| `payments.create`, `payments.submit` | Invoice harus dapat dibayar dan dalam scope; bukti valid. |
| `payments.verify`, `payments.reject`, `payments.refund` | Bukan Asesi, status valid, alasan wajib, dan scope. |
| `certification-fees.update`, `deactivate` | Tarif belum dipakai invoice. |
| `payment-reports.view`, `payment-reports.export` | Scope laporan; angka hanya dari data terverifikasi. |
