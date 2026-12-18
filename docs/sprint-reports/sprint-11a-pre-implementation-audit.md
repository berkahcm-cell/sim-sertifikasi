# Audit Pra-Implementasi Sprint 11A

**Tanggal:** 19 Desember 2026
**Lingkup:** Master Data Asesi dan Profil Peserta Sertifikasi pada SIM-SERTI KOMSINDO
**Baseline Git:** `825e7d5` (`feat(certification-decision): implement sprint 19 certification decision management`)

Dokumen ini mencatat hasil audit sebelum implementasi Sprint 11A. Temuan di bawah menjadi dasar keputusan desain: memperluas modul `ApplicantManagement` yang sudah ada secara aditif, tanpa membuat tabel atau model asesi duplikat dan tanpa mengulang fitur Sprint 11–19.

## 1. Fitur yang Sudah Tersedia

| Area | Bukti aktual | Dapat digunakan ulang |
| --- | --- | --- |
| Tabel asesi | `applicants` (`app/Modules/ApplicantManagement/Database/Migrations/2026_02_01_000011_create_applicants_table.php`) dengan `user_id` unik, `nik` unik, nama, email, telepon, gender, tempat/tanggal lahir, alamat, provinsi/kota/kecamatan/kelurahan/kode pos, pendidikan, pekerjaan, institusi, jabatan, foto, status, `is_active`, catatan | Ya; kolom baru ditambahkan secara aditif |
| Model & layanan asesi | `App\Modules\ApplicantManagement\Models\Applicant`, `ApplicantProfileService` | Diperluas, bukan diganti |
| Akun pengguna & role | `users`, Spatie Permission, `RbacSeeder`, `PermissionCatalog`, `RolePermissionMatrix`, `UserRole` (termasuk `asesi`) | Ya |
| Dokumen privat | `file_attachments`, `FileAttachment`, `Storage` disk `local`, pola unggah dokumen APL-01/Mitra/Asesi | Ya; dokumen asesi memakai morph `Applicant` |
| Audit log | `audit_logs`, `AuditLogService` | Ya |
| Pendaftaran & sertifikasi | `registrations`, `apl01_forms`, `apl02_forms`, `assessment_schedules`, `assessments`, `assessment_results`, `certification_decisions`, `certificates` | Dibaca untuk riwayat live; tidak disalin |
| Numbers | `RegistrationNumberGenerator`, `ScheduleNumberGenerator`, `DecisionNumberGenerator` memakai PostgreSQL advisory transaction lock + unique constraint | Pola diadopsi untuk `ApplicantNumberGenerator` |
| Dashboard | `AdminLspDashboardService`, `DashboardService`, komponen Blade dashboard AdminLTE | Diperluas untuk statistik asesi |
| RBAC/scoping | `DataScope`, `MenuBuilder`, middleware `permission:*`/`role:*` | Diperluas untuk `applicants.*` |
| Test | PHPUnit 11 + PostgreSQL, `RefreshDatabase`, seeder RBAC, `Storage::fake('local')` | Ya |

## 2. Fitur yang Belum Tersedia Sebelum Sprint 11A

1. Nomor asesi otomatis, unik, dapat dikonfigurasi, dan tidak dapat diubah setelah dipakai transaksi sertifikasi.
2. Kolom profil lanjutan: kewarganegaraan, agama, status pernikahan, WhatsApp, program studi, tahun lulus, nomor ijazah, status pekerjaan, bidang pekerjaan, alamat perusahaan, pengalaman kerja.
3. Status profil terpisah dari status akun/pendaftaran (`draft`, `incomplete`, `complete`, `verified`, `needs_revision`, `inactive`) dan indikator kelengkapan.
4. Halaman Admin `/admin/asesi`: daftar dengan kolom wajib, pencarian, filter, urutan, paginasi; buat profil (tanpa akun, dengan akun, atau tautkan akun); ubah; detail 11 tab; verifikasi; kembalikan untuk revisi; aktif/nonaktif.
5. Portal Asesi `/asesi/profil`: lihat/ubah data non-sensitif, unggah/arsipkan dokumen yang diizinkan, lihat catatan revisi dan status verifikasi.
6. Workflow perubahan identitas sensitif (pengajuan, persetujuan/penolakan beralasan, riwayat, audit, pencegahan duplikat pending, larangan ubah langsung oleh Asesi).
7. Manajemen dokumen privat asesi: jenis terdokonfigurasi, validasi MIME/ukuran/ekstensi, nama berkas aman, unduh berotorisasi, versi dokumen lama dipertahankan, status verifikasi dokumen.
8. Impor CSV (template, pratinjau validasi/duplikat/error, konfirmasi, antrean untuk data besar, audit sumber/operator) dan ekspor CSV yang menghormati permission/scope serta menyamarkan NIK.
9. Riwayat sertifikasi live dari modul terkait dengan status sertifikat efektif dan tanpa menyalin data transaksi.
10. Statistik asesi pada dashboard Admin LSP (total, baru bulan berjalan, lengkap/tidak lengkap, menunggu verifikasi, perlu revisi, aktif, per skema, per Mitra, grafik bulanan).
11. Permission granular `applicants.*` beserta Policy dan perluasan `DataScope` untuk Superadmin, Admin LSP, Direktur, Admin Mitra, Admin TUK, Asesor, dan Asesi.

## 3. Risiko Duplikasi dan Kepatuhan Arsitektur

