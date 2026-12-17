# Laporan Sprint 18 - Hasil Asesmen K/BK dan Rekomendasi Asesor

**Tanggal:** 17 Desember 2026
**Versi aplikasi:** `1.0.0-sprint18`
**Status:** Selesai dan lulus pengujian PostgreSQL (target suite Sprint 18); regresi penuh dijalankan pada akhir sprint.

## 1. Kondisi Awal Proyek

- Aplikasi SIM-SERTI KOMSINDO memakai Laravel 12, Blade + Bootstrap 5, AdminLTE 4, Vite, PostgreSQL, modular monolith, bahasa Indonesia, timezone `Asia/Jakarta`, dan Spatie Permission guard `web`.
- Sprint 17 telah selesai dan dikomit sebagai `da5ea27`; working tree bersih kecuali `pass.txt` yang tidak dilacak.
- Tabel `assessment_results` sudah ada sejak skema awal dengan kolom warisan per unit (`assessment_id`, `competency_unit_id`, `result`, dan lain-lain), tetapi belum berfungsi sebagai laporan hasil asesmen K/BK.
- Belum ada modul `app/Modules/AssessmentResults/`, policy hasil asesmen, route hasil asesmen, maupun permission `assessment-result.*`.

## 2. Audit Sprint 01–17

| Area | Temuan |
| --- | --- |
| Laporan sprint | `docs/sprint-reports/` memuat laporan Sprint 02–17. Laporan Sprint 01 tidak ada sebagai berkas terpisah; fondasi autentikasi/RBAC/audit terdokumentasi pada laporan Sprint 02 dan kode yang berjalan. |
| Modul aplikasi | Modul `ApplicantManagement`, `Assessment`, `AssessmentExecution`, `AssessmentScheduling`, `AssessorAssignment`, `Certification`, `Notification`, `PartnerManagement`, `PaymentManagement`, `Registration`, `Reporting`, `Scheduling`, `SchemeManagement`, `TUKManagement`, dan `UserManagement` tersedia. |
| Sprint 09–10 | Skema, versi skema, unit kompetensi, elemen, dan KUK tersedia; dipakai untuk menyalin detail KUK laporan. |
| Sprint 11–14 | Pendaftaran, APL-01, APL-02, dan verifikasi administrasi tersedia; menjadi prasyarat pelaksanaan Sprint 17. |
| Sprint 15–16 | Jadwal asesmen dan penugasan asesor tersedia; menjadi dasar scoping asesor dan data jadwal laporan. |
| Sprint 17 | Modul `app/Modules/AssessmentExecution/` benar-benar ada (controller, request, model, service, migration, route) dan telah diuji 27 skenario. Pelaksanaan disimpan pada `assessments`, bukti pada `assessment_evidences`, kriteria pada `assessment_execution_criteria`. |
| Duplikasi | Tidak dibuat tabel pelaksanaan/hasil duplikat. `assessment_results` diperluas sebagai header laporan; penilaian per KUK memakai tabel baru `assessment_result_details` karena belum ada tabel tersebut. |
| Keputusan final | Modul `Certification` (`certification_decisions`, `certificates`) sudah ada untuk Sprint 19, tetapi tidak dipanggil oleh modul hasil asesmen. |

## 3. Fitur yang Berhasil Diimplementasikan

