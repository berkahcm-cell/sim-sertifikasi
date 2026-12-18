# Laporan Sprint 11A - Master Data Asesi dan Profil Peserta Sertifikasi

**Tanggal:** 19 Desember 2026
**Versi aplikasi:** `1.0.0-sprint11a`
**Status:** Selesai; 29 skenario PostgreSQL pada 5 berkas lulus, regresi penuh dijalankan pada akhir sprint.

## 1. Kondisi Awal Proyek

- Aplikasi SIM-SERTI KOMSINDO memakai Laravel 12, PHP target 8.3 (runtime lokal PHP 8.2.29 dengan `pdo_pgsql`), PostgreSQL, Blade + Bootstrap 5, AdminLTE 4, Vite, Docker Compose, modular monolith, bahasa Indonesia, dan timezone `Asia/Jakarta`.
- HEAD Git berada pada `825e7d5` (`feat(certification-decision): implement sprint 19 certification decision management`). Seluruh pekerjaan Sprint 11A belum dikomit; `pass.txt` tidak dilacak dan tidak boleh masuk Git.
- Modul `ApplicantManagement` sudah memiliki tabel `applicants`, model `Applicant`, dan halaman profil lama. Sprint 11A memperluasnya secara aditif dan menambahkan modul `App\Modules\Applicants` untuk layanan, rute, tampilan, serta tabel pendukung baru.
- Katalog permission sebelum sprint berjumlah 166.

## 2. Audit Sprint 01–19 (Kondisi Aktual)

| Area | Temuan aktual |
| --- | --- |
| Laporan sprint | `docs/sprint-reports/` memuat laporan Sprint 02–19. Audit Sprint 11A dicatat terpisah pada `sprint-11a-pre-implementation-audit.md`. |
| Sprint 02–04 | Skema database, autentikasi, pengguna, RBAC Spatie, audit log, dan dashboard dasar tersedia. |
| Sprint 05–10 | Dashboard multi-role, Mitra, TUK, Asesor, skema, unit kompetensi, elemen, dan KUK tersedia; menjadi dasar scope dan integrasi asesi. |
| Sprint 11–14 | Pendaftaran, APL-01, APL-02, dan dokumen APL-01 tersedia. Tabel `applicants` sudah ada dengan `user_id` unik dan `nik` unik. |
| Sprint 15–19 | Penjadwalan, penugasan asesor, pelaksanaan, hasil asesmen, keputusan sertifikasi, dan sertifikat tersedia. |
| Modul asesi | Hanya profil dasar; belum ada nomor asesi, status profil, data pekerjaan/pendidikan lanjutan, portal, perubahan identitas, dokumen privat, impor/ekspor, statistik, dan permission granular. |
| Risiko duplikasi | Tinggi bila membuat tabel asesi baru; diputuskan memperluas `applicants` dan membaca data transaksi secara live. |

## 3. Fitur yang Berhasil Diimplementasikan

