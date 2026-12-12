# Laporan Sprint 13 - Formulir APL-02 (Asesmen Mandiri)

**Tanggal:** 12 Desember 2026
**Versi aplikasi:** `1.0.0-sprint13`
**Status:** Selesai dan lulus pengujian PostgreSQL.

## 1. Tujuan Sprint

Membangun formulir **APL-02 Asesmen Mandiri** yang terhubung ke satu pendaftaran dan satu formulir APL-01 terverifikasi, meliputi:

- hierarki tampilan Skema → Unit Kompetensi → Elemen → KUK;
- jawaban mandiri Asesi berupa K/BK, deskripsi bukti, referensi pengalaman, catatan, dan dokumen pendukung;
- penyimpanan draf bertahap per unit/KUK, validasi backend, dan pencegahan duplikasi jawaban;
- pengajuan, penguncian setelah diajukan, revisi resmi, dan pengajuan ulang;
- unggah bukti privat dengan validasi format/ukuran/MIME;
- pratinjau dan PDF hanya untuk data yang sudah diajukan;
- dashboard Asesi dan monitoring Admin LSP;
- audit, notifikasi, RBAC, dan pengujian menyeluruh.

Sprint ini **tidak** menetapkan keputusan kompetensi final, tidak membuat hasil asesmen, keputusan sertifikasi, atau sertifikat. Status `accepted` hanya berarti formulir diterima secara administratif.

## 2. Temuan Audit Sprint 01-12

| Area | Temuan | Tindakan |
| --- | --- | --- |
| Tabel APL-02 | `apl02_forms` dan `apl02_answers` sudah ada sejak Sprint 02. | Reuse; migration aditif tanpa membuat ulang tabel. |
| Hierarki skema | `schemes` → `competency_units` → `competency_elements` → `performance_criteria` tersedia. | Reuse; APL-02 membaca hierarki langsung dari skema pendaftaran. |
| Lampiran | `FileAttachment` polimorfik, disk `local` privat, checksum, dan unduhan terotorisasi sudah dipakai modul lain. | Reuse; bukti APL-02 dilampirkan ke `Apl02Answer`, bukan tabel baru. |
| Status | `FormStatus` dipakai APL-01 dan tidak memiliki `resubmitted`/`accepted`. | Enum khusus `Apl02Status` agar alur tidak saling mengganggu. |
| Audit/notifikasi | `AuditLogService` dan `notifications` tersedia. | Dipakai untuk seluruh perubahan status, jawaban, dan bukti. |
| RBAC | Permission granular, policy, dan `DataScope` tersedia. | Menambah sepuluh permission APL-02, policy, dan scope. |
| PDF | Dompdf sudah dipakai APL-01. | Reuse Dompdf; render hanya dari snapshot pengajuan. |
| Template resmi | Template/teks resmi APL-02 LSP KOMSINDO, logo, alamat, dan lisensi tidak tersedia. | Struktur, K/BK, pernyataan, format nomor, dan aturan bukti dibuat konfigurabel. |
| Docker | Docker CLI tidak tersedia di lingkungan ini. | Pengujian dijalankan dengan PHP lokal dan PostgreSQL; verifikasi container belum dilakukan. |

Tidak ada tabel, model, route, atau service duplikat. Database pengembangan **tidak** di-`migrate:fresh`.

## 3. Hasil Implementasi

### 3.1 Migration dan Tabel

Migration aditif `2026_12_13_000002_add_apl02_workflow_fields`:

**`apl02_forms`**

- `applicant_id` → `applicants`, `apl01_form_id` → `apl01_forms`;
- `form_number` unik, `scheme_id`, `scheme_version_id`, `form_version`;
- `started_at`, `snapshot` (jsonb);
- `created_by`, `updated_by`;
- index untuk applicant, APL-01, skema, versi skema, dan pembuat/pengubah.

**`apl02_answers`**

- `evidence_description`, `experience_reference`, `applicant_notes`.

Migration melakukan backfill ringan untuk formulir lama (applicant, skema, versi skema, APL-01, dan nomor) tanpa menghapus data. Migration sudah dijalankan pada database pengembangan dengan `artisan migrate`.

### 3.2 Enum, Model, dan Relasi

