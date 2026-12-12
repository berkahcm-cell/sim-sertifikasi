# Laporan Sprint 11 - Pendaftaran Asesi

**Tanggal:** 12 Desember 2026
**Versi aplikasi:** `1.0.0-sprint11`
**Status:** Selesai dan lulus pengujian PostgreSQL.

## 1. Tujuan Sprint

Membangun fondasi pendaftaran calon peserta sertifikasi (Asesi) yang mencakup:

- registrasi akun Asesi dan login;
- pengelolaan profil Asesi;
- pemilihan skema sertifikasi yang tersedia;
- pemilihan Mitra dan TUK yang valid;
- pembuatan nomor pendaftaran otomatis yang unik;
- penyimpanan draf dan pengiriman pendaftaran;
- pengelolaan status dan riwayat status;
- dashboard Asesi dan dashboard admin pendaftaran;
- bukti pendaftaran dan pemantauan tindak lanjut.

Sprint ini **tidak** membangun formulir APL-01, APL-02, penjadwalan, asesmen, keputusan sertifikasi, atau sertifikat. Pengelolaan APL-01 tetap menjadi lingkup Sprint 12.

## 2. Temuan Audit Sprint 01-10

| Area | Temuan | Tindakan |
| --- | --- | --- |
| Autentikasi dan RBAC | Login, profil pengguna, seven core roles, permission granular, policy, dan DataScope sudah tersedia. | Reuse; tidak membuat sistem autentikasi atau role baru. |
| `applicants` | Tabel dan model sudah ada sejak Sprint 02, tetapi belum memiliki kecamatan, kelurahan, instansi, dan jabatan. | Migration aditif menambah empat field profil. |
| `registrations` | Tabel dan model sudah ada, tetapi nomor pendaftaran wajib, belum ada versi skema, sumber, pelaku, catatan revisi, dan data penarikan. | Migration aditif; nomor dibuat nullable untuk draf. |
| Mitra dan TUK | `mitras` dan `tuks` sudah tersedia, termasuk constraint satu Mitra satu TUK dari Sprint 06-07. | Reuse relasi dan constraint; tidak membuat relasi TUK-Mitra baru. |
| Skema | `schemes`, `scheme_versions`, dan scope `published` sudah tersedia dari Sprint 09. | Reuse; pendaftaran hanya menerima skema yang dipublikasikan dan menyimpan versi skema aktif. |
| Audit dan notifikasi | `audit_logs` dan tabel `notifications` sudah tersedia. | Reuse `AuditLogService` dan notifikasi database. |
| Dokumen privat | Storage privat dan pola unduhan terotorisasi sudah tersedia. | Tidak ada dokumen baru pada Sprint 11; APL-01 berada di Sprint 12. |
| Pengujian | Test suite PostgreSQL dan factory domain sudah tersedia. | Menambah dua kelas pengujian pendaftaran. |

Fondasi Sprint 01-10 dinyatakan tersedia dan berjalan. Tidak ada tabel, model, route, atau service duplikat yang dibuat.

## 3. Hasil Implementasi

### 3.1 Migration dan Tabel

Tiga migration aditif pada database pengembangan dan test:

1. `2026_12_11_000001_add_profile_completeness_fields_to_applicants_table`
   - menambah `district`, `village`, `institution_name`, dan `position` pada `applicants`.
2. `2026_12_11_000002_add_workflow_fields_to_registrations_table`
   - membuat `registration_number` nullable untuk draf;
   - menambah `scheme_version_id`, `source`, `created_by`, `updated_by`, `revision_notes`, `withdrawn_at`, dan `withdrawal_reason`;
   - menambah index untuk versi skema, sumber, dan pelaku.
3. `2026_12_11_000003_create_registration_status_histories_table`
   - menyimpan `registration_id`, `from_status`, `to_status`, `notes`, `changed_by`, dan timestamps.

Tidak ada `migrate:fresh` pada database pengembangan dan tidak ada data yang dihapus.

### 3.2 Enum, Model, dan Relasi

- `App\Enums\RegistrationStatus`: tujuh status, label, badge, transisi yang diizinkan, serta helper `isEditableByApplicant()`, `requiresReason()`, `isFinal()`, dan `isInProcess()`.
- `Applicant`: field profil baru, `missingProfileFields()`, `isProfileComplete()`, `maskedNik()`, `nikFor(User)`, dan `canViewFullNik(User)`.
- `Registration`: relasi `schemeVersion`, `creator`, `updater`, dan `statusHistories`; scope `search`; helper `displayNumber()`, `isEditableByApplicant()`, dan `canBeSubmitted()`.
- `RegistrationStatusHistory`: relasi ke pendaftaran dan pengguna yang mengubah status.

### 3.3 Service dan Alur Bisnis

- `RegistrationNumberGenerator`: menghasilkan nomor di dalam transaksi, memakai advisory lock PostgreSQL per prefix, dan memeriksa duplikat.
- `RegistrationService`: membuat draf, menyimpan draf, mengirim, mengubah status, menarik pendaftaran, mencatat riwayat, audit, dan notifikasi. Pengiriman memakai retry saat terjadi pelanggaran unique constraint.
- `ApplicantProfileService`: membuat akun Asesi beserta profil dan memperbarui profil dengan audit yang memask NIK.
- `RegistrationNotifier`: notifikasi database untuk pengiriman, revisi, verifikasi, penolakan, dan penarikan.

### 3.4 Route dan Halaman

Empat belas route terdaftar:

