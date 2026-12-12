# Laporan Sprint 12 - Formulir APL-01

**Tanggal:** 12 Desember 2026
**Versi aplikasi:** `1.0.0-sprint12`
**Status:** Selesai dan lulus pengujian PostgreSQL.

## 1. Tujuan Sprint

Membangun formulir permohonan sertifikasi kompetensi APL-01 yang terhubung ke satu pendaftaran, meliputi:

- data pendaftaran baca-saja, data pribadi, data pekerjaan, tujuan permohonan, dan pernyataan;
- persyaratan administrasi yang dapat dikonfigurasi per skema;
- unggah dokumen privat dengan validasi format/ukuran dan riwayat versi;
- penyimpanan draf, pengajuan, penguncian, revisi, verifikasi, dan penolakan;
- pratinjau dan cetak PDF;
- pemeriksaan oleh Admin LSP dengan batas kewenangan Mitra/TUK;
- audit, notifikasi, dan pengujian menyeluruh.

Sprint ini **tidak** membangun APL-02, penjadwalan, asesmen, keputusan sertifikasi, atau sertifikat.

## 2. Temuan Audit Sprint 01-11

| Area | Temuan | Tindakan |
| --- | --- | --- |
| Tabel APL-01 | `apl01_forms`, `apl01_documents`, `document_verifications`, dan tabel APL-02 sudah ada sejak Sprint 02. | Reuse; migration aditif, bukan membuat ulang tabel. |
| Storage privat | Pola `local` disk, metadata dokumen, checksum, dan unduhan terotorisasi sudah dipakai Mitra/TUK/Asesor. | Reuse pola; dokumen APL-01 selalu di disk `local`. |
| Audit dan notifikasi | `audit_logs`, `notifications`, dan `AuditLogService` tersedia. | Reuse untuk seluruh perubahan formulir dan dokumen. |
| RBAC | Tujuh role inti, permission granular, policy, dan `DataScope` tersedia. | Menambah sepuluh permission APL-01, policy baru, dan scope formulir. |
| Pendaftaran | `registrations` memiliki nomor, status, Mitra, TUK, skema, dan relasi `apl01Form`. | APL-01 hanya dibuat untuk pendaftaran bernomor dan tidak berstatus draf/ditarik/ditolak. |
| Skema | `schemes` tersedia; belum ada persyaratan APL-01 terstruktur. | Menambah `apl01_requirements` per skema. |
| Template resmi LSP | Template/teks resmi APL-01 LSP KOMSINDO tidak tersedia di repositori. | Struktur, tujuan, status pekerjaan, dan pernyataan dibuat konfigurabel; ditandai perlu konfirmasi LSP. |
| PDF | Belum ada library PDF. | Menambah `dompdf/dompdf` 3.1.6. |

Tidak ada tabel, model, route, atau service duplikat yang dibuat. Database pengembangan tidak di-`migrate:fresh`.

## 3. Hasil Implementasi

### 3.1 Migration dan Tabel

Migration aditif `2026_12_13_000001_add_apl01_workflow_fields`:

1. Membuat `apl01_requirements`:
   - `scheme_id`, `code`, `name`, `description`;
   - `is_required`, `allowed_file_types`, `max_file_size` (KB), `is_active`, `sequence_number`;
   - unique `(scheme_id, code)` dan index untuk skema, status aktif, serta urutan.
2. Menambah field pada `apl01_forms`:
   - `applicant_id`, `form_number` (unique), `form_version`, `purpose`;
   - `personal_data_snapshot`, `employment_data` (jsonb);
   - `statement_version`, `statement_accepted_at`, `statement_accepted_by`;
   - `created_by`, `updated_by`.
3. Menambah `apl01_requirement_id` pada `apl01_documents`.
4. Membuat `apl01_verifications` untuk riwayat status/pemeriksaan formulir.
5. Backfill `applicant_id` dan `form_number` untuk record lama tanpa menghapus data.

### 3.2 Enum, Model, dan Relasi

