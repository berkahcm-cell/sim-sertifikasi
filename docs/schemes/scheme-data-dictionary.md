# Data Dictionary — Skema Sertifikasi

Dokumen ini menjelaskan struktur data yang dipakai modul Manajemen Skema Sertifikasi. Tabel lama dipertahankan; Sprint 09 hanya menambah kolom dan satu tabel versi.

## Tabel `schemes`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | bigint | Tidak | auto | Primary key. |
| `code` | varchar(50) | Tidak | - | Kode skema unik, disimpan huruf besar. |
| `name` | varchar(255) | Tidak | - | Nama skema. |
| `type` | varchar(50) | Ya | null | Jenis/kategori: `okupasi`, `klaster`, `lainnya` (katalog awal). |
| `description` | text | Ya | null | Deskripsi/tujuan skema. |
| `requirements` | text | Ya | null | Persyaratan skema. |
| `document_number` | varchar(100) | Ya | null | Nomor dokumen/penetapan resmi bila tersedia. |
| `document_path` | varchar(255) | Ya | null | Kolom lama; dokumen baru memakai `file_attachments`. |
| `version` | varchar(20) | Tidak | `1.0` | Versi aktif saat ini (denormalisasi untuk daftar). |
| `status` | varchar(30) | Tidak | `draft` | Status siklus hidup (`SchemeStatus`). |
| `effective_from` | date | Ya | null | Tanggal mulai berlaku. |
| `effective_until` | date | Ya | null | Tanggal akhir berlaku. |
| `review_date` | date | Ya | null | Tanggal peninjauan berikutnya. |
| `notes` | text | Ya | null | Catatan internal, tidak untuk publikasi. |
| `submitted_at` | timestamp | Ya | null | Waktu pengajuan verifikasi. |
| `verified_at` | timestamp | Ya | null | Waktu verifikasi terakhir. |
| `verified_by` | bigint | Ya | null | FK `users.id`, null on delete. |
| `published_at` | timestamp | Ya | null | Waktu publikasi; syarat tampil ke Asesi. |
| `is_active` | boolean | Tidak | false | Flag operasional; hanya `aktif` yang true. |
| `created_at` | timestamp | Ya | null | Waktu dibuat. |
| `updated_at` | timestamp | Ya | null | Waktu diperbarui. |
| `deleted_at` | timestamp | Ya | null | Soft delete untuk pengarsipan. |

Constraint dan index relevan:

- unique `code`;
- index`status`, `effective_from`, `effective_until`, `review_date`, `published_at`;
- FK `verified_by → users.id` null on delete.

## Tabel `scheme_versions`

Snapshot imutabel setiap versi skema.

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | bigint | Tidak | auto | Primary key. |
| `scheme_id` | bigint | Tidak | - | FK `schemes.id`, cascade on delete. |
| `version` | varchar(20) | Tidak | - | Label versi, unik per skema. |
| `code` | varchar(50) | Tidak | - | Snapshot kode saat versi dibuat. |
| `name` | varchar(255) | Tidak | - | Snapshot nama. |
| `type` | varchar(50) | Ya | null | Snapshot jenis. |
| `description` | text | Ya | null | Snapshot deskripsi. |
| `requirements` | text | Ya | null | Snapshot persyaratan. |
| `document_number` | varchar(100) | Ya | null | Snapshot nomor dokumen/penetapan. |
| `effective_from` | date | Ya | null | Snapshot mulai berlaku. |
| `effective_until` | date | Ya | null | Snapshot akhir berlaku. |
| `review_date` | date | Ya | null | Snapshot tanggal peninjauan. |
| `change_reason` | text | Ya | null | Alasan perubahan versi. |
| `is_current` | boolean | Tidak | false | Menandai versi aktif. |
| `created_by` | bigint | Ya | null | FK `users.id`, null on delete. |
| `published_at` | timestamp | Ya | null | Waktu versi dipublikasikan. |
| `superseded_at` | timestamp | Ya | null | Waktu versi digantikan versi baru. |
| `created_at` | timestamp | Ya | null | Waktu snapshot dibuat. |
| `updated_at` | timestamp | Ya | null | Waktu snapshot diperbarui (metadata). |

Constraint dan index:

- unique `(scheme_id, version)`;
- index `(scheme_id, is_current)`;
- index `published_at`;
- FK `scheme_id → schemes.id` cascade on delete;
- FK `created_by → users.id` null on delete.

Catatan: penghapusan fisik skema jarang terjadi karena policy mensyaratkan tidak ada riwayat; bila skema benar-benar dihapus, versi ikut terhapus. Pengarsipan normal memakai soft delete sehingga versi tetap tersimpan.

## Tabel `file_attachments`

Dokumen skema memakai tabel yang sudah ada. Kolom yang relevan:

| Kolom | Keterangan |
| --- | --- |
| `attachable_type`, `attachable_id` | Morph ke `Scheme`. |
| `category` | Salah satu nilai `SchemeDocumentType`. |
| `path` | Path privat pada disk. |
| `disk` | `local`. |
| `original_name`, `mime_type`, `size` | Metadata file. |
| `is_private` | `true` untuk dokumen skema. |
| `metadata` | JSON, termasuk catatan unggahan. |
| `uploaded_by` | FK pengguna pengunggah. |

## Tabel `assessor_schemes`

Tidak berubah pada Sprint 09. Dipakai ulang untuk:

- menampilkan asesor terotorisasi pada detail skema;
- membatasi daftar skema yang dapat dilihat Asesor (`is_active = true` dan belum kedaluwarsa).

## Pemetaan Enum

### `SchemeStatus`

| Nilai | Label | Operasional |
| --- | --- | --- |
| `draft` | Draft | Tidak |
| `menunggu_verifikasi` | Menunggu Verifikasi | Tidak |
| `aktif` | Aktif | Ya |
| `perlu_perbaikan` | Perlu Perbaikan | Tidak |
| `ditangguhkan` | Ditangguhkan | Tidak |
| `nonaktif` | Nonaktif | Tidak |
| `kedaluwarsa` | Kedaluwarsa | Tidak |

### `SchemeDocumentType`

| Nilai | Label |
| --- | --- |
| `scheme_skema` | Dokumen Skema Sertifikasi |
| `scheme_penetapan` | Dokumen Penetapan / Pengesahan |
| `scheme_pendukung` | Dokumen Pendukung |
| `scheme_revisi` | Dokumen Revisi / Versi Sebelumnya |

## Relasi yang Disiapkan untuk Sprint Berikutnya

- `scheme_versions.id` disiapkan untuk dirujuk oleh pendaftaran/asesmen melalui `scheme_version_id` agar transaksi lama tetap merujuk versi yang benar.
- Relasi skema–TUK belum dibuat dan harus menunggu keputusan LSP.
- Unit kompetensi dan instrumen sudah memiliki `scheme_id`; Sprint 09 hanya membacanya untuk proteksi penghapusan.

## Data yang Harus Berasal dari LSP

Aplikasi tidak boleh mengarang:

- kode resmi skema;
- nama resmi skema;
- nomor penetapan/pengesahan;
- tanggal berlaku dan berakhir;
- klasifikasi jenis skema final;
- aturan retensi arsip.

Semua nilai tersebut diisi oleh pengguna berwenang berdasarkan dokumen resmi LSP.
