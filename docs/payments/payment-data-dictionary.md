# Data Dictionary Pembayaran

Dokumen ini merangkum tabel dan kolom Sprint 21. Migration bersifat aditif; tabel warisan tidak diduplikasi.

## `certification_fees`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | :---: | --- | --- |
| `id` | bigint | tidak | auto | Primary key. |
| `scheme_id` | bigint FK `schemes` | tidak | — | Skema sertifikasi; `restrictOnDelete`. |
| `mitra_id` | bigint FK `mitras` | ya | null | Override Mitra; null = global. |
| `fee_name` | varchar(150) | tidak | — | Nama tarif. |
| `fee_description` | text | ya | null | Deskripsi. |
| `amount` | decimal(15,2) | tidak | — | Nominal tarif. |
| `currency` | char(3) | tidak | `IDR` | Mata uang ISO 4217. |
| `effective_from` | date | tidak | — | Awal berlaku. |
| `effective_until` | date | ya | null | Akhir berlaku; null = terbuka. |
| `status` | varchar(20) | tidak | `active` | `active` atau `inactive`. |
| `created_by` | bigint FK `users` | ya | null | Pembuat. |
| `updated_by` | bigint FK `users` | ya | null | Pengubah terakhir. |
| `created_at`, `updated_at` | timestamp | ya | — | Timestamp. |

Indeks: `(scheme_id, status, effective_from)`, `mitra_id`, `effective_until`.

## `invoices`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | :---: | --- | --- |
| `id` | bigint | tidak | auto | Primary key. |
| `invoice_number` | varchar(60) | tidak | — | Unik. |
| `registration_id` | bigint FK `registrations` | tidak | — | Pendaftaran; `restrictOnDelete`. |
| `applicant_id` | bigint FK `applicants` | tidak | — | Asesi. |
| `scheme_id` | bigint FK `schemes` | tidak | — | Skema. |
| `mitra_id` | bigint FK `mitras` | ya | null | Mitra. |
| `tuk_id` | bigint FK `tuks` | ya | null | TUK. |
| `subtotal` | decimal(15,2) | tidak | 0 | Jumlah item. |
| `discount_amount` | decimal(15,2) | tidak | 0 | Diskon. |
| `additional_fee` | decimal(15,2) | tidak | 0 | Biaya tambahan. |
| `total_amount` | decimal(15,2) | tidak | 0 | Total tagihan. |
| `currency` | char(3) | tidak | `IDR` | Mata uang. |
| `invoice_date` | date | tidak | — | Tanggal invoice. |
| `due_date` | date | tidak | — | Jatuh tempo. |
| `invoice_status` | varchar(30) | tidak | `draft` | Status invoice. |
| `notes` | text | ya | null | Catatan. |
| `issued_at` | timestamp | ya | null | Waktu terbit. |
| `cancelled_at` | timestamp | ya | null | Waktu batal. |
| `cancel_reason` | text | ya | null | Alasan batal. |
| `created_by` | bigint FK `users` | ya | null | Pembuat. |
| `metadata` | jsonb | ya | null | Metadata (sumber, snapshot nama skema). |
| `created_at`, `updated_at` | timestamp | ya | — | Timestamp. |

## `invoice_items`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | :---: | --- | --- |
| `id` | bigint | tidak | auto | Primary key. |
| `invoice_id` | bigint FK `invoices` | tidak | — | Cascade delete. |
| `fee_id` | bigint FK `certification_fees` | ya | null | Tarif sumber; null untuk item kustom. |
| `description` | varchar(255) | tidak | — | Deskripsi item. |
| `quantity` | decimal(10,2) | tidak | 1 | Jumlah. |
| `unit_price` | decimal(15,2) | tidak | 0 | Harga satuan. |
| `subtotal` | decimal(15,2) | tidak | 0 | `quantity × unit_price`. |
| `metadata` | jsonb | ya | null | Snapshot tarif. |
| `created_at`, `updated_at` | timestamp | ya | — | Timestamp. |

## `invoice_histories`

| Kolom | Tipe | Null | Keterangan |
| --- | --- | :---: | --- |
| `id` | bigint | tidak | Primary key. |
| `invoice_id` | bigint FK `invoices` | tidak | Restrict delete. |
| `action` | varchar(50) | tidak | `created`, `updated`, `issued`, `cancelled`, `overdue`, `status_synced`. |
| `previous_status` | varchar(30) | ya | Status sebelum. |
| `new_status` | varchar(30) | ya | Status sesudah. |
| `notes` | text | ya | Catatan/alasan. |
| `performed_by` | bigint FK `users` | ya | Aktor. |
| `performed_at` | timestamp | ya | Waktu aksi. |
| `metadata` | jsonb | ya | Nominal dan konteks. |
| `created_at`, `updated_at` | timestamp | ya | Timestamp. |

## `payments` (kolom tambahan Sprint 21)

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | :---: | --- | --- |
| `payment_number` | varchar(60) | tidak | — | Unik; data lama diisi `PAY-LEGACY-{id}`. |
| `invoice_id` | bigint FK `invoices` | ya | null | Invoice induk. |
| `applicant_id` | bigint FK `applicants` | ya | null | Asesi; backfill dari pendaftaran. |
| `payment_method` | varchar(30) | ya | null | `bank_transfer`, `cash`, `payment_gateway`, `other`. |
| `payment_channel` | varchar(80) | ya | null | Kanal (mis. bank). |
| `transaction_reference` | varchar(120) | ya | null | Referensi transfer. |
| `payment_date` | date | ya | null | Tanggal bayar. |
| `payment_status` | varchar(30) | tidak | `pending` | Status baru. |
| `verified_by` | bigint FK `users` | ya | null | Verifikator. |
| `verified_at` | timestamp | ya | null | Waktu verifikasi. |
| `rejection_reason` | text | ya | null | Alasan penolakan. |
| `created_by`, `updated_by` | bigint FK `users` | ya | null | Aktor. |
| `metadata` | jsonb | ya | null | Sumber pembayaran. |

