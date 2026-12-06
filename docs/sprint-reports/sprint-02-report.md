# Laporan Sprint 02 — Database Design, ERD, Migration & Eloquent Models

**Proyek:** SIM-SERTI KOMSINDO  
**Sprint:** 02  
**Tanggal:** 6 Desember 2026  
**Status:** Implementasi selesai; verifikasi runtime Docker Compose belum dapat dijalankan pada mesin pengembangan ini.

---

## 1. Ringkasan Pekerjaan

Sprint 02 membangun fondasi database PostgreSQL untuk seluruh domain sertifikasi kompetensi:

- 36 migration baru untuk 35 tabel domain dan perluasan tabel `users`.
- 14 PHP enum status domain di `app/Enums`.
- 32 Eloquent model domain di `app/Modules/*/Models`, ditambah `User`, `AuditLog`, `SystemSetting`, dan `FileAttachment` di `app/Models`.
- 16 factory baru dan 2 seeder idempotent.
- Pengujian integritas database menggunakan PostgreSQL.
- Dokumentasi ERD, database dictionary, relasi, dan panduan migration.
- README dan dokumentasi modul diperbarui tanpa mengubah desain AdminLTE Sprint 01.

Tidak ada CRUD, halaman fitur, payment gateway, atau sistem permission yang diimplementasikan pada sprint ini.

## 2. Daftar Tabel yang Dibuat

| No | Domain | Tabel |
| --- | --- | --- |
| 1 | Pengguna & organisasi | `users` (diperluas), `mitras`, `tuks`, `assessors`, `assessor_schemes` |
| 2 | Skema & kompetensi | `schemes`, `competency_units`, `competency_elements`, `performance_criteria`, `assessment_instruments` |
| 3 | Asesi & pendaftaran | `applicants`, `registrations`, `apl01_forms`, `apl01_documents`, `document_verifications`, `apl02_forms`, `apl02_answers` |
| 4 | Penjadwalan | `assessment_schedules`, `schedule_applicants`, `schedule_assessors`, `attendance_records` |
| 5 | Pelaksanaan asesmen | `assessments`, `assessment_items`, `assessment_evidences`, `assessment_results`, `assessor_recommendations` |
| 6 | Keputusan & sertifikat | `certification_decisions`, `certificates`, `certificate_templates`, `certificate_verifications` |
| 7 | Pembayaran & notifikasi | `payments`, `payment_transactions`, `notifications` |
| 8 | Audit & pengaturan | `audit_logs`, `system_settings`, `file_attachments` |

Total: **36 tabel inti**, terdiri dari 35 tabel baru dan 1 tabel `users` yang diperluas.

## 3. Daftar Migration

Seluruh migration domain berada di `app/Modules/*/Database/Migrations` dan dimuat otomatis oleh `ModuleServiceProvider`.

