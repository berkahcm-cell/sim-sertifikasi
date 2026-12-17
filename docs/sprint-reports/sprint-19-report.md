# Laporan Sprint 19 - Manajemen Keputusan Sertifikasi

**Tanggal:** 17 Desember 2026
**Versi aplikasi:** `1.0.0-sprint19`
**Status:** Selesai; pengujian terarah PostgreSQL lulus 20/20 skenario, regresi penuh dijalankan pada akhir sprint.

## 1. Kondisi Awal Proyek

- Aplikasi SIM-SERTI KOMSINDO memakai Laravel 12, PHP target 8.3 (runtime pengujian lokal PHP 8.2.29 dengan `pdo_pgsql`), PostgreSQL, Blade + Bootstrap 5, AdminLTE 4, Vite, Docker Compose, modular monolith, bahasa Indonesia, dan timezone `Asia/Jakarta`.
- HEAD Git berada pada `5e57f6a` (Sprint 18 selesai). Seluruh pekerjaan Sprint 19 belum dikomit; `pass.txt` tidak dilacak dan tidak boleh masuk Git.
- Modul legacy `Certification` sudah memiliki tabel `certification_decisions` dan `certificates`, tetapi keputusan belum memiliki pemeriksaan kelayakan, penugasan, review, approval, versi, koreksi, lampiran, maupun UI pengelolaan.
- Katalog permission sebelum sprint berjumlah 151.

## 2. Audit Sprint 01–18 (Kondisi Aktual)

| Area | Temuan aktual |
| --- | --- |
| Laporan sprint | `docs/sprint-reports/` memuat laporan Sprint 02–18. Sprint 01 tidak memiliki berkas laporan terpisah; fondasi proyek terdokumentasi pada laporan Sprint 02 dan kode yang berjalan. |
| Sprint 02–04 | Skema database, autentikasi, manajemen pengguna, RBAC Spatie, audit log, dan dashboard dasar tersedia. Katalog permission sebelum Sprint 19 berjumlah 151. |
| Sprint 05–08 | Dashboard multi-role, Mitra, TUK, dan Asesor tersedia dengan `DataScope` dan policy masing-masing. |
| Sprint 09–10 | Skema sertifikasi, versi skema, unit kompetensi, elemen, dan KUK tersedia; dipakai oleh pemeriksaan kelayakan Sprint 19. |
| Sprint 11–14 | Pendaftaran asesi, APL-01, APL-02, dokumen APL-01, dan verifikasi administrasi tersedia; menjadi prasyarat kelayakan. |
| Sprint 15–16 | Penjadwalan asesmen dan penugasan asesor tersedia; menjadi dasar scoping dan pemeriksaan kewenangan asesor. |
| Sprint 17 | Modul `AssessmentExecution` tersedia untuk pelaksanaan asesmen, instrumen, bukti, dan observasi. |
| Sprint 18 | Modul `AssessmentResults` tersedia untuk hasil K/BK dan rekomendasi asesor. Rekomendasi tidak otomatis menjadi keputusan. Suite terarah 17 skenario lulus. |
| Modul legacy `Certification` | `certification_decisions` dan `certificates` sudah ada. Keputusan diperluas secara aditif; tidak dibuat tabel keputusan duplikat. Sertifikat tidak disentuh Sprint 19. |
| Kesenjangan Sprint 19 | Belum ada enum keputusan baru, 13 pemeriksaan kelayakan, workflow review/approval, independensi, koreksi berversi, lampiran, PDF keputusan, route, view, policy, permission `certification-decision.*`, maupun kontrak query untuk Sprint 20. |

## 3. Fitur yang Berhasil Diimplementasikan

