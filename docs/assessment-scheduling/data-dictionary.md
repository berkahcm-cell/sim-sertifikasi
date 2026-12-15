# Kamus Data Penjadwalan

## Tabel `assessment_schedules` (kolom tambahan Sprint 15)

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `scheme_version_id` | bigint nullable | Versi skema saat jadwal dibuat |
| `mitra_id` | bigint nullable | Mitra pelaksana, diturunkan dari TUK |
| `registration_deadline` | date nullable | Batas pendaftaran peserta |
| `location_name` | varchar nullable | Nama lokasi/gedung |
| `room_name` | varchar nullable | Nama ruang |
| `address_snapshot` | text nullable | Snapshot alamat TUK |
| `participant_capacity` | unsigned int | Kapasitas peserta |
| `participant_count` | unsigned int | Jumlah peserta aktif |
| `scheme_name_snapshot` | varchar nullable | Snapshot nama skema |
| `scheme_version_snapshot` | varchar nullable | Snapshot versi skema |
| `tuk_name_snapshot` | varchar nullable | Snapshot nama TUK |
| `tuk_address_snapshot` | text nullable | Snapshot alamat TUK |
| `updated_by` | bigint nullable | Pengguna terakhir yang mengubah |
| `published_at` | timestamp nullable | Waktu jadwal dibuka |
| `confirmed_at` | timestamp nullable | Waktu konfirmasi |
| `cancelled_at` | timestamp nullable | Waktu pembatalan |
| `cancellation_reason` | text nullable | Alasan pembatalan |

Kolom lama (`schedule_number`, `tuk_id`, `scheme_id`, `title`, `assessment_date`, `start_time`, `end_time`, `status`, `mode`, `location`, `notes`, `rescheduled_from_id`, `reschedule_reason`, `created_by`) tetap dipertahankan.

## Tabel `schedule_applicants` (kolom tambahan Sprint 15)

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `registered_at` | timestamp nullable | Waktu peserta didaftarkan |
| `confirmed_at` | timestamp nullable | Waktu konfirmasi peserta |
| `cancelled_at` | timestamp nullable | Waktu pembatalan peserta |
| `cancellation_reason` | text nullable | Alasan pembatalan peserta |
| `transferred_at` | timestamp nullable | Waktu pemindahan |
| `transferred_to_schedule_id` | bigint nullable | Jadwal tujuan pemindahan |

Unique partial index `schedule_applicants_one_active_registration` menjaga satu pendaftaran hanya menempati satu jadwal aktif (`registered`/`confirmed`).

## Tabel `assessment_schedule_histories`

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | bigint | Primary key |
| `assessment_schedule_id` | bigint | Jadwal terkait |
| `action` | varchar(50) | Jenis aksi |
| `old_values` | jsonb nullable | Nilai sebelum perubahan |
| `new_values` | jsonb nullable | Nilai sesudah perubahan |
| `notes` | text nullable | Keterangan/alasan |
| `actor_id` | bigint nullable | Pengguna pelaku |
| `acted_at` | timestamp | Waktu aksi |
| `created_at`, `updated_at` | timestamp | Standar Eloquent |

## Enum

`App\Enums\ScheduleStatus`: `draft`, `open`, `full`, `confirmed`, `in_progress`, `completed`, `rescheduled`, `cancelled`, plus nilai lama `unscheduled`, `scheduled`.

`App\Enums\ScheduleApplicantStatus`: `registered`, `confirmed`, `cancelled`, `transferred`, `completed`, plus nilai lama `scheduled`, `attended`, `absent`.

## Relasi Utama

- `AssessmentSchedule belongsTo Mitra, Tuk, Scheme, SchemeVersion`.
- `AssessmentSchedule hasMany ScheduleApplicant, AssessmentScheduleHistory, ScheduleAssessor`.
- `ScheduleApplicant belongsTo AssessmentSchedule, Registration, Applicant`.
- `AssessmentScheduleHistory belongsTo AssessmentSchedule, User (actor)`.

## Format Nomor

`JAD-YYYYMMDD-NNNN`, contoh `JAD-20261214-0001`. Urutan harian diamankan dengan advisory lock PostgreSQL dan unique constraint.