| Urutan | Berkas migration | Tabel |
| --- | --- | --- |
| 000001 | `2026_02_01_000001_create_mitras_table.php` | `mitras` |
| 000002 | `2026_02_01_000002_create_tuks_table.php` | `tuks` |
| 000003 | `2026_02_01_000003_create_schemes_table.php` | `schemes` |
| 000004 | `2026_02_01_000004_create_competency_units_table.php` | `competency_units` |
| 000005 | `2026_02_01_000005_create_competency_elements_table.php` | `competency_elements` |
| 000006 | `2026_02_01_000006_create_performance_criteria_table.php` | `performance_criteria` |
| 000007 | `2026_02_01_000007_create_assessment_instruments_table.php` | `assessment_instruments` |
| 000008 | `2026_02_01_000008_add_organization_fields_to_users_table.php` | `users` |
| 000009 | `2026_02_01_000009_create_assessors_table.php` | `assessors` |
| 000010 | `2026_02_01_000010_create_assessor_schemes_table.php` | `assessor_schemes` |
| 000011 | `2026_02_01_000011_create_applicants_table.php` | `applicants` |
| 000012 | `2026_02_01_000012_create_registrations_table.php` | `registrations` |
| 000013 | `2026_02_01_000013_create_apl01_forms_table.php` | `apl01_forms` |
| 000014 | `2026_02_01_000014_create_apl01_documents_table.php` | `apl01_documents` |
| 000015 | `2026_02_01_000015_create_document_verifications_table.php` | `document_verifications` |
| 000016 | `2026_02_01_000016_create_apl02_forms_table.php` | `apl02_forms` |
| 000017 | `2026_02_01_000017_create_apl02_answers_table.php` | `apl02_answers` |
| 000018 | `2026_02_01_000018_create_assessment_schedules_table.php` | `assessment_schedules` |
| 000019 | `2026_02_01_000019_create_schedule_applicants_table.php` | `schedule_applicants` |
| 000020 | `2026_02_01_000020_create_schedule_assessors_table.php` | `schedule_assessors` |
| 000021 | `2026_02_01_000021_create_attendance_records_table.php` | `attendance_records` |
| 000022 | `2026_02_01_000022_create_assessments_table.php` | `assessments` |
| 000023 | `2026_02_01_000023_create_assessment_items_table.php` | `assessment_items` |
| 000024 | `2026_02_01_000024_create_assessment_evidences_table.php` | `assessment_evidences` |
| 000025 | `2026_02_01_000025_create_assessment_results_table.php` | `assessment_results` |
| 000026 | `2026_02_01_000026_create_assessor_recommendations_table.php` | `assessor_recommendations` |
| 000027 | `2026_02_01_000027_create_certification_decisions_table.php` | `certification_decisions` |
| 000028 | `2026_02_01_000028_create_certificate_templates_table.php` | `certificate_templates` |
| 000029 | `2026_02_01_000029_create_certificates_table.php` | `certificates` |
| 000030 | `2026_02_01_000030_create_certificate_verifications_table.php` | `certificate_verifications` |
| 000031 | `2026_02_01_000031_create_payments_table.php` | `payments` |
| 000032 | `2026_02_01_000032_create_payment_transactions_table.php` | `payment_transactions` |
| 000033 | `2026_02_01_000033_create_notifications_table.php` | `notifications` |
| 000034 | `2026_02_01_000034_create_audit_logs_table.php` | `audit_logs` |
| 000035 | `2026_02_01_000035_create_system_settings_table.php` | `system_settings` |
| 000036 | `2026_02_01_000036_create_file_attachments_table.php` | `file_attachments` |

**Status pada database pengembangan:** seluruh migration batch `[2]` berstatus `Ran`. Migration Sprint 01 tetap batch `[1]`.

## 4. Daftar Model

### Model domain modular (`app/Modules/*/Models`)

- Organisasi: `Mitra`, `Tuk`, `Assessor`, `AssessorScheme`.
- Skema: `Scheme`, `CompetencyUnit`, `CompetencyElement`, `PerformanceCriterion`, `AssessmentInstrument`.
- Asesi & pendaftaran: `Applicant`, `Registration`, `Apl01Form`, `Apl01Document`, `DocumentVerification`, `Apl02Form`, `Apl02Answer`.
- Penjadwalan: `AssessmentSchedule`, `ScheduleApplicant`, `ScheduleAssessor`, `AttendanceRecord`.
- Asesmen: `Assessment`, `AssessmentItem`, `AssessmentEvidence`, `AssessmentResult`, `AssessorRecommendation`.
- Keputusan & sertifikat: `CertificationDecision`, `Certificate`, `CertificateTemplate`, `CertificateVerification`.
- Pembayaran & notifikasi: `Payment`, `PaymentTransaction`, `Notification`.

### Model infrastruktur (`app/Models`)

- `User` — diperluas dengan relasi organisasi, profil, dan soft delete.
- `AuditLog` — append-only; menolak update dan delete.
- `SystemSetting` — key/value pengaturan sistem.
- `FileAttachment` — metadata berkas dengan relasi polimorfik.

