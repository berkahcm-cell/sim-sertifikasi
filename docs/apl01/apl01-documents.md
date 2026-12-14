# Dokumen APL-01

## Format dan Batas

- Format default: PDF, JPG, JPEG, PNG (dapat dibatasi per persyaratan skema).
- Ukuran default maksimum: 5.120 KB (5 MB); dapat diatur per persyaratan.
- Validasi memakai `mimes` Laravel dan batas ukuran `max`, sehingga ekstensi dan MIME harus sesuai.
- File berbahaya seperti PHP ditolak.

## Penyimpanan Privat

- Disk: `local` (bukan `public`).
- Direktori: `apl01/{registration_id}/documents`.
- Metadata yang disimpan: nama asli, MIME, ukuran, checksum SHA-256, versi, status, pengunggah, dan waktu.
- File tidak dapat diakses langsung melalui URL publik. Pratinjau dan unduhan hanya melalui route terotorisasi.
- Respons unduhan memakai `Cache-Control: private, no-store` dan `X-Content-Type-Options: nosniff`.

## Versi dan Penggantian

- Mengunggah ulang persyaratan yang sama menandai dokumen lama `is_current = false` dan membuat versi baru.
- Versi dihitung dari `max(version) + 1` per pendaftaran dan persyaratan.
- Dokumen lama tetap disimpan untuk audit dan tidak dihapus otomatis.
- Dokumen hanya dapat diunggah/diganti/dihapus saat formulir `draft` atau `revision`.

## Status Dokumen

Mengikuti `DocumentStatus`: `pending`, `valid`, `invalid`, `needs_revision` (label dapat dilihat pada komponen status). Sejak Sprint 14, Admin LSP dapat memverifikasi setiap dokumen secara terpisah; catatan wajib untuk `invalid`/`needs_revision` dan setiap keputusan dicatat pada `document_verifications`. Saat formulir diverifikasi secara keseluruhan, seluruh dokumen aktif tetap ditandai `valid` dan dicatat pada `document_verifications`. Rincian alur ada pada [Verifikasi Dokumen APL-01](apl01-document-verification.md).

## Kelengkapan Pengajuan

Pengajuan memeriksa persyaratan aktif yang `is_required` untuk skema pendaftaran. Dokumen dianggap memenuhi bila ada dokumen aktif dengan status selain `invalid`/`needs_revision`. Persyaratan opsional tidak menghalangi pengajuan.

## Audit

Setiap unggah, ganti, dan hapus dokumen mencatat audit `apl01.document_uploaded` atau `apl01.document_deleted` pada formulir, termasuk nama berkas, persyaratan, dan versi. NIK dan data sensitif tidak ditulis mentah ke audit.