1. **13 pemeriksaan kelayakan** pada `DecisionEligibilityService` sebelum draf dibuat: pendaftaran terverifikasi, skema/versi berlaku, profil asesi lengkap, APL-01 terverifikasi, APL-02 diterima, dokumen aktif valid, pelaksanaan selesai, laporan hasil tersedia, laporan diajukan/direview, rekomendasi lengkap, seluruh KUK dinilai dengan justifikasi dan bukti, asesor aktif berwenang, dan tidak ada keputusan aktif yang berkonflik. Hasil disimpan sebagai snapshot pada `metadata.eligibility` dengan status enum terserialisasi.
2. **Pembuatan draf manual** hanya dari laporan hasil asesmen layak dan dalam `DataScope::assessmentResults()`. Keputusan tidak pernah dibuat otomatis dari K/BK atau rekomendasi. Nomor `KEP-YYYYMMDD-####` dibuat dengan PostgreSQL advisory transaction lock; versi `max + 1`.
3. **Pemisahan K/BK, rekomendasi, keputusan, dan sertifikat.** `assessor_recommendation` disalin sebagai snapshot; status keputusan tidak diturunkan otomatis; tidak ada pembuatan `certificates`.
4. **Status resmi** `draft`, `pending_review`, `under_review`, `returned`, `deferred`, `competent`, `not_yet_competent`, `cancelled`; status `issued` tidak pernah dipakai dan ditolak validasi. Kolom warisan `status` tetap disinkronkan.
5. **Penugasan dan independensi.** Pengambil keputusan harus aktif, memiliki role yang diizinkan, berpermission, dan tidak sama dengan pembuat draf, asesi, atau asesor yang ditugaskan. Penyetuju harus independen termasuk dari pengambil keputusan yang ditugaskan; approval ganda ditolak; persetujuan kedua dapat diaktifkan lewat konfigurasi.
6. **Workflow review dan penetapan.** Penugasan → mulai review → persetujuan independen (opsional/wajib sesuai konfigurasi) → penetapan final `competent`/`not_yet_competent` oleh pengambil keputusan yang ditugaskan dengan alasan wajib. Pengembalian, penundaan, dan pembatalan dengan alasan dan audit.
7. **Imutabilitas keputusan final.** Model hanya mengizinkan perubahan penanda versi/`updated_by`/`updated_at`; penghapusan selalu ditolak. Policy menolak perubahan langsung dan aksi non-koreksi.
8. **Koreksi berversi.** Koreksi membuat versi baru berstatus `draft`, menonaktifkan versi lama (`is_current = false`, `superseded_by_decision_id`), mempertahankan isi/status versi lama, dan mencatat alasan koreksi. Versi koreksi harus ditetapkan final ulang.
9. **Lampiran privat.** Disimpan di disk `local` pada `file_attachments` (morph `CertificationDecision`, kategori `decision_support`), validasi MIME/ukuran, checksum SHA-256, unduh/hapus dengan pemeriksaan kepemilikan objek; Asesi ditolak.
10. **PDF dan pratinjau cetak** berlabel `DRAFT INTERNAL`, template internal v1.0, tanpa tanda tangan palsu dan tanpa klaim formulir resmi BNSP; hash dokumen dan waktu pembuatan dicatat sekali; header `private, no-store` dan `nosniff`.
11. **Ekspor CSV** dengan filter, scope, dan permission; maksimal 5.000 baris.
12. **RBAC dan scoping.** 15 permission baru (katalog total 166), baseline role diperbarui, `DataScope::certificationDecisions()`, policy `CertificationDecisionPolicy`, menu, cache dashboard.
13. **Kontrak Sprint 20** melalui `CertificateIssuanceQueryService::currentDecisionFor()`/`forRegistration()` yang hanya mengembalikan keputusan final `competent` aktif.
14. **Audit dan riwayat** pada `audit_logs` (`certification_decision.*`) dan `certification_decision_histories` untuk seluruh aksi penting.

## 4. Migration dan Tabel

Migration aditif di `app/Modules/CertificationDecisions/Database/Migrations/` dijalankan dengan `php artisan migrate --force` pada database pengembangan (status `Ran`, tidak memakai `migrate:fresh`):