- `Apl02Status`: `draft`, `submitted`, `under_review`, `revision`, `resubmitted`, `accepted`, `rejected`; helper `allowedTransitions()`, `canTransitionTo()`, `isEditableByApplicant()`, `requiresReason()`, `isFinal()`, `isAccepted()`, `isSubmitted()`, `workflowOptions()`, `options()`, `values()`.
- `Apl02Form`: relasi `registration`, `applicant`, `apl01Form`, `scheme`, `schemeVersion`, `reviewer`, `creator`, `updater`, `answers`, `competencyUnits`, `auditLogs`; scope `search` dan `withStatus`; helper `displayNumber()`, `maskedNik()`, `selfAssessmentOptions()`, `selfAssessmentLabel()`, `statementText()`, `isEditableByApplicant()`, `canBeSubmitted()`, `isSubmitted()`.
- `Apl02Answer`: field baru dan relasi `apl02Form`, `unit`, `element`, `performanceCriterion`, `attachments` (morph ke `FileAttachment`).
- `Registration::apl02Form()` dan relasi pendaftaran lain tetap dipakai.

### 3.3 Service dan Alur Bisnis

- `Apl02NumberGenerator`: nomor APL-02 unik dan aman terhadap request bersamaan; format konfigurabel dengan token `{prefix}`, `{org}`, `{year}`, `{month}`, `{day}`, dan `{sequence}` di akhir; advisory lock PostgreSQL per-prefix dan retry unique constraint.
- `Apl02Service`:
  - membuat formulir hanya untuk pendaftaran bernomor, tidak berstatus draf/ditarik/ditolak, dan APL-01 sudah terverifikasi;
  - menyimpan jawaban per KUK dengan `updateOrCreate` sehingga duplikasi tidak terjadi;
  - menolak KUK yang bukan milik skema pendaftaran;
  - memvalidasi seluruh KUK sebelum pengajuan;
  - membuat snapshot imutabel saat pengajuan;
  - mengubah status dengan validasi transisi dan catatan wajib untuk revisi/penolakan;
  - mengunggah/menghapus bukti hanya saat `draft` atau `revision`;
  - menghitung progres per unit dan keseluruhan;
  - mencatat audit dan notifikasi database.
- `Apl02PdfService`: merender PDF A4 dari snapshot; menolak formulir yang belum diajukan.

### 3.4 Route dan Halaman

**Asesi** (`role:asesi`):

- `GET /asesi/apl02` — daftar formulir dan progres;
- `GET /asesi/pendaftaran/{registration}/apl02` — detail formulir;
- `POST /asesi/pendaftaran/{registration}/apl02` — buat formulir;
- `GET .../apl02/isi` — form asesmen mandiri;
- `PUT .../apl02` — simpan draf;
- `POST .../apl02/ajukan` — ajukan;
- `GET .../apl02/pratinjau` — pratinjau;
- `GET .../apl02/pdf` — PDF;
- `POST/DELETE .../apl02/jawaban/{answer}/bukti` — unggah/hapus bukti;
- `GET .../apl02/bukti/{attachment}/pratinjau|unduh` — akses bukti.

**Admin LSP** (`permission:apl02.view` / `apl02.review`):

- `GET /apl02` — monitoring dengan pencarian dan filter;
- `GET /apl02/{apl02Form}` — detail pemeriksaan;
- `PATCH /apl02/{apl02Form}/status` — transisi status;
- `GET /apl02/{apl02Form}/pdf` — cetak;
- `GET /apl02/{apl02Form}/bukti/{attachment}/pratinjau|unduh` — akses bukti.

### 3.5 Permission dan Role

Permission baru: `apl02.view`, `apl02.create`, `apl02.update`, `apl02.submit`, `apl02.review`, `apl02.request_revision`, `apl02.accept`, `apl02.reject`, `apl02.download`, `apl02.print`.

| Role | Hak APL-02 |
| --- | --- |
| Superadmin | Seluruh permission |
| Admin LSP | view, review, request_revision, accept, reject, download, print |
| Direktur | view, download, print (baca-saja) |
| Admin Mitra | view, download, print; dibatasi Mitra-nya |
| Admin TUK | view, download, print; dibatasi TUK-nya |
| Asesor | view, download, print; hanya jika terhubung penugasan |
| Asesi | view, create, update, submit, download, print; hanya data sendiri |

`Apl02FormPolicy` memeriksa permission, `DataScope`, kepemilikan, dan status editabel. `DataScope::apl02Forms()` membatasi Superadmin/Admin LSP secara penuh; Admin Mitra, Admin TUK, Asesor, dan Asesi sesuai relasi masing-masing.

