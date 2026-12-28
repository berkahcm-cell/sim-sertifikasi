# Kamus Data Portal Publik

## 1. Tabel Baru

### 1.1 `public_guides`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint PK | |
| `title` | varchar(200) | Judul panduan. |
| `slug` | varchar(180) unique | Slug URL. |
| `category` | varchar(100) nullable | Kategori. |
| `summary` | text nullable | Ringkasan. |
| `content` | longText | HTML tersanitasi. |
| `video_url` | varchar(500) nullable | Tautan video. |
| `pdf_path` | varchar(500) nullable | Path file di disk privat `local`. |
| `sort_order` | unsigned int default 0 | Urutan tampil. |
| `status` | varchar(20) default `draft` | `draft`/`published`/`unpublished`. |
| `published_at` | timestamp nullable | Waktu publikasi; masa depan = terjadwal. |
| `created_by`, `updated_by` | FK users nullable | Pelaku. |
| `timestamps` | | |

Indeks: `(status, published_at)`, `category`, `sort_order`.

### 1.2 `public_faqs`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint PK | |
| `question` | varchar(255) | Pertanyaan. |
| `answer` | text | Jawaban (teks). |
| `category` | varchar(100) nullable | Kategori. |
| `sort_order` | unsigned int default 0 | Urutan. |
| `status` | varchar(20) default `draft` | Status publikasi. |
| `published_at` | timestamp nullable | Waktu publikasi. |
| `created_by`, `updated_by` | FK users nullable | Pelaku. |
| `timestamps` | | |

Indeks: `(status, published_at)`, `(category, sort_order)`.

### 1.3 `public_announcements`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint PK | |
| `title` | varchar(200) | Judul. |
| `slug` | varchar(180) unique | Slug URL. |
| `excerpt` | text nullable | Ringkasan. |
| `body` | longText | HTML tersanitasi. |
| `is_featured` | boolean default false | Unggulan. |
| `status` | varchar(20) default `draft` | Status publikasi. |
| `published_at` | timestamp nullable | Waktu publikasi. |
| `expires_at` | timestamp nullable | Kedaluwarsa. |
| `created_by`, `updated_by` | FK users nullable | Pelaku. |
| `timestamps` | | |

Indeks: `(status, published_at)`, `(is_featured, published_at)`, `expires_at`.

### 1.4 `public_banners`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint PK | |
| `title` | varchar(200) | Judul. |
| `subtitle` | varchar(255) nullable | Subjudul. |
| `description` | text nullable | Deskripsi. |
| `image_path` | varchar(500) nullable | Path/URL gambar. |
| `cta_label` | varchar(100) nullable | Label tombol. |
| `cta_url` | varchar(500) nullable | URL tombol (http/https, path relatif, anchor). |
| `background_color` | varchar(255) nullable | Warna/gradient CSS tervalidasi. |
| `sort_order` | unsigned int default 0 | Urutan. |
| `status` | varchar(20) default `draft` | Status publikasi. |
| `starts_at`, `ends_at` | timestamp nullable | Masa tayang. |
| `published_at` | timestamp nullable | Waktu publikasi. |
| `created_by`, `updated_by` | FK users nullable | Pelaku. |
| `timestamps` | | |

Indeks: `(status, published_at)`, `sort_order`, `(starts_at, ends_at)`.

### 1.5 `public_publication_histories`

| Kolom | Tipe | Catatan |
| --- | --- | --- |
| `id` | bigint PK | |
| `publication_type` | varchar(60) | `guide`, `faq`, `announcement`, `banner`, `scheme`, `schedule`, `settings`. |
| `publication_id` | unsigned bigint nullable | ID konten/jadwal/skema; nullable untuk settings. |
| `action` | varchar(40) | `created`, `updated`, `published`, `unpublished`, `deleted`. |
| `old_status`, `new_status` | varchar(30) nullable | Status sebelum/sesudah. |
| `note` | text nullable | Catatan. |
| `actor_id` | FK users nullable | Pelaku. |
| `created_at` | timestamp | Waktu kejadian. |

Indeks: `(publication_type, publication_id)`, `created_at`.

## 2. Kolom Tambahan pada Tabel Lama

### 2.1 `assessment_schedules`

| Kolom | Tipe | Default | Catatan |
| --- | --- | --- | --- |
| `is_public` | boolean | false | Sakelar publikasi. |
| `public_published_at` | timestamp nullable | null | Waktu mulai tampil. |
| `show_schedule_number_public` | boolean | false | Tampilkan nomor jadwal. |
| `show_mitra_public` | boolean | false | Tampilkan nama mitra. |
| `show_assessor_public` | boolean | false | Tampilkan nama asesor. |

Indeks: `(is_public, public_published_at)`.

### 2.2 `certification_fees`

| Kolom | Tipe | Default | Catatan |
| --- | --- | --- | --- |
| `is_public` | boolean | false | Hanya biaya `true` yang tampil di skema publik. |

Indeks: `(scheme_id, is_public)`.

### 2.3 `system_settings` (data, bukan kolom baru)

Key tambahan grup `public_portal` dibuat saat pengaturan disimpan:
- `public_portal_ongoing_publication` (`1`/`0`)
- `public_portal_registration_enabled` (`1`/`0`)

## 3. Relasi Utama

- `Scheme` hasMany `CertificationFee` melalui `certificationFees()`; filter publik melalui `publicCertificationFees()`.
- `AssessmentSchedule` belongsTo `Scheme`, `Tuk`, `Mitra`; hasMany `ScheduleAssessor`/`ScheduleApplicant` (tidak diekspos untuk data pribadi).
- Konten CMS tidak berelasi langsung ke tabel internal selain `created_by`/`updated_by` ke `users`.
- Riwayat publikasi tidak memakai foreign key polimorfik agar tetap ada setelah penghapusan konten.

## 4. Nilai Status Publikasi (`PublicationStatus`)

| Value | Label |
| --- | --- |
| `draft` | Draf |
| `published` | Terbit |
| `unpublished` | Ditarik |

Konten `published` dengan `published_at` di masa depan berstatus efektif terjadwal dan belum tampil di publik.