1. **Nomor asesi otomatis** format `ASE-KMS-YYYY-NNNNNN` (dapat dikonfigurasi), dibuat dalam transaksi yang sama dengan insert, memakai PostgreSQL advisory transaction lock, unique constraint, dan retry `applicant_number_max_retries`. Nomor tidak dapat diubah setelah dipakai pendaftaran/sertifikat/penjadwalan. Backfill data lama dilakukan migration.
2. **Profil lengkap:** identitas, kontak/alamat, pendidikan lanjutan, pekerjaan, akun tertaut, foto, dan catatan. Status profil `draft`, `incomplete`, `complete`, `verified`, `needs_revision`, `inactive` dihitung oleh `ApplicantProfileStatusService` dan terpisah dari status akun/pendaftaran/sertifikat.
3. **Admin LSP `/admin/asesi`:** daftar dengan kolom wajib, pencarian, filter status profil/pendidikan/status pekerjaan/skema/Mitra/status aktif, urutan, paginasi; tambah profil tanpa akun/akun baru/tautkan akun; ubah; detail 11 tab; verifikasi; kembalikan revisi; aktif/nonaktif.
4. **Portal Asesi `/asesi/profil`:** lihat/ubah data non-sensitif, ajukan perubahan identitas sensitif, unggah/arsipkan/unduh dokumen sendiri, lihat status kelengkapan, verifikasi, dan catatan revisi.
5. **Workflow perubahan identitas:** pengajuan, pencegahan duplikat pending, persetujuan/penolakan beralasan, pemeriksaan duplikat NIK, sinkronisasi nama akun, riwayat dan audit dengan NIK tersamar, serta penolakan IDOR lintas asesi.
6. **Dokumen privat:** jenis terdokonfigurasi, validasi ukuran/ekstensi/MIME, nama berkas UUID + sanitasi nama asli, checksum SHA-256, versi lama dipertahankan, unduhan berotorisasi dan teraudit, pas foto memperbarui `photo_path`. Rute admin dipisahkan dari portal melalui `manageDocumentsAsAdmin`.
7. **Impor/ekspor CSV:** template, pratinjau validasi dan duplikat, konfirmasi token milik operator, antrean untuk data besar (`ProcessApplicantImportJob`), ringkasan batch, audit sumber/operator, tanpa overwrite; ekspor mengikuti filter/scope/permission, menyamarkan NIK, dan mengamankan sel formula.
8. **Riwayat sertifikasi live:** pendaftaran, APL-01/02, jadwal, asesmen, hasil, rekomendasi, keputusan, sertifikat, dan pembayaran dibaca dari modul terkait. Status sertifikat efektif (`Dicabut`, `Ditangguhkan`, `Digantikan`, `Kedaluwarsa`, `Belum Diterbitkan`, `Diterbitkan`, `Aktif`) dihitung; tidak ada penyalinan data transaksi.
9. **Dashboard Admin LSP:** total asesi, baru pada rentang, profil lengkap/tidak lengkap, menunggu verifikasi, perlu revisi, aktif, sebaran per skema/Mitra, grafik bulanan, dan tabel Asesi Terbaru dengan NIK tersamar.
10. **RBAC dan scoping:** 8 permission baru (katalog 174), baseline role least-privilege, `ApplicantPolicy`, `DataScope::applicants()`, menu Master Asesi, dan route middleware.
11. **Audit menyeluruh:** pembuatan, perubahan profil, verifikasi, revisi, aktif/nonaktif, pengajuan/persetujuan/penolakan identitas, unggah/arsip/verifikasi/unduh dokumen, pratinjau/konfirmasi impor, dan ekspor. Password/token/isi dokumen tidak dicatat; NIK disamarkan.

## 4. Migration dan Tabel

Migration aditif di `app/Modules/Applicants/Database/Migrations/` sudah dijalankan pada database pengembangan `sim_serti_komsindo` (status `Ran`, batch 15), tanpa `migrate:fresh`:

| Migration | Perubahan |
| --- | --- |
| `2026_12_19_000001_add_sprint11a_fields_to_applicants_table` | Menambah `applicant_number` unik, WhatsApp, kewarganegaraan, agama, status pernikahan, status profil, verifikasi profil, catatan revisi, program studi, tahun lulus, nomor ijazah, status/bidang pekerjaan, alamat perusahaan, pengalaman kerja; index status profil/pendidikan/pekerjaan; backfill nomor dan status. |
| `2026_12_19_000002_create_applicant_identity_change_requests_table` | Permintaan perubahan identitas (jsonb old/new, status, reason, reviewer, index). |
| `2026_12_19_000003_create_applicant_identity_change_histories_table` | Riwayat perubahan identitas (action, changed_fields, nilai lama/baru, aktor, catatan). |
| `2026_12_19_000004_create_applicant_import_batches_table` | Batch impor CSV (token unik, operator, path privat, status, hitungan baris, error, ringkasan). |

