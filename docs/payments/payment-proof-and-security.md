# Bukti Pembayaran dan Keamanan

## Penyimpanan Bukti

Bukti pembayaran selalu disimpan pada private local disk (`storage/app/private` melalui disk `local`), bukan public disk.

- Direktori: `payment-proofs/{YYYY}/{MM}/`.
- Nama berkas: UUID + ekstensi yang tervalidasi, bukan nama asli pengguna.
- Metadata disimpan pada `payment_proofs` dan `file_attachments` (morph ke pembayaran, kategori `payment_proof`, `is_private = true`).
- Checksum SHA-256 disimpan untuk integritas.
- Nama asli dibatasi 250 karakter dan hanya untuk tampilan.

## Validasi Unggahan

| Aturan | Default |
| --- | --- |
| Ukuran maksimum | `PAYMENT_PROOF_MAX_KB=5120` (5 MB) |
| MIME | `PAYMENT_PROOF_MIMES=jpg,jpeg,png,pdf` |
| Ekstensi | Harus termasuk daftar MIME yang diizinkan |
| Wajib untuk pengajuan non-tunai | Ya |
| Bukti gateway | Tidak menggunakan unggahan manual |

Validasi dilakukan server-side dengan `Validator` dan pemeriksaan ekstensi. Berkas gagal validasi tidak disimpan.

## Akses Unduhan

- Asesi: hanya bukti pada pembayaran miliknya.
- Admin LSP/Superadmin: seluruh bukti dalam scope.
- Admin Mitra/TUK: hanya pembayaran dalam scope Mitra/TUK.
- Asesor: tidak memiliki akses.
- Policy `PaymentPolicy::downloadProof` memeriksa permission, scope pembayaran, dan kecocokan `proof.payment_id` dengan pembayaran pada route.
- Route memakai `{payment}/proof/{proof}` dengan `whereNumber`; IDOR lintas pembayaran menghasilkan 403/404.

## Keamanan Webhook

- Endpoint berada di grup API tanpa sesi dan CSRF.
- Keaslian hanya dari HMAC-SHA256 atas raw body dengan `PAYMENT_GATEWAY_WEBHOOK_SECRET`.
- Header: `X-Payment-Signature` atau `X-Signature`.
- Signature salah → 401.
- Gateway belum dikonfigurasi → 503.
- Payload tidak valid → 422.
- Nominal tidak cocok → 422, transaksi ditandai `amount_mismatch`.
- Idempotensi: unique `(provider, provider_transaction_id)`; transaksi yang sudah `processed_at` tidak diproses ulang.
- Transaksi yang sudah terhubung ke pembayaran lain → 409.
- Payload yang disimpan tidak memuat `signature`, `secret`, atau `token`.
- Redirect browser tidak pernah menandai pembayaran lunas.

## Audit Tanpa Data Sensitif

Aksi finansial menulis `audit_logs`:

- `certification_fee.created/updated/status_changed/deleted`
- `invoice.created/updated/issued/cancelled`
- `payment.created/submitted/proof_uploaded/review_started/verified/rejected/cancelled/refunded/gateway_initiated`
- `payment_setting.updated`

Audit hanya mencatat nomor, nominal, status, aktor, dan konteks. Audit tidak menyimpan isi berkas bukti, password, token, signature, atau kredensial gateway.

## Pencegahan Manipulasi Nominal

- Nominal dihitung ulang di server; input browser tidak dipercaya.
- Pembayaran tidak boleh melebihi sisa tagihan setelah memperhitungkan pembayaran terverifikasi dan yang masih diproses.
- Verifikasi memeriksa ulang total terhadap total invoice dengan `lockForUpdate`.
- Hanya status `verified` yang dihitung sebagai penerimaan.
- Invoice dan pembayaran memakai transaksi database serta row lock.
- Pembayaran terverifikasi tidak dapat dihapus; refund mencatat status baru dan riwayat.

## Pencegahan Duplikasi Nomor

- `InvoiceNumberGenerator` dan `PaymentNumberGenerator` memakai advisory transaction lock PostgreSQL.
- Unique index pada `invoice_number` dan `payment_number` menjadi pengaman terakhir.
- Service mencoba ulang bila terjadi unique violation.

## Batasan

- Antivirus/scan malware belum tersedia.
- Tanda tangan digital atau verifikasi dokumen resmi belum tersedia.
- Kredensial gateway nyata belum diberikan; adapter HMAC generik hanya untuk integrasi yang akan dikonfigurasi.