Seluruh model domain mewarisi `App\Support\Models\ModuleModel`, yang memetakan factory modular ke factory datar di `Database\Factories`.

## 5. Daftar Relasi Utama

| Entitas | Relasi |
| --- | --- |
| `Mitra` | `hasOne` TUK; `hasMany` User, Assessor, Registration |
| `Tuk` | `belongsTo` Mitra; `hasMany` User, Assessor, Registration, AssessmentSchedule |
| `Assessor` | `belongsTo` User, Mitra, Tuk; `belongsToMany` Scheme; `hasMany` Assessment, Recommendation |
| `Scheme` | `hasMany` CompetencyUnit, AssessmentInstrument, Registration, AssessmentSchedule; `belongsToMany` Assessor |
| `Applicant` | `hasMany` Registration, Certificate, ScheduleApplicant |
| `Registration` | `belongsTo` Applicant, Mitra, Scheme, Tuk, Verifier; `hasOne` Apl01Form, Apl02Form; `hasMany` Document, Assessment, Payment, Decision, Certificate |
| `AssessmentSchedule` | `belongsTo` Tuk, Scheme; `belongsToMany` Applicant, Registration, Assessor; `hasMany` AttendanceRecord, Assessment |
| `Assessment` | `belongsTo` Registration, AssessmentSchedule, Assessor; `hasMany` Item, Evidence, Result; `hasOne` Recommendation, CertificationDecision |
| `CertificationDecision` | `belongsTo` Registration, Assessment; `hasOne` Certificate |
| `Certificate` | `belongsTo` CertificationDecision, Registration, Applicant, Scheme, Template; `hasMany` CertificateVerification |
| `Payment` | `belongsTo` Registration; `hasMany` PaymentTransaction |
| `Notification` | `belongsTo` User; `morphTo` notifiable |
| `AuditLog` | `belongsTo` User; `morphTo` entity |

Detail kardinalitas dan aturan integritas tersedia di [`../database/database-relationship.md`](../database/database-relationship.md).

## 6. Daftar Constraint dan Index Penting

### Unique constraint

- `tuks.mitra_id` — menjamin relasi one-to-one Mitra–TUK.
- `users.email`, `mitras.code`, `tuks.code`, `assessors.registration_number`, `assessors.national_id`, `applicants.nik`.
- `schemes.code`, `competency_units.code`, `assessment_instruments.code`.
- `registrations.registration_number`, `assessment_schedules.schedule_number`.
- `assessor_schemes (assessor_id, scheme_id)`.
- `apl01_documents (registration_id, document_type, version)`.
- `apl02_answers (apl02_form_id, performance_criteria_id)`.
- `schedule_applicants (assessment_schedule_id, registration_id)` dan `(assessment_schedule_id, applicant_id)`.
- `schedule_assessors (assessment_schedule_id, assessor_id)`.
- `attendance_records (assessment_schedule_id, registration_id)`.
- `assessor_recommendations.assessment_id` — satu rekomendasi per asesmen.
- `certificates.certificate_number`, `certificates.verification_code`, `certificates.certification_decision_id`.
- `payments.invoice_number`, `payment_transactions.transaction_reference`.
- `system_settings.key`.

### Foreign key dan kebijakan `ON DELETE`

- `RESTRICT` pada jalur historis: mitra→TUK, skema→unit/pendaftaran, pendaftaran→dokumen/asesmen/keputusan, sertifikat→verifikasi.
- `SET NULL` pada relasi opsional: user→mitra/TUK, user→asesor/asesi, pendaftaran→mitra/TUK, asesmen→asesor.
- `CASCADE` hanya untuk child struktural/pivot: elemen→KUK, APL-02→jawaban, asesmen→item/bukti/hasil, jadwal→pivot/kehadiran.

Tidak ada cascade delete pada riwayat sertifikasi utama.

### Index