Tabel `applicants`, `users`, `registrations`, `file_attachments`, dan `audit_logs` tidak diduplikasi.

## 5. Route dan Halaman Baru

25 route terdaftar:

- **Admin `/admin/asesi` (19):** `applicants.index`, `store`, `create`, `show`, `update`, `edit`, `toggle-active`, `verify`, `reject-revision`, `identity-changes.update`, `documents.store/archive/download/verify`, `export`, `import.index/template/preview/confirm`.
- **Portal `/asesi/profil` (6):** `applicant.profile.edit`, `update`, `identity.store`, `documents.store/archive/download`.

View: `resources/views/applicants/admin/{index,create,edit,show,import,import-preview,_form}.blade.php` dan `resources/views/applicants/profile.blade.php`.

## 6. Service, Model, Policy, Controller, dan Pendukung

- **Enum:** `ApplicantProfileStatus`, `ApplicantIdentityChangeStatus`.
- **Model:** `Applicant` (diperluas), `ApplicantIdentityChangeRequest`, `ApplicantIdentityChangeHistory`, `ApplicantImportBatch`.
- **Service:** `ApplicantNumberGenerator`, `ApplicantProfileManagementService`, `ApplicantProfileStatusService`, `ApplicantIdentityChangeService`, `ApplicantDocumentService`, `ApplicantImportService`, `ApplicantHistoryService`.
- **Support/Permission:** `ApplicantDataMapper`, `App\Policies\ApplicantPolicy`, `DataScope::applicants()`, `PermissionCatalog`, `RolePermissionMatrix`, `MenuBuilder`, registrasi policy di `AppServiceProvider`.
- **Controller:** `Admin\{ApplicantController, ApplicantDocumentController, ApplicantExportController, ApplicantIdentityChangeController, ApplicantImportController}`, `Portal\ApplicantPortalController`.
- **Request:** Store/Update Applicant, Update Applicant Profile, Submit Identity Change, Review Identity Change, Reject Applicant Revision, Store/Verify Applicant Document, Preview/Confirm Applicant Import.
- **Job:** `ProcessApplicantImportJob`.
- **Dashboard:** `AdminLspDashboardService` dan `DashboardService`.
- **Konfigurasi:** nomor asesi, dokumen, impor, pendidikan, pekerjaan, kewarganegaraan, agama, status pernikahan; versi aplikasi `1.0.0-sprint11a`.
- **Perbaikan saat pengujian:** race condition nomor asesi ditutup dengan membungkus nomor+insert dalam transaksi yang sama; policy dokumen admin dipisahkan agar Asesi tidak dapat memakai endpoint admin; ekspor tetap teraudit saat nol baris; factory memakai pendidikan valid.

## 7. Hasil Automated Tests

Berkas `tests/Feature/Applicants/` (PostgreSQL, `RefreshDatabase`, seeder RBAC, `Storage::fake('local')`) memuat 29 skenario:

1. Daftar/detail Admin dengan kolom wajib, filter, dan 11 tab.
2. Nomor asesi unik, dapat dikonfigurasi, berbeda dari nomor pendaftaran.
3. Nomor asesi unik di database dan immutable setelah dipakai transaksi.
4. Pembuatan profil tanpa akun/akun baru/tautkan akun + audit.
5. Validasi NIK/email/telepon dan duplikat tautan akun.
6. Scope Admin Mitra/TUK/Asesor/Asesi/Direktur.
7. Permission operasi sensitif dan scope.
8. Verifikasi, revisi, aktif/nonaktif, dan audit.
9. Form edit dan tab verifikasi.
10–16. Portal Asesi, update non-sensitif, pengajuan identitas, approval/reject, duplikat NIK, otorisasi review, snapshot transaksi.
17–21. Dokumen privat, validasi, versi, unduhan, arsip/verifikasi.
22–26. Impor template/akses, pratinjau/konfirmasi/audit, invalid/duplikat/tanpa overwrite, antrean, ekspor masking/formula/permission/scope.
27–29. Riwayat sertifikasi live dan status efektif, dashboard Admin LSP, katalog/matriks permission.