| Risiko | Analisis | Keputusan |
| --- | --- | --- |
| Membuat tabel/model asesi baru | `applicants` dan modul `ApplicantManagement` sudah ada; tabel kedua akan memecah pendaftaran, APL-01, penjadwalan, dan sertifikat | Perluas `applicants` dan model `Applicant` yang ada |
| Menyalin data pendaftaran/sertifikat ke profil | Melanggar prinsip single source of truth dan berisiko snapshot basi | Riwayat dihitung live dari relasi |
| Mengubah snapshot transaksi saat profil berubah | Pendaftaran/sertifikat memiliki snapshot data asesi | Perubahan profil/identitas hanya menyentuh `applicants` + sinkronisasi nama/telepon akun tertaut; snapshot keputusan/sertifikat tidak disentuh |
| Menyimpan dokumen di public disk | Kebocoran NIK/dokumen pribadi | Gunakan `file_attachments` + disk privat `local`, unduh lewat controller berotorisasi |
| Menghapus versi dokumen lama | Kehilangan jejak audit | Versi lama diarsipkan/dipertahankan, versi baru menjadi aktif |
| Endpoint admin dipakai Asesi | Asesi memiliki `applicants.manage_documents` untuk portalnya sendiri | Ability khusus `manageDocumentsAsAdmin` dan pengecekan role pada rute dokumen admin |
| Permission terlalu luas | Admin Mitra/TUK/Asesor/Asesi tidak boleh melihat seluruh data | `DataScope::applicants()` + Policy `view` + middleware permission |
| Nomor asesi bentrok saat request bersamaan | Advisory lock hanya berlaku selama transaksi; insert harus di transaksi yang sama | Generator dan insert dibungkus satu transaksi di `Applicant::save()` dengan retry konfigurasi |
| Audit membocorkan NIK | NIK adalah data pribadi | Nilai NIK disamarkan `maskNik()` pada audit/riwayat/ekspor; password tidak pernah dicatat |
| Import menimpa data valid tanpa aturan | Dapat merusak master data | Baris duplikat/tidak valid dilewati; tidak ada overwrite; ringkasan dan error disimpan |

## 4. Masalah Integrasi yang Diantisipasi

- **Policy morph map:** `AppServiceProvider` perlu memetakan `ApplicantIdentityChangeRequest` ke `ApplicantPolicy` agar otorisasi review perubahan identitas konsisten, termasuk pengecekan scope melalui relasi `applicant`.
- **Route model binding:** seluruh rute `{applicant}`/`{changeRequest}`/`{document}` dibatasi `whereNumber` untuk mengurangi IDOR; tetap diverifikasi Policy dan scope.
- **Registrasi:** `registrations.applicant_id` mengarah ke `applicants.id`; data wajib profil (NIK, nama, kontak) harus konsisten. Factory `ApplicantFactory` disesuaikan agar `education_level` valid (`SMA`, bukan `SMK`).
- **Keputusan sertifikasi:** `certification_decisions` memiliki relasi asesi/skema; riwayat sertifikasi menggabungkan pendaftaran, APL-01/APL-02, jadwal, asesmen, hasil, rekomendasi, keputusan, sertifikat, dan pembayaran tanpa menyalin kolom.
- **Status sertifikat efektif:** sertifikat `revoked`, `suspended`, `replaced`, `expired`, atau belum terbit tidak boleh ditampilkan sebagai `Aktif`.
- **Dashboard:** `DashboardService` meneruskan data statistik asesi ke view Admin LSP; route `dashboard.admin-lsp` tetap dilindungi `role:admin_lsp` dan `permission:dashboard.view`. Data dihitung dari PostgreSQL, bukan angka statis.
- **Seeder/RBAC:** katalog permission bertambah 8 permission baru (`applicants.view_all`, `update_identity`, `verify`, `reject_revision`, `manage_documents`, `export`, `import`, `view_history`) dari total 166 menjadi 174; `RolePermissionMatrix` perlu baseline yang least-privilege.
- **Seeder lama vs database pengembangan:** perubahan baseline hanya berlaku setelah `PermissionSeeder` dan `RolePermissionSeeder` dijalankan ulang; tidak menggunakan `migrate:fresh`.

## 5. Rekomendasi yang Diadopsi

1. Folder modul baru `app/Modules/Applicants/` untuk migration aditif, enum pendukung, model baru, service, job, FormRequest, controller, dan route; model `Applicant` tetap di modul lama.
2. Tiga tabel pendukung baru: `applicant_identity_change_requests`, `applicant_identity_change_histories`, `applicant_import_batches` — masing-masing dengan foreign key, index, dan tanpa duplikasi entitas inti.
3. Pemisahan data sensitif (`ApplicantDataMapper::IDENTITY_FIELDS`) dan non-sensitif (`NON_SENSITIVE_FIELDS`); Asesi hanya dapat mengubah non-sensitif secara langsung.
4. Seluruh perubahan data penting dicatat ke `audit_logs`; perubahan identitas juga ke `applicant_identity_change_histories`.
5. Pengujian otomatis PostgreSQL untuk 29 skenario pada 5 berkas `tests/Feature/Applicants/`.
6. Verifikasi akhir: validasi Composer, `route:list`, `migrate:status`, suite terarah dan regresi, Pint, Vite build, log aplikasi, integritas database, serta upaya pemeriksaan Docker Compose.