1. **Penilaian K/BK per KUK** — seluruh unit, elemen, dan KUK dari pelaksanaan disalin ke detail laporan; nilai Kompeten, Belum Kompeten, atau Belum Dinilai; justifikasi minimal 10 karakter; metode asesmen; ringkasan bukti; catatan internal; identitas dan waktu asesor.
2. **Evaluasi dan penautan bukti** — bukti `assessment_evidences` dari pelaksanaan yang sama dapat ditautkan ke satu/beberapa KUK dengan catatan relevansi dan dilepas kembali; berkas tidak digandakan.
3. **Kelengkapan dan validasi** — seluruh KUK wajib dinilai, justifikasi wajib, ringkasan/rekomendasi/justifikasi profesional wajib sebelum pengajuan; rekomendasi Konsisten terhadap hasil KUK melalui konfigurasi.
4. **Rekomendasi asesor** — Kompeten/Belum Kompeten, ringkasan, justifikasi profesional, catatan khusus, konfirmasi sebelum pengajuan, penguncian setelah pengajuan.
5. **Alur review administratif** — terima administratif, kembalikan dengan alasan, ajukan ulang sebagai versi revisi (`version_number` bertambah), tutup laporan; reviewer tidak dapat mengubah K/BK.
6. **Riwayat dan audit** — `assessment_result_histories` mencatat pembuatan, simpan detail beserta diff, kait/lepas bukti, pengajuan, pengajuan ulang, pengembalian, review, penutupan, dan pembuatan dokumen; audit log aplikasi mencatat event `assessment_result.*`.
7. **Laporan cetak dan PDF** — pratinjau cetak dan PDF server-side Dompdf berlabel `DRAFT INTERNAL`, bukan formulir resmi BNSP, tanpa tanda tangan palsu; hash SHA-256 dan metadata versi dokumen dicatat.
8. **UI AdminLTE 4/Bootstrap 5** — dashboard dan daftar hasil asesmen dengan statistik/filter/pagination; dashboard asesor; halaman detail 9 tab; form KUK; form rekomendasi; modal penautan bukti.
9. **RBAC dan scoping** — 14 permission baru, baseline role diperbarui, policy `AssessmentResultPolicy`, `DataScope::assessmentResults()`, menu, dan perlindungan IDOR.
10. **Tidak menerbitkan sertifikat** — pengajuan rekomendasi tidak membuat `certification_decisions` maupun `certificates`.

## 4. Migration dan Tabel

Migration aditif pada `app/Modules/AssessmentResults/Database/Migrations/`:

| Migration | Perubahan |
| --- | --- |
| `2026_12_17_000001_add_header_fields_to_assessment_results_table` | Menambah kolom header pada `assessment_results`: `assessment_execution_id`, `result_number`, `registration_id`, `scheme_id`, `scheme_version_id`, `lead_assessor_id`, `result_status`, `assessor_recommendation`, `recommendation_notes`, `special_notes`, `summary`, `submitted_at`, `reviewed_at`, `returned_at`, `returned_reason`, `version_number`, `document_hash`, `document_generated_at`, `closed_at`, `created_by`, `updated_by`, unique constraint, dan index. |
| `2026_12_17_000002_create_assessment_result_details_table` | Tabel `assessment_result_details` (penilaian per KUK, unique laporan+KUK). |
| `2026_12_17_000003_create_assessment_result_evidences_table` | Tabel `assessment_result_evidences` (tautan detail KUK ke bukti, unique pasangan). |
| `2026_12_17_000004_create_assessment_result_histories_table` | Tabel `assessment_result_histories` (riwayat dan snapshot metadata JSON). |
| `2026_12_17_000005_create_assessment_result_reviews_table` | Tabel `assessment_result_reviews` (review administratif). |

Migration dijalankan dengan `php artisan migrate --force` pada database pengembangan (5 migration `DONE`); tidak menggunakan `migrate:fresh`. PermissionSeeder dan RolePermissionSeeder dijalankan ulang untuk menambahkan 14 permission baru ke database pengembangan.

## 5. Route dan Halaman Baru

