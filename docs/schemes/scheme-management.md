# Manajemen Skema Sertifikasi

Dokumen ini menjelaskan modul Manajemen Skema Sertifikasi SIM-SERTI KOMSINDO (Sprint 09). Modul ini adalah sumber data skema untuk pendaftaran asesi dan proses sertifikasi pada sprint berikutnya.

## Ruang Lingkup

Termasuk:

- CRUD identitas skema sertifikasi (kode, nama, jenis, deskripsi, persyaratan, nomor dokumen, versi, masa berlaku, catatan internal);
- transisi status dengan validasi, alasan wajib, dan audit;
- riwayat versi imutabel;
- dokumen privat dengan unduhan terotorisasi;
- import skema beserta unit, elemen, dan KUK melalui CSV (skema baru dibuat berstatus `draft`, lihat panduan import unit kompetensi);
- tampilan daftar, detail, tambah, edit, dokumen, dan riwayat aktivitas;
- RBAC, policy, DataScope, dan audit.

Tidak termasuk:

- pengelolaan unit kompetensi penuh (Sprint 10);
- penjadwalan dan penugasan asesor;
- pengelolaan TUK;
- alur persetujuan Direktur yang tidak dinyatakan eksplisit pada PRD.

## Struktur Modul

| Komponen | Lokasi |
| --- | --- |
| Enum status | `app/Enums/SchemeStatus.php` |
| Enum jenis dokumen | `app/Enums/SchemeDocumentType.php` |
| Model | `app/Modules/SchemeManagement/Models/Scheme.php`, `SchemeVersion.php` |
| Service | `app/Modules/SchemeManagement/Services/SchemeManagementService.php`, `SchemeDocumentService.php` |
| Controller | `app/Modules/SchemeManagement/Http/Controllers/Scheme*.php` |
| Request | `app/Modules/SchemeManagement/Http/Requests/*Scheme*.php` |
| Policy | `app/Policies/SchemePolicy.php` |
| Route | `app/Modules/SchemeManagement/routes/web.php` |
| Tampilan | `resources/views/schemes/*`, `resources/views/components/scheme-status.blade.php` |
| Test | `tests/Feature/Scheme/SchemeManagementTest.php` |

## Route

| Method | URI | Nama | Permission |
| --- | --- | --- | --- |
| GET | `/schemes` | `schemes.index` | `schemes.view` |
| GET | `/schemes/create` | `schemes.create` | `schemes.create` |
| POST | `/schemes` | `schemes.store` | `schemes.create` |
| GET | `/schemes/{scheme}` | `schemes.show` | `schemes.view` |
| GET | `/schemes/{scheme}/edit` | `schemes.edit` | `schemes.update` |
| PUT | `/schemes/{scheme}` | `schemes.update` | `schemes.update` |
| PATCH | `/schemes/{scheme}/status` | `schemes.status` | `schemes.change_status` |
| DELETE | `/schemes/{scheme}` | `schemes.destroy` | `schemes.delete` |
| POST | `/schemes/{scheme}/versions` | `schemes.versions.store` | `schemes.manage_versions` |
| GET | `/schemes/{scheme}/documents` | `schemes.documents.index` | `schemes.view` |
| POST | `/schemes/{scheme}/documents` | `schemes.documents.store` | `schemes.manage_documents` |
| DELETE | `/schemes/{scheme}/documents/{document}` | `schemes.documents.destroy` | `schemes.manage_documents` |
| GET | `/schemes/{scheme}/documents/{document}/download` | `schemes.documents.download` | `schemes.view` |
| GET | `/schemes/{scheme}/activity` | `schemes.activity` | `schemes.view` |

Semua route memakai middleware `auth` dan permission. Controller tetap memanggil Gate/Policy dan DataScope sehingga perubahan ID pada URL tidak dapat memperluas akses.

## Hak Akses

