# Kamus Data Asesi

Sprint 11A tidak membuat tabel asesi baru. Tabel `applicants` diperluas secara aditif melalui migration `2026_12_19_000001_add_sprint11a_fields_to_applicants_table.php`. Tiga tabel pendukung baru dibuat dengan foreign key dan index.

## Tabel `applicants` (kolom eksisting dan tambahan)

| Kolom | Tipe | Nullable | Aturan/Index | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | bigint | tidak | PK | ID internal |
| `applicant_number` | varchar(50) | ya | unik | Nomor asesi `ASE-KMS-YYYY-NNNNNN`, dibuat otomatis; backfill untuk data lama |
| `user_id` | bigint | ya | FK `users.id` ON DELETE SET NULL, unik | Akun tertaut; satu akun hanya untuk satu asesi |
| `nik` | varchar(16) | ya | unik (eksisting) | NIK 16 digit; disamarkan pada output/audit |
| `name` | varchar | tidak | | Nama lengkap (sensitif untuk perubahan) |
| `email` | varchar(150) | ya | | Email, lowercase |
| `phone` | varchar(30) | ya | | Telepon |
| `whatsapp` | varchar(30) | ya | | WhatsApp (baru) |
| `gender` | char(1) | ya | | `L`/`P` |
| `birth_place` | varchar | ya | | Tempat lahir |
| `birth_date` | date | ya | | Tanggal lahir (`Y-m-d`) |
| `citizenship` | varchar(50) | ya | default `WNI` | Kewarganegaraan (baru, backfill `WNI`) |
| `religion` | varchar(50) | ya | | Agama (baru, opsional) |
| `marital_status` | varchar(30) | ya | | Status pernikahan (baru, opsional) |
| `address`, `city`, `province`, `district`, `village`, `postal_code` | varchar | ya | | Alamat dan wilayah administratif |
| `education_level` | varchar | ya | index (baru) | jenjang, nilai sesuai `sim_serti.applicant_education_levels` |
| `program_study` | varchar(150) | ya | | Program studi (baru) |
| `graduation_year` | smallint unsigned | ya | | Tahun lulus (baru) |
| `diploma_number` | varchar(100) | ya | | Nomor ijazah (baru) |
| `occupation` | varchar | ya | | Pekerjaan |
| `employment_status` | varchar(50) | ya | index (baru) | status pekerjaan sesuai `sim_serti.applicant_employment_statuses` |
| `employment_field` | varchar(150) | ya | | Bidang pekerjaan (baru) |
| `institution_name` | varchar | ya | | Institusi/perusahaan |
| `company_address` | text | ya | | Alamat perusahaan (baru) |
| `position` | varchar | ya | | Jabatan |
| `work_experience` | text | ya | | Pengalaman kerja (baru) |
| `photo_path` | varchar | ya | | Path foto privat; diperbarui saat dokumen `pas_foto` aktif dibuat |
| `status` | varchar | tidak | | Status entitas (`EntityStatus`) |
| `profile_status` | varchar(30) | tidak | default `draft`, index (baru) | Status profil Sprint 11A |
| `profile_verified_at` | timestamp | ya | | Waktu verifikasi profil (baru) |
| `profile_verified_by` | bigint | ya | FK `users.id` ON DELETE SET NULL (baru) | Verifikator profil |
| `profile_revision_notes` | text | ya | | Catatan revisi Admin (baru) |
| `is_active` | boolean | tidak | | Status aktif |
| `notes` | text | ya | | Catatan |
| `created_at`, `updated_at`, `deleted_at` | timestamp | ya | | Soft delete |

## Tabel `applicant_identity_change_requests`

Permintaan perubahan data identitas sensitif yang diajukan Asesi/Admin.

| Kolom | Tipe | Nullable | Aturan | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | bigint | tidak | PK | |
| `applicant_id` | bigint | tidak | FK `applicants.id` ON DELETE CASCADE | Asesi terkait |
| `requested_by` | bigint | ya | FK `users.id` ON DELETE SET NULL | Pengaju |
| `old_values` | jsonb | tidak | | Nilai identitas sebelum perubahan (NIK asli, akses terbatas) |
| `new_values` | jsonb | tidak | | Nilai yang diajukan |
| `status` | varchar(30) | tidak | default `pending`, index | `pending`, `approved`, `rejected` |
| `reason` | text | ya | | Alasan pengajuan |
| `review_notes` | text | ya | | Catatan review |
| `reviewed_by` | bigint | ya | FK `users.id` ON DELETE SET NULL | Peninjau |
| `reviewed_at` | timestamp | ya | | Waktu review |
| `created_at`, `updated_at` | timestamp | | | |

