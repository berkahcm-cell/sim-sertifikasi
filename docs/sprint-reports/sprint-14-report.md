# Laporan Sprint 14 - Verifikasi Administrasi Dokumen APL-01

**Tanggal:** 14 Desember 2026
**Versi aplikasi:** `1.0.0-sprint14`
**Status:** Selesai dan lulus pengujian PostgreSQL.

## 1. Tujuan Sprint

Menambahkan mekanisme **verifikasi administrasi per dokumen** pada formulir APL-01, meliputi:

- pemeriksaan setiap dokumen persyaratan secara terpisah, bukan hanya satu keputusan formulir;
- status dokumen `valid`, `invalid`, dan `needs_revision` dengan catatan wajib untuk dua status terakhir;
- riwayat verifikasi dokumen yang append-only pada `document_verifications`;
- permintaan revisi otomatis ketika dokumen aktif ditandai tidak valid/perlu perbaikan saat formulir masih `submitted` atau `under_review`;
- notifikasi database kepada Asesi;
- tampilan catatan verifikasi terakhir kepada Asesi pada halaman detail dan halaman pengisian;
- pengunggahan ulang dokumen oleh Asesi dengan versi baru, tanpa menghapus versi lama;
- audit trail, RBAC, dan pengujian regresi;
- checklist verifikasi administrasi menyeluruh pada pendaftaran (identitas, APL-01, APL-02, dokumen, skema/TUK) sebagai gerbang sebelum penjadwalan;
- keputusan administrasi terpadu: setujui kelengkapan, kembalikan untuk perbaikan, atau tolak dengan alasan terdokumentasi.

Sprint ini tetap **tidak** menetapkan keputusan kompetensi final. Verifikasi dokumen hanya bersifat administratif.

## 2. Temuan Audit Sprint 01-13

| Area | Temuan | Tindakan |
| --- | --- | --- |
| Tabel verifikasi | `document_verifications` sudah dibuat sejak Sprint 02 dengan field `apl01_document_id`, `verified_by`, `status`, `notes`, `verified_at`. | Reuse; tidak ada migration baru dan tidak ada tabel duplikat. |
| Model | `DocumentVerification` dan relasi `Apl01Document::verifications()` serta `latestVerification()` sudah tersedia. | Reuse; menambah service/controller/UI yang memakainya. |
| Status dokumen | Enum `DocumentStatus` sudah memiliki `pending`, `valid`, `invalid`, `needs_revision` beserta label dan badge. | Reuse; `pending` tidak dapat dipilih admin karena hanya status awal unggahan. |
| Versi dokumen | `Apl01Service::storeDocument` sudah menonaktifkan versi lama, menaikkan `version`, dan menyimpan checksum. | Reuse; Asesi mengunggah ulang melalui alur yang sama saat formulir `revision`. |
| Transisi formulir | `submitted -> revision` dan `under_review -> revision` sudah diizinkan; `verified`/`rejected` final. | Reuse; revisi otomatis hanya dipicu pada dua status awal tersebut. |
| Audit/notifikasi | `AuditLogService` dan tabel `notifications` tersedia. | Dipakai untuk verifikasi dokumen, revisi otomatis, dan notifikasi Asesi. |
| RBAC | Permission `apl01.verify` dan `apl01.request_revision` sudah ada. | Reuse; menambah policy `verifyDocument` yang mendelegasikan ke `verify`. |
| Docker | Docker CLI tidak tersedia di lingkungan ini. | Pengujian dijalankan dengan PHP lokal dan PostgreSQL; verifikasi container belum dilakukan. |

## 3. Hasil Implementasi

### 3.1 Database

Tidak ada migration baru. Sprint 14 memakai struktur yang sudah ada:

- `document_verifications` menyimpan setiap keputusan verifikasi dokumen (riwayat tidak ditimpa);
- `apl01_documents.status` menyimpan status terkini dokumen aktif maupun versi lama;
- `apl01_verifications` mencatat revisi otomatis pada level formulir;
- `audit_logs` mencatat aksi `apl01.document_verified` dan `apl01.status_changed`;
- `notifications` mencatat notifikasi `apl01.document_invalid`, `apl01.document_needs_revision`, dan `apl01.revision`.

### 3.2 Service dan Aturan Bisnis

`DocumentVerificationService`:

- hanya menerima status `valid`, `invalid`, atau `needs_revision`;
- mewajibkan catatan untuk `invalid` dan `needs_revision`;
- memastikan dokumen benar-benar milik formulir APL-01 yang sedang diperiksa;
- hanya mengizinkan verifikasi saat formulir berstatus `submitted`, `under_review`, atau `revision`;
- mengunci baris formulir dan dokumen dengan `lockForUpdate()` agar aman terhadap request bersamaan;
- memperbarui `apl01_documents.status` dan membuat baris `document_verifications`;
- mencatat audit `apl01.document_verified`;
- jika dokumen ditandai `invalid`/`needs_revision` saat formulir `submitted` atau `under_review`:
  - mengubah formulir menjadi `revision`;
  - mengisi `reviewed_at`, `reviewed_by`, dan `review_notes` dengan konteks dokumen;
  - mencatat `apl01_verifications` dan audit `apl01.status_changed`;
  - mengirim notifikasi revisi dan notifikasi dokumen kepada Asesi;
- jika formulir sudah `revision`, verifikasi dokumen tidak mengubah status formulir lagi.

### 3.3 Route, Controller, dan Policy

- `PATCH /apl01/{apl01Form}/dokumen/{document}/verifikasi` dengan nama `apl01.documents.verify`.
- Route berada pada middleware `auth` + `permission:apl01.verify`.
- `Apl01AdminController::verifyDocument()` memakai `VerifyApl01DocumentRequest`, `Apl01FormPolicy::verifyDocument`, dan memeriksa `requestRevision` bila verifikasi memicu revisi otomatis.
- `Apl01FormPolicy::verifyDocument()` mendelegasikan ke `Apl01FormPolicy::verify()` sehingga scope Mitra/TUK dan role tetap berlaku.

### 3.4 UI

**Admin LSP - detail APL-01**

- Tabel dokumen menampilkan status terkini, waktu verifikasi, verifier, dan catatan terakhir.
- Kartu **Verifikasi Dokumen** muncul untuk formulir `submitted`, `under_review`, atau `revision`.
- Setiap dokumen aktif memiliki form status + catatan dan tombol simpan sendiri.
- Riwayat pemeriksaan formulir tetap tersedia.

**Asesi - detail dan form APL-01**

- Status dokumen dan catatan verifikasi terakhir ditampilkan pada daftar persyaratan.
- Halaman pengisian menampilkan catatan verifikasi per dokumen agar Asesi mengetahui berkas mana yang harus diperbaiki.
- Setelah formulir menjadi `revision`, Asesi dapat mengunggah ulang dokumen; versi baru berstatus `pending` dan versi lama tetap tersimpan sebagai riwayat.

### 3.5 Checklist dan Keputusan Administrasi Pendaftaran

Selain verifikasi per dokumen, Sprint 14 menambahkan gerbang administrasi pada detail pendaftaran:

- `AdministrativeVerificationService` menyusun checklist lima komponen:
  1. **Identitas Asesi** - profil lengkap sesuai field wajib.
  2. **Formulir APL-01** - harus berstatus `verified`.
  3. **Formulir APL-02** - harus berstatus `accepted` (diterima administratif).
  4. **Dokumen Persyaratan** - seluruh persyaratan wajib memiliki dokumen aktif berstatus `valid`.
  5. **Kesesuaian Skema dan TUK** - skema published/aktif, Mitra aktif, TUK aktif, dan TUK terhubung ke Mitra pendaftaran.
- Status setiap item: `pass` (lengkap), `pending` (menunggu), atau `fail` (belum).
- `PATCH /pendaftaran/{registration}/administrasi` menerima keputusan `approve`, `revision`, atau `reject`.
- Persetujuan hanya dapat dilakukan bila seluruh checklist berstatus `pass`; jika belum, sistem menolak dengan daftar penghambat.
- Permintaan revisi dan penolakan mewajibkan catatan.
- Keputusan memakai transisi status resmi `RegistrationService`, sehingga riwayat status, notifikasi, dan audit tetap konsisten.
- Audit tambahan `registration.administrative_verification` menyimpan keputusan dan snapshot status checklist.
- Panel **Verifikasi Administrasi** dan **Keputusan Administrasi** ditampilkan pada halaman detail pendaftaran. Opsi `Terverifikasi` pada form status generik disembunyikan agar persetujuan melalui panel resmi.
- Modul ini tetap tidak membuat keputusan kompetensi.

