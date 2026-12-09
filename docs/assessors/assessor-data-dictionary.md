# Kamus Data Asesor

## 1. Tabel `assessors`

| Kolom | Tipe | Null | Keterangan |
| --- | --- | --- | --- |
| `id` | bigint | tidak | Primary key. |
| `user_id` | bigint | ya | FK `users`; unik, `nullOnDelete`. |
| `mitra_id` | bigint | ya | FK `mitras`; `nullOnDelete`. |
| `tuk_id` | bigint | ya | FK `tuks`; `nullOnDelete`. |
| `registration_number` | varchar(50) | tidak | Nomor registrasi unik. |
| `name` | varchar(255) | tidak | Nama lengkap. |
| `title` | varchar(100) | ya | Gelar akademik/profesi. |
| `email` | varchar(150) | ya | Email kontak. |
| `phone` | varchar(30) | ya | Telepon kontak. |
| `national_id` | varchar(32) | ya | NIK/identitas; unik bila diisi. |
| `address` | text | ya | Alamat. |
| `certificate_number` | varchar(100) | ya | Nomor sertifikat asesor; terindeks. |
| `certified_at` | date | ya | Tanggal sertifikasi. |
| `certificate_expires_at` | date | ya | Akhir masa berlaku; terindeks. |
| `status` | varchar | tidak | Nilai `AssessorStatus`. |
| `is_active` | boolean | tidak | Selaras dengan status operasional. |
| `notes` | text | ya | Catatan internal. |
| `created_at`, `updated_at` | timestamp | ya | Timestamp. |
| `deleted_at` | timestamp | ya | Soft delete/pengarsipan. |

## 2. Tabel `assessor_qualifications`

| Kolom | Tipe | Null | Keterangan |
| --- | --- | --- | --- |
| `id` | bigint | tidak | Primary key. |
| `assessor_id` | bigint | tidak | FK `assessors`; cascade delete. |
| `type` | varchar(50) | tidak | `sertifikasi`, `lisensi`, `pelatihan`, `pendidikan`, `lainnya`. |
| `name` | varchar(200) | tidak | Nama kualifikasi/kompetensi. |
| `document_number` | varchar(100) | ya | Nomor dokumen; unik per asesor. |
| `issuer` | varchar(150) | ya | Penerbit. |
| `issued_at` | date | ya | Tanggal terbit. |
| `expires_at` | date | ya | Tanggal kedaluwarsa; terindeks. |
| `is_active` | boolean | tidak | Status aktif; default true. |
| `notes` | text | ya | Catatan. |
| `created_at`, `updated_at` | timestamp | ya | Timestamp. |

## 3. Tabel `assessor_schemes`

| Kolom | Tipe | Null | Keterangan |
| --- | --- | --- | --- |
| `id` | bigint | tidak | Primary key. |
| `assessor_id` | bigint | tidak | FK `assessors`; cascade delete. |
| `scheme_id` | bigint | tidak | FK `schemes`; cascade delete. |
| `assigned_at` | date | ya | Tanggal pemberian kewenangan. |
| `expires_at` | date | ya | Tanggal akhir kewenangan. |
| `is_active` | boolean | tidak | Status kewenangan; default true. |
| `created_at`, `updated_at` | timestamp | ya | Timestamp. |

Unique `(assessor_id, scheme_id)`; index `scheme_id` dan `is_active`.

## 4. Dokumen

Dokumen asesor memakai tabel `file_attachments` melalui relasi morph:

| Kolom | Keterangan |
| --- | --- |
| `attachable_type` | `App\Modules\UserManagement\Models\Assessor`. |
| `attachable_id` | ID asesor. |
| `category` | Nilai `AssessorDocumentType`. |
| `disk` | `local`. |
| `path` | `assessors/{id}/documents/{file}`. |
| `is_private` | `true`. |
| `metadata.verification_status` | `pending`, `valid`, `invalid`, `needs_revision`. |

## 5. Status

| Nilai | Label | Operasional |
| --- | --- | --- |
| `active` | Aktif | Ya |
| `suspended` | Ditangguhkan | Tidak |
| `inactive` | Tidak Aktif | Tidak |
| `expired` | Kedaluwarsa | Tidak |
| `archived` | Diarsipkan | Tidak |