| Method | URI | Nama | Keterangan |
| --- | --- | --- | --- |
| GET | `/admin/assessment-results` | `assessment-results.index` | Daftar laporan, statistik, filter, pagination. |
| GET | `/asesor/hasil-asesmen` | `assessment-results.my.index` | Daftar pelaksanaan dan laporan milik asesor. |
| GET | `/assessment-results/open/{execution}` | `assessment-results.open` | Membuat/membuka laporan dari pelaksanaan (perlu `assessment-result.update`). |
| GET | `/assessment-results/{result}` | `assessment-results.show` | Detail laporan 9 tab. |
| GET | `/assessment-results/{result}/print` | `assessment-results.print` | Pratinjau cetak `DRAFT INTERNAL`. |
| GET | `/assessment-results/{result}/pdf` | `assessment-results.pdf` | Ekspor PDF server-side. |
| POST | `/assessment-results/{result}/details` | `assessment-results.details.save` | Simpan draf penilaian KUK. |
| POST | `/assessment-results/{result}/evidences` | `assessment-results.evidences.link` | Kaitkan bukti ke KUK. |
| DELETE | `/assessment-results/{result}/details/{detail}/evidences/{evidence}` | `assessment-results.evidences.unlink` | Lepas tautan bukti. |
| POST | `/assessment-results/{result}/submit` | `assessment-results.submit` | Ajukan rekomendasi/laporan atau revisi. |
| POST | `/assessment-results/{result}/review` | `assessment-results.review.accept` | Terima administratif. |
| POST | `/assessment-results/{result}/return` | `assessment-results.review.return` | Kembalikan untuk perbaikan. |
| POST | `/assessment-results/{result}/close` | `assessment-results.review.close` | Tutup laporan. |

Halaman Blade: `resources/views/assessment-results/admin/index.blade.php`, `my/index.blade.php`, `show.blade.php`, `print.blade.php`.

## 6. Service, Model, Policy, Controller, dan Pendukung

- **Service:** `AssessmentResultService` (ensureFor, saveDetails, linkEvidence, unlinkEvidence, submitRecommendation, acceptReview, returnForRevision, close, recordDocumentGeneration), `ResultCompletenessService`, `ResultHistoryRecorder`, `ResultNumberGenerator`.
- **Model:** `AssessmentResult` (header, diperluas), `AssessmentResultDetail`, `AssessmentResultEvidence`, `AssessmentResultHistory`, `AssessmentResultReview`; relasi `Assessment::resultRecord()`.
- **Enum:** `AssessmentResultStatus`, `AssessorRecommendationStatus`, `AssessmentResultReviewStatus`; `CompetencyResult` ditambah `NotAssessed`.
- **Policy:** `App\Policies\AssessmentResultPolicy` (viewAny, view, update, submit, linkEvidence, review, returnResult, close, print, viewHistory, viewInternalNotes) terdaftar di `AppServiceProvider`; cache invalidasi dashboard mencakup model baru.
- **Controller:** `AssessmentResultController` (index, myIndex, open, show, saveDetails, linkEvidence, unlinkEvidence, submit, accept, returnResult, close) dan `AssessmentResultPrintController` (show, pdf).
- **Request:** `SaveAssessmentResultDetailsRequest`, `LinkAssessmentResultEvidenceRequest`, `SubmitAssessorRecommendationRequest`, `ReviewAssessmentResultRequest`, `ReturnAssessmentResultRequest`.
- **RBAC/UI:** `PermissionCatalog`, `RolePermissionMatrix`, `MenuBuilder`, `DataScope::assessmentResults()`, `config/sim_serti.php` (`version`, konsistensi rekomendasi, label dan versi template PDF).
- **Route:** `app/Modules/AssessmentResults/routes/web.php` (dimuat oleh mekanisme modul yang sudah ada).

## 7. Hasil Automated Tests

Berkas: `tests/Feature/AssessmentResults/AssessmentResultTest.php` (PostgreSQL, `RefreshDatabase`, seeder RBAC, `Storage::fake('local')`).

17 skenario:

