# Kamus Data Penugasan Asesor

## Tabel `schedule_assessors` (kolom tambahan Sprint 16)

Tabel lama dari Sprint 02 tidak diduplikasi. Kolom berikut ditambahkan secara aditif.

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `assignment_number` | varchar(30) nullable | Nomor penugasan `TGS-YYYYMMDD-NNNN`; data legacy `TGS-LEGACY-{id}` |
| `status` | varchar(20) default `pending` | Status penugasan; data legacy diubah menjadi `confirmed` |
| `responded_at` | timestamp nullable | Waktu respons asesor |
| `accepted_at` | timestamp nullable | Waktu penerimaan |
| `rejected_at` | timestamp nullable | Waktu penolakan |
| `rejection_reason` | text nullable | Alasan penolakan |
| `assignment_notes` | text nullable | Catatan penawaran dari Admin LSP |
| `confirmed_at` | timestamp nullable | Waktu konfirmasi Admin LSP |
| `replaced_at` | timestamp nullable | Waktu penggantian |
| `replacement_reason` | text nullable | Alasan penggantian |
| `replaced_by_assignment_id` | bigint nullable | Penugasan pengganti (self-reference) |
| `cancelled_at` | timestamp nullable | Waktu pembatalan |
| `cancellation_reason` | text nullable | Alasan pembatalan |

Kolom lama `assessment_schedule_id`, `assessor_id`, `role` (default `member`), `assigned_at`, `assigned_by` tetap dipertahankan.

### Index

| Nama | Definisi | Tujuan |
| --- | --- | --- |
| `schedule_assessors_active_assessor_unique` | unique `(assessment_schedule_id, assessor_id)` partial `status IN ('pending','offered','accepted','confirmed')` | Mencegah duplikasi penugasan aktif |
| `schedule_assessors_one_active_lead_unique` | unique `(assessment_schedule_id)` partial `role = 'lead_assessor' AND status IN (...)` | Maksimal satu asesor utama aktif |
| `schedule_assessors_assignment_number_index` | `assignment_number` | Pencarian nomor |
| `schedule_assessors_status_index` | `status` | Filter status |
| `schedule_assessors_assessment_schedule_id_status_index` | `(assessment_schedule_id, status)` | Kesiapan per jadwal |
| `schedule_assessors_assessor_id_status_index` | `(assessor_id, status)` | Penugasan per asesor |

Unique constraint lama `(assessment_schedule_id, assessor_id)` dihapus agar asesor dapat memiliki riwayat lebih dari satu penugasan pada jadwal yang sama setelah penggantian.

## Tabel `assessor_assignment_histories`

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint | Primary key |
| `assignment_id` | bigint | FK ke `schedule_assessors`, cascade delete |
| `old_status` | varchar(20) nullable | Status sebelum aksi |
| `new_status` | varchar(20) nullable | Status sesudah aksi |
| `action` | varchar(50) | `created`, `offered`, `accepted`, `rejected`, `confirmed`, `replaced`, `cancelled`, `completed`, `requirement_updated` |
| `notes` | text nullable | Catatan/alasan |
| `actor_id` | bigint nullable | Pengguna pelaku |
| `acted_at` | timestamp | Waktu aksi |
| `metadata` | jsonb nullable | Data tambahan, misalnya hasil kelayakan |
| `created_at`, `updated_at` | timestamp | Standar Eloquent |

Index: `(assignment_id, acted_at)`, `action`, `actor_id`.

## Tabel `assessor_availability`

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint | Primary key |
| `assessor_id` | bigint | FK ke `assessors`, cascade delete |
| `availability_date` | date | Tanggal berlaku |
| `start_time` | time nullable | Kosong berarti sepanjang hari |
| `end_time` | time nullable | Kosong berarti sepanjang hari |
| `status` | varchar(20) default `available` | `available`, `unavailable`, `leave`, `blocked` |
| `notes` | text nullable | Keterangan |
| `created_at`, `updated_at` | timestamp | Standar Eloquent |

Index: `(assessor_id, availability_date)`, `status`.

Hanya status selain `available` yang menghalangi penugasan.

## Tabel `assignment_requirements`

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint | Primary key |
| `assessment_schedule_id` | bigint unique | FK ke `assessment_schedules`, cascade delete |
| `minimum_assessor_count` | unsigned int default 1 | Jumlah asesor siap minimum |
| `required_lead_assessor` | boolean default true | Wajib asesor utama |
| `notes` | text nullable | Catatan SOP |
| `created_at`, `updated_at` | timestamp | Standar Eloquent |

## Enum

`App\Enums\AssessorAssignmentStatus`: `pending`, `offered`, `accepted`, `rejected`, `confirmed`, `replaced`, `cancelled`, `completed`.

`App\Enums\AssessorAssignmentRole`: `lead_assessor`, `member_assessor`, `observer`, `member` (legacy).

`App\Enums\AssessorAvailabilityStatus`: `available`, `unavailable`, `leave`, `blocked`.

`App\Enums\AssessorEligibilityResult`: `eligible`, `ineligible`, `needs_review`.

## Relasi Utama

- `ScheduleAssessor belongsTo AssessmentSchedule, Assessor, User (assigned_by), ScheduleAssessor (replaced_by)`.
- `ScheduleAssessor hasMany AssessorAssignmentHistory`.
- `AssessmentSchedule hasMany ScheduleAssessor` dan `hasOne AssignmentRequirement`.
- `Assessor hasMany AssessorAvailability` (melalui modul penugasan).
- `AssessorAssignmentHistory belongsTo ScheduleAssessor, User (actor)`.

## Format Nomor

`TGS-YYYYMMDD-NNNN`, contoh `TGS-20261214-0001`. Urutan harian diamankan dengan advisory lock PostgreSQL dan pemeriksaan unique saat pembuatan. Nomor data legacy menggunakan pola `TGS-LEGACY-{id}`.

## Catatan Migrasi

- Migration Sprint 16: `2026_12_15_000001` sampai `2026_12_15_000004` di `app/Modules/AssessorAssignment/Database/Migrations/`.
- Migration dijalankan aditif; tidak ada `migrate:fresh` pada database terisi.
- Data `schedule_assessors` lama diubah menjadi `confirmed` dan diberi nomor legacy agar tidak dianggap penawaran baru.
