# Kamus Data Hasil Asesmen

Seluruh perubahan skema Sprint 18 bersifat **aditif**. Tidak ada tabel baru yang menggandakan `assessment_results`; tabel tersebut diperluas menjadi header laporan, sementara penilaian per KUK disimpan pada tabel detail.

## Migration

| File | Ringkasan |
| --- | --- |
| `2026_12_17_000001_add_header_fields_to_assessment_results_table` | Menambah kolom header laporan pada `assessment_results`, unique constraint, dan index. |
| `2026_12_17_000002_create_assessment_result_details_table` | Membuat `assessment_result_details`. |
| `2026_12_17_000003_create_assessment_result_evidences_table` | Membuat `assessment_result_evidences`. |
| `2026_12_17_000004_create_assessment_result_histories_table` | Membuat `assessment_result_histories`. |
| `2026_12_17_000005_create_assessment_result_reviews_table` | Membuat `assessment_result_reviews`. |

## Tabel `assessment_results` (header laporan)

Kolom warisan (`assessment_id`, `competency_unit_id`, `competency_element_id`, `result`, `score`, `notes`, `assessed_by`, `assessed_at`) tetap dipertahankan untuk kompatibilitas.

| Kolom | Tipe | Null | Keterangan |
| --- | --- | --- | --- |
| `id` | bigint | tidak | Primary key. |
| `assessment_execution_id` | bigint FK `assessments.id` | ya | Unik; satu laporan per pelaksanaan asesmen. `nullOnDelete`. |
| `result_number` | varchar(40) | ya | Unik; format `HAS-YYYYMMDD-NNNN`. |
| `registration_id` | bigint FK `registrations.id` | ya | Pendaftaran asesesi. |
| `scheme_id` | bigint FK `schemes.id` | ya | Skema sertifikasi. |
| `scheme_version_id` | bigint FK `scheme_versions.id` | ya | Versi skema yang dipakai. |
| `lead_assessor_id` | bigint FK `assessors.id` | ya | Asesor penanggung jawab. |
| `result_status` | varchar(30) | tidak | Default `draft`; nilai enum `AssessmentResultStatus`. |
| `assessor_recommendation` | varchar(30) | tidak | Default `pending`; nilai enum `AssessorRecommendationStatus`. |
| `recommendation_notes` | text | ya | Justifikasi profesional asesor. |
| `special_notes` | text | ya | Catatan khusus asesor. |
| `summary` | text | ya | Ringkasan hasil asesmen. |
| `submitted_at` | timestamp | ya | Waktu pengajuan/revisi terakhir. |
| `reviewed_at` | timestamp | ya | Waktu diterima secara administratif. |
| `returned_at` | timestamp | ya | Waktu dikembalikan. |
| `returned_reason` | text | ya | Alasan pengembalian. |
| `version_number` | unsigned int | tidak | Default 1; bertambah saat revisi diajukan ulang. |
| `document_hash` | varchar(64) | ya | Hash SHA-256 dokumen terakhir yang dibuat. |
| `document_generated_at` | timestamp | ya | Waktu dokumen terakhir dibuat. |
| `closed_at` | timestamp | ya | Waktu laporan ditutup. |
| `created_by` | bigint FK `users.id` | ya | Pembuat header. |
| `updated_by` | bigint FK `users.id` | ya | Pembaru terakhir. |
| `assessment_id` | bigint (warisan) | sesuai skema lama | Diisi sama dengan `assessment_execution_id` untuk baris baru. |
| `result` | varchar (warisan) | sesuai skema lama | Baris baru mengisi `not_assessed`. |

Constraint/index: `assessment_results_execution_unique` pada `assessment_execution_id`, `assessment_results_number_unique` pada `result_number`, index pada `registration_id`, `scheme_id`, `scheme_version_id`, `lead_assessor_id`, `result_status`, `assessor_recommendation`.

## Tabel `assessment_result_details`

| Kolom | Tipe | Null | Keterangan |
| --- | --- | --- | --- |
| `id` | bigint | tidak | Primary key. |
| `assessment_result_id` | bigint FK `assessment_results.id` | tidak | Cascade delete. |
| `competency_unit_id` | bigint FK `competency_units.id` | tidak | Restrict delete. |
| `competency_element_id` | bigint FK `competency_elements.id` | ya | Null on delete. |
| `performance_criteria_id` | bigint FK `performance_criteria.id` | tidak | Restrict delete. |
| `result` | varchar(30) | tidak | Default `not_assessed`; `competent`, `not_yet_competent`, `not_assessed`. |
| `justification` | text | ya | Wajib minimal 10 karakter bila KUK dinilai. |
| `evidence_summary` | text | ya | Ringkasan bukti pendukung. |
| `assessor_notes` | text | ya | Catatan internal asesor. |
| `assessment_method` | varchar(60) | ya | Metode asesmen. |
| `assessed_by` | bigint FK `assessors.id` | ya | Asesor yang menilai terakhir. |
| `assessed_at` | timestamp | ya | Waktu penilaian terakhir. |
| `created_at`, `updated_at` | timestamp | ya | Standar Laravel. |