| Migration | Perubahan |
| --- | --- |
| `2026_12_18_000001_add_management_fields_to_certification_decisions_table` | Menambah kolom manajemen pada `certification_decisions` (relasi hasil/eksekusi/asesi/skema/mitra/TUK, status keputusan, penugasan, approval, versi, `is_current`, relasi koreksi, dokumen, `metadata`), backfill baris warisan, unique `(registration_id, version_number)`, dan unique parsial current non-cancelled. |
| `2026_12_18_000002_create_certification_decision_reviews_table` | Tabel review keputusan. |
| `2026_12_18_000003_create_certification_decision_histories_table` | Tabel riwayat perubahan keputusan. |
| `2026_12_18_000004_create_certification_decision_approvals_table` | Tabel persetujuan independen. |

Tabel `certification_decisions`, `file_attachments`, `audit_logs`, dan tabel Sprint 18 tidak diduplikasi. Seeder `PermissionSeeder` dan `RolePermissionSeeder` dijalankan ulang untuk 15 permission baru.

## 5. Route dan Halaman Baru

18 route terdaftar di bawah prefix `/certification-decisions` (semua memakai `auth`, permission, policy, dan scoping):

| Method | Path | Nama |
| --- | --- | --- |
| GET | `/certification-decisions` | `certification-decisions.index` |
| GET | `/certification-decisions/export` | `certification-decisions.export` |
| GET | `/certification-decisions/create` | `certification-decisions.create` |
| POST | `/certification-decisions` | `certification-decisions.store` |
| GET | `/certification-decisions/{decision}` | `certification-decisions.show` |
| GET | `/certification-decisions/{decision}/print` | `certification-decisions.print` |
| GET | `/certification-decisions/{decision}/pdf` | `certification-decisions.pdf` |
| POST | `/certification-decisions/{decision}/assign` | `certification-decisions.assign` |
| POST | `/certification-decisions/{decision}/review/start` | `certification-decisions.review.start` |
| POST | `/certification-decisions/{decision}/review/approve` | `certification-decisions.review.approve` |
| POST | `/certification-decisions/{decision}/decide` | `certification-decisions.decide` |
| POST | `/certification-decisions/{decision}/return` | `certification-decisions.return` |
| POST | `/certification-decisions/{decision}/defer` | `certification-decisions.defer` |
| POST | `/certification-decisions/{decision}/cancel` | `certification-decisions.cancel` |
| POST | `/certification-decisions/{decision}/correct` | `certification-decisions.correct` |
| POST | `/certification-decisions/{decision}/attachments` | `certification-decisions.attachments.store` |
| DELETE | `/certification-decisions/{decision}/attachments/{attachment}` | `certification-decisions.attachments.destroy` |
| GET | `/certification-decisions/{decision}/attachments/{attachment}/download` | `certification-decisions.attachments.download` |

View Blade: `resources/views/certification-decisions/{index,create,show,print}.blade.php`.

## 6. Service, Model, Policy, Controller, dan Pendukung

