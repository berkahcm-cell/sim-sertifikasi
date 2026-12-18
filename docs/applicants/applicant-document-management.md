# Manajemen Dokumen Asesi

## Prinsip

- Semua dokumen asesi disimpan pada disk privat `local` melalui tabel `file_attachments` (morph `Applicant`), bukan disk `public`.
- Tidak ada URL publik langsung. Unduhan hanya melalui route berotorisasi yang memeriksa Policy dan kepemilikan objek.
- Versi lama tidak dihapus; dokumen baru menonaktifkan versi sebelumnya dan menyimpan metadata versi.

## Jenis dan Batas

Jenis dokumen berasal dari `sim_serti.applicant_document_types`:

| Kode | Label |
| --- | --- |
| `ktp` | KTP |
| `pas_foto` | Pas Foto |
| `ijazah` | Ijazah |
| `cv` | Curriculum Vitae (CV) |
| `surat_pengalaman_kerja` | Surat Pengalaman Kerja |
| `sertifikat_pelatihan` | Sertifikat Pelatihan |
| `lainnya` | Dokumen Pendukung Lainnya |

Batas unggah:

- Ukuran umum: `applicant_document_max_kb` (default 5120 KB).
- Pas foto: `applicant_photo_max_kb` (default 2048 KB).
- Ekstensi: `applicant_document_mimes` (default `pdf,jpg,jpeg,png,doc,docx`).
- MIME yang mengandung `php`, `html`, `svg`, atau `javascript` selalu ditolak.

## Proses Unggah

1. Validasi jenis dokumen, ukuran, ekstensi, dan MIME.
2. Nama asli dibersihkan dari path, karakter kontrol, dan dipotong maksimal 240 karakter; nama penyimpanan memakai UUID + ekstensi sehingga tidak dapat ditebak/dieksekusi.
3. Berkas disimpan di `applicants/{applicant_id}/documents/{uuid}.{ext}` pada disk `local`; checksum SHA-256 dicatat.
4. Metadata menyimpan `version`, `is_current`, `verification_status` (`pending`/`verified`/`rejected`), `verification_notes`, `verified_by`, `verified_at`, dan catatan.
5. Versi lama untuk jenis yang sama diubah menjadi `is_current = false`, diberi `superseded_by` dan `superseded_at`.
6. Khusus `pas_foto`, `applicants.photo_path` diperbarui ke path versi aktif.
7. Audit `applicant.document_uploaded` mencatat jenis, versi, nama asli, ukuran, dan MIME.

## Hak Akses

| Aksi | Admin (`/admin/asesi/...`) | Portal Asesi |
| --- | --- | --- |
| Unggah | `applicants.manage_documents` + `manageDocumentsAsAdmin` + scope | `applicants.manage_documents` + `manageDocuments` pada asesi sendiri |
| Arsipkan | idem | idem |
| Verifikasi | idem (status `pending/verified/rejected`, catatan) | tidak tersedia |
| Unduh | `applicants.view` + scope | `applicants.view` + pemilik |

`manageDocumentsAsAdmin` membatasi rute admin hanya untuk Superadmin, Admin LSP, dan Admin Mitra. Dengan demikian Asesi yang memiliki `applicants.manage_documents` untuk portal tidak dapat memanggil endpoint unggah/arsip/verifikasi admin.

## Unduhan Aman

- Controller memuat dokumen melalui relasi `$applicant->documents()` sehingga dokumen milik asesi lain tidak dapat diakses lewat URL (404).
- Respons memakai `Storage::disk('local')->download($path, $original_name)`; tidak ada redirect ke URL publik.
- Setiap unduhan dicatat sebagai `applicant.document_downloaded`.
- Berkas yang hilang dari disk menghasilkan respons 404, bukan error 500.

## Persyaratan Dokumen per Skema

Kebutuhan dokumen khusus skema/APL-01 tetap berada pada modul APL-01. Sprint 11A hanya menyediakan master dokumen pendukung; tidak menggandakan aturan formulir APL-01.

## Audit dan Retensi

- Unggah, arsip, verifikasi, dan unduh tercatat di `audit_logs`.
- Arsip tidak menghapus berkas fisik; metadata menandai arsip dan versi lama tetap dapat ditelusuri.
- Penghapusan permanen belum disediakan agar jejak audit dan versi dokumen tetap utuh.