## 4. Pengujian

File baru: `tests/Feature/Apl01/DocumentVerificationTest.php` dan `tests/Feature/Registration/AdministrativeVerificationTest.php`.

Skenario verifikasi dokumen:

1. Admin dapat menandai dokumen valid, tercatat di `document_verifications` dan audit.
2. Catatan wajib untuk status `invalid` dan `needs_revision`.
3. Dokumen invalid otomatis meminta revisi formulir, mencatat riwayat, audit, dan notifikasi.
4. Verifikasi ditolak saat formulir masih `draft`.
5. Verifikasi valid saat formulir `revision` tidak mengubah status formulir.
6. Asesi dapat mengunggah ulang setelah revisi; versi bertambah dan versi lama tidak dihapus.
7. Dokumen milik formulir lain tidak dapat diverifikasi (404).
8. Role dan scope yang tidak berhak ditolak (403).
9. Halaman admin menampilkan kontrol verifikasi dan riwayat catatan.

Skenario verifikasi administrasi pendaftaran:

1. Checklist dan panel keputusan tampil pada detail pendaftaran.
2. Persetujuan ditolak saat checklist belum lengkap.
3. Persetujuan berhasil saat identitas, APL-01, APL-02, dokumen, serta skema/TUK lengkap.
4. Persetujuan ditolak saat dokumen wajib belum valid.
5. Persetujuan ditolak saat skema/TUK tidak aktif.
6. Revisi dan penolakan mewajibkan catatan serta tercatat pada status historis.
7. Keputusan hanya tersedia pada status `submitted`/`under_review`.
8. Role tanpa kewenangan verifikasi ditolak.

**Hasil:**

- Test Sprint 14: **18 passed (147 assertions)**.
- Full suite PostgreSQL: **290 passed (1.886 assertions)**.
- `vendor/bin/pint --dirty`: berhasil.
- `php artisan view:cache`: seluruh template Blade berhasil dikompilasi.

## 5. Acceptance Criteria

| Kriteria | Status |
| --- | --- |
| Setiap dokumen APL-01 dapat diverifikasi terpisah | Terpenuhi |
| Status dokumen `valid`/`invalid`/`needs_revision` tersimpan dan berbadge | Terpenuhi |
| Catatan wajib untuk `invalid` dan `needs_revision` | Terpenuhi |
| Riwayat verifikasi tidak menimpa keputusan sebelumnya | Terpenuhi |
| Revisi otomatis saat dokumen bermasalah pada formulir `submitted`/`under_review` | Terpenuhi |
| Asesi mendapat notifikasi dan melihat catatan per dokumen | Terpenuhi |
| Asesi dapat mengunggah ulang dengan versi baru | Terpenuhi |
| Otentikasi, role, permission, dan scope Mitra/TUK tetap berlaku | Terpenuhi |
| Audit trail tersedia | Terpenuhi |
| Checklist identitas, APL-01, APL-02, dokumen, dan skema/TUK tersedia | Terpenuhi |
| Persetujuan administrasi hanya mungkin saat checklist lengkap | Terpenuhi |
| Revisi/penolakan administrasi mewajibkan alasan terdokumentasi | Terpenuhi |
| Sprint 01-13 tidak mengalami regresi | Terpenuhi (290 test lulus) |

## 6. Dokumentasi

- [Panduan Verifikasi Dokumen APL-01](../apl01/apl01-document-verification.md)
- [Panduan Verifikasi Administrasi Pendaftaran](../registration/administrative-verification.md)
- [Dokumen APL-01](../apl01/apl01-documents.md)
- [Alur Kerja APL-01](../apl01/apl01-workflow.md)
- [Hak Akses APL-01](../apl01/apl01-permissions.md)

## 7. Catatan dan Batasan

- Verifikasi dokumen belum menjadi keputusan kompetensi dan tidak mengubah status pendaftaran.
- Verifikasi formulir secara keseluruhan (aksi lama) tetap menandai seluruh dokumen aktif valid; admin dapat menggunakan verifikasi per dokumen untuk pemeriksaan yang lebih rinci sebelum memutuskan status formulir.
- Template/teks resmi APL-01 dan APL-02, logo, alamat, serta lisensi LSP masih menunggu konfirmasi LSP KOMSINDO.
- Verifikasi runtime Docker belum dapat dilakukan pada lingkungan pengembangan ini.
