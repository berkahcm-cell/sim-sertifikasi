# Database Dictionary — SIM-SERTI KOMSINDO

Dokumentasi ini dihasilkan dari skema PostgreSQL Sprint 02. Tipe data mengikuti PostgreSQL; semua foreign key divalidasi oleh database. Status menggunakan enum PHP pada `app/Enums`.

> Semua waktu disimpan sebagai `timestamp` dan ditampilkan dalam zona waktu `Asia/Jakarta`.

## Daftar Tabel

- [`users`](#users)
- [`mitras`](#mitras)
- [`tuks`](#tuks)
- [`assessors`](#assessors)
- [`assessor_schemes`](#assessor-schemes)
- [`schemes`](#schemes)
- [`competency_units`](#competency-units)
- [`competency_elements`](#competency-elements)
- [`performance_criteria`](#performance-criteria)
- [`assessment_instruments`](#assessment-instruments)
- [`applicants`](#applicants)
- [`registrations`](#registrations)
- [`apl01_forms`](#apl01-forms)
- [`apl01_documents`](#apl01-documents)
- [`document_verifications`](#document-verifications)
- [`apl02_forms`](#apl02-forms)
- [`apl02_answers`](#apl02-answers)
- [`assessment_schedules`](#assessment-schedules)
- [`schedule_applicants`](#schedule-applicants)
- [`schedule_assessors`](#schedule-assessors)
- [`attendance_records`](#attendance-records)
- [`assessments`](#assessments)
- [`assessment_items`](#assessment-items)
- [`assessment_evidences`](#assessment-evidences)
- [`assessment_results`](#assessment-results)
- [`assessor_recommendations`](#assessor-recommendations)
- [`certification_decisions`](#certification-decisions)
- [`certificates`](#certificates)
- [`certificate_templates`](#certificate-templates)
- [`certificate_verifications`](#certificate-verifications)
- [`payments`](#payments)
- [`payment_transactions`](#payment-transactions)
- [`notifications`](#notifications)
- [`audit_logs`](#audit-logs)
- [`system_settings`](#system-settings)
- [`file_attachments`](#file-attachments)

## `users`

Akun pengguna aplikasi. Terhubung opsional ke mitra dan TUK sesuai peran.

- Primary key: `id`
- Unique constraint: `email`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `name` | `varchar(255)` | tidak | - | - | Nama. |
| `email` | `varchar(255)` | tidak | - | UQ | Alamat email. |
| `email_verified_at` | `timestamp` | ya | - | - | Email Verified At |
| `password` | `varchar(255)` | tidak | - | - | Password |
| `remember_token` | `varchar(100)` | ya | - | - | Remember Token |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |
| `mitra_id` | `bigint` | ya | - | FK | Referensi ke `mitras.id` (ON DELETE SET NULL). |
| `tuk_id` | `bigint` | ya | - | FK | Referensi ke `tuks.id` (ON DELETE SET NULL). |
| `phone` | `varchar(30)` | ya | - | - | Nomor telepon. |
| `position` | `varchar(100)` | ya | - | - | Position |
| `is_active` | `boolean` | tidak | `true` | - | Penanda aktif/nonaktif. |
| `last_login_at` | `timestamp` | ya | - | - | Last Login At |
| `deleted_at` | `timestamp` | ya | - | - | Waktu soft delete (arsip), bukan status bisnis. |

## `mitras`

Mitra LSP beserta identitas, kontak, status kerja sama, dan penanggung jawab.

- Primary key: `id`
- Unique constraint: `code`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `code` | `varchar(50)` | tidak | - | UQ | Kode unik. |
| `name` | `varchar(255)` | tidak | - | - | Nama. |
| `legal_name` | `varchar(255)` | ya | - | - | Nama badan hukum. |
| `email` | `varchar(150)` | ya | - | - | Alamat email. |
| `phone` | `varchar(30)` | ya | - | - | Nomor telepon. |
| `address` | `text` | ya | - | - | Alamat lengkap. |
| `city` | `varchar(100)` | ya | - | - | Kota/kabupaten. |
| `province` | `varchar(100)` | ya | - | - | Provinsi. |
| `postal_code` | `varchar(10)` | ya | - | - | Kode pos. |
| `contact_person` | `varchar(150)` | ya | - | - | Nama penanggung jawab. |
| `contact_phone` | `varchar(30)` | ya | - | - | Telepon penanggung jawab. |
| `status` | `varchar(30)` | tidak | `active` | - | Status domain; nilainya mengikuti enum PHP terkait. |
| `cooperation_started_at` | `date` | ya | - | - | Tanggal mulai kerja sama. |
| `cooperation_ended_at` | `date` | ya | - | - | Tanggal berakhir kerja sama. |
| `notes` | `text` | ya | - | - | Catatan tambahan. |
| `is_active` | `boolean` | tidak | `true` | - | Penanda aktif/nonaktif. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |
| `deleted_at` | `timestamp` | ya | - | - | Waktu soft delete (arsip), bukan status bisnis. |

## `tuks`

Tempat Uji Kompetensi. Setiap mitra memiliki tepat satu TUK (unique `mitra_id`).

- Primary key: `id`
- Unique constraint: `code`; `mitra_id`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `mitra_id` | `bigint` | tidak | - | UQ, FK | Referensi ke `mitras.id` (ON DELETE RESTRICT). |
| `code` | `varchar(50)` | tidak | - | UQ | Kode unik. |
| `name` | `varchar(255)` | tidak | - | - | Nama. |
| `address` | `text` | ya | - | - | Alamat lengkap. |
| `city` | `varchar(100)` | ya | - | - | Kota/kabupaten. |
| `province` | `varchar(100)` | ya | - | - | Provinsi. |
| `postal_code` | `varchar(10)` | ya | - | - | Kode pos. |
| `phone` | `varchar(30)` | ya | - | - | Nomor telepon. |
| `email` | `varchar(150)` | ya | - | - | Alamat email. |
| `contact_person` | `varchar(150)` | ya | - | - | Nama penanggung jawab. |
| `capacity` | `integer` | ya | - | - | Kapasitas peserta TUK. |
| `facilities` | `jsonb` | ya | - | - | Fasilitas TUK dalam format JSONB. |
| `status` | `varchar(30)` | tidak | `active` | - | Status domain; nilainya mengikuti enum PHP terkait. |
| `is_active` | `boolean` | tidak | `true` | - | Penanda aktif/nonaktif. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |
| `deleted_at` | `timestamp` | ya | - | - | Waktu soft delete (arsip), bukan status bisnis. |

## `assessors`

Profil asesor, termasuk nomor registrasi, sertifikat, masa berlaku, dan status.

- Primary key: `id`
- Unique constraint: `national_id`; `registration_number`; `user_id`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `user_id` | `bigint` | ya | - | UQ, FK | Referensi ke `users.id` (ON DELETE SET NULL). |
| `mitra_id` | `bigint` | ya | - | FK | Referensi ke `mitras.id` (ON DELETE SET NULL). |
| `tuk_id` | `bigint` | ya | - | FK | Referensi ke `tuks.id` (ON DELETE SET NULL). |
| `registration_number` | `varchar(50)` | tidak | - | UQ | Nomor registrasi unik. |
| `name` | `varchar(255)` | tidak | - | - | Nama. |
| `email` | `varchar(150)` | ya | - | - | Alamat email. |
| `phone` | `varchar(30)` | ya | - | - | Nomor telepon. |
| `national_id` | `varchar(32)` | ya | - | UQ | Nomor identitas asesor (unik, data sensitif). |
| `address` | `text` | ya | - | - | Alamat lengkap. |
| `certificate_number` | `varchar(100)` | ya | - | - | Nomor sertifikat asesor/kompetensi. |
| `certified_at` | `date` | ya | - | - | Tanggal sertifikasi asesor. |
| `certificate_expires_at` | `date` | ya | - | - | Tanggal kedaluwarsa sertifikat asesor. |
| `status` | `varchar(30)` | tidak | `active` | - | Status domain; nilainya mengikuti enum PHP terkait. |
| `is_active` | `boolean` | tidak | `true` | - | Penanda aktif/nonaktif. |
| `notes` | `text` | ya | - | - | Catatan tambahan. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |
| `deleted_at` | `timestamp` | ya | - | - | Waktu soft delete (arsip), bukan status bisnis. |

## `assessor_schemes`

Kewenangan asesor pada skema tertentu (many-to-many asesor–skema).

- Primary key: `id`
- Unique constraint: `assessor_id`, `scheme_id`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `assessor_id` | `bigint` | tidak | - | UQ, FK | Referensi ke `assessors.id` (ON DELETE CASCADE). |
| `scheme_id` | `bigint` | tidak | - | UQ, FK | Referensi ke `schemes.id` (ON DELETE CASCADE). |
| `assigned_at` | `date` | ya | - | - | Waktu/tanggal penugasan. |
| `expires_at` | `date` | ya | - | - | Tanggal kedaluwarsa kewenangan. |
| `is_active` | `boolean` | tidak | `true` | - | Penanda aktif/nonaktif. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `schemes`

Skema sertifikasi kompetensi beserta versi, persyaratan, dan masa berlaku.

- Primary key: `id`
- Unique constraint: `code`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `code` | `varchar(50)` | tidak | - | UQ | Kode unik. |
| `name` | `varchar(255)` | tidak | - | - | Nama. |
| `type` | `varchar(50)` | ya | - | - | Jenis/tipe data. |
| `description` | `text` | ya | - | - | Deskripsi. |
| `requirements` | `text` | ya | - | - | Persyaratan peserta/skema. |
| `document_path` | `varchar(255)` | ya | - | - | Lokasi dokumen skema pada storage privat. |
| `version` | `varchar(20)` | tidak | `1.0` | - | Versi data. |
| `status` | `varchar(30)` | tidak | `active` | - | Status domain; nilainya mengikuti enum PHP terkait. |
| `effective_from` | `date` | ya | - | - | Tanggal mulai berlaku. |
| `effective_until` | `date` | ya | - | - | Tanggal berakhir berlaku. |
| `is_active` | `boolean` | tidak | `true` | - | Penanda aktif/nonaktif. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |
| `deleted_at` | `timestamp` | ya | - | - | Waktu soft delete (arsip), bukan status bisnis. |

## `competency_units`

Unit kompetensi yang menjadi bagian dari skema.

- Primary key: `id`
- Unique constraint: `code`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `scheme_id` | `bigint` | tidak | - | FK | Referensi ke `schemes.id` (ON DELETE RESTRICT). |
| `code` | `varchar(50)` | tidak | - | UQ | Kode unik. |
| `title` | `varchar(255)` | tidak | - | - | Judul. |
| `description` | `text` | ya | - | - | Deskripsi. |
| `sort_order` | `integer` | tidak | `0` | - | Urutan tampil. |
| `is_active` | `boolean` | tidak | `true` | - | Penanda aktif/nonaktif. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `competency_elements`

Elemen kompetensi di dalam satu unit kompetensi.

- Primary key: `id`
- Unique constraint: tidak ada

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `competency_unit_id` | `bigint` | tidak | - | FK | Referensi ke `competency_units.id` (ON DELETE CASCADE). |
| `code` | `varchar(50)` | ya | - | - | Kode unik. |
| `title` | `varchar(255)` | tidak | - | - | Judul. |
| `description` | `text` | ya | - | - | Deskripsi. |
| `sort_order` | `integer` | tidak | `0` | - | Urutan tampil. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `performance_criteria`

Kriteria Unjuk Kerja (KUK) di dalam satu elemen kompetensi.

- Primary key: `id`
- Unique constraint: tidak ada

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `competency_element_id` | `bigint` | tidak | - | FK | Referensi ke `competency_elements.id` (ON DELETE CASCADE). |
| `code` | `varchar(50)` | ya | - | - | Kode unik. |
| `description` | `text` | tidak | - | - | Deskripsi. |
| `sort_order` | `integer` | tidak | `0` | - | Urutan tampil. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `assessment_instruments`

Instrumen asesmen yang dapat dikaitkan dengan skema, unit, dan elemen.

- Primary key: `id`
- Unique constraint: `code`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `scheme_id` | `bigint` | tidak | - | FK | Referensi ke `schemes.id` (ON DELETE RESTRICT). |
| `competency_unit_id` | `bigint` | ya | - | FK | Referensi ke `competency_units.id` (ON DELETE SET NULL). |
| `competency_element_id` | `bigint` | ya | - | FK | Referensi ke `competency_elements.id` (ON DELETE SET NULL). |
| `code` | `varchar(50)` | tidak | - | UQ | Kode unik. |
| `title` | `varchar(255)` | tidak | - | - | Judul. |
| `type` | `varchar(50)` | tidak | `observation` | - | Jenis/tipe data. |
| `description` | `text` | ya | - | - | Deskripsi. |
| `method` | `varchar(50)` | ya | - | - | Metode asesmen. |
| `instructions` | `text` | ya | - | - | Petunjuk penggunaan instrumen. |
| `max_score` | `decimal(5,2)` | ya | - | - | Nilai maksimum. |
| `weight` | `decimal(5,2)` | ya | - | - | Bobot penilaian. |
| `sort_order` | `integer` | tidak | `0` | - | Urutan tampil. |
| `is_active` | `boolean` | tidak | `true` | - | Penanda aktif/nonaktif. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `applicants`

Data asesi (pemohon sertifikasi) dan identitas dasarnya.

- Primary key: `id`
- Unique constraint: `nik`; `user_id`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `user_id` | `bigint` | ya | - | UQ, FK | Referensi ke `users.id` (ON DELETE SET NULL). |
| `nik` | `varchar(16)` | ya | - | UQ | Nomor Induk Kependudukan (unik, data sensitif). |
| `name` | `varchar(255)` | tidak | - | - | Nama. |
| `email` | `varchar(150)` | ya | - | - | Alamat email. |
| `phone` | `varchar(30)` | ya | - | - | Nomor telepon. |
| `gender` | `char(1)` | ya | - | - | Jenis kelamin (L/P). |
| `birth_place` | `varchar(100)` | ya | - | - | Tempat lahir. |
| `birth_date` | `date` | ya | - | - | Tanggal lahir. |
| `address` | `text` | ya | - | - | Alamat lengkap. |
| `city` | `varchar(100)` | ya | - | - | Kota/kabupaten. |
| `province` | `varchar(100)` | ya | - | - | Provinsi. |
| `postal_code` | `varchar(10)` | ya | - | - | Kode pos. |
| `education_level` | `varchar(50)` | ya | - | - | Jenjang pendidikan. |
| `occupation` | `varchar(100)` | ya | - | - | Pekerjaan. |
| `photo_path` | `varchar(255)` | ya | - | - | Lokasi foto pada storage privat. |
| `status` | `varchar(30)` | tidak | `active` | - | Status domain; nilainya mengikuti enum PHP terkait. |
| `is_active` | `boolean` | tidak | `true` | - | Penanda aktif/nonaktif. |
| `notes` | `text` | ya | - | - | Catatan tambahan. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |
| `deleted_at` | `timestamp` | ya | - | - | Waktu soft delete (arsip), bukan status bisnis. |

## `registrations`

Pendaftaran sertifikasi asesi pada skema dan mitra tertentu.

- Primary key: `id`
- Unique constraint: `registration_number`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `registration_number` | `varchar(50)` | tidak | - | UQ | Nomor registrasi unik. |
| `applicant_id` | `bigint` | tidak | - | FK | Referensi ke `applicants.id` (ON DELETE RESTRICT). |
| `mitra_id` | `bigint` | ya | - | FK | Referensi ke `mitras.id` (ON DELETE SET NULL). |
| `scheme_id` | `bigint` | tidak | - | FK | Referensi ke `schemes.id` (ON DELETE RESTRICT). |
| `tuk_id` | `bigint` | ya | - | FK | Referensi ke `tuks.id` (ON DELETE SET NULL). |
| `status` | `varchar(30)` | tidak | `draft` | - | Status domain; nilainya mengikuti enum PHP terkait. |
| `registered_at` | `timestamp` | ya | - | - | Waktu pendaftaran dibuat. |
| `submitted_at` | `timestamp` | ya | - | - | Waktu pengajuan. |
| `verified_at` | `timestamp` | ya | - | - | Waktu verifikasi. |
| `verified_by` | `bigint` | ya | - | FK | Referensi ke `users.id` (ON DELETE SET NULL). |
| `rejection_reason` | `text` | ya | - | - | Alasan penolakan. |
| `notes` | `text` | ya | - | - | Catatan tambahan. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `apl01_forms`

Formulir APL-01 milik satu pendaftaran.

- Primary key: `id`
- Unique constraint: `registration_id`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `registration_id` | `bigint` | tidak | - | UQ, FK | Referensi ke `registrations.id` (ON DELETE RESTRICT). |
| `status` | `varchar(30)` | tidak | `draft` | - | Status domain; nilainya mengikuti enum PHP terkait. |
| `data` | `jsonb` | ya | - | - | Snapshot data formulir dalam JSONB. |
| `signature_path` | `varchar(255)` | ya | - | - | Lokasi berkas tanda tangan pada storage privat. |
| `signed_at` | `timestamp` | ya | - | - | Waktu penandatanganan. |
| `submitted_at` | `timestamp` | ya | - | - | Waktu pengajuan. |
| `reviewed_at` | `timestamp` | ya | - | - | Waktu peninjauan. |
| `reviewed_by` | `bigint` | ya | - | FK | Referensi ke `users.id` (ON DELETE SET NULL). |
| `review_notes` | `text` | ya | - | - | Catatan hasil peninjauan. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `apl01_documents`

Dokumen persyaratan APL-01 beserta metadata, versi, dan status verifikasi.

- Primary key: `id`
- Unique constraint: `registration_id`, `document_type`, `version`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `registration_id` | `bigint` | tidak | - | UQ, FK | Referensi ke `registrations.id` (ON DELETE RESTRICT). |
| `apl01_form_id` | `bigint` | ya | - | FK | Referensi ke `apl01_forms.id` (ON DELETE SET NULL). |
| `document_type` | `varchar(50)` | tidak | - | UQ | Jenis dokumen persyaratan. |
| `title` | `varchar(255)` | ya | - | - | Judul. |
| `file_path` | `varchar(255)` | tidak | - | - | Lokasi berkas pada storage privat. |
| `original_name` | `varchar(255)` | tidak | - | - | Nama asli berkas. |
| `mime_type` | `varchar(100)` | tidak | - | - | MIME type berkas. |
| `file_size` | `bigint` | tidak | - | - | Ukuran berkas dalam byte. |
| `checksum` | `varchar(64)` | ya | - | - | Checksum berkas untuk integritas. |
| `version` | `integer` | tidak | `1` | UQ | Versi data. |
| `is_current` | `boolean` | tidak | `true` | - | Penanda versi dokumen yang berlaku. |
| `status` | `varchar(30)` | tidak | `pending` | - | Status domain; nilainya mengikuti enum PHP terkait. |
| `uploaded_by` | `bigint` | ya | - | FK | Referensi ke `users.id` (ON DELETE SET NULL). |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `document_verifications`

Riwayat verifikasi dokumen APL-01 (append-only).

- Primary key: `id`
- Unique constraint: tidak ada

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `apl01_document_id` | `bigint` | tidak | - | FK | Referensi ke `apl01_documents.id` (ON DELETE CASCADE). |
| `verified_by` | `bigint` | ya | - | FK | Referensi ke `users.id` (ON DELETE SET NULL). |
| `status` | `varchar(30)` | tidak | `pending` | - | Status domain; nilainya mengikuti enum PHP terkait. |
| `notes` | `text` | ya | - | - | Catatan tambahan. |
| `verified_at` | `timestamp` | ya | - | - | Waktu verifikasi. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `apl02_forms`

Formulir APL-02 dan asesmen mandiri milik satu pendaftaran.

- Primary key: `id`
- Unique constraint: `registration_id`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `registration_id` | `bigint` | tidak | - | UQ, FK | Referensi ke `registrations.id` (ON DELETE RESTRICT). |
| `status` | `varchar(30)` | tidak | `draft` | - | Status domain; nilainya mengikuti enum PHP terkait. |
| `data` | `jsonb` | ya | - | - | Snapshot data formulir dalam JSONB. |
| `submitted_at` | `timestamp` | ya | - | - | Waktu pengajuan. |
| `reviewed_at` | `timestamp` | ya | - | - | Waktu peninjauan. |
| `reviewed_by` | `bigint` | ya | - | FK | Referensi ke `users.id` (ON DELETE SET NULL). |
| `review_notes` | `text` | ya | - | - | Catatan hasil peninjauan. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `apl02_answers`

Jawaban asesmen mandiri per unit, elemen, atau KUK pada APL-02.

- Primary key: `id`
- Unique constraint: `apl02_form_id`, `performance_criteria_id`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `apl02_form_id` | `bigint` | tidak | - | UQ, FK | Referensi ke `apl02_forms.id` (ON DELETE CASCADE). |
| `competency_unit_id` | `bigint` | ya | - | FK | Referensi ke `competency_units.id` (ON DELETE SET NULL). |
| `competency_element_id` | `bigint` | ya | - | FK | Referensi ke `competency_elements.id` (ON DELETE SET NULL). |
| `performance_criteria_id` | `bigint` | ya | - | UQ, FK | Referensi ke `performance_criteria.id` (ON DELETE SET NULL). |
| `self_assessment` | `varchar(30)` | ya | - | - | Hasil asesmen mandiri asesi. |
| `evidence_notes` | `text` | ya | - | - | Catatan bukti asesi. |
| `assessor_notes` | `text` | ya | - | - | Catatan asesor. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `assessment_schedules`

Jadwal pelaksanaan asesmen pada TUK dan skema tertentu.

- Primary key: `id`
- Unique constraint: `schedule_number`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `schedule_number` | `varchar(50)` | tidak | - | UQ | Nomor jadwal unik. |
| `tuk_id` | `bigint` | tidak | - | FK | Referensi ke `tuks.id` (ON DELETE RESTRICT). |
| `scheme_id` | `bigint` | tidak | - | FK | Referensi ke `schemes.id` (ON DELETE RESTRICT). |
| `title` | `varchar(255)` | ya | - | - | Judul. |
| `assessment_date` | `date` | tidak | - | - | Tanggal pelaksanaan asesmen. |
| `start_time` | `time without time zone` | tidak | - | - | Waktu mulai. |
| `end_time` | `time without time zone` | tidak | - | - | Waktu selesai. |
| `status` | `varchar(30)` | tidak | `unscheduled` | - | Status domain; nilainya mengikuti enum PHP terkait. |
| `mode` | `varchar(30)` | ya | - | - | Mode pelaksanaan (offline/online/hybrid). |
| `location` | `varchar(255)` | ya | - | - | Lokasi pelaksanaan. |
| `notes` | `text` | ya | - | - | Catatan tambahan. |
| `rescheduled_from_id` | `bigint` | ya | - | FK | Referensi ke `assessment_schedules.id` (ON DELETE SET NULL). |
| `reschedule_reason` | `text` | ya | - | - | Alasan penjadwalan ulang. |
| `created_by` | `bigint` | ya | - | FK | Referensi ke `users.id` (ON DELETE SET NULL). |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `schedule_applicants`

Pivot peserta jadwal asesmen (registrasi dan asesi).

- Primary key: `id`
- Unique constraint: `assessment_schedule_id`, `applicant_id`; `assessment_schedule_id`, `registration_id`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `assessment_schedule_id` | `bigint` | tidak | - | UQ, FK | Referensi ke `assessment_schedules.id` (ON DELETE CASCADE). |
| `registration_id` | `bigint` | tidak | - | UQ, FK | Referensi ke `registrations.id` (ON DELETE CASCADE). |
| `applicant_id` | `bigint` | tidak | - | UQ, FK | Referensi ke `applicants.id` (ON DELETE CASCADE). |
| `status` | `varchar(30)` | tidak | `scheduled` | - | Status domain; nilainya mengikuti enum PHP terkait. |
| `notes` | `text` | ya | - | - | Catatan tambahan. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `schedule_assessors`

Pivot penugasan asesor pada jadwal asesmen.

- Primary key: `id`
- Unique constraint: `assessment_schedule_id`, `assessor_id`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `assessment_schedule_id` | `bigint` | tidak | - | UQ, FK | Referensi ke `assessment_schedules.id` (ON DELETE CASCADE). |
| `assessor_id` | `bigint` | tidak | - | UQ, FK | Referensi ke `assessors.id` (ON DELETE CASCADE). |
| `role` | `varchar(30)` | tidak | `member` | - | Peran dalam penugasan (mis. lead/member). |
| `assigned_at` | `timestamp` | ya | - | - | Waktu/tanggal penugasan. |
| `assigned_by` | `bigint` | ya | - | FK | Referensi ke `users.id` (ON DELETE SET NULL). |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `attendance_records`

Catatan kehadiran asesi pada jadwal asesmen.

- Primary key: `id`
- Unique constraint: `assessment_schedule_id`, `registration_id`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `assessment_schedule_id` | `bigint` | tidak | - | UQ, FK | Referensi ke `assessment_schedules.id` (ON DELETE CASCADE). |
| `registration_id` | `bigint` | tidak | - | UQ, FK | Referensi ke `registrations.id` (ON DELETE CASCADE). |
| `status` | `varchar(30)` | tidak | `present` | - | Status domain; nilainya mengikuti enum PHP terkait. |
| `check_in_at` | `timestamp` | ya | - | - | Waktu check-in. |
| `check_out_at` | `timestamp` | ya | - | - | Waktu check-out. |
| `notes` | `text` | ya | - | - | Catatan tambahan. |
| `recorded_by` | `bigint` | ya | - | FK | Referensi ke `users.id` (ON DELETE SET NULL). |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `assessments`

Pelaksanaan asesmen untuk satu pendaftaran, jadwal, dan asesor.

- Primary key: `id`
- Unique constraint: tidak ada

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `registration_id` | `bigint` | tidak | - | FK | Referensi ke `registrations.id` (ON DELETE RESTRICT). |
| `assessment_schedule_id` | `bigint` | ya | - | FK | Referensi ke `assessment_schedules.id` (ON DELETE SET NULL). |
| `assessor_id` | `bigint` | ya | - | FK | Referensi ke `assessors.id` (ON DELETE SET NULL). |
| `status` | `varchar(30)` | tidak | `not_started` | - | Status domain; nilainya mengikuti enum PHP terkait. |
| `started_at` | `timestamp` | ya | - | - | Started At |
| `submitted_at` | `timestamp` | ya | - | - | Waktu pengajuan. |
| `reviewed_at` | `timestamp` | ya | - | - | Waktu peninjauan. |
| `closed_at` | `timestamp` | ya | - | - | Closed At |
| `notes` | `text` | ya | - | - | Catatan tambahan. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `assessment_items`

Item penilaian asesmen yang mengacu pada instrumen/unit/elemen/KUK.

- Primary key: `id`
- Unique constraint: tidak ada

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `assessment_id` | `bigint` | tidak | - | FK | Referensi ke `assessments.id` (ON DELETE CASCADE). |
| `assessment_instrument_id` | `bigint` | ya | - | FK | Referensi ke `assessment_instruments.id` (ON DELETE SET NULL). |
| `competency_unit_id` | `bigint` | ya | - | FK | Referensi ke `competency_units.id` (ON DELETE SET NULL). |
| `competency_element_id` | `bigint` | ya | - | FK | Referensi ke `competency_elements.id` (ON DELETE SET NULL). |
| `performance_criteria_id` | `bigint` | ya | - | FK | Referensi ke `performance_criteria.id` (ON DELETE SET NULL). |
| `method` | `varchar(50)` | ya | - | - | Metode asesmen. |
| `result` | `varchar(30)` | ya | - | - | Hasil penilaian/verifikasi. |
| `score` | `decimal(5,2)` | ya | - | - | Nilai asesmen. |
| `notes` | `text` | ya | - | - | Catatan tambahan. |
| `assessed_at` | `timestamp` | ya | - | - | Waktu penilaian. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `assessment_evidences`

Bukti asesmen berupa teks atau berkas (salah satu wajib ada).

- Primary key: `id`
- Unique constraint: tidak ada

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `assessment_id` | `bigint` | tidak | - | FK | Referensi ke `assessments.id` (ON DELETE CASCADE). |
| `assessment_item_id` | `bigint` | ya | - | FK | Referensi ke `assessment_items.id` (ON DELETE SET NULL). |
| `type` | `varchar(30)` | tidak | `text` | - | Jenis/tipe data. |
| `title` | `varchar(255)` | ya | - | - | Judul. |
| `content` | `text` | ya | - | - | Isi bukti berupa teks. |
| `file_path` | `varchar(255)` | ya | - | - | Lokasi berkas pada storage privat. |
| `original_name` | `varchar(255)` | ya | - | - | Nama asli berkas. |
| `mime_type` | `varchar(100)` | ya | - | - | MIME type berkas. |
| `file_size` | `bigint` | ya | - | - | Ukuran berkas dalam byte. |
| `checksum` | `varchar(64)` | ya | - | - | Checksum berkas untuk integritas. |
| `uploaded_by` | `bigint` | ya | - | FK | Referensi ke `users.id` (ON DELETE SET NULL). |
| `captured_at` | `timestamp` | ya | - | - | Waktu bukti diambil. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `assessment_results`

Hasil asesmen per unit atau elemen kompetensi.

- Primary key: `id`
- Unique constraint: tidak ada

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `assessment_id` | `bigint` | tidak | - | FK | Referensi ke `assessments.id` (ON DELETE CASCADE). |
| `competency_unit_id` | `bigint` | ya | - | FK | Referensi ke `competency_units.id` (ON DELETE SET NULL). |
| `competency_element_id` | `bigint` | ya | - | FK | Referensi ke `competency_elements.id` (ON DELETE SET NULL). |
| `result` | `varchar(30)` | tidak | `competent` | - | Hasil penilaian/verifikasi. |
| `score` | `decimal(5,2)` | ya | - | - | Nilai asesmen. |
| `notes` | `text` | ya | - | - | Catatan tambahan. |
| `assessed_by` | `bigint` | ya | - | FK | Referensi ke `assessors.id` (ON DELETE SET NULL). |
| `assessed_at` | `timestamp` | ya | - | - | Waktu penilaian. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `assessor_recommendations`

Rekomendasi asesor untuk satu asesmen (satu rekomendasi per asesmen).

- Primary key: `id`
- Unique constraint: `assessment_id`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `assessment_id` | `bigint` | tidak | - | UQ, FK | Referensi ke `assessments.id` (ON DELETE CASCADE). |
| `assessor_id` | `bigint` | ya | - | FK | Referensi ke `assessors.id` (ON DELETE SET NULL). |
| `recommendation` | `varchar(40)` | tidak | `pending` | - | Rekomendasi asesor (K/BK dan status lain). |
| `summary` | `text` | ya | - | - | Ringkasan rekomendasi. |
| `justification` | `text` | ya | - | - | Justifikasi rekomendasi. |
| `submitted_at` | `timestamp` | ya | - | - | Waktu pengajuan. |
| `locked_at` | `timestamp` | ya | - | - | Waktu rekomendasi dikunci. |
| `version` | `integer` | tidak | `1` | - | Versi data. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `certification_decisions`

Keputusan sertifikasi formal, terpisah dari rekomendasi asesor.

- Primary key: `id`
- Unique constraint: `decision_number`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `registration_id` | `bigint` | tidak | - | FK | Referensi ke `registrations.id` (ON DELETE RESTRICT). |
| `assessment_id` | `bigint` | ya | - | FK | Referensi ke `assessments.id` (ON DELETE SET NULL). |
| `decision_number` | `varchar(50)` | ya | - | UQ | Nomor keputusan unik. |
| `status` | `varchar(30)` | tidak | `pending` | - | Status domain; nilainya mengikuti enum PHP terkait. |
| `decided_by` | `bigint` | ya | - | FK | Referensi ke `users.id` (ON DELETE SET NULL). |
| `decided_by_name` | `varchar(255)` | ya | - | - | Nama pengambil keputusan (snapshot). |
| `decided_at` | `timestamp` | ya | - | - | Waktu keputusan. |
| `effective_date` | `date` | ya | - | - | Tanggal mulai berlaku keputusan/sertifikat. |
| `expiry_date` | `date` | ya | - | - | Tanggal berakhir keputusan/sertifikat. |
| `notes` | `text` | ya | - | - | Catatan tambahan. |
| `revoked_at` | `timestamp` | ya | - | - | Waktu pencabutan. |
| `revocation_reason` | `text` | ya | - | - | Alasan pencabutan. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `certificates`

Sertifikat digital yang hanya dapat dibuat dari keputusan kompeten.

- Primary key: `id`
- Unique constraint: `certificate_number`; `certification_decision_id`; `verification_code`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `certificate_number` | `varchar(50)` | tidak | - | UQ | Nomor sertifikat asesor/kompetensi. |
| `certification_decision_id` | `bigint` | tidak | - | UQ, FK | Referensi ke `certification_decisions.id` (ON DELETE RESTRICT). |
| `registration_id` | `bigint` | tidak | - | FK | Referensi ke `registrations.id` (ON DELETE RESTRICT). |
| `applicant_id` | `bigint` | tidak | - | FK | Referensi ke `applicants.id` (ON DELETE RESTRICT). |
| `scheme_id` | `bigint` | tidak | - | FK | Referensi ke `schemes.id` (ON DELETE RESTRICT). |
| `certificate_template_id` | `bigint` | ya | - | FK | Referensi ke `certificate_templates.id` (ON DELETE SET NULL). |
| `status` | `varchar(30)` | tidak | `not_issued` | - | Status domain; nilainya mengikuti enum PHP terkait. |
| `issued_at` | `timestamp` | ya | - | - | Waktu penerbitan sertifikat. |
| `valid_from` | `date` | ya | - | - | Tanggal mulai valid. |
| `valid_until` | `date` | ya | - | - | Tanggal akhir valid. |
| `file_path` | `varchar(255)` | ya | - | - | Lokasi berkas pada storage privat. |
| `qr_code_path` | `varchar(255)` | ya | - | - | Lokasi berkas QR Code. |
| `verification_code` | `varchar(100)` | ya | - | UQ | Kode verifikasi publik. |
| `verification_url` | `varchar(255)` | ya | - | - | URL halaman verifikasi. |
| `issued_by` | `bigint` | ya | - | FK | Referensi ke `users.id` (ON DELETE SET NULL). |
| `revoked_at` | `timestamp` | ya | - | - | Waktu pencabutan. |
| `revocation_reason` | `text` | ya | - | - | Alasan pencabutan. |
| `metadata` | `jsonb` | ya | - | - | Metadata tambahan dalam JSONB. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `certificate_templates`

Template sertifikat beserta layout dan versi.

- Primary key: `id`
- Unique constraint: `code`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `code` | `varchar(50)` | tidak | - | UQ | Kode unik. |
| `name` | `varchar(255)` | tidak | - | - | Nama. |
| `description` | `text` | ya | - | - | Deskripsi. |
| `background_path` | `varchar(255)` | ya | - | - | Lokasi background template. |
| `layout` | `jsonb` | ya | - | - | Layout template dalam JSONB. |
| `version` | `varchar(20)` | tidak | `1.0` | - | Versi data. |
| `is_active` | `boolean` | tidak | `true` | - | Penanda aktif/nonaktif. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `certificate_verifications`

Log verifikasi publik sertifikat tanpa data pribadi pengunjung.

- Primary key: `id`
- Unique constraint: tidak ada

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `certificate_id` | `bigint` | tidak | - | FK | Referensi ke `certificates.id` (ON DELETE RESTRICT). |
| `verification_code` | `varchar(100)` | ya | - | - | Kode verifikasi publik. |
| `result` | `varchar(30)` | tidak | `active` | - | Hasil penilaian/verifikasi. |
| `ip_hash` | `varchar(64)` | ya | - | - | Hash IP pengunjung (bukan IP mentah). |
| `user_agent_hash` | `varchar(64)` | ya | - | - | Hash user agent pengunjung. |
| `verified_at` | `timestamp` | tidak | - | - | Waktu verifikasi. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `payments`

Tagihan/pembayaran sertifikasi untuk satu pendaftaran.

- Primary key: `id`
- Unique constraint: `invoice_number`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `registration_id` | `bigint` | tidak | - | FK | Referensi ke `registrations.id` (ON DELETE RESTRICT). |
| `invoice_number` | `varchar(50)` | tidak | - | UQ | Nomor tagihan unik. |
| `amount` | `decimal(15,2)` | tidak | - | - | Nominal uang (decimal, bukan float). |
| `currency` | `char(3)` | tidak | `IDR::bpchar` | - | Kode mata uang (ISO 4217). |
| `method` | `varchar(50)` | ya | - | - | Metode asesmen. |
| `status` | `varchar(30)` | tidak | `pending` | - | Status domain; nilainya mengikuti enum PHP terkait. |
| `due_date` | `date` | ya | - | - | Tanggal jatuh tempo. |
| `paid_at` | `timestamp` | ya | - | - | Waktu pembayaran. |
| `proof_path` | `varchar(255)` | ya | - | - | Lokasi bukti pembayaran. |
| `notes` | `text` | ya | - | - | Catatan tambahan. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `payment_transactions`

Riwayat transaksi pembayaran dan referensi eksternal.

- Primary key: `id`
- Unique constraint: `transaction_reference`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `payment_id` | `bigint` | tidak | - | FK | Referensi ke `payments.id` (ON DELETE RESTRICT). |
| `transaction_reference` | `varchar(100)` | ya | - | UQ | Referensi transaksi eksternal (unik). |
| `gateway` | `varchar(50)` | ya | - | - | Penyedia payment gateway (opsional). |
| `type` | `varchar(30)` | tidak | `payment` | - | Jenis/tipe data. |
| `amount` | `decimal(15,2)` | tidak | - | - | Nominal uang (decimal, bukan float). |
| `status` | `varchar(30)` | tidak | `pending` | - | Status domain; nilainya mengikuti enum PHP terkait. |
| `payload` | `jsonb` | ya | - | - | Payload mentah transaksi dalam JSONB. |
| `processed_at` | `timestamp` | ya | - | - | Waktu transaksi diproses. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `notifications`

Notifikasi internal yang dapat dikaitkan dengan user dan entitas terkait.

- Primary key: `id`
- Unique constraint: tidak ada

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `user_id` | `bigint` | ya | - | FK | Referensi ke `users.id` (ON DELETE SET NULL). |
| `notifiable_type` | `varchar(255)` | ya | - | - | Tipe entitas terkait (morph). |
| `notifiable_id` | `bigint` | ya | - | - | ID entitas terkait (morph). |
| `type` | `varchar(100)` | tidak | - | - | Jenis/tipe data. |
| `title` | `varchar(255)` | tidak | - | - | Judul. |
| `message` | `text` | tidak | - | - | Isi pesan notifikasi. |
| `channel` | `varchar(30)` | tidak | `database` | - | Kanal pengiriman. |
| `status` | `varchar(30)` | tidak | `pending` | - | Status domain; nilainya mengikuti enum PHP terkait. |
| `read_at` | `timestamp` | ya | - | - | Waktu dibaca. |
| `sent_at` | `timestamp` | ya | - | - | Waktu terkirim. |
| `data` | `jsonb` | ya | - | - | Snapshot data formulir dalam JSONB. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `audit_logs`

Audit trail append-only untuk aktivitas penting (tidak dapat diubah/dihapus).

- Primary key: `id`
- Unique constraint: tidak ada

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `user_id` | `bigint` | ya | - | FK | Referensi ke `users.id` (ON DELETE SET NULL). |
| `actor_name` | `varchar(255)` | ya | - | - | Nama aktor (snapshot). |
| `action` | `varchar(50)` | tidak | - | - | Aksi/aktivitas. |
| `entity_type` | `varchar(255)` | ya | - | - | Tipe entitas yang diaudit (morph). |
| `entity_id` | `bigint` | ya | - | - | ID entitas yang diaudit (morph). |
| `old_values` | `jsonb` | ya | - | - | Nilai sebelum perubahan (JSONB). |
| `new_values` | `jsonb` | ya | - | - | Nilai setelah perubahan (JSONB). |
| `summary` | `text` | ya | - | - | Ringkasan rekomendasi. |
| `ip_hash` | `varchar(64)` | ya | - | - | Hash IP pengunjung (bukan IP mentah). |
| `user_agent_hash` | `varchar(64)` | ya | - | - | Hash user agent pengunjung. |
| `created_at` | `timestamp` | tidak | `CURRENT_TIMESTAMP` | - | Waktu record dibuat. |

## `system_settings`

Pengaturan sistem berbasis key/value.

- Primary key: `id`
- Unique constraint: `key`

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `key` | `varchar(100)` | tidak | - | UQ | Kunci pengaturan unik. |
| `value` | `text` | ya | - | - | Nilai pengaturan. |
| `type` | `varchar(30)` | tidak | `string` | - | Jenis/tipe data. |
| `group` | `varchar(50)` | tidak | `general` | - | Grup pengaturan. |
| `description` | `varchar(255)` | ya | - | - | Deskripsi. |
| `is_public` | `boolean` | tidak | `false` | - | Boleh ditampilkan ke publik. |
| `updated_by` | `bigint` | ya | - | FK | Referensi ke `users.id` (ON DELETE SET NULL). |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

## `file_attachments`

Metadata berkas terpusat; isi berkas disimpan pada storage privat.

- Primary key: `id`
- Unique constraint: tidak ada

| Kolom | Tipe | Null | Default | Constraint | Keterangan |
|---|---|---|---|---|---|
| `id` | `bigint` | tidak | `auto increment` | PK | Primary key. |
| `attachable_type` | `varchar(255)` | ya | - | - | Tipe entitas pemilik berkas (morph). |
| `attachable_id` | `bigint` | ya | - | - | ID entitas pemilik berkas (morph). |
| `category` | `varchar(50)` | tidak | `document` | - | Kategori berkas. |
| `disk` | `varchar(30)` | tidak | `local` | - | Nama disk storage. |
| `path` | `varchar(255)` | tidak | - | - | Lokasi berkas. |
| `original_name` | `varchar(255)` | tidak | - | - | Nama asli berkas. |
| `mime_type` | `varchar(100)` | tidak | - | - | MIME type berkas. |
| `size` | `bigint` | tidak | - | - | Ukuran berkas dalam byte. |
| `checksum` | `varchar(64)` | ya | - | - | Checksum berkas untuk integritas. |
| `is_private` | `boolean` | tidak | `true` | - | Berkas bersifat privat. |
| `uploaded_by` | `bigint` | ya | - | FK | Referensi ke `users.id` (ON DELETE SET NULL). |
| `metadata` | `jsonb` | ya | - | - | Metadata tambahan dalam JSONB. |
| `created_at` | `timestamp` | ya | - | - | Waktu record dibuat. |
| `updated_at` | `timestamp` | ya | - | - | Waktu record terakhir diperbarui. |

