# Kamus Data Mitra

Dokumen ini mendokumentasikan struktur data modul Manajemen Mitra. Seluruh tabel sudah ada sejak Sprint 02; Sprint 06 hanya menambahkan kolom pada `mitras` melalui migration aman. Tidak ada tabel duplikat.

## 1. Tabel `mitras`

| Kolom | Tipe | Nullable | Default | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | tidak | auto | Primary key. |
| `code` | varchar(50) | tidak | — | Kode mitra unik. Dibuat otomatis bila kosong. |
| `name` | varchar(255) | tidak | — | Nama mitra/lembaga. |
| `legal_name` | varchar(255) | ya | null | Nama legal lembaga. |
| `institution_type` | varchar(50) | ya | null | Jenis lembaga (PT, CV, Yayasan, dst.). Diindeks. |
| `email` | varchar(150) | ya | null | Email lembaga. Diindeks. |
| `phone` | varchar(30) | ya | null | Telepon lembaga. |
| `website` | varchar(150) | ya | null | Website lembaga. |
| `address` | text | ya | null | Alamat jalan. |
| `province` | varchar(100) | ya | null | Provinsi. |
| `city` | varchar(100) | ya | null | Kabupaten/kota. |
| `district` | varchar(100) | ya | null | Kecamatan. |
| `village` | varchar(100) | ya | null | Kelurahan/desa. |
| `postal_code` | varchar(10) | ya | null | Kode pos. |
| `contact_person` | varchar(150) | ya | null | Nama PIC. |
| `contact_position` | varchar(100) | ya | null | Jabatan PIC. |
| `contact_phone` | varchar(30) | ya | null | Telepon PIC. |
| `contact_email` | varchar(150) | ya | null | Email PIC. |
| `leader_name` | varchar(150) | ya | null | Nama pimpinan lembaga. |
| `leader_position` | varchar(100) | ya | null | Jabatan pimpinan. |
| `legal_number` | varchar(100) | ya | null | Nomor legalitas/akta/izin. |
| `legal_date` | date | ya | null | Tanggal legalitas. |
| `status` | varchar(30) | tidak | `draft` | Status kerja sama; lihat enum `MitraStatus`. Diindeks. |
| `cooperation_started_at` | date | ya | null | Tanggal mulai kerja sama. |
| `cooperation_ended_at` | date | ya | null | Tanggal akhir kerja sama. |
| `notes` | text | ya | null | Catatan internal. |
| `is_active` | boolean | tidak | `true` | Kompatibilitas dashboard. Disinkronkan: `true` hanya saat status `aktif`. Diindeks. |
| `created_at` | timestamp | ya | null | Waktu dibuat. |
| `updated_at` | timestamp | ya | null | Waktu diperbarui. |
| `deleted_at` | timestamp | ya | null | Soft delete. Tidak digunakan untuk penghapusan operasional. |

Index: `code` unik, `name`, `email`, `status`, `is_active`, `institution_type`.

### Nilai `status`

| Nilai | Label | Operasional |
| --- | --- | --- |
| `draft` | Draft | tidak |
| `menunggu_verifikasi` | Menunggu Verifikasi | tidak |
| `aktif` | Aktif | ya |
| `ditangguhkan` | Ditangguhkan | tidak |
| `nonaktif` | Nonaktif | tidak |
| `ditolak` | Ditolak | tidak |

### Nilai `institution_type`

`PT`, `CV`, `Yayasan`, `Koperasi`, `Perkumpulan`, `Institusi Pendidikan`, `Lembaga Pemerintah`, `Lainnya`.

## 2. Tabel `tuks` (relasi mitra)

| Kolom | Tipe | Nullable | Keterangan |
| --- | --- | --- | --- |
| `id` | bigint unsigned | tidak | Primary key. |
| `mitra_id` | bigint unsigned | tidak | FK ke `mitras.id`, **unique**, `restrictOnDelete`. |
| `code` | varchar(50) | tidak | Kode TUK unik. |
| `name` | varchar(255) | tidak | Nama TUK. |
| `address` | text | ya | Alamat. |
| `city` | varchar(100) | ya | Kabupaten/kota. |
| `province` | varchar(100) | ya | Provinsi. |
| `postal_code` | varchar(10) | ya | Kode pos. |
| `phone` | varchar(30) | ya | Telepon. |
| `email` | varchar(150) | ya | Email. |
| `contact_person` | varchar(150) | ya | Penanggung jawab. |
| `capacity` | integer unsigned | ya | Kapasitas. |
| `facilities` | jsonb | ya | Fasilitas. |
| `status` | varchar(30) | tidak | Status entitas TUK. |
| `is_active` | boolean | tidak | Status aktif. |
| `created_at`, `updated_at` | timestamp | ya | Audit waktu. |
| `deleted_at` | timestamp | ya | Soft delete. |