Index ditambahkan pada kolom pencarian/filter utama: `name`, `email`, `status`, `is_active`, tanggal (`registered_at`, `assessment_date`, `verified_at`), foreign key, dan kombinasi filter seperti `(tuk_id, assessment_date)`, `(scheme_id, assessment_date)`, serta `(registration_id, document_type, is_current)`.

### CHECK constraint

- `assessment_evidences_content_or_file_check` — bukti wajib memiliki teks (`content`) atau berkas (`file_path`).

## 7. PHP Enum Status

Status domain dipisahkan per kolom, bukan satu kolom status umum:

`RegistrationStatus`, `ScheduleStatus`, `AssessmentStatus`, `RecommendationStatus`, `DecisionStatus`, `CertificateStatus`, `PaymentStatus`, `DocumentStatus`, `FormStatus`, `AttendanceStatus`, `NotificationStatus`, `EntityStatus`, `ScheduleApplicantStatus`, `CompetencyResult`.

## 8. Factory dan Seeder

### Factory baru (16)

`MitraFactory`, `TukFactory`, `SchemeFactory`, `CompetencyUnitFactory`, `CompetencyElementFactory`, `PerformanceCriterionFactory`, `AssessorFactory`, `ApplicantFactory`, `RegistrationFactory`, `AssessmentScheduleFactory`, `AssessmentFactory`, `AssessorRecommendationFactory`, `CertificationDecisionFactory`, `CertificateFactory`, `Apl01FormFactory`, `Apl02FormFactory`.

### Seeder

- `SystemSettingSeeder` — 7 pengaturan identitas, locale, dan penomoran.
- `DevelopmentDataSeeder` — 2 mitra, 1 TUK per mitra, skema, unit, elemen, KUK, instrumen, asesor, dan kewenangan skema. Semua record ditandai `DEV` dan menggunakan domain `example.test`.
- `DatabaseSeeder` — hanya memanggil kedua seeder tersebut.

Seeder memakai `updateOrCreate`, idempotent, dan **tidak membuat akun pengguna default**.

## 9. Hasil Pengujian

| Pemeriksaan | Hasil |
| --- | --- |
| `php artisan test` | **37 test lulus, 162 assertion** |
| `vendor/bin/pint --test` | **Lulus** |
| `php artisan migrate` | **Berhasil** pada PostgreSQL 14.5 |
| `php artisan migrate:status` | 36 migration Sprint 02 berstatus `Ran` |
| `php artisan db:seed --force` (2×) | **Berhasil tanpa duplikasi** |
| `php artisan db:show` | **Berhasil** — 44 tabel termasuk tabel internal Laravel |
| HTTP `/`, `/dashboard`, `/health`, `/api/v1/health` | **200 OK** |
| Pemeriksaan `/health` | Database `ok`, versi aplikasi `1.0.0-sprint02` |

### Cakupan pengujian database

- Semua tabel dan kolom Sprint 02 tersedia.
- Foreign key menolak referensi yang tidak valid.
- Unique constraint berjalan.
- Satu mitra hanya dapat memiliki satu TUK.
- Relasi Mitra–TUK, Skema–Unit–Elemen–KUK, Asesi–Pendaftaran–APL, Jadwal–Asesor, Asesmen–Rekomendasi, dan Keputusan–Sertifikat diuji.
- Sertifikat ditolak jika keputusan belum `competent`.
- Audit log tidak dapat diubah.
- Seeder idempotent dan tidak membuat akun default.

## 10. Status Acceptance Criteria

