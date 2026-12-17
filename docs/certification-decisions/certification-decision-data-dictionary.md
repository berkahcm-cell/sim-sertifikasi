# Kamus Data Keputusan Sertifikasi

Dokumen ini merangkum tabel dan kolom yang dipakai modul Keputusan Sertifikasi (Sprint 19). Seluruh perubahan basis data bersifat aditif; tidak ada tabel warisan yang dihapus atau digandakan.

## 1. `certification_decisions` (diperluas)

Tabel warisan dari skema awal. Sprint 19 menambahkan kolom manajemen melalui migration `2026_12_18_000001_add_management_fields_to_certification_decisions_table`.

### Kolom warisan yang dipertahankan

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | Identitas keputusan. |
| `registration_id` | FK `registrations` restrict | Pendaftaran asesi. |
| `assessment_id` | FK `assessments` nullable | Pelaksanaan/asesmen terkait (warisan). |
| `decision_number` | varchar(50) unique nullable | Nomor keputusan `KEP-YYYYMMDD-####`. |
| `status` | varchar(30) | Status warisan `DecisionStatus` (`pending`, `competent`, `not_yet_competent`, `deferred`, `cancelled`), disinkronkan dari `decision_status`. |
| `decided_by` / `decided_by_name` | FK user / varchar | Penetap final dan snapshot nama. |
| `decided_at` | timestamp | Waktu penetapan. |
| `effective_date`, `expiry_date` | date | Masa berlaku. |
| `notes` | text | Catatan administratif. |
| `revoked_at`, `revocation_reason` | timestamp/text | Pembatalan. |
| `created_at`, `updated_at` | timestamp | Standar. |

### Kolom tambahan Sprint 19

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `assessment_result_id` | FK `assessment_results` nullOnDelete | Laporan hasil asesmen sumber keputusan. |
| `assessment_execution_id` | FK `assessments` nullOnDelete | Pelaksanaan asesmen (snapshot relasi). |
| `applicant_id` | FK `applicants` nullOnDelete | Asesi. |
| `scheme_id`, `scheme_version_id` | FK nullable | Skema dan versi skema. |
| `mitra_id`, `tuk_id` | FK nullable | Mitra dan TUK. |
| `assessor_recommendation` | varchar(30) | Snapshot rekomendasi asesor (`competent`/`not_yet_competent`). |
| `decision_status` | varchar(30) default `draft` | Status utama keputusan Sprint 19. |
| `decision_notes` | text | Catatan internal keputusan. |
| `decision_reason` | text | Alasan penetapan/pengembalian/penundaan/pembatalan. |
| `assigned_decider_id` | FK `users` nullOnDelete | Pengambil keputusan yang ditugaskan. |
| `assigned_by`, `assigned_at` | FK user / timestamp | Penugasan. |
| `approved_by`, `approved_at` | FK user / timestamp | Penyetuju independen terakhir. |
| `version_number` | unsigned int default 1 | Nomor versi per pendaftaran. |
| `is_current` | boolean default true | Penanda versi aktif. |
| `supersedes_decision_id` | FK self nullOnDelete | Versi yang digantikan. |
| `superseded_by_decision_id` | FK self nullOnDelete | Versi pengganti. |
| `created_by`, `updated_by` | FK `users` nullOnDelete | Pembuat dan pembaru. |
| `document_hash` | varchar(64) | SHA-256 dokumen pertama yang dihasilkan. |
| `document_generated_at` | timestamp | Waktu dokumen pertama dihasilkan. |
| `document_template_version` | varchar(20) | Versi template, default `1.0`. |
| `metadata` | jsonb | Snapshot kelayakan, nomor laporan, alasan koreksi, dan metadata lain. |

### Index dan constraint

- `certification_decisions_registration_version_unique` pada `(registration_id, version_number)`.
- `certification_decisions_current_unique` unique parsial pada `(registration_id)` dengan predikat `WHERE is_current = true AND decision_status <> 'cancelled'`.
- Index pada seluruh kolom FK utama, `decision_status`, dan `is_current`.

### Backfill warisan

Migration mengisi `version_number` berurutan per pendaftaran, `is_current` hanya pada baris terakhir, dan memetakan `status` warisan ke `decision_status` sebelum constraint unik dibuat.

## 2. `certification_decision_reviews`

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | |
| `certification_decision_id` | FK `certification_decisions` cascade | Keputusan. |
| `reviewer_id` | FK `users` nullOnDelete | Reviewer/pengambil keputusan yang memulai review. |
| `review_status` | varchar(30) default `pending` | `pending`, `approved`, `returned`, `rejected`. |
| `review_notes` | text | Catatan review. |
| `reviewed_at` | timestamp | Waktu tindakan. |
| `metadata` | jsonb | Metadata tambahan. |
| timestamps | | |

## 3. `certification_decision_histories`

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | |
| `certification_decision_id` | FK cascade | Keputusan. |
| `action` | varchar(60) | `created`, `assigned`, `review_started`, `approved`, `decided`, `returned`, `deferred`, `cancelled`, `superseded`, `correction_created`, `attachment_uploaded`, `attachment_deleted`, `document_generated`, dan lain-lain. |
| `previous_status`, `new_status` | varchar(30) nullable | Status sebelum/sesudah. |
| `notes` | text | Ringkasan tindakan. |
| `changed_by` | FK `users` nullOnDelete | Aktor. |
| `changed_at` | timestamp | Waktu perubahan. |
| `metadata` | jsonb | Metadata perubahan. |
| timestamps | | |

## 4. `certification_decision_approvals`

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint PK | |
| `certification_decision_id` | FK cascade | Keputusan. |
| `approver_id` | FK `users` nullOnDelete | Penyetuju independen. |
| `approval_level` | unsigned int default 1 | Level persetujuan. |
| `approval_status` | varchar(30) default `pending` | `pending`, `approved`, `rejected`. |
| `notes` | text | Catatan persetujuan. |
| `approved_at` | timestamp | Waktu persetujuan. |
| `metadata` | jsonb | Metadata tambahan. |
| timestamps | | |

## 5. `file_attachments` (polimorfik, tidak diubah skema)

Lampiran keputusan memakai tabel `file_attachments` yang sudah ada:

- `attachable_type` = morph class `CertificationDecision`.
- `attachable_id` = id keputusan.
- `category` = `decision_support`.
- `disk` = `local`, `is_private` = `true`.
- `checksum` SHA-256, `metadata.title` untuk judul lampiran.

## Enum Terkait

- `CertificationDecisionStatus`: 8 status resmi, tanpa `issued`.
- `DecisionStatus`: enum warisan untuk kolom `status`.
- `DecisionEligibilityStatus`: `valid`, `invalid`, `incomplete`, `not_applicable`.
- `CertificationDecisionReviewStatus`: `pending`, `approved`, `returned`, `rejected`.
- `CertificationDecisionApprovalStatus`: `pending`, `approved`, `rejected`.

## Imutabilitas

Model `CertificationDecision` membatasi pembaruan setelah final. Kolom yang masih boleh berubah pada keputusan final hanya `is_current`, `superseded_by_decision_id`, `updated_by`, dan `updated_at`. Penghapusan selalu ditolak dengan `LogicException`.

## Catatan Operasional

- Migration dijalankan dengan `php artisan migrate --force`; jangan memakai `migrate:fresh`.
- Migration bersifat aditif dan memiliki `down()` untuk kebutuhan pengembangan, tetapi tidak dijalankan pada data produksi tanpa rencana pemulihan.