Constraint: unique `assessment_result_detail_criterion_unique` pada (`assessment_result_id`, `performance_criteria_id`). Index pada `competency_unit_id`, `competency_element_id`, `performance_criteria_id`, `result`, `assessed_by`.

## Tabel `assessment_result_evidences`

Menghubungkan detail KUK dengan bukti `assessment_evidences` tanpa menggandakan berkas.

| Kolom | Tipe | Null | Keterangan |
| --- | --- | --- | --- |
| `id` | bigint | tidak | Primary key. |
| `assessment_result_detail_id` | bigint FK `assessment_result_details.id` | tidak | Cascade delete. |
| `assessment_evidence_id` | bigint FK `assessment_evidences.id` | tidak | Cascade delete. |
| `relevance_notes` | text | ya | Catatan relevansi bukti. |
| `created_by` | bigint FK `users.id` | ya | Null on delete. |
| `created_at`, `updated_at` | timestamp | ya | Standar Laravel. |

Constraint: unique `assessment_result_evidence_unique` pada (`assessment_result_detail_id`, `assessment_evidence_id`). Index pada `assessment_evidence_id`.

## Tabel `assessment_result_histories`

| Kolom | Tipe | Null | Keterangan |
| --- | --- | --- | --- |
| `id` | bigint | tidak | Primary key. |
| `assessment_result_id` | bigint FK `assessment_results.id` | tidak | Cascade delete. |
| `action` | varchar(60) | tidak | Contoh: `created`, `details_saved`, `evidence_linked`, `evidence_unlinked`, `submitted`, `resubmitted`, `returned`, `reviewed`, `closed`, `document_generated`. |
| `previous_status` | varchar(30) | ya | Status sebelum aksi. |
| `new_status` | varchar(30) | ya | Status sesudah aksi. |
| `previous_recommendation` | varchar(30) | ya | Rekomendasi sebelum aksi. |
| `new_recommendation` | varchar(30) | ya | Rekomendasi sesudah aksi. |
| `notes` | text | ya | Keterangan aksi. |
| `changed_by` | bigint FK `users.id` | ya | Aktor; null on delete. |
| `changed_at` | timestamp | ya | Waktu aksi. |
| `metadata` | json | ya | Snapshot perubahan, antara lain detail KUK, kelengkapan, hash dokumen. |
| `created_at`, `updated_at` | timestamp | ya | Standar Laravel. |

## Tabel `assessment_result_reviews`

| Kolom | Tipe | Null | Keterangan |
| --- | --- | --- | --- |
| `id` | bigint | tidak | Primary key. |
| `assessment_result_id` | bigint FK `assessment_results.id` | tidak | Cascade delete. |
| `reviewer_id` | bigint FK `users.id` | ya | Reviewer; null on delete. |
| `review_status` | varchar(30) | tidak | Default `pending`; nilai enum `AssessmentResultReviewStatus`. |
| `review_notes` | text | ya | Catatan review/alasan pengembalian. |
| `reviewed_at` | timestamp | ya | Waktu review. |
| `metadata` | json | ya | Metadata tambahan. |
| `created_at`, `updated_at` | timestamp | ya | Standar Laravel. |

## Enum

### `AssessmentResultStatus`

`draft`, `in_progress`, `submitted`, `under_review`, `returned`, `resubmitted`, `reviewed`, `closed`.

- Dapat diedit asesor: `draft`, `in_progress`, `returned`.
- Terkunci: `submitted`, `under_review`, `resubmitted`, `reviewed`, `closed`.
- Menunggu review administratif: `submitted`, `resubmitted`, `under_review`.

### `AssessorRecommendationStatus`

`pending`, `competent`, `not_yet_competent`.

### `CompetencyResult`

`competent`, `not_yet_competent`, `not_assessed` (ditambahkan Sprint 18).

### `AssessmentResultReviewStatus`

`pending`, `accepted`, `returned`, `closed`.

## Relasi Model

- `AssessmentResult` (header): `execution()`, `assessment()`, `registration()`, `scheme()`, `schemeVersion()`, `leadAssessor()`, `details()`, `histories()`, `reviews()`, `creator()`, `updater()`.
- `Assessment` menambah `resultRecord()` (hasOne ke `AssessmentResult` melalui `assessment_execution_id`).
- `AssessmentResultDetail`: `header()`, `unit()`, `element()`, `performanceCriterion()`, `assessor()`, `evidences()`.
- `AssessmentResultEvidence`: `detail()`, `evidence()`, `creator()`.
- `AssessmentResultHistory`: `result()`, `actor()`.
- `AssessmentResultReview`: `result()`, `reviewer()`.