Index gabungan `(applicant_id, status)` dan index `status`.

## Tabel `applicant_identity_change_histories`

Jejak historis perubahan identitas (pengajuan, persetujuan, penolakan, perubahan langsung oleh Admin).

| Kolom | Tipe | Nullable | Aturan | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | bigint | tidak | PK | |
| `applicant_id` | bigint | tidak | FK `applicants.id` ON DELETE CASCADE | |
| `identity_change_request_id` | bigint | ya | FK `applicant_identity_change_requests.id` ON DELETE SET NULL | Permintaan terkait |
| `action` | varchar(50) | tidak | | `submitted`, `approved`, `rejected`, `updated_directly` |
| `changed_fields` | jsonb | ya | | Daftar field yang berubah |
| `old_values` | jsonb | ya | | Nilai lama (NIK disamarkan) |
| `new_values` | jsonb | ya | | Nilai baru (NIK disamarkan) |
| `actor_id` | bigint | ya | FK `users.id` ON DELETE SET NULL | Pelaku |
| `notes` | text | ya | | Alasan/catatan |
| `created_at`, `updated_at` | timestamp | | | |

Index `(applicant_id, created_at)`.

## Tabel `applicant_import_batches`

Menyimpan berkas CSV impor dan ringkasan hasil pratinjau/konfirmasi.

| Kolom | Tipe | Nullable | Aturan | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | bigint | tidak | PK | |
| `token` | varchar(80) | tidak | unik | Token pratinjau/konfirmasi |
| `user_id` | bigint | ya | FK `users.id` ON DELETE SET NULL | Operator pengunggah; dicek saat konfirmasi |
| `original_name` | varchar | tidak | | Nama berkas asli |
| `disk` | varchar(30) | tidak | default `local` | Disk privat |
| `path` | varchar | tidak | | Lokasi berkas CSV |
| `status` | varchar(30) | tidak | default `preview` | `preview`, `queued`, `completed`, `failed` (sesuai implementasi job) |
| `total_rows` | unsigned int | tidak | default 0 | Jumlah baris data |
| `imported_rows` | unsigned int | tidak | default 0 | Baris berhasil |
| `skipped_rows` | unsigned int | tidak | default 0 | Baris duplikat/dilewati |
| `error_rows` | unsigned int | tidak | default 0 | Baris error validasi |
| `errors` | jsonb | ya | | Rincian error per baris |
| `summary` | jsonb | ya | | Ringkasan hasil |
| `completed_at` | timestamp | ya | | Waktu selesai |
| `created_at`, `updated_at` | timestamp | | | |

Index `(user_id, status)`.

## Relasi

- `Applicant` `belongsTo` `User` (`user_id`), `hasMany` `Registration`, `Certificate`, `ScheduleApplicant`, `ApplicantIdentityChangeRequest`, `ApplicantIdentityChangeHistory`, `morphMany` `FileAttachment`.
- `ApplicantIdentityChangeRequest` `belongsTo` `Applicant`, `requestedBy`, `reviewedBy`; `hasMany` history.
- `ApplicantIdentityChangeHistory` `belongsTo` `Applicant`, `request`, `actor`.
- Dokumen memakai `file_attachments` dengan `attachable_type = Applicant::class` dan `attachable_id = applicants.id`.

## Konfigurasi terkait (`config/sim_serti.php`)

- `applicant_number` (`format`, `prefix`, `organization_code`, `sequence_length`), `applicant_number_max_retries`, `applicant_allow_profile_without_account`.
- `applicant_education_levels`, `applicant_employment_statuses`, `applicant_citizenships`, `applicant_religions`, `applicant_marital_statuses`.
- `applicant_document_types`, `applicant_document_max_kb`, `applicant_document_mimes`, `applicant_photo_max_kb`.
- `applicant_import_max_kb`, `applicant_import_queue_threshold`.