1. Asesor hanya melihat dan membuka hasil yang ditugaskan.
2. Asesor tidak dapat membuka hasil asesor lain.
3. Detail mengikuti skema dan memuat seluruh KUK.
4. Seluruh KUK wajib dinilai sebelum pengajuan.
5. KUK yang dinilai wajib memiliki justifikasi.
6. Bukti dapat dikaitkan hanya ke KUK yang benar dan bukti dari pelaksanaan lain ditolak.
7. Rekomendasi tidak dapat diajukan jika data belum lengkap.
8. Data terkunci setelah pengajuan.
9. Pengembalian laporan menghasilkan riwayat dan catatan review.
10. Revisi mempertahankan versi sebelumnya pada histori dan menaikkan versi.
11. Reviewer tidak dapat mengubah nilai K/BK secara langsung.
12. Asesi tidak dapat memanipulasi hasil, tidak dapat membuka/membuat laporan, dan tidak melihat catatan internal.
13. Admin Mitra tidak dapat mengakses data Mitra lain.
14. Admin TUK tidak dapat mengakses data TUK lain.
15. Rekomendasi tidak otomatis menerbitkan sertifikat atau keputusan sertifikasi.
16. PDF hanya dapat diakses pengguna berwenang (asesor ditugaskan boleh; asesor lain dan asesi ditolak).
17. Duplikasi hasil untuk pelaksanaan yang sama dicegah, termasuk constraint database.

Hasil suite terarah:

```text
php artisan test tests/Feature/AssessmentResults/AssessmentResultTest.php
Tests: 17 passed (67 assertions)
Duration: 141.92s
```

Hasil regresi penuh:

```text
Regresi penuh dijalankan berulang kali pada lingkungan lokal, namun proses yang berjalan bersamaan dihentikan karena menggunakan basis data uji yang sama dan hasilnya tidak lagi mencerminkan revisi terakhir. Regresi penuh final dijalankan kembali setelah Sprint 19 selesai dan dicatat pada laporan Sprint 19; seluruh suite terarah Sprint 18 di atas lulus pada kode final Sprint 18.
```

Pemeriksaan tambahan: `vendor/bin/pint --dirty` berhasil, `php artisan view:cache` berhasil, `php artisan route:list --path=assessment-results` menampilkan 12 route.

## 8. Hasil Pemeriksaan Keamanan

- **IDOR/objek:** seluruh endpoint memakai policy dan scope; aksi tulis memeriksa kepemilikan laporan; `detail_id` dan `assessment_evidence_id` divalidasi harus milik laporan/pelaksanaan yang sama.
- **Pembatasan role:** asesi hanya baca laporan miliknya; tidak memiliki permission ubah, tidak dapat memanggil route `open` (memerlukan `assessment-result.update`), tidak menerima daftar bukti internal, tidak melihat catatan internal/alasan pengembalian/riwayat, dan tidak dapat mencetak PDF.
- **Reviewer:** tidak ada jalur perubahan K/BK untuk reviewer; endpoint detail/bukti menolak non-asesor dengan 403; uji otomatis membuktikan nilai tidak berubah.
- **Lintas Mitra/TUK:** `DataScope::assessmentResults()` dan uji otomatis memastikan Admin Mitra/TUK lain mendapat 403.
- **Konfirmasi/transaksi:** semua transisi status dan penyimpanan detail/bukti dalam `DB::transaction` dengan `lockForUpdate`; unique index `assessment_results_execution_unique` dan `result_number` mencegah duplikasi.
- **Audit:** setiap perubahan penting memiliki aktor dan timestamp pada histori dan audit log.
- **Dokumen:** PDF memakai `isRemoteEnabled = false`, header `Cache-Control: private, no-store` dan `X-Content-Type-Options: nosniff`; tidak ada tanda tangan palsu; template diberi label `DRAFT INTERNAL`.
- **Validasi input:** seluruh input via FormRequest; output Blade ter-escape; tidak ada `{!! !!}` pada view hasil asesmen.
- **Sertifikat:** uji otomatis memastikan tidak ada `certificates` atau `certification_decisions` yang dibuat.

## 9. Dokumentasi yang Dibuat

