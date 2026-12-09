# Manajemen Fasilitas dan Dokumen TUK

Dokumen ini menjelaskan pengelolaan fasilitas dan dokumen TUK, termasuk aturan keamanan dan audit.

## 1. Fasilitas TUK

### 1.1 Model Data

Fasilitas disimpan pada tabel `tuk_facilities` (bukan kolom `jsonb` lama). Setiap baris terhubung ke satu TUK melalui `tuk_id`.

Kolom:

- `name` — nama fasilitas, wajib;
- `category` — kategori terkonfigurasi;
- `description` — opsional;
- `quantity` — jumlah/kapasitas;
- `condition` — `baik`, `rusak_ringan`, `rusak_berat`, `tidak_tersedia`;
- `notes` — opsional.

Kolom `tuks.facilities` (jsonb) tetap dipertahankan untuk data lama dan dashboard, tetapi pengelolaan baru memakai `tuk_facilities` melalui relasi `Tuk::facilityItems()`.

### 1.2 Kategori

Kategori berada di `config/sim_serti.php`:

```php
'tuk_facility_categories' => [
    'ruang_asesmen' => 'Ruang Asesmen',
    'perangkat_komputer' => 'Perangkat Komputer',
    'jaringan_internet' => 'Jaringan dan Internet',
    'perangkat_praktik' => 'Perangkat Praktik',
    'fasilitas_pendukung' => 'Fasilitas Pendukung',
    'lainnya' => 'Lainnya',
],
```

Kategori tidak dikunci sebagai enum database agar dapat diperluas oleh LSP tanpa migration.

### 1.3 Hak Akses

| Aksi | Permission | Policy |
| --- | --- | --- |
| Lihat fasilitas | `tuks.view` | `view` + DataScope |
| Tambah | `tuks.manage_facilities` | `manageFacilities` |
| Ubah | `tuks.manage_facilities` | `manageFacilities` |
| Hapus | `tuks.manage_facilities` | `manageFacilities` |

Role yang dapat mengelola: Superadmin, Admin LSP, Admin TUK (hanya TUK miliknya).

### 1.4 Scoping dan IDOR

Fasilitas selalu diambil melalui relasi TUK:

```php
$tuk->facilityItems()->whereKey($facilityId)->firstOrFail();
```

Akibatnya:

- ID fasilitas milik TUK lain menghasilkan **404**, bukan membocorkan data;
- TUK yang tidak boleh diakses pengguna sudah ditolak Policy sebelum pencarian fasilitas.

### 1.5 Audit

- `tuk.facility_created` — snapshot fasilitas baru.
- `tuk.facility_updated` — snapshot lama dan baru.
- `tuk.facility_deleted` — snapshot fasilitas yang dihapus.

Entity audit adalah TUK, sehingga riwayat fasilitas terlihat pada halaman aktivitas TUK.

## 2. Dokumen TUK

### 2.1 Penyimpanan

Dokumen memakai `file_attachments` polimorfik dengan `attachable_type` = model TUK.

- Disk: `local` (privat), bukan `public`.
- Direktori: `storage/app/private/tuks/{tuk_id}/documents`.
- Nama file disimpan acak oleh Laravel `store()`, sehingga nama asli tidak menjadi path.
- Checksum SHA-256 dicatat.

Tidak ada URL publik yang ditampilkan. Unduhan hanya melalui route:

```text
GET /tuks/{tuk}/documents/{document}/download
```

### 2.2 Validasi Unggah

`StoreTukDocumentRequest` memvalidasi:

- `type` wajib dan harus termasuk `TukDocumentType`;
- `document` wajib berupa file;
- ukuran maksimum `tuk_document_max_kb` (default 5120 KB / 5 MB);
- ekstensi/MIME sesuai `tuk_document_mimes` (default `pdf,jpg,jpeg,png,doc,docx`).

Konfigurasi:

```dotenv
TUK_DOCUMENT_MAX_KB=5120
TUK_DOCUMENT_MIMES=pdf,jpg,jpeg,png,doc,docx
```

### 2.3 Jenis Dokumen

| Nilai | Label |
| --- | --- |
| `tuk_pengajuan` | Dokumen Pengajuan TUK |
| `tuk_penetapan` | Dokumen Penetapan / Penunjukan TUK |
| `tuk_fasilitas` | Dokumen Fasilitas |
| `tuk_foto_fasilitas` | Foto Fasilitas |
| `tuk_legalitas` | Dokumen Legalitas / Kerja Sama |
| `tuk_pendukung` | Dokumen Pendukung Lainnya |

### 2.4 Verifikasi Dokumen

Status verifikasi memakai `DocumentStatus`:

- `pending` — menunggu verifikasi;
- `valid` — valid;
- `invalid` — tidak valid (catatan wajib);
- `needs_revision` — perlu perbaikan (catatan wajib).

Metadata disimpan pada `file_attachments.metadata`, bukan kolom baru.

### 2.5 Unduhan Terotorisasi

`TukDocumentController::download()`:

1. Memanggil `Gate::authorize('downloadDocument', $tuk)`.
2. Mengambil dokumen melalui relasi TUK (`$tuk->documents()->whereKey(...)`).
3. Memastikan file ada pada disk.
4. Mengirim respons dengan `Cache-Control: private, no-store`, `X-Content-Type-Options: nosniff`.

Path file tidak pernah diambil dari request pengguna.

### 2.6 Penghapusan

- Menghapus file fisik dari disk privat.
- Menghapus baris `file_attachments`.
- Mencatat `tuk.document_deleted` pada audit log.
- Tidak menghapus riwayat TUK.

### 2.7 Penggantian Dokumen

Sprint 07 belum menyediakan aksi "ganti dokumen" khusus. Pola yang aman adalah mengunggah dokumen baru dengan jenis yang sama, memverifikasi, lalu menghapus dokumen lama. Keduanya tercatat pada audit log.

### 2.8 Audit

| Action | Data |
| --- | --- |
| `tuk.document_uploaded` | `document_id`, `type`, `original_name`, `size`. |
| `tuk.document_verified` | `document_id`, status lama/baru, catatan. |
| `tuk.document_deleted` | `document_id`, `type`, `original_name`. |

Isi dokumen tidak pernah dicatat pada audit log.

## 3. Ringkasan Keamanan

- Dokumen selalu privat; tidak ada `storage:link` publik untuk TUK.
- MIME/ekstensi/ukuran divalidasi server-side.
- Nama file acak; path tidak dapat diprediksi dari nama asli.
- Route unduhan memeriksa permission, Policy, dan kepemilikan TUK.
- ID fasilitas/dokumen selalu di-resolve melalui relasi TUK.
- Seluruh aksi penting dicatat pada audit log append-only.