- `FormStatus`: `draft`, `submitted`, `under_review`, `revision`, `verified`, `rejected`; `approved` dipertahankan sebagai alias deprecated. Helper `allowedTransitions()`, `isEditableByApplicant()`, `requiresReason()`, `isFinal()`, `isVerified()`, `workflowOptions()`.
- `Apl01Form`: relasi `registration`, `applicant`, `reviewer`, `statementAcceptor`, `creator`, `updater`, `documents`, `currentDocuments`, `verifications`; scope `search`; helper `displayNumber()`, `personalData()`, `employmentData()`, `purposeLabel()`, `canBeSubmitted()`.
- `Apl01Requirement`: relasi `scheme` dan `documents`; scope `active` dan `forScheme`; helper format/ukuran file.
- `Apl01Verification`: riwayat status formulir beserta reviewer dan catatan.
- `Apl01Document`: relasi requirement, status dokumen, versi, dan `is_current`.
- `Scheme::apl01Requirements()`: relasi persyaratan APL-01 per skema.

### 3.3 Service dan Alur Bisnis

- `Apl01Service`:
  - membuat formulir dengan prefill profil dan nomor deterministik;
  - menyimpan draf dengan normalisasi data dan audit;
  - mengajukan formulir setelah memvalidasi field wajib, dokumen wajib, dan pernyataan;
  - mengubah status dengan validasi transisi dan catatan wajib untuk revisi/penolakan;
  - mengunggah, mengganti, dan menghapus dokumen draf/revisi;
  - menandai dokumen valid saat formulir diverifikasi;
  - mencatat riwayat pemeriksaan, audit, dan notifikasi database.
- `Apl01PdfService`: merender PDF A4 memakai Dompdf dan data formulir.
- Tidak ada status pendaftaran yang diubah otomatis oleh verifikasi APL-01.

### 3.4 Route dan Halaman

Route Asesi (`role:asesi`, prefix `asesi/pendaftaran/{registration}/apl01`):

| Method | URI | Nama | Akses |
| --- | --- | --- | --- |
| GET | `/` | `apl01.my.show` | Asesi pemilik pendaftaran |
| POST | `/` | `apl01.my.store` | Asesi pemilik + `apl01.create` |
| GET | `/isi` | `apl01.my.edit` | Asesi pemilik + `apl01.update` |
| PUT | `/` | `apl01.my.update` | Asesi pemilik + `apl01.update` |
| POST | `/ajukan` | `apl01.my.submit` | Asesi pemilik + `apl01.submit` |
| GET | `/pratinjau` | `apl01.my.preview` | Asesi pemilik + `apl01.view` |
| GET | `/pdf` | `apl01.my.pdf` | Asesi pemilik + `apl01.print` |
| POST | `/dokumen` | `apl01.my.documents.store` | Asesi pemilik + `apl01.update` |
| DELETE | `/dokumen/{document}` | `apl01.my.documents.destroy` | Asesi pemilik + `apl01.update` |
| GET | `/dokumen/{document}/pratinjau` | `apl01.my.documents.preview` | Asesi pemilik + `apl01.view` |
| GET | `/dokumen/{document}/unduh` | `apl01.my.documents.download` | Asesi pemilik + `apl01.download` |

Route admin:

| Method | URI | Nama | Akses |
| --- | --- | --- | --- |
| GET | `/apl01` | `apl01.index` | `apl01.view` + DataScope |
| GET | `/apl01/{apl01Form}` | `apl01.show` | `apl01.view` + policy + DataScope |
| PATCH | `/apl01/{apl01Form}/status` | `apl01.status` | `apl01.verify` / revisi / reject |
| GET | `/apl01/{apl01Form}/pdf` | `apl01.pdf` | `apl01.print` |
| GET | `/apl01/{apl01Form}/dokumen/{document}/pratinjau` | `apl01.documents.preview` | `apl01.view` |
| GET | `/apl01/{apl01Form}/dokumen/{document}/unduh` | `apl01.documents.download` | `apl01.download` |
| GET/POST | `/apl01/persyaratan` | `apl01.requirements.index/store` | `apl01.manage_requirements` |
| PUT/DELETE | `/apl01/persyaratan/{requirement}` | `apl01.requirements.update/destroy` | `apl01.manage_requirements` |

Halaman Blade:

- `apl01/my/{show,form,preview}`;
- `apl01/admin/{index,show,requirements}`;
- `apl01/pdf/form`;
- komponen `x-apl01-status`;
- integrasi status/aksi APL-01 pada daftar dan detail pendaftaran Asesi serta sidebar.

### 3.5 Permission dan Keamanan

Permission baru:

`apl01.view`, `apl01.create`, `apl01.update`, `apl01.submit`, `apl01.verify`, `apl01.request_revision`, `apl01.reject`, `apl01.download`, `apl01.print`, `apl01.manage_requirements`.

Aturan backend:

- Asesi hanya dapat membuka dan mengubah formulir milik pendaftarannya.
- Admin LSP dan Superadmin dapat memeriksa seluruh formulir serta mengelola persyaratan.
- Admin Mitra dan Admin TUK bersifat baca/unduh/cetak sesuai `DataScope::apl01Forms()`.
- Asesor tidak dapat mengubah atau memverifikasi formulir.
- Direktur bersifat baca-saja sesuai SOP.
- `Apl01FormPolicy` memeriksa permission, kepemilikan/scope, peran, dan kepemilikan dokumen.
- Seluruh unggahan divalidasi MIME/ekstensi dan ukuran; file disimpan di disk privat dan diunduh melalui route terotorisasi dengan `no-store`.

### 3.6 PDF dan Cetak

- PDF dibuat dengan Dompdf dari `resources/views/apl01/pdf/form.blade.php`.
- Identitas LSP hanya memakai konfigurasi aplikasi; logo, alamat, dan nomor lisensi resmi tidak difabrikasi.
- PDF menampilkan data pendaftaran, data pribadi, pekerjaan, dokumen aktif, pernyataan, versi, status, dan kolom tanda tangan.
- Respons PDF memakai `Content-Type: application/pdf`, `Content-Disposition: inline`, `Cache-Control: private, no-store`, dan `X-Content-Type-Options: nosniff`.

## 4. Pengujian

Perintah:

```powershell
C:\laragon\bin\php\php-8.2.29\php.exe artisan test
```

Hasil aktual:

- **252 test lulus**, **1.553 assertion**, durasi 234,97 detik.
- Test APL-01: **25 test lulus**, **231 assertion**, durasi 36,00 detik.

Cakupan test APL-01:

- pembuatan formulir, relasi ke satu pendaftaran, prefill profil, penomoran, satu formulir aktif;
- penolakan pembuatan sebelum nomor pendaftaran tersedia dan oleh role/pemilik yang salah;
- validasi data pribadi, pekerjaan, tujuan, dan pernyataan;
- dokumen wajib, unggahan valid, penolakan format/ukuran, penyimpanan privat, checksum, versi, penggantian, dan penghapusan draf;
- pratinjau/unduh dokumen privat dan IDOR antar-Asesi;
- draf, pengajuan, penguncian setelah diajukan, revisi, pengajuan ulang;
- verifikasi, penandaan dokumen valid, penolakan dengan catatan wajib, transisi tidak valid;
- snapshot, versi formulir/pernyataan, riwayat pemeriksaan;
- permission seluruh role, isolasi Admin Mitra/TUK, filter/pencarian admin;
- pratinjau dan PDF, termasuk penolakan akses lintas Asesi;
- pengelolaan persyaratan per skema beserta audit.

Pint dijalankan pada file yang berubah. Tidak ada test yang gagal.

## 5. Dokumentasi

- `docs/sprint-reports/sprint-12-report.md`
- `docs/apl01/apl01-form.md`
- `docs/apl01/apl01-workflow.md`
- `docs/apl01/apl01-documents.md`
- `docs/apl01/apl01-requirements.md`
- `docs/apl01/apl01-permissions.md`
- `docs/apl01/apl01-pdf.md`
- `docs/apl01/apl01-data-dictionary.md`

## 6. Kendala dan Pekerjaan Lanjutan

- Docker CLI tidak tersedia; verifikasi container tidak dijalankan. Seluruh pengujian dijalankan terhadap PostgreSQL lokal.
- Template resmi, logo, alamat, nomor lisensi, daftar tujuan, status pekerjaan, dan teks pernyataan resmi LSP KOMSINDO belum tersedia. Nilai saat ini adalah placeholder konfigurabel dan **wajib dikonfirmasi ke LSP sebelum produksi**.
- Tanda tangan elektronik tersertifikasi belum termasuk; pernyataan hanya mencatat persetujuan, waktu, versi, dan pengguna.
- Email belum diaktifkan; notifikasi APL-01 hanya berupa notifikasi database.
- APL-02, penjadwalan, asesmen, keputusan, dan sertifikat berada di sprint berikutnya.