- **Service:** `CertificationDecisionService` (createDraft, assignDecider, startReview, approve, decide, returnDecision, defer, cancel, correctDecision, recordDocumentGeneration, storeAttachment, deleteAttachment), `DecisionEligibilityService` (13 pemeriksaan + snapshot), `DecisionNumberGenerator` (advisory lock), `DecisionHistoryRecorder`, `CertificateIssuanceQueryService`.
- **Model:** `CertificationDecision` (diperluas, imutabilitas via `booted`, relasi, scope `competent`/`current`/`finalCompetent`/`forRegistration`), `CertificationDecisionReview`, `CertificationDecisionHistory`, `CertificationDecisionApproval`.
- **Enum:** `CertificationDecisionStatus`, `DecisionEligibilityStatus`, `CertificationDecisionReviewStatus`, `CertificationDecisionApprovalStatus`; `DecisionStatus` warisan dipertahankan.
- **Policy:** `App\Policies\CertificationDecisionPolicy` (viewAny, view, create, update, assign, startReview, approve, decide, returnDecision, defer, cancel, correct, print, export, viewHistory, viewInternalNotes, manageDocuments, downloadAttachment) terdaftar di `AppServiceProvider`.
- **Controller:** `CertificationDecisionController` (index, export, create, store, show, assign, startReview, approve, decide, returnDecision, defer, cancel, correct, uploadAttachment, deleteAttachment, downloadAttachment) dan `CertificationDecisionPrintController` (show, pdf).
- **FormRequest (9):** Store, Assign, Review, Decide, Return, Defer, Cancel, Correct, StoreAttachment.
- **RBAC/UI:** `PermissionCatalog` (166), `RolePermissionMatrix`, `DataScope::certificationDecisions()`, `MenuBuilder`, cache dashboard, `config/sim_serti.php`.
- **Konfigurasi default:** label PDF `DRAFT INTERNAL`, template `1.0`, decider roles `direktur`, reviewer roles `direktur,superadmin`, independensi aktif, koreksi setelah final diizinkan, alasan pembatalan wajib, lampiran maksimal 5120 KB.
- **Perbaikan bug yang ditemukan saat pengujian:** eager loading calon laporan pada halaman create semula membatasi kolom `applicant`/`scheme` sehingga pemeriksaan kelayakan di daftar kandidat salah menilai; relasi kini dimuat lengkap. Policy `downloadAttachment` juga diperketat menolak Asesi.

## 7. Hasil Automated Tests

Berkas: `tests/Feature/CertificationDecisions/CertificationDecisionTest.php` (PostgreSQL, `RefreshDatabase`, seeder RBAC, `Storage::fake('local')`).

20 skenario:

1. Kelayakan lulus 13/13 untuk laporan lengkap.
2. Kelayakan memblokir draf saat pemeriksaan wajib gagal.
3. Draf dibuat manual dari hasil layak dengan riwayat dan audit.
4. Keputusan aktif ganda dicegah; penomoran versi berlanjut setelah pembatalan.
5. Penugasan mensyaratkan pengambil keputusan layak dan independen lalu pindah ke `pending_review`.
6. Workflow penuh assign → mulai review → approve → decide `competent`.
7. `decide` mensyaratkan status `under_review`, decider yang ditugaskan, dan alasan valid.
8. Persetujuan kedua memblokir penetapan final sampai approval independen tersedia.
9. Aturan return, defer, dan cancel tercatat di riwayat dan audit.
10. Keputusan final immutable dan tidak dapat dihapus.
11. Koreksi membuat versi baru dan menyimpan versi lama sebagai riwayat.
12. Query penerbitan sertifikat tidak mengembalikan keputusan non-final/non-competent.
13. PDF/pratinjau berlabel `DRAFT INTERNAL` dan mencatat hash dokumen.
14. Lampiran privat, ter-scope, mendukung unggah/unduh/hapus dan isolasi antarkeputusan.
15. Asesi hanya melihat keputusan miliknya tanpa catatan internal, riwayat, review, approval, lampiran, atau rincian kelayakan.
16. Scoping Mitra, TUK, dan Asesor mencegah IDOR.
17. Pemisahan RBAC mencegah Admin LSP melakukan review/decide.
18. Index, create, filter, scope, dan ekspor CSV berjalan sesuai permission.
19. Status `issued` tidak pernah dipakai dan status tidak valid ditolak.
20. Audit trail dan riwayat keputusan mencakup seluruh aksi workflow.

Hasil suite terarah:

```text
phpunit tests/Feature/CertificationDecisions/CertificationDecisionTest.php --no-coverage
OK (20 tests, 549 assertions)
Time: 01:18.222, Memory: 80.00 MB
```

Hasil regresi penuh:

