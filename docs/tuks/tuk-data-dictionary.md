# Kamus Data TUK

Dokumen ini menjelaskan struktur data TUK setelah Sprint 07. Tabel `tuks` dan `tuk_facilities` menggunakan PostgreSQL. Dokumen memakai tabel polimorfik `file_attachments`; audit memakai `audit_logs`.

## 1. Tabel `tuks`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | bigint identity | tidak | - | Primary key. |
| `mitra_id` | bigint FK → `mitras.id` | tidak | - | Mitra induk. **Unique**, `restrictOnDelete`. Satu mitra satu TUK. |
| `code` | varchar(50) | tidak | - | Kode unik TUK. Dibuat otomatis bila kosong. |
| `name` | varchar(255) | tidak | - | Nama TUK. |
| `type` | varchar(50) | ya | `null` | Jenis TUK: `mandiri`, `sewaktu`, `tempat_kerja`, `lembaga`. |
| `address` | text | ya | `null` | Alamat jalan. |
| `city` | varchar(100) | ya | `null` | Kabupaten/kota. |
| `province` | varchar(100) | ya | `null` | Provinsi. |
| `district` | varchar(100) | ya | `null` | Kecamatan. |
| `village` | varchar(100) | ya | `null` | Kelurahan/desa. |
| `postal_code` | varchar(10) | ya | `null` | Kode pos. |
| `phone` | varchar(30) | ya | `null` | Telepon TUK. |
| `email` | varchar(150) | ya | `null` | Email TUK, disimpan lowercase. |
| `contact_person` | varchar(150) | ya | `null` | Nama penanggung jawab. |
| `contact_position` | varchar(100) | ya | `null` | Jabatan penanggung jawab. |
| `contact_phone` | varchar(30) | ya | `null` | Telepon penanggung jawab. |
| `contact_email` | varchar(150) | ya | `null` | Email penanggung jawab, lowercase. |
| `capacity` | integer | ya | `null` | Kapasitas peserta. |
| `facilities` | jsonb | ya | `null` | Data fasilitas lama (dipertahankan untuk kompatibilitas). |
| `status` | varchar(30) | tidak | `draft` | Status TUK; lihat alur status. |
| `is_active` | boolean | tidak | `true` (lama) | Disinkronkan: hanya `aktif` = `true`. |
| `submitted_at` | timestamp | ya | `null` | Waktu diajukan verifikasi. |
| `verified_at` | timestamp | ya | `null` | Waktu verifikasi terakhir. |
| `verified_by` | bigint FK → `users.id` | ya | `null` | Verifikator; `nullOnDelete`. |
| `valid_from` | date | ya | `null` | Awal masa berlaku. |
| `valid_until` | date | ya | `null` | Akhir masa berlaku; tidak boleh sebelum `valid_from`. |
| `notes` | text | ya | `null` | Catatan. |
| `created_at` | timestamp | ya | `null` | Waktu dibuat. |
| `updated_at` | timestamp | ya | `null` | Waktu diperbarui. |
| `deleted_at` | timestamp | ya | `null` | Soft delete. |

### Index dan constraint

- Primary key `id`.
- Unique `mitra_id` — mencegah TUK kedua untuk mitra yang sama.
- Unique `code`.
- Foreign key `mitra_id` → `mitras.id` (`restrictOnDelete`).
- Foreign key `verified_by` → `users.id` (`nullOnDelete`).
- Index: `name`, `status`, `is_active`, `type`.

> Unique `mitra_id` tetap berlaku pada baris soft-deleted. Pemeriksaan aplikasi memakai `withTrashed()` agar pesan validasi konsisten.

## 2. Tabel `tuk_facilities`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | bigint identity | tidak | - | Primary key. |
| `tuk_id` | bigint FK → `tuks.id` | tidak | - | TUK pemilik fasilitas; cascade delete. |
| `name` | varchar(255) | tidak | - | Nama fasilitas. |
| `category` | varchar(50) | tidak | - | Kategori terkonfigurasi. |
| `description` | text | ya | `null` | Deskripsi. |
| `quantity` | integer | ya | `null` | Jumlah/kapasitas. |
| `condition` | varchar(30) | tidak | `baik` | `baik`, `rusak_ringan`, `rusak_berat`, `tidak_tersedia`. |
| `notes` | text | ya | `null` | Catatan. |
| `created_at` | timestamp | ya | `null` | Waktu dibuat. |
| `updated_at` | timestamp | ya | `null` | Waktu diperbarui. |