Kolom warisan `status`, `method`, `proof_path`, `invoice_number`, dan lainnya dipertahankan. Unique lama `payments.invoice_number` dihapus dan kolomnya dibuat nullable agar satu invoice dapat memiliki beberapa pembayaran (parsial).

## `payment_proofs`

| Kolom | Tipe | Null | Keterangan |
| --- | --- | :---: | --- |
| `id` | bigint | tidak | Primary key. |
| `payment_id` | bigint FK `payments` | tidak | Restrict delete. |
| `attachment_id` | bigint FK `file_attachments` | ya | Null on delete. |
| `storage_path` | varchar(255) | tidak | Path privat. |
| `original_filename` | varchar(255) | tidak | Nama asli yang dibatasi. |
| `mime_type` | varchar(100) | tidak | MIME terdeteksi. |
| `file_size` | bigint | tidak | Ukuran byte. |
| `checksum` | varchar(64) | ya | SHA-256. |
| `uploaded_by` | bigint FK `users` | ya | Pengunggah. |
| `uploaded_at` | timestamp | ya | Waktu unggah. |
| `created_at`, `updated_at` | timestamp | ya | Timestamp. |

## `payment_histories`

| Kolom | Tipe | Null | Keterangan |
| --- | --- | :---: | --- |
| `id` | bigint | tidak | Primary key. |
| `payment_id` | bigint FK `payments` | tidak | Restrict delete. |
| `action` | varchar(50) | tidak | `created`, `submitted`, `proof_uploaded`, `review_started`, `verified`, `rejected`, `cancelled`, `refunded`, `gateway_initiated`. |
| `previous_status` | varchar(30) | ya | Status sebelum. |
| `new_status` | varchar(30) | ya | Status sesudah. |
| `reason` | text | ya | Alasan. |
| `notes` | text | ya | Catatan. |
| `performed_by` | bigint FK `users` | ya | Aktor. |
| `performed_at` | timestamp | ya | Waktu aksi. |
| `metadata` | jsonb | ya | Konteks. |
| `created_at`, `updated_at` | timestamp | ya | Timestamp. |

## `payment_gateway_transactions`

| Kolom | Tipe | Null | Keterangan |
| --- | --- | :---: | --- |
| `id` | bigint | tidak | Primary key. |
| `payment_id` | bigint FK `payments` | ya | Null on delete. |
| `provider` | varchar(60) | tidak | Nama adapter/provider. |
| `provider_transaction_id` | varchar(150) | tidak | Unik bersama `provider`. |
| `provider_reference` | varchar(150) | ya | Referensi provider. |
| `provider_status` | varchar(60) | ya | Status dari provider. |
| `amount` | decimal(15,2) | ya | Nominal. |
| `currency` | char(3) | ya | Mata uang. |
| `request_payload` | jsonb | ya | Payload webhook tanpa rahasia. |
| `response_payload` | jsonb | ya | Respons provider bila ada. |
| `processed_at` | timestamp | ya | Waktu diproses; penanda idempotensi. |
| `paid_at` | timestamp | ya | Waktu lunas. |
| `created_at`, `updated_at` | timestamp | ya | Timestamp. |

Unique: `(provider, provider_transaction_id)`.

## `payment_settings`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | :---: | --- | --- |
| `id` | bigint | tidak | auto | Primary key. |
| `bank_name` | varchar(120) | ya | null | Nama bank. |
| `bank_account_name` | varchar(150) | ya | null | Nama pemilik rekening. |
| `bank_account_number` | varchar(60) | ya | null | Nomor rekening. |
| `payment_instructions` | text | ya | null | Instruksi pembayaran. |
| `due_days` | smallint | tidak | 7 | Jatuh tempo default. |
| `allow_cash` | boolean | tidak | true | Izinkan tunai. |
| `allow_partial` | boolean | tidak | true | Izinkan pembayaran sebagian. |
| `partial_minimum` | decimal(15,2) | tidak | 0 | Minimum pembayaran sebagian. |
| `updated_by` | bigint FK `users` | ya | null | Pengubah. |
| `created_at`, `updated_at` | timestamp | ya | — | Timestamp. |

## `notifications` (kolom tambahan)

| Kolom | Tipe | Null | Keterangan |
| --- | --- | :---: | --- |
| `event_key` | varchar(150) | ya | Kunci idempotensi event per pengguna. |
| `category` | varchar(60) | ya | `payment`, `certificate`, `assessment`, `general`. |
| `url` | varchar(500) | ya | Tautan aksi. |
| `email_status` | varchar(30) | ya | Status pengiriman email. |

## `notification_preferences`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | :---: | --- | --- |
| `id` | bigint | tidak | auto | Primary key. |
| `user_id` | bigint FK `users` | tidak | — | Unik; cascade delete. |
| `email_enabled` | boolean | tidak | true | Kanal email. |
| `database_enabled` | boolean | tidak | true | Kanal database. |
| `payment_notifications` | boolean | tidak | true | Kategori pembayaran. |
| `certificate_notifications` | boolean | tidak | true | Kategori sertifikat. |
| `assessment_notifications` | boolean | tidak | true | Kategori asesmen. |
| `created_at`, `updated_at` | timestamp | ya | — | Timestamp. |

Seluruh nominal memakai `decimal(15,2)` dan mata uang `IDR` secara default. Tidak ada kolom yang menyimpan isi berkas bukti atau kredensial gateway.