Aturan: satu mitra maksimal satu TUK; satu TUK hanya satu mitra.

## 3. Tabel `file_attachments` (dokumen mitra)

Dokumen mitra memakai relasi polymorphic `attachable_type = App\Modules\PartnerManagement\Models\Mitra` dan `attachable_id = mitras.id`.

| Kolom | Tipe | Nullable | Keterangan |
| --- | --- | --- | --- |
| `id` | bigint unsigned | tidak | Primary key. |
| `attachable_type` | varchar(255) | ya | Morph type; untuk mitra berisi kelas model Mitra. |
| `attachable_id` | bigint unsigned | ya | Morph id; untuk mitra berisi `mitras.id`. |
| `category` | varchar(50) | tidak | Jenis dokumen (`MitraDocumentType`). |
| `disk` | varchar(30) | tidak | Disk penyimpanan; `local`. |
| `path` | varchar(255) | tidak | Path privat hasil `store()`. |
| `original_name` | varchar(255) | tidak | Nama file asli untuk tampilan/unduhan. |
| `mime_type` | varchar(100) | tidak | MIME hasil deteksi server. |
| `size` | bigint unsigned | tidak | Ukuran byte. |
| `checksum` | varchar(64) | ya | SHA-256. |
| `is_private` | boolean | tidak | Selalu `true` untuk dokumen mitra. |
| `uploaded_by` | bigint unsigned | ya | FK `users.id`, `nullOnDelete`. |
| `metadata` | jsonb | ya | Status verifikasi, catatan, verifikator, waktu, catatan unggah. |
| `created_at`, `updated_at` | timestamp | ya | Waktu audit. |

### Nilai `category` (dokumen mitra)

| Nilai | Label |
| --- | --- |
| `legalitas` | Dokumen Legalitas Lembaga |
| `permohonan_kerjasama` | Surat Permohonan Kerja Sama |
| `mou` | Perjanjian / MOU |
| `penetapan` | Dokumen Penetapan / Penunjukan |
| `pendukung` | Dokumen Pendukung Lainnya |

### Struktur `metadata`

```json
{
  "verification_status": "pending",
  "verification_notes": null,
  "verified_by": null,
  "verified_at": null,
  "notes": "Catatan unggah"
}
```

`verification_status` memakai enum `DocumentStatus`: `pending`, `valid`, `invalid`, `needs_revision`.

## 4. Tabel `users` (akun Admin Mitra)

Kolom yang relevan:

| Kolom | Keterangan |
| --- | --- |
| `mitra_id` | FK ke `mitras.id`; wajib untuk role `admin_mitra`. |
| `tuk_id` | FK ke `tuks.id`; untuk role `admin_tuk`, harus konsisten dengan mitra. |
| `is_active` | Akun nonaktif tidak dapat login. |
| `password` | Hash; tidak pernah plaintext. |

Role dan permission disimpan pada tabel Spatie (`roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`).

## 5. Tabel `audit_logs`

| Kolom | Keterangan |
| --- | --- |
| `actor_id` | Pengguna yang melakukan aksi; null untuk sistem. |
| `actor_name` | Snapshot nama aktor. |
| `action` | Contoh: `mitra.created`, `mitra.updated`, `mitra.status_changed`, `mitra.document_uploaded`, `mitra.document_verified`, `mitra.document_deleted`, `mitra.admin_user_created`, `mitra.tuk_created`. |
| `entity_type`, `entity_id` | Objek audit; untuk mitra memakai morph class `Mitra`. |
| `old_values`, `new_values` | Snapshot JSON sebelum/sesudah. |
| `summary` | Ringkasan human-readable. |
| `ip_address`, `user_agent` | Metadata request. |
| `created_at` | Waktu aksi. Append-only. |

## 6. Konfigurasi Terkait

| Key | Default | Keterangan |
| --- | --- | --- |
| `sim_serti.mitra_institution_types` | daftar jenis lembaga | Sumber validasi dan opsi form. |
| `sim_serti.mitra_document_max_kb` | `5120` | Batas ukuran dokumen (KB). |
| `sim_serti.mitra_document_mimes` | `pdf,jpg,jpeg,png,doc,docx` | Ekstensi/MIME yang diizinkan. |
