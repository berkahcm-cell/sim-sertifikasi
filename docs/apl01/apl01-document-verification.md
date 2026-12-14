# Verifikasi Dokumen APL-01

Panduan ini menjelaskan verifikasi administrasi per dokumen pada formulir APL-01 (Sprint 14).

## Tujuan

Admin LSP dapat memeriksa setiap dokumen persyaratan secara terpisah sebelum mengambil keputusan atas formulir. Hasil verifikasi disimpan sebagai riwayat dan dapat dibaca Asesi.

## Status Dokumen

| Status | Label | Dipilih Admin | Catatan |
| --- | --- | --- | --- |
| `pending` | Menunggu Verifikasi | Tidak | Status awal setiap unggahan baru. |
| `valid` | Valid | Ya | Dokumen sesuai. Catatan opsional. |
| `invalid` | Tidak Valid | Ya | Catatan wajib. |
| `needs_revision` | Perlu Perbaikan | Ya | Catatan wajib. |

## Alur

1. Asesi mengunggah dokumen persyaratan pada formulir APL-01.
2. Asesi mengajukan formulir (`submitted`).
3. Admin LSP membuka detail APL-01 dan memeriksa setiap dokumen pada kartu **Verifikasi Dokumen**.
4. Admin memilih status dan mengisi catatan bila perlu.
5. Sistem menyimpan `document_verifications`, memperbarui status dokumen, dan mencatat audit `apl01.document_verified`.
6. Bila dokumen ditandai `invalid` atau `needs_revision` saat formulir masih `submitted`/`under_review`:
   - formulir otomatis menjadi `revision`;
   - `review_notes` formulir diisi ringkasan dokumen dan catatan;
   - riwayat `apl01_verifications` dan audit `apl01.status_changed` dibuat;
   - Asesi menerima notifikasi revisi dan notifikasi dokumen.
7. Asesi memperbaiki data/dokumen lalu mengajukan ulang.
8. Bila formulir sudah `revision`, verifikasi dokumen berikutnya hanya memperbarui status dokumen dan tidak mengubah status formulir lagi.

## Aturan Penting

- Verifikasi dokumen hanya dapat dilakukan saat formulir berstatus `submitted`, `under_review`, atau `revision`.
- Formulir `draft`, `verified`, atau `rejected` tidak dapat menerima verifikasi dokumen.
- Status `pending` tidak dapat dipilih admin.
- Dokumen harus berasal dari formulir yang sedang diperiksa; ID dokumen dari formulir lain menghasilkan 404.
- Hanya Admin LSP/Superadmin dengan permission `apl01.verify` yang dapat memverifikasi.
- Verifikasi yang memicu revisi otomatis juga memerlukan permission `apl01.request_revision`.
- DataScope Mitra/TUK tetap berlaku seperti pada pemeriksaan APL-01 lainnya.

## Unggah Ulang dan Versioning

- Setelah formulir menjadi `revision`, Asesi dapat mengunggah dokumen pengganti.
- Unggahan baru menaikkan `version`, menandai versi lama `is_current = false`, dan memberi status `pending` pada versi baru.
- Versi lama tidak dihapus sehingga riwayat dan audit tetap utuh.
- Catatan verifikasi terakhir ditampilkan pada halaman detail dan halaman pengisian APL-01 milik Asesi.

## Audit dan Notifikasi

| Aksi | Entitas | Keterangan |
| --- | --- | --- |
| `apl01.document_verified` | Dokumen | Status lama/baru, catatan, dan ID verifikasi. |
| `apl01.status_changed` | Formulir | Hanya saat revisi otomatis dipicu. |
| `apl01.document_invalid` | Dokumen | Notifikasi Asesi untuk dokumen tidak valid. |
| `apl01.document_needs_revision` | Dokumen | Notifikasi Asesi untuk dokumen perlu perbaikan. |
| `apl01.revision` | Formulir | Notifikasi revisi formulir. |

## Pengujian

`tests/Feature/Apl01/DocumentVerificationTest.php` mencakup hak akses, catatan wajib, audit, notifikasi, revisi otomatis, unggah ulang/versioning, IDOR dokumen, dan tampilan admin.