| Kriteria | Status | Keterangan |
| --- | --- | --- |
| Seluruh tabel inti sesuai desain PRD | Terpenuhi | 36 tabel inti |
| Seluruh migration berhasil di PostgreSQL | Terpenuhi | PostgreSQL 14.5 lokal |
| Foreign key dan unique constraint berfungsi | Terpenuhi | Diuji otomatis |
| Relasi satu mitra dengan satu TUK diterapkan | Terpenuhi | `UNIQUE (tuks.mitra_id)` |
| Eloquent Model telah dibuat | Terpenuhi | 36 model termasuk infrastruktur |
| Relasi antar-model dapat diuji | Terpenuhi | `RelationshipTest` |
| Factory dan seeder dasar tersedia | Terpenuhi | 16 factory + 2 seeder |
| ERD tersedia dalam format Mermaid | Terpenuhi | `docs/database/erd.md` |
| Database dictionary tersedia | Terpenuhi | `docs/database/database-dictionary.md` |
| Dokumentasi migration tersedia | Terpenuhi | `docs/database/database-migration-guide.md` |
| Test database berhasil dijalankan | Terpenuhi | 37 test lulus |
| Tidak ada fungsi Sprint 01 yang rusak | Terpenuhi | Dashboard, health, dan security header test lulus |
| Proyek dapat dijalankan dengan Docker Compose | **Belum diverifikasi** | Docker tidak tersedia di mesin ini; verifikasi runtime Docker harus dilakukan di lingkungan yang memiliki Docker |

## 11. Kendala dan Solusi

| Kendala | Solusi |
| --- | --- |
| PHP default di PATH (XAMPP 8.2.12) tidak memiliki `pdo_pgsql` | Menggunakan `C:\laragon\bin\php\php-8.2.29\php.exe` untuk seluruh perintah artisan/test |
| Docker tidak tersedia di mesin pengembangan | Verifikasi dilakukan langsung terhadap PostgreSQL 14.5 lokal; perintah Docker didokumentasikan tetapi belum dieksekusi |
| Factory model modular tidak ditemukan otomatis oleh Laravel | Menambahkan `ModuleModel::newFactory()` untuk memetakan model modular ke factory datar |
| Kebutuhan query langsung jadwal → asesi | Menyimpan `registration_id` dan `applicant_id` pada pivot `schedule_applicants`, keduanya dijaga FK dan unique |
| Risiko sertifikat dibuat tanpa keputusan sah | Guard pada model `Certificate` dan pengujian otomatis |
| Risiko audit log dimodifikasi | Model `AuditLog` menolak update/delete; tabel tanpa `updated_at` |
| Health endpoint masih membaca versi lama | `APP_VERSION` pada `.env` dan `.env.example` diperbarui menjadi `1.0.0-sprint02` |

## 12. Catatan Teknis untuk Sprint 03

1. Gunakan PostgreSQL pada seluruh environment; jangan menambahkan fallback SQLite.
2. Pertahankan `UNIQUE (tuks.mitra_id)` dan kebijakan `RESTRICT` pada relasi historis.
3. Status domain harus tetap memakai enum di `app/Enums`; jangan menggabungkannya menjadi status umum.
4. Sprint 03 (autentikasi) harus menghormati `users.deleted_at`, `is_active`, dan relasi opsional `mitra_id`/`tuk_id`.
5. Seeder akun, role, dan permission belum boleh dibuat sebelum kebijakan keamanan Sprint 04.
6. Gunakan `DB::transaction()` untuk alur keputusan sertifikasi dan penerbitan sertifikat pada sprint terkait.
7. Validasi konflik jadwal asesor/TUK adalah logika aplikasi Sprint 15–16, bukan constraint database.
8. Dokumen dan bukti harus disimpan pada disk privat; database hanya menyimpan metadata dan path.
9. Sebelum deploy, jalankan verifikasi Docker Compose dan backup database sebelum `migrate --force`.

## 13. Kesimpulan

Sprint 02 telah menyelesaikan fondasi database, model, factory, seeder, pengujian, dan dokumentasi. Seluruh pengujian otomatis lulus pada PostgreSQL lokal dan fungsi Sprint 01 tetap berjalan.

Satu acceptance criterion, yaitu verifikasi runtime menggunakan Docker Compose, **belum dapat dibuktikan** karena Docker tidak tersedia pada mesin pengembangan ini. Sprint 02 belum dinyatakan selesai sepenuhnya sampai verifikasi Docker Compose dijalankan pada environment yang mendukung Docker.