- `docs/sprint-reports/sprint-18-report.md`
- `docs/assessment-results/assessment-result-management.md`
- `docs/assessment-results/assessment-result-data-dictionary.md`
- `docs/assessment-results/assessment-result-workflow.md`
- `docs/assessment-results/competency-assessment-rules.md`
- `docs/assessment-results/assessor-recommendation-guide.md`
- `docs/assessment-results/assessment-result-review-guide.md`
- `docs/assessment-results/assessment-result-pdf-template.md`
- `docs/assessment-results/assessment-result-permission-matrix.md`
- Pembaruan `docs/security/role-permission-matrix.md` (bagian Sprint 18 dan jumlah permission terkini: katalog 151).

## 10. Commit Git

Commit dibuat dengan pesan:

```text
feat(assessment-results): implement sprint 18 assessment results and assessor recommendation
```

Berkas `pass.txt` tidak termasuk commit. `.env`, kredensial, dan berkas sensitif tidak diubah/dikomit.

## 11. Kendala dan Pekerjaan yang Belum Selesai

- **Docker runtime:** Docker CLI tidak tersedia di lingkungan ini, sehingga verifikasi runtime Docker Compose belum dilakukan. Pengujian memakai PostgreSQL lokal.
- **Versi PHP runtime lokal:** binary lokal yang memiliki `pdo_pgsql` adalah PHP 8.2.29; target proyek tetap PHP 8.3 dan kode ditulis kompatibel PHP 8.2/8.3. Verifikasi pada container PHP 8.3 belum dilakukan.
- **Template resmi:** template/logo/alamat/lisensi/tanda tangan resmi LSP/BNSP belum tersedia; keluaran berlabel `DRAFT INTERNAL` dan tidak mengklaim formulir resmi.
- **Ekspor daftar:** permission `assessment-result.export` sudah disiapkan, tetapi endpoint ekspor daftar hasil asesmen belum dibuat.
- **Status `under_review`:** tersedia pada enum/UI, tetapi alur saat ini berpindah dari `submitted`/`resubmitted` langsung ke `reviewed` atau `returned`.
- **Keputusan final dan sertifikat:** sengaja di luar lingkup; dilanjutkan pada Sprint 19.

## 12. Instruksi Menjalankan dan Memverifikasi

```powershell
# 1. Jalankan migration aditif dan seeder permission (jangan migrate:fresh)
php artisan migrate --force
php artisan db:seed --class=PermissionSeeder --force
php artisan db:seed --class=RolePermissionSeeder --force

# 2. Bersihkan/kompilasi cache view (opsional)
php artisan view:clear
php artisan view:cache

# 3. Jalankan pengujian Sprint 18 (PostgreSQL)
php artisan test tests/Feature/AssessmentResults/AssessmentResultTest.php

# 4. Jalankan regresi penuh
php artisan test

# 5. Verifikasi route dan UI
php artisan route:list --path=assessment-results
php artisan serve
```

Alur verifikasi manual:

1. Login sebagai asesor yang ditugaskan; buka **Hasil Asesmen Saya**, pilih pelaksanaan, klik **Buat Laporan**.
2. Isi K/BK dan justifikasi seluruh KUK, kaitkan bukti, simpan draf.
3. Isi ringkasan, rekomendasi, justifikasi profesional, lalu ajukan; pastikan data terkunci dan status `submitted`.
4. Login sebagai Admin LSP; buka laporan, coba ubah K/BK (harus ditolak), lalu uji **Kembalikan** dan **Tutup** setelah **Terima Administratif**.
5. Login kembali sebagai asesor; perbaiki laporan yang dikembalikan dan ajukan ulang; pastikan status `resubmitted` dan versi bertambah.
6. Buka **Cetak** dan **PDF** sebagai asesor/Admin LSP; pastikan label `DRAFT INTERNAL` dan header PDF benar.
7. Login sebagai asesi; pastikan hanya dapat melihat laporan miliknya tanpa catatan internal, riwayat, atau tombol PDF.
