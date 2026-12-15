# Kamus Data Pelaksanaan Asesmen

## Tabel yang diperluas

### `assessments`

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `execution_number` | varchar(40), unique | Nomor pelaksanaan `EKS-YYYYMMDD-####` |
| `applicant_id` | FK applicants | Asesi |
| `scheme_id`, `scheme_version_id` | FK | Skema dan versi saat pelaksanaan |
| `lead_assessor_id` | FK assessors | Asesor utama |
| `status` | varchar(30) | Status pelaksanaan (`AssessmentStatus`) |
| `documentation_status` | varchar(30) | Status dokumentasi |
| `preparation_started_at`, `started_at` | timestamp | Waktu persiapan/mulai |
| `submitted_at`, `documentation_submitted_at` | timestamp | Waktu penyerahan |
| `documentation_locked_at` | timestamp | Waktu penguncian |
| `returned_at`, `return_reason`, `correction_count` | timestamp/text/int | Pengembalian |
| `scheme_snapshot` | jsonb | Snapshot skema, mitra, TUK |
| `execution_notes` | text | Catatan pelaksanaan |
| `created_by` | FK users | Pembuat catatan |

Partial unique index `assessments_schedule_registration_unique` pada
`(assessment_schedule_id, registration_id)` mencegah duplikasi.

### `assessment_instruments`

Kolom tambahan: `scheme_version_id`, `instrument_type`, `version`, `status`,
`effective_date`, `expired_date`, `created_by`.

### `assessment_evidences`

Kolom tambahan: `evidence_number`, `competency_unit_id`,
`competency_element_id`, `performance_criteria_id`,
`assessment_instrument_id`, `evidence_type`, `description`, `source`,
`collected_at`, `collected_by`, `verification_status`, `notes`.

Constraint `assessment_evidences_content_or_file_check` mewajibkan `content`
atau `file_path` terisi.

## Tabel baru

### `assessment_instrument_sections`

`id`, `assessment_instrument_id`, `title`, `description`, `sequence`,
`is_required`, timestamps.

### `assessment_instrument_items`

`id`, `assessment_instrument_section_id`, `item_code`, `question`,
`instruction`, `response_type`, `options` (jsonb), `is_required`, `sequence`,
relasi unit/elemen/KUK, timestamps. Unik pada
`(assessment_instrument_section_id, item_code)`.

### `assessment_execution_assessors`

`id`, `assessment_execution_id`, `schedule_assessor_id`, `assessor_id`, `role`,
`participation_status`, `started_at`, `completed_at`, `notes`, timestamps.
Unik pada `(assessment_execution_id, assessor_id)`.

### `assessment_execution_instruments`

`id`, `assessment_execution_id`, `assessment_instrument_id`,
`instrument_version`, `instrument_snapshot` (jsonb), `status`, `filled_by`,
`filled_at`, timestamps. Unik pada
`(assessment_execution_id, assessment_instrument_id)`.

### `assessment_instrument_responses`

`id`, `assessment_execution_instrument_id`, `assessment_instrument_item_id`,
`item_snapshot` (jsonb), `response_value` (jsonb), `notes`, `filled_by`,
`filled_at`, timestamps. Unik pada
`(assessment_execution_instrument_id, assessment_instrument_item_id)`.

### `assessment_execution_criteria`

`id`, `assessment_execution_id`, `competency_unit_id`,
`competency_element_id`, `performance_criteria_id`, `assessment_status`,
`observation_notes`, `assessor_notes`, `evidence_summary`, `reviewed_by`,
`reviewed_at`, timestamps. Unik pada
`(assessment_execution_id, performance_criteria_id)`.

### `assessment_execution_plans`

`id`, `assessment_execution_id` (unique), `objectives`, `scope`, `methods`
(jsonb), `instruments`, `location`, `scheduled_at`, `equipment`,
`special_needs`, `notes`, `prepared_by`, `prepared_at`, timestamps.

### `assessment_observations`

`id`, `assessment_execution_id`, `performance_criteria_id`, `evidence_id`,
`method`, `observed_at`, `activity`, `conditions`, `notes`,
`applicant_response`, `assessor_id`, `version`, `created_by`, `updated_by`,
timestamps.

### `assessment_execution_histories`

`id`, `assessment_execution_id`, `action`, `old_status`, `new_status`, `notes`,
`actor_id`, `metadata` (jsonb), `acted_at`, timestamps.

## Enum

| Enum | Nilai |
| --- | --- |
| `AssessmentStatus` | not_started, preparation, in_progress, documentation, submitted, returned_for_correction, reviewed, completed, cancelled, closed |
| `AssessmentDocumentationStatus` | draft, incomplete, ready, submitted, returned, accepted |
| `AssessmentInstrumentType` | mapa_01, mapa_02, observation, interview, demonstration, written_test, portfolio, product_review, other |
| `AssessmentInstrumentStatus` | draft, active, inactive, archived |
| `AssessmentResponseType` | text, textarea, yes_no, single_choice, multiple_choice, date, number, file, rating, observation_note |
| `AssessmentCriterionStatus` | not_assessed, in_progress, documented, needs_follow_up |
| `AssessmentEvidenceType` | observation, oral_questioning, written_test, demonstration, portfolio, product, third_party_report, other |
| `AssessmentEvidenceVerificationStatus` | pending, reviewed, needs_revision, accepted_for_review |
| `AssessmentObservationMethod` | observation, interview, demonstration, written_test, portfolio, product_review, other |