```text
phpunit --no-coverage
OK (406 tests, 2831 assertions)
Time: 23:41.720, Memory: 114.00 MB
EXIT_CODE=0
```

Pemeriksaan tambahan: `vendor/bin/pint --dirty` selesai tanpa error (merapikan 2 berkas), `php artisan view:cache` berhasil, `php artisan route:list --path=certification-decisions` menampilkan 18 route, dan `php artisan migrate:status` menunjukkan 4 migration Sprint 19 `Ran`.

## 8. Hasil Pemeriksaan Keamanan

- **IDOR/objek:** seluruh endpoint memakai policy dan `DataScope`; aksi tulis memverifikasi kepemilikan objek. Uji otomatis membuktikan Mitra lain, TUK lain, Asesor lain, dan Asesi lain mendapat 403; lampiran lintas keputusan 404; hapus lampiran lintas keputusan ditolak.
- **RBAC dan pemisahan tugas:** `admin_lsp` dapat membuat/menugaskan/mengelola tetapi tidak review/decide; `direktur` dapat review/decide tetapi tidak create/assign/correct/cancel/manage-documents; `superadmin` penuh. Diuji otomatis dan dicek pada katalog 166 permission.
- **Asesi:** hanya daftar/detail miliknya; tidak melihat catatan internal, alasan internal, riwayat, review, approval, lampiran, atau rincian kelayakan; 403 untuk cetak, PDF, dan unduh lampiran.
- **Validasi input:** 9 FormRequest; status final dibatasi `Rule::in`; `issued` ditolak; alasan minimal 10 karakter; lampiran dibatasi MIME/ukuran; route model binding `whereNumber`.
- **Transaksi dan konkurensi:** transaksi database dengan `lockForUpdate`, advisory transaction lock PostgreSQL untuk nomor keputusan, unique constraint versi dan unique parsial keputusan aktif.
- **Integritas model:** imutabilitas final dan larangan hapus di level model; koreksi hanya lewat versi baru.
- **Dokumen dan berkas:** lampiran di disk privat `local`; PDF `isRemoteEnabled = false`, `Cache-Control: private, no-store`, `X-Content-Type-Options: nosniff`; ekspor CSV header serupa; tidak ada tanda tangan palsu; label `DRAFT INTERNAL`.
- **XSS/output:** Blade meng-escape output; tidak ada `{!! !!}` pada view keputusan; JSON/edit tidak dirender mentah.
- **Audit:** tidak ada riwayat/audit alur normal tanpa aktor dan waktu; diuji otomatis.
- **Sertifikat:** diuji tidak ada `certificates` yang dibuat sepanjang alur Sprint 19.
- **Rahasia:** `.env` tidak dilacak Git (diabaikan); hanya `.env.example` yang diperbarui versinya; `pass.txt` tetap tidak dilacak dan tidak masuk commit.

## 9. Dokumentasi yang Dibuat

- `docs/sprint-reports/sprint-19-report.md`
- `docs/certification-decisions/certification-decision-management.md`
- `docs/certification-decisions/certification-decision-data-dictionary.md`
- `docs/certification-decisions/certification-decision-workflow.md`
- `docs/certification-decisions/eligibility-and-independence-rules.md`
- `docs/certification-decisions/certification-decision-review-guide.md`
- `docs/certification-decisions/certification-decision-correction-guide.md`
- `docs/certification-decisions/certification-decision-pdf-template.md`
- `docs/certification-decisions/certification-decision-permission-matrix.md`
- `docs/certification-decisions/certificate-issuance-integration.md`
- Pembaruan `docs/security/role-permission-matrix.md` (bagian Sprint 19, katalog 166, ringkasan jumlah permission per role).

## 10. Commit Git

Commit dibuat dengan pesan:

```text
feat(certification-decision): implement sprint 19 certification decision management
```

