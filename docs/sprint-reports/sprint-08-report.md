# Laporan Sprint 08 — Manajemen Asesor

**Tanggal:** 9 Desember 2026
**Versi aplikasi:** `1.0.0-sprint08`
**Status:** Selesai dan lulus pengujian PostgreSQL.

## 1. Tujuan Sprint

Membangun modul Manajemen Asesor pada SIM-SERTI KOMSINDO untuk:

- mengelola profil asesor dan akun pengguna yang tertaut;
- mencatat identitas, kontak, alamat, nomor registrasi, sertifikat, dan masa berlaku;
- mengelola kualifikasi/kompetensi asesor;
- mengelola kewenangan skema sertifikasi;
- mengelola dokumen asesor secara privat;
- mengatur status dan pengarsipan asesor dengan aman;
- mencatat seluruh perubahan penting pada audit log;
- membatasi akses Admin Mitra, Admin TUK, Asesor, dan Asesi sesuai DataScope.

Sprint ini **tidak** membangun penjadwalan atau penugasan asesor. Relasi jadwal yang sudah ada hanya dibaca untuk mendeteksi riwayat operasional dan DataScope. Penjadwalan/penugasan tetap menjadi lingkup Sprint 15–16.

## 2. Temuan Audit Sebelum Implementasi

| Area | Temuan | Tindakan |
| --- | --- | --- |
| Migration `assessors` | Tabel sudah ada sejak Sprint 02 dengan field dasar dan unique constraint. | Tidak membuat tabel duplikat; menambah kolom `title` dan index pencarian melalui migration baru. |
| `assessor_schemes` | Pivot kewenangan skema sudah ada. | Reuse pivot; penonaktifan memakai `is_active = false`, bukan hapus baris. |
| Model `Assessor` | Cast status memakai `EntityStatus`. | Diganti `AssessorStatus`; nilai lama `terminated` dipetakan ke `inactive`. |
| `file_attachments` | Sudah dipakai Mitra dan TUK. | Reuse melalui relasi morph, tanpa tabel dokumen baru. |
| `audit_logs` | Sudah append-only. | Reuse `AuditLogService` untuk seluruh aksi asesor. |
| Permission | Katalog memiliki 61 permission. | Menambah 4 permission asesor menjadi 65. |
| Route `UserManagement` | Berisi auth, user, role, dan permission. | Route asesor ditambahkan tanpa menimpa route lama. |

## 3. Hasil Implementasi

### 3.1 Skema Database

- `2026_12_09_000003_add_management_fields_to_assessors_table`
  - menambah `title` (nullable);
  - menambah index `certificate_number` dan `certificate_expires_at`;
  - menyelaraskan status lama (`terminated` menjadi `inactive`) dan `is_active`.
- `2026_12_09_000004_create_assessor_qualifications_table`
  - tabel `assessor_qualifications` dengan FK `assessor_id` (cascade delete);
  - unique `(assessor_id, document_number)`;
  - index `type`, `expires_at`, dan `is_active`.

Migration bersifat aditif. Tidak ada `migrate:fresh` dan tidak ada penghapusan database.

### 3.2 Model dan Enum

- `App\Enums\AssessorStatus`: `active`, `suspended`, `inactive`, `expired`, `archived`.
- `App\Enums\AssessorDocumentType`: jenis dokumen asesor.
- `App\Modules\UserManagement\Models\AssessorQualification`.
- `Assessor` diperluas: `title`, `qualifications()`, `documents()`, `auditLogs()`, scope `active/status/forMitra/forTuk/search`, `hasOperationalHistory()`, `isOperational()`, `displayName()`.

### 3.3 Service dan Controller

- `AssessorManagementService`: CRUD, transisi status, kualifikasi, kewenangan skema, dan pengarsipan.
- `AssessorDocumentService`: unggah, verifikasi, unduh, dan hapus dokumen privat.
- `AssessorController`, `AssessorQualificationController`, `AssessorSchemeController`, `AssessorDocumentController`.
- 8 Form Request dengan validasi dan otorisasi policy.

### 3.4 Tampilan

- `assessors/index`, `create`, `edit`, `_form`, `show`, `qualifications`, `schemes`, `documents`, `activity`.
- Komponen badge `x-assessor-status`.
- Menu sidebar “Asesor” aktif menuju `assessors.index`.

### 3.5 Hak Akses

| Role | Kemampuan |
| --- | --- |
| Superadmin | Seluruh operasi, termasuk pengarsipan asesor tanpa riwayat operasional. |
| Admin LSP | Membuat, mengubah, mengubah status, mengelola kualifikasi/skema/dokumen. |
| Direktur | Melihat daftar dan detail asesor. |
| Admin Mitra | Melihat asesor milik mitranya. |
| Admin TUK | Melihat asesor TUK-nya. |
| Asesor | Melihat profil asesor miliknya. |
| Asesi | Tidak memiliki akses manajemen asesor. |

### 3.6 Status dan Pengarsipan

- Status awal `active`; status hanya berubah melalui aksi transisi resmi dengan alasan untuk status nonaktif.
- Form edit tidak dapat mengubah status.
- `archived` bersifat final.
- Penghapusan fisik diganti soft delete dan hanya untuk Superadmin tanpa riwayat operasional.

### 3.7 Audit

Aksi yang dicatat: `assessor.created`, `assessor.updated`, `assessor.status_changed`, `assessor.qualification_created/updated/deleted`, `assessor.scheme_authorized/updated/deactivated`, `assessor.document_uploaded/verified/deleted`, dan `assessor.archived`.

## 4. Pengujian

- `tests/Feature/Assessor/AssessorManagementTest.php`: 13 test, 126 assertion.
- Seluruh suite: **178 test lulus, 916 assertion**.
- Regresi Sprint 01–07 (auth, RBAC, dashboard, mitra, TUK, database constraint, seeder) tetap lulus.
- Route asesor terdaftar: **22 route**.
- `vendor/bin/pint` dijalankan pada berkas Sprint 08.

## 5. Keterbatasan

- Verifikasi runtime Docker tidak dapat dijalankan karena Docker CLI tidak tersedia di lingkungan pengembangan ini.
- Penjadwalan dan penugasan asesor tidak termasuk Sprint 08.
- Unit kompetensi detail (elemen/KUK) tetap berada pada modul skema Sprint 09–10; Sprint 08 mencatat kualifikasi dan kewenangan skema.

## 6. Berkas Utama

- `app/Enums/AssessorStatus.php`
- `app/Enums/AssessorDocumentType.php`
- `app/Modules/UserManagement/Models/Assessor.php`
- `app/Modules/UserManagement/Models/AssessorQualification.php`
- `app/Modules/UserManagement/Services/AssessorManagementService.php`
- `app/Modules/UserManagement/Services/AssessorDocumentService.php`
- `app/Modules/UserManagement/Http/Controllers/Assessor*.php`
- `app/Policies/AssessorPolicy.php`
- `app/Modules/UserManagement/routes/web.php`
- `resources/views/assessors/*`
- `tests/Feature/Assessor/AssessorManagementTest.php`