Hasil suite terarah:

```text
phpunit --no-coverage tests/Feature/Applicants
OK (29 tests, 502 assertions)
Time: 02:11.118, Memory: 66.00 MB
```

Hasil regresi terdampak:

```text
phpunit --no-coverage tests/Feature/Dashboard tests/Feature/Rbac tests/Feature/Database tests/Feature/Registration/ApplicantRegistrationTest.php tests/Feature/CertificationDecisions/CertificationDecisionTest.php
OK (98 tests, 1037 assertions)
```

Hasil regresi penuh:

```text
phpunit --no-coverage
OK (435 tests, 3342 assertions)
Time: 24:54.089, Memory: 118.00 MB
```

Pemeriksaan integritas database pengembangan: 0 nomor asesi duplikat, 0 asesi tanpa nomor, 0 status profil tidak valid, 0 permintaan/riwayat identitas yatim, 0 status permintaan identitas tidak valid, dan index unik `applicants_applicant_number_unique` ada. Pemeriksaan lain: Composer valid; `route:list` menampilkan 19 route admin + 6 route portal; `migrate:status` menunjukkan 4 migration Sprint 11A `Ran` (batch 15); `view:cache` berhasil; Pint merapikan berkas; `npm run build` berhasil. Docker CLI tidak tersedia (BLOCKED).

## 8. Hasil Pemeriksaan Keamanan

- **IDOR/objek:** seluruh route memakai Policy + `DataScope`; route binding `whereNumber`; perubahan identitas memeriksa kepemilikan permintaan (lintas asesi → 404); dokumen dimuat melalui relasi asesi sehingga dokumen asesi lain tidak dapat diunduh.
- **RBAC:** 8 permission baru; Admin Mitra/TUK/Asesor/Asesi dibatasi scope; endpoint verifikasi dan perubahan identitas langsung hanya Superadmin/Admin LSP; impor hanya Superadmin/Admin LSP; dokumen admin memakai `manageDocumentsAsAdmin`.
- **Asesi:** hanya data sendiri; field sensitif tidak dapat diubah langsung; perubahan harus disetujui; tidak dapat memanggil endpoint admin meski memiliki permission portal.
- **Validasi:** NIK 16 digit unik, email valid, tanggal lahir sebelum hari ini, gender L/P, enum pendidikan/pekerjaan/agama/pernikahan, password memakai aturan Laravel, dokumen MIME/ukuran/ekstensi.
- **Dokumen:** disk privat `local`, nama UUID, sanitasi nama asli, checksum, versi lama dipertahankan, unduhan teraudit, tidak ada URL publik.
- **Impor/ekspor:** token milik operator, tanpa overwrite, validasi duplikat database + dalam berkas, NIK tersamar, proteksi formula injection, audit tetap dicatat saat nol baris.
- **Audit/rahasia:** password, token, dan isi dokumen tidak dicatat; NIK disamarkan pada audit/riwayat/ekspor/dashboard.
- **Snapshot:** perubahan profil/identitas tidak mengubah snapshot pendaftaran/keputusan/sertifikat.
- **Berkas sensitif:** `.env` diabaikan Git; `pass.txt` tidak pernah ditambahkan ke commit.

## 9. Dokumentasi yang Dibuat

- `docs/sprint-reports/sprint-11a-pre-implementation-audit.md`
- `docs/sprint-reports/sprint-11a-report.md`
- `docs/applicants/applicant-management.md`
- `docs/applicants/applicant-data-dictionary.md`
- `docs/applicants/applicant-profile-workflow.md`
- `docs/applicants/applicant-numbering.md`
- `docs/applicants/applicant-document-management.md`
- `docs/applicants/applicant-identity-change.md`
- `docs/applicants/applicant-permission-matrix.md`
- `docs/applicants/applicant-integration.md`
- Pembaruan `docs/security/role-permission-matrix.md` (katalog 174, ringkasan role, bagian Sprint 11A).