| Method | URI | Nama | Akses |
| --- | --- | --- | --- |
| GET | `/daftar` | `applicant.register` | Guest, throttle 6/menit |
| POST | `/daftar` | `applicant.register.store` | Guest, throttle 6/menit |
| GET | `/asesi/profil` | `applicant.profile.edit` | Asesi |
| PUT | `/asesi/profil` | `applicant.profile.update` | Asesi |
| GET | `/asesi/pendaftaran` | `registrations.my.index` | Asesi |
| GET | `/asesi/pendaftaran/baru` | `registrations.my.create` | Asesi |
| POST | `/asesi/pendaftaran` | `registrations.my.store` | Asesi |
| GET | `/asesi/pendaftaran/{registration}` | `registrations.my.show` | Asesi, pemilik |
| GET | `/asesi/pendaftaran/{registration}/edit` | `registrations.my.edit` | Asesi, pemilik |
| PUT | `/asesi/pendaftaran/{registration}` | `registrations.my.update` | Asesi, pemilik |
| POST | `/asesi/pendaftaran/{registration}/submit` | `registrations.my.submit` | Asesi, pemilik |
| POST | `/asesi/pendaftaran/{registration}/withdraw` | `registrations.my.withdraw` | Asesi, pemilik |
| GET | `/asesi/pendaftaran/{registration}/bukti` | `registrations.my.proof` | Asesi, pemilik |
| GET | `/pendaftaran` | `registrations.index` | `registrations.view` + DataScope |
| GET | `/pendaftaran/{registration}` | `registrations.show` | `registrations.view` + DataScope |
| PATCH | `/pendaftaran/{registration}/status` | `registrations.status` | `registrations.verify` + policy |

Halaman Blade:

- `applicants/register`, `applicants/profile`;
- `registrations/my/{index,create,edit,show,proof,_form}`;
- `registrations/admin/{index,show}`;
- komponen `x-registration-status`;
- dashboard Asesi yang diperluas.

### 3.5 Permission dan Keamanan

Permission yang dipakai adalah permission Sprint 04 yang sudah ada:

- `registrations.view`, `registrations.create`, `registrations.update`, `registrations.verify`;
- `applicants.view`, `applicants.update`.

Aturan backend:

- `RegistrationPolicy` memeriksa permission, DataScope, dan role.
- Asesi hanya dapat melihat/mengubah pendaftaran miliknya.
- Admin Mitra dibatasi ke `mitra_id` miliknya; Admin TUK ke `tuk_id` miliknya.
- Admin LSP, Superadmin, dan Direktur memiliki akses LSP-wide; Direktur hanya baca.
- Asesor tidak memiliki izin membuat/mengubah/memverifikasi pendaftaran.
- Verifikasi hanya untuk Superadmin dan Admin LSP.
- NIK dimask pada daftar, bukti, dan audit; hanya Superadmin/Admin LSP dapat melihat NIK penuh.
- CSRF aktif, seluruh input divalidasi, route ID memakai `whereNumber` dan policy, serta registrasi publik dibatasi rate limiting.

### 3.6 Dashboard

- Dashboard Asesi menampilkan profil, kelengkapan profil, total pendaftaran, draf, dalam proses, perlu revisi, terverifikasi, riwayat, dan tindak lanjut.
- Dashboard admin menampilkan daftar pendaftaran, pencarian nomor/nama, filter skema/Mitra/TUK/status/rentang tanggal, detail, riwayat status, dan form transisi status sesuai kewenangan.

## 4. Pengujian

Perintah:

```powershell
C:\laragon\bin\php\php-8.2.29\php.exe artisan test
```

Hasil aktual:

- **227 test lulus**, **1.312 assertion**, durasi 249,55 detik.
- Test pendaftaran: **25 test lulus** (7 test akun/profil, 18 test alur pendaftaran), termasuk:
  - registrasi akun, login, duplikasi email/NIK, password policy;
  - pembuatan dan pembaruan profil, masking NIK pada audit;
  - draf tanpa nomor, nomor unik, retry konflik unique, penolakan nomor ganda oleh database;
  - penolakan skema nonaktif, Mitra nonaktif, TUK bukan milik Mitra, dan TUK nonaktif;
  - pengiriman, transisi status, pembatasan revisi, penarikan, riwayat status;
  - isolasi antar-Asesi, antar-Mitra, antar-TUK, IDOR, dan permission seluruh role;
  - dashboard Asesi, bukti pendaftaran, filter admin.

Pint dijalankan pada `app`, `tests`, `database`, dan `config`. Tidak ada test yang gagal.

## 5. Dokumentasi

- `docs/sprint-reports/sprint-11-report.md`
- `docs/registration/registration-management.md`
- `docs/registration/registration-workflow.md`
- `docs/registration/registration-data-dictionary.md`
- `docs/registration/registration-numbering.md`
- `docs/registration/registration-status.md`
- `docs/registration/applicant-profile.md`

## 6. Kendala dan Pekerjaan Lanjutan

- Docker CLI tidak tersedia di lingkungan pengembangan, sehingga verifikasi container tidak dijalankan. Seluruh pengujian dijalankan langsung terhadap PostgreSQL 14.5.
- Konfigurasi email belum diaktifkan; notifikasi Sprint 11 hanya berupa notifikasi database dan tidak mengklaim email terkirim.
- Admin Mitra dan Admin TUK pada Sprint 11 bersifat baca-saja untuk pendaftaran; pengelolaan operasional lebih lanjut dapat dibuka pada sprint berikutnya sesuai SOP.
- Formulir APL-01, unggah dokumen pendaftaran, penjadwalan, asesmen, keputusan, dan sertifikat belum termasuk Sprint 11.
- Nomor pendaftaran mengikuti format default `REG/{org}/{year}/{sequence}` dan dapat diubah melalui environment tanpa mengubah kode.
