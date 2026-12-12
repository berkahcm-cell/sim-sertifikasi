# Kamus Data APL-01

## `apl01_forms`

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint | Primary key |
| `registration_id` | bigint unique | Pendaftaran terkait; satu formulir per pendaftaran |
| `applicant_id` | bigint nullable | Asesi pemilik, di-backfill dari pendaftaran |
| `form_number` | varchar(100) unique | `APL01/{registration_number}` |
| `form_version` | varchar(20) | Versi formulir, default `1.0` |
| `purpose` | varchar(50) | Kode tujuan permohonan |
| `personal_data_snapshot` | jsonb | Snapshot data pribadi saat dibuat/diajukan |
| `employment_data` | jsonb | Snapshot data pekerjaan |
| `statement_version` | varchar(20) | Versi pernyataan saat disetujui |
| `statement_accepted_at` | timestamp | Waktu persetujuan pernyataan |
| `statement_accepted_by` | bigint | Pengguna yang menyetujui |
| `status` | varchar(30) | Status formulir |
| `data` | jsonb | Data formulir: personal, employment, purpose, purpose_other, statement |
| `signature_path` | varchar | Cadangan tanda tangan (belum dipakai) |
| `signed_at` | timestamp | Cadangan waktu tanda tangan |
| `submitted_at` | timestamp | Waktu pengajuan |
| `reviewed_at` | timestamp | Waktu pemeriksaan terakhir |
| `reviewed_by` | bigint | Pemeriksa terakhir |
| `review_notes` | text | Catatan revisi/penolakan |
| `created_by` | bigint | Pembuat |
| `updated_by` | bigint | Pengubah terakhir |
| `created_at`, `updated_at` | timestamp | Timestamps |

## `apl01_requirements`

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint | Primary key |
| `scheme_id` | bigint | Skema pemilik |
| `code` | varchar(50) | Kode unik per skema |
| `name` | varchar(150) | Nama persyaratan |
| `description` | text | Petunjuk |
| `is_required` | boolean | Wajib/opsional |
| `allowed_file_types` | varchar(100) | Ekstensi diizinkan |
| `max_file_size` | integer | Ukuran maksimum KB |
| `is_active` | boolean | Tampil/tidak |
| `sequence_number` | integer | Urutan |
| `created_at`, `updated_at` | timestamp | Timestamps |

Unique: `(scheme_id, code)`.

## `apl01_documents`

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint | Primary key |
| `registration_id` | bigint | Pendaftaran |
| `apl01_form_id` | bigint nullable | Formulir |
| `apl01_requirement_id` | bigint nullable | Persyaratan |
| `document_type` | varchar(50) | Kode persyaratan |
| `title` | varchar | Nama persyaratan |
| `file_path` | varchar | Path privat |
| `original_name` | varchar | Nama berkas asli |
| `mime_type` | varchar(100) | MIME |
| `file_size` | bigint | Ukuran byte |
| `checksum` | varchar(64) | SHA-256 |
| `version` | integer | Versi per persyaratan |
| `is_current` | boolean | Versi aktif |
| `status` | varchar(30) | Status dokumen |
| `uploaded_by` | bigint | Pengunggah |
| `created_at`, `updated_at` | timestamp | Timestamps |

Unique: `(registration_id, document_type, version)`.

## `apl01_verifications`

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint | Primary key |
| `apl01_form_id` | bigint | Formulir |
| `reviewer_id` | bigint nullable | Aktor |
| `verification_status` | varchar(30) | Status yang dicatat |
| `notes` | text | Catatan |
| `reviewed_at` | timestamp | Waktu |
| `created_at`, `updated_at` | timestamp | Timestamps |

## `document_verifications`

Dipakai saat formulir diverifikasi untuk mencatat dokumen valid. Kolom utama: `apl01_document_id`, `verified_by`, `status`, `notes`, `verified_at`.

## Relasi

- `Registration` 1—1 `Apl01Form`.
- `Apl01Form` 1—N `Apl01Document`, 1—N `Apl01Verification`.
- `Scheme` 1—N `Apl01Requirement`.
- `Apl01Requirement` 1—N `Apl01Document` (nullable saat persyaratan dihapus).
- `Apl01Document` 1—N `DocumentVerification`.

## Nilai Status

Formulir: `draft`, `submitted`, `under_review`, `revision`, `verified`, `rejected` (`approved` deprecated).

Dokumen: mengikuti `DocumentStatus` (`pending`, `valid`, `invalid`, `needs_revision`).

## Konfigurasi Terkait

`apl01_form_version`, `apl01_form_number_prefix`, `apl01_statement_version`, `apl01_statement`, `apl01_purposes`, `apl01_employment_statuses`, `apl01_document_max_kb`, `apl01_document_mimes`.