## 10. Commit Git

Commit dibuat dengan pesan:

```text
feat(applicants): implement sprint 11a master applicant data
```

Seluruh berkas Sprint 11A ditambahkan secara eksplisit; `pass.txt` dan `.env` tidak termasuk commit.

## 11. Kendala dan Pekerjaan yang Belum Selesai

- **Docker runtime:** Docker CLI tidak tersedia di lingkungan ini; `docker compose config/build` tidak dapat dijalankan (BLOCKED). Verifikasi memakai PostgreSQL lokal.
- **PHP runtime:** binary lokal dengan `pdo_pgsql` adalah PHP 8.2.29; target proyek tetap PHP 8.3 dan kode kompatibel 8.2/8.3. Verifikasi container PHP 8.3 belum dilakukan.
- **Template resmi:** dokumen/logo/format resmi LSP/BNSP belum tersedia; tidak ada klaim formulir resmi.
- **Notifikasi:** belum ada email/SLA untuk pengajuan perubahan identitas atau verifikasi profil.
- **Penghapusan data:** hanya penonaktifan; belum ada alur purge/anonymization data asesi.
- **Excel:** impor/ekspor hanya CSV sesuai batasan sprint (tanpa paket Excel).

## 12. Instruksi Menjalankan dan Memverifikasi

```powershell
# 1. Migration aditif dan seeder permission (jangan migrate:fresh)
& 'C:\laragon\bin\php\php-8.2.29\php.exe' artisan migrate --force
& 'C:\laragon\bin\php\php-8.2.29\php.exe' artisan db:seed --class=PermissionSeeder --force
& 'C:\laragon\bin\php\php-8.2.29\php.exe' artisan db:seed --class=RolePermissionSeeder --force

# 2. Cache view dan verifikasi route
& 'C:\laragon\bin\php\php-8.2.29\php.exe' artisan view:cache
& 'C:\laragon\bin\php\php-8.2.29\php.exe' artisan route:list --path=admin/asesi
& 'C:\laragon\bin\php\php-8.2.29\php.exe' artisan route:list --path=asesi/profil

# 3. Pengujian terarah (PostgreSQL)
& 'C:\laragon\bin\php\php-8.2.29\php.exe' vendor/bin/phpunit --no-coverage tests/Feature/Applicants

# 4. Regresi penuh (jalankan berurutan, jangan bersamaan)
& 'C:\laragon\bin\php\php-8.2.29\php.exe' vendor/bin/phpunit --no-coverage
```

Alur verifikasi manual:

1. Login Admin LSP; buka **Master Asesi**, uji pencarian/filter/urutan, lalu buat profil tanpa akun, dengan akun, dan tautkan akun.
2. Buka detail asesi; pastikan 11 tab tampil, NIK tersamar, dan nomor asesi otomatis.
3. Verifikasi profil lengkap, lalu kembalikan dengan alasan; pastikan status dan catatan revisi berubah.
4. Login sebagai Asesi; ubah kontak/alamat, unggah dokumen, dan ajukan perubahan nama/NIK. Pastikan data sensitif belum berubah.
5. Login Admin LSP; setujui/tolak pengajuan pada tab Perubahan Identitas; cek Riwayat Identitas dan Audit Log.
6. Unduh dokumen sebagai pemilik dan Admin; coba URL dokumen asesi lain (harus 404/403).
7. Impor CSV valid dan tidak valid; pastikan pratinjau, ringkasan, dan audit sesuai. Ekspor CSV; pastikan NIK tersamar dan hanya data ter-scope.
8. Buka dashboard Admin LSP; pastikan KPI, grafik, dan tabel asesi berasal dari data aktual.