Seluruh berkas Sprint 19 ditambahkan secara eksplisit; `pass.txt` dan berkas kredensial tidak termasuk commit. Setelah commit, working tree hanya menyisakan `pass.txt` yang tidak dilacak.

## 11. Kendala dan Pekerjaan yang Belum Selesai

- **Template resmi:** template/logo/alamat/lisensi/tanda tangan resmi LSP/BNSP belum tersedia; PDF tetap `DRAFT INTERNAL`, tanpa tanda tangan palsu dan tanpa klaim formulir resmi.
- **Docker runtime:** Docker CLI tidak tersedia di lingkungan ini; verifikasi memakai PostgreSQL lokal, bukan container Compose.
- **Versi PHP runtime lokal:** binary dengan `pdo_pgsql` adalah PHP 8.2.29; target proyek tetap PHP 8.3 dan kode kompatibel 8.2/8.3. Verifikasi container PHP 8.3 belum dilakukan.
- **Database uji:** database uji `sim_serti_komsindo_test` dipakai eksklusif; pengujian tidak boleh dijalankan bersamaan.
- **Sertifikat:** penerbitan sertifikat dan integrasi tulis Sprint 20 sengaja belum dibuat; Sprint 19 hanya menyediakan query kontrak baca.
- **Template koreksi:** koreksi menghasilkan versi draf baru yang harus melalui review/penetapan ulang; belum ada alur penggabungan otomatis.

## 12. Instruksi Menjalankan dan Memverifikasi

```powershell
# 1. Migration aditif dan seeder permission (jangan migrate:fresh)
& 'C:\laragon\bin\php\php-8.2.29\php.exe' artisan migrate --force
& 'C:\laragon\bin\php\php-8.2.29\php.exe' artisan db:seed --class=PermissionSeeder --force
& 'C:\laragon\bin\php\php-8.2.29\php.exe' artisan db:seed --class=RolePermissionSeeder --force

# 2. Cache view dan verifikasi route
& 'C:\laragon\bin\php\php-8.2.29\php.exe' artisan view:cache
& 'C:\laragon\bin\php\php-8.2.29\php.exe' artisan route:list --path=certification-decisions

# 3. Pengujian terarah Sprint 19 (PostgreSQL)
& 'C:\laragon\bin\php\php-8.2.29\php.exe' vendor/bin/phpunit tests/Feature/CertificationDecisions/CertificationDecisionTest.php --no-coverage

# 4. Regresi penuh (jalankan berurutan, jangan bersamaan)
& 'C:\laragon\bin\php\php-8.2.29\php.exe' vendor/bin/phpunit --no-coverage

# 5. Menjalankan aplikasi lokal
& 'C:\laragon\bin\php\php-8.2.29\php.exe' artisan serve
```

Alur verifikasi manual:

1. Login sebagai Admin LSP; buka **Keputusan Sertifikasi → Buat Draf**, pilih laporan hasil asesmen layak, pastikan 13/13 valid, lalu simpan draf.
2. Tugaskan Direktur sebagai pengambil keputusan; pastikan status menjadi `pending_review`.
3. Login sebagai Direktur; mulai review (`under_review`), minta approval Superadmin bila konfigurasi approval kedua aktif, lalu tetapkan `competent`/`not_yet_competent`.
4. Pastikan tidak ada sertifikat yang dibuat dan query Sprint 20 hanya mengembalikan keputusan `competent` aktif.
5. Login Admin LSP; lakukan koreksi atas keputusan final dan pastikan versi baru berstatus `draft` serta versi lama tidak aktif tetapi tetap tersimpan.
6. Uji unggah/unduh/hapus lampiran; uji cetak dan PDF berlabel `DRAFT INTERNAL`.
7. Login sebagai Asesi pemilik; pastikan hanya melihat keputusan sendiri tanpa catatan internal/riwayat/lampiran/cetak/PDF. Login Asesi lain dan Mitra/TUK/Asesor lain untuk memastikan 403/daftar ter-scope.