### 3.6 Bukti Pendukung

- Memakai `FileAttachment` polimorfik dengan kategori `apl02_evidence`, disk `local`, `is_private = true`, checksum SHA-256, dan metadata `apl02_form_id` serta `performance_criteria_id`.
- Format dan ukuran mengikuti `sim_serti.apl02_evidence_mimes` dan `apl02_evidence_max_kb` (default: `pdf,jpg,jpeg,png,doc,docx`, 5 MB).
- Bukti tidak wajib per KUK kecuali `apl02_evidence_required = true`.
- Pratinjau/unduh selalu melalui route terotorisasi; tidak ada akses langsung ke storage.
- Bukti dapat diganti/dihapus saat `draft` atau `revision`; setelah diajukan terkunci.

### 3.7 PDF

- Hanya tersedia untuk formulir yang sudah diajukan/diterima/ditolak (data final).
- Menggunakan snapshot pengajuan sehingga perubahan data setelah pengajuan tidak mengubah isi dokumen.
- Memuat identitas LSP dari konfigurasi aplikasi saja; **tidak** menambahkan logo, alamat, atau nomor lisensi yang belum tersedia.
- Menyatakan secara eksplisit bahwa hasil adalah asesmen mandiri Asesi dan bukan keputusan kompetensi final.

## 4. Hasil Pengujian

Perintah:

```powershell
C:\laragon\bin\php\php-8.2.29\php.exe artisan test
```

Hasil akhir: **272 passed (1.739 assertions)**.

Rincian APL-02:

```powershell
C:\laragon\bin\php\php-8.2.29\php.exe artisan test tests/Feature/Apl02/Apl02FormTest.php
```

Hasil: **20 passed (176 assertions)**, mencakup:

1. pembuatan formulir terkait pendaftaran/APL-01 terverifikasi dan relasi skema/versi;
2. penolakan pembuatan tanpa APL-01 terverifikasi/pendaftaran layak;
3. IDOR antar-Asesi;
4. tampilan unit, elemen, dan KUK yang benar;
5. simpan K/BK sebagai draf tanpa mengubah nomor;
6. pencegahan jawaban duplikat;
7. penolakan KUK di luar skema;
8. kewajiban seluruh KUK saat pengajuan dan snapshot;
9. penguncian setelah pengajuan;
10. revisi dan pengajuan ulang;
11. penerimaan administratif tanpa keputusan kompetensi;
12. unggah bukti privat dan penolakan file tidak valid;
13. otorisasi pratinjau/unduh bukti dan larangan lintas formulir;
14. keunikan nomor APL-02;
15. pembatasan monitoring Admin Mitra/TUK;
16. matriks permission tiap role;
17. penolakan transisi oleh Admin Mitra;
18. PDF hanya setelah pengajuan dan sesuai snapshot;
19. penyimpanan draf sebagian lalu dilanjutkan;
20. audit tanpa NIK lengkap.

Pengujian regresi APL-01 tetap lulus. Pengujian dashboard juga diperbarui karena factory APL-02 kini memakai `Apl02Status`.

## 5. Dokumentasi

- `docs/apl02/apl02-form-management.md`
- `docs/apl02/apl02-data-dictionary.md`
- `docs/apl02/apl02-workflow.md`
- `docs/apl02/apl02-self-assessment-guide.md`
- `docs/apl02/apl02-evidence-management.md`
- `docs/apl02/apl02-pdf-template.md`
- `docs/apl02/apl02-permission-matrix.md`

## 6. Kendala dan Catatan

1. **Docker tidak tersedia** di lingkungan pengembangan ini. Seluruh pengujian memakai PHP lokal dan PostgreSQL; verifikasi container Compose belum dijalankan.
2. **Template resmi APL-02 LSP KOMSINDO belum tersedia.** Judul, pernyataan, pilihan K/BK, format nomor, dan aturan bukti masih berupa nilai konfigurabel di `config/sim_serti.php`. Nilai tersebut harus dikonfirmasi ke LSP sebelum produksi.
3. **Logo/alamat/lisensi LSP tidak ditambahkan** ke PDF sampai aset resmi tersedia.
4. Formulir APL-02 **tidak** membuat keputusan kompetensi. Keputusan tetap berada pada modul asesmen/keputusan yang akan datang.