| Role | Daftar/Detail | Buat/Ubah | Status | Dokumen | Versi | Arsip |
| --- | --- | --- | --- | --- | --- | --- |
| Superadmin | Semua | Ya | Ya | Ya | Ya | Ya, hanya tanpa riwayat/dependensi |
| Admin LSP | Semua | Ya | Ya | Ya | Ya | Tidak |
| Direktur | Semua | Tidak | Tidak | Lihat/unduh | Lihat | Tidak |
| Admin Mitra | Tidak | Tidak | Tidak | Tidak | Tidak | Tidak |
| Admin TUK | Tidak | Tidak | Tidak | Tidak | Tidak | Tidak |
| Asesor | Skema dengan kewenangan aktif | Tidak | Tidak | Lihat/unduh | Lihat | Tidak |
| Asesi | Skema aktif, terpublikasi, dan masih berlaku | Tidak | Tidak | Unduh bila berhak | Lihat | Tidak |

Catatan: Direktur tidak memiliki aksi persetujuan karena PRD tidak menyatakannya secara eksplisit. Bila SOP LSP mensyaratkan approval, permission dan transisi baru harus ditambahkan secara terpisah.

## Aturan Bisnis Penting

1. Skema baru selalu `draft`, `is_active = false`, dan `published_at = null`.
2. Kode skema dinormalisasi menjadi huruf besar dan unik.
3. Status hanya berubah melalui endpoint transisi resmi, bukan melalui form edit.
4. Aktivasi hanya dari `menunggu_verifikasi` atau status yang diizinkan, mencatat verifier dan waktu publikasi. Khusus Superadmin, skema `draft` dapat langsung diaktifkan tanpa melalui `menunggu_verifikasi`.
5. Skema dengan riwayat operasional (pendaftaran, jadwal asesmen, atau sertifikat) tidak boleh diubah identitasnya; gunakan versi baru.
6. Soft delete hanya untuk Superadmin dan hanya bila tidak ada riwayat operasional maupun dependensi referensi.
7. Dokumen selalu privat; tidak ada URL storage publik permanen.
8. Versi lama tidak ditimpa dan tetap dapat dibaca.
9. Semua aksi penting dicatat pada `audit_logs`.

## Dokumen Privat

- Disk: `local` (`storage/app/private`).
- Path: `schemes/{scheme_id}/documents/{random}.{ext}`.
- Metadata: `file_attachments` melalui relasi morph `attachable`.
- Jenis: `scheme_skema`, `scheme_penetapan`, `scheme_pendukung`, `scheme_revisi`.
- Batas ukuran default: 5120 KB (`SCHEME_DOCUMENT_MAX_KB`).
- MIME default: PDF, JPG/JPEG, PNG, DOC, DOCX (`SCHEME_DOCUMENT_MIMES`).
- Unduhan melewati route terotorisasi dan policy `downloadDocument`.

## Audit

Aksi yang dicatat:

- `scheme.created`
- `scheme.updated`
- `scheme.status_changed`
- `scheme.version_created`
- `scheme.document_uploaded`
- `scheme.document_replaced`
- `scheme.document_deleted`
- `scheme.archived`

Audit menyimpan aktor, waktu, ringkasan, nilai lama/baru yang relevan, dan konteks request tanpa menyimpan isi dokumen atau kredensial.

## Batasan dan Kesiapan Sprint Berikutnya

- `scheme_versions` sudah tersedia, tetapi tabel pendaftaran/asesmen belum memiliki `scheme_version_id`. Integrasi tersebut harus dilakukan saat sprint pendaftaran/asesmen agar rekaman baru merujuk versi yang tepat.
- Relasi skema–TUK belum dibuat.
- Unit kompetensi dan instrumen hanya dibaca untuk mencegah penghapusan skema yang masih dipakai.
- Data resmi skema (kode, nama, nomor penetapan, masa berlaku) wajib berasal dari dokumen LSP dan tidak diisi otomatis oleh aplikasi.