Index: `category`, `condition`.

### Kategori fasilitas (`config/sim_serti.php`)

- `ruang_asesmen` — Ruang Asesmen
- `perangkat_komputer` — Perangkat Komputer
- `jaringan_internet` — Jaringan dan Internet
- `perangkat_praktik` — Perangkat Praktik
- `fasilitas_pendukung` — Fasilitas Pendukung
- `lainnya` — Lainnya

Kategori disimpan sebagai konfigurasi, bukan enum database, agar dapat diperluas tanpa migration.

## 3. Dokumen TUK (`file_attachments`)

Dokumen TUK memakai kolom polimorfik yang sudah ada. Tidak ada tabel dokumen baru.

| Kolom | Keterangan |
| --- | --- |
| `attachable_type` | `App\Modules\TUKManagement\Models\Tuk` |
| `attachable_id` | ID TUK. |
| `category` | Salah satu nilai `TukDocumentType`. |
| `disk` | `local` (privat). |
| `path` | `tuks/{tuk_id}/documents/{nama-acak}`. |
| `original_name` | Nama file asli. |
| `mime_type` | MIME type. |
| `size` | Ukuran byte. |
| `checksum` | SHA-256. |
| `is_private` | `true`. |
| `uploaded_by` | FK `users.id`. |
| `metadata` | JSON: `verification_status`, `verification_notes`, `verified_by`, `verified_at`, `notes`. |

### Jenis dokumen (`TukDocumentType`)

| Nilai | Label |
| --- | --- |
| `tuk_pengajuan` | Dokumen Pengajuan TUK |
| `tuk_penetapan` | Dokumen Penetapan / Penunjukan TUK |
| `tuk_fasilitas` | Dokumen Fasilitas |
| `tuk_foto_fasilitas` | Foto Fasilitas |
| `tuk_legalitas` | Dokumen Legalitas / Kerja Sama |
| `tuk_pendukung` | Dokumen Pendukung Lainnya |

Status verifikasi memakai `DocumentStatus`: `pending`, `valid`, `invalid`, `needs_revision`.

## 4. Enum Status TUK (`TukStatus`)

| Nilai | Label | Operasional |
| --- | --- | --- |
| `draft` | Draft | Tidak |
| `menunggu_verifikasi` | Menunggu Verifikasi | Tidak |
| `aktif` | Aktif | Ya |
| `perlu_perbaikan` | Perlu Perbaikan | Tidak |
| `ditangguhkan` | Ditangguhkan | Tidak |
| `nonaktif` | Nonaktif | Tidak |
| `ditolak` | Ditolak | Tidak |

## 5. Enum Kondisi Fasilitas (`TukFacilityStatus`)

| Nilai | Label |
| --- | --- |
| `baik` | Baik |
| `rusak_ringan` | Rusak Ringan |
| `rusak_berat` | Rusak Berat |
| `tidak_tersedia` | Tidak Tersedia |

## 6. Audit Log TUK

Entri memakai `entity_type` = morph class `Tuk` dan `entity_id` = ID TUK.

| Action | Old/New values |
| --- | --- |
| `tuk.created` | `new_values`: snapshot profil. |
| `tuk.updated` | `old_values` dan `new_values`: snapshot profil. |
| `tuk.status_changed` | status, `is_active`, `reason`. |
| `tuk.facility_created` | snapshot fasilitas baru. |
| `tuk.facility_updated` | snapshot fasilitas lama/baru. |
| `tuk.facility_deleted` | snapshot fasilitas yang dihapus. |
| `tuk.document_uploaded` | `document_id`, `type`, `original_name`, `size`. |
| `tuk.document_verified` | status verifikasi lama/baru dan catatan. |
| `tuk.document_deleted` | `document_id`, `type`, `original_name`. |

## 7. Relasi

```text
Mitra 1 ─── 0..1 Tuk
Tuk   1 ─── * TukFacility
Tuk   1 ─── * FileAttachment (morph)
Tuk   1 ─── * AuditLog (morph)
Tuk   1 ─── * User (admin_tuk, tuk_id)
Tuk   1 ─── * Assessor
Tuk   1 ─── * Registration
Tuk   1 ─── * AssessmentSchedule
```
