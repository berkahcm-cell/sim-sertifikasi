# Kamus Data Sertifikat Digital (Sprint 20)

Semua migration bersifat aditif dan berada di
`app/Modules/Certificates/Database/Migrations/`. Tidak ada tabel warisan yang
dihapus atau diduplikasi.

## 1. `certificates` (diperluas)

| Kolom baru | Tipe | Keterangan |
| --- | --- | --- |
| `verification_token` | varchar(80), unique, nullable | Token acak 48 hex untuk `/verify/{token}`. Baris lama di-backfill token baru. |
| `template_version` | varchar(20), nullable | Versi template saat snapshot/PDF dibuat. |
| `pdf_hash` | varchar(64), nullable | SHA-256 isi PDF immutable. |
| `pdf_generated_at` | timestamp, nullable | Waktu PDF dikunci. |
| `suspension_reason` | text, nullable | Alasan penangguhan. |
| `suspended_at` | timestamp, nullable | Waktu penangguhan. |
| `suspended_by` | FK users, nullOnDelete | Pelaku penangguhan. |
| `revoked_by` | FK users, nullOnDelete | Pelaku pencabutan. |
| `activated_at` | timestamp, nullable | Waktu aktivasi. |
| `expired_at` | timestamp, nullable | Waktu kedaluwarsa. |
| `replaced_at` | timestamp, nullable | Waktu ditandai digantikan. |
| `replacement_of_certificate_id` | FK certificates, nullOnDelete | Sertifikat lama yang digantikan. |
| `snapshot` | jsonb, nullable | Snapshot data beku untuk PDF/cetak. |

Perubahan indeks: unique lama `certificates_certification_decision_id_unique`
dilepas dan diganti partial unique index `certificates_active_decision_unique`
pada `(certification_decision_id)` untuk status `issued`, `active`,
`suspended`, `expired`; ditambah indeks pada kolom pelaku/penggantian.

## 2. `certificate_histories`

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | |
| `certificate_id` | FK certificates, cascade | Sertifikat terkait. |
| `action` | varchar(60) | Mis. `issued`, `pdf_generated`, `snapshot_created`, `activated`, `suspended`, `reactivated`, `revoked`, `expired`, `replaced`, `replacement_requested`, `replacement_rejected`, `replacement_issued`. |
| `from_status`, `to_status` | varchar(30), nullable | Status asal/tujuan. |
| `reason` | text, nullable | Alasan. |
| `actor_id` | FK users, nullOnDelete | Pelaku. |
| `metadata` | jsonb, nullable | Metadata tambahan. |
| `occurred_at` | timestamp | Waktu kejadian WIB. |
| `created_at`, `updated_at` | timestamp | |

Append-only; model memblokir update/delete.

## 3. `certificate_replacements`

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | |
| `certificate_id` | FK certificates, cascade | Sertifikat lama. |
| `replacement_certificate_id` | FK certificates, nullOnDelete | Sertifikat pengganti setelah selesai. |
| `requested_by` | FK users, nullOnDelete | Pengaju. |
| `reason` | text | Alasan penggantian. |
| `status` | varchar(30) | `pending`, `completed`, `rejected`. |
| `reviewed_by`, `reviewed_at` | FK users / timestamp | Peninjau dan waktunya. |
| `review_notes` | text, nullable | Catatan penolakan/persetujuan. |
| `completed_at` | timestamp, nullable | Waktu selesai. |
| `metadata` | jsonb, nullable | Metadata permintaan. |
| `created_at`, `updated_at` | timestamp | |

Partial unique index `certificate_replacements_pending_unique` pada
`(certificate_id)` dengan kondisi `status = 'pending'`.

## 4. `certificate_templates` (diperluas)

Ditambah `is_default` (boolean, default false, partial unique index
`certificate_templates_default_unique` untuk `is_default = true`), `paper_size`
(default `A4`), `orientation` (default `portrait`), `label` (default
`DRAFT TEMPLATE`), dan `updated_by` (FK users, nullOnDelete). Migration
mengisi/menandai template `DEFAULT` sebagai default.

## 5. `certificate_number_sequences`

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | |
| `scope_key` | varchar(200), unique | `organization_code|scheme_code|period`. |
| `format` | varchar(150) | Format penomoran terakhir. |
| `scheme_code` | varchar(100) | Kode skema. |
| `period` | varchar(20) | `YYYY`, `YYYY-MM`, atau `all`. |
| `sequence` | bigint | Nomor urut terakhir. |
| `last_generated_at` | timestamp, nullable | Waktu pembentukan terakhir. |
| `created_at`, `updated_at` | timestamp | |

## 6. `certificate_settings`

Singleton pengaturan: `organization_name`, `organization_address`,
`organization_contact`, `organization_website`, `organization_code`,
`default_validity_years`, `number_format`, `number_sequence_length`,
`number_reset_policy`, `verification_notice`, `default_template_id` (FK
certificate_templates, nullOnDelete), `updated_by` (FK users, nullOnDelete).
Migration mengisi baris awal dari `config/sim_serti.php`.

## 7. `certificate_verifications` (tabel warisan, dipakai ulang)

Tidak dibuat ulang; Sprint 20 mengisi `certificate_id`, `verification_code`
(hash), `result` (status efektif), `ip_hash`, `user_agent_hash`, `verified_at`.
Token/nomor mentah, IP asli, dan User-Agent asli tidak disimpan.

## 8. Audit log terkait

`certificate.issued`, `certificate.pdf_generated`,
`certificate.snapshot_created`, `certificate.number_generated`,
`certificate.numbering.updated`, `certificate.numbering.reset`,
`certificate.settings.updated`, `certificate.template.created/updated/
activated/deactivated/default_set`, `certificate.activated`, `certificate.suspended`,
`certificate.reactivated`, `certificate.revoked`, `certificate.expired`,
`certificate.replacement_requested`, `certificate.replacement_rejected`,
`certificate.replaced`, `certificate.replacement_completed`.
