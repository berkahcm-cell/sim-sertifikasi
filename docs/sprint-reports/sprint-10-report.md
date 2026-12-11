# Laporan Sprint 10 — Manajemen Unit Kompetensi

**Tanggal:** 11 Desember 2026
**Versi aplikasi:** `1.0.0-sprint10`
**Status:** Selesai dan lulus pengujian PostgreSQL.

## 1. Tujuan Sprint

Membangun modul Manajemen Unit Kompetensi yang terintegrasi dengan Skema Sertifikasi untuk:

- mengelola unit kompetensi dan mengaitkannya dengan skema valid;
- mengelola elemen kompetensi dan Kriteria Unjuk Kerja (KUK) secara bertingkat;
- mengatur urutan dan status unit;
- menyediakan pencarian, filter, dan pagination;
- menyediakan import CSV dengan pratinjau, validasi, deteksi duplikat, dan konfirmasi;
- menyediakan export CSV unit dan hierarki lengkap;
- melindungi data historis asesmen/APL-02;
- menerapkan RBAC, policy, DataScope, dan audit yang sudah tersedia.

Sprint ini **tidak** membangun proses APL-02, penilaian mandiri, instrumen asesmen, atau keputusan kompetensi. Relasi ke tabel asesmen/APL-02 hanya dibaca untuk deteksi riwayat.

## 2. Temuan Audit Sebelum Implementasi

| Area | Temuan | Tindakan |
| --- | --- | --- |
| `competency_units` | Sudah ada sejak Sprint 02: `scheme_id`, `code` unik, `title`, `description`, `sort_order`, `is_active`. | Reuse tabel; migration aditif menambah field standar, referensi asesmen, status, audit user, dan soft delete. |
| `competency_elements` | Sudah ada; FK `cascadeOnDelete` ke unit. | Reuse; menambah soft delete dan index urutan. |
| `performance_criteria` | Sudah ada; FK `cascadeOnDelete` ke elemen. | Reuse; menambah soft delete dan index urutan. |
| `assessment_instruments` | Sudah ada dan dapat merujuk unit/element. | Reuse sebagai referensi asesmen; tidak membuat tabel duplikat. |
| `assessment_items`, `assessment_results`, `apl02_answers` | FK `nullOnDelete` ke unit/element/KUK. | Dipakai untuk mendeteksi riwayat dan memblokir arsip/penghapusan destruktif. |
| `assessor_schemes` | Pivot kewenangan asesor–skema Sprint 08. | Reuse untuk DataScope unit; tidak membuat otorisasi baru. |
| `audit_logs` | Append-only, dipakai lintas modul. | Reuse `AuditLogService`. |
| Permission | 68 permission setelah Sprint 09. | Menambah 8 permission menjadi 76. |
| Pustaka Excel/PDF | Tidak ada di `composer.json`. | Import/export memakai CSV; PDF tidak dipaksakan. |
| Docker | Docker CLI tidak tersedia di lingkungan ini. | Pengujian dijalankan langsung terhadap PostgreSQL 14.5. |

## 3. Hasil Implementasi

### 3.1 Skema Database

Migration aditif: `2026_12_10_000001_add_management_fields_to_competency_tables.php`.

- `competency_units`:
  - menambah `standard_reference`, `standard_version`, `assessment_reference`, `status`, `created_by`, `updated_by`, dan `deleted_at`;
  - index `(scheme_id, sort_order)` dan `status`;
  - menyelaraskan `status` dengan `is_active` data lama (`true → aktif`, `false → nonaktif`).
- `competency_elements`: menambah `deleted_at` dan index `(competency_unit_id, sort_order)`.
- `performance_criteria`: menambah `deleted_at` dan index `(competency_element_id, sort_order)`.

Tidak ada `migrate:fresh` pada database pengembangan dan tidak ada penghapusan data.

### 3.2 Enum, Model, dan Relasi

- `App\Enums\CompetencyUnitStatus`: `aktif` dan `nonaktif`, dengan label, badge, dan helper operasional.
- `CompetencyUnit`: `SoftDeletes`, field baru, cast status, relasi `scheme`, `elements`, `creator`, `updater`, `auditLogs`, serta relasi riwayat asesmen/APL-02; scope `active`, `status`, `forScheme`, `search`.
- `CompetencyElement`: `SoftDeletes`, relasi `unit`, `performanceCriteria` terurut, relasi riwayat, scope `search`.
- `PerformanceCriterion`: `SoftDeletes`, relasi `element`, relasi riwayat, scope `search`.
- `hasOperationalHistory()` dan `hasReferenceDependencies()` dipakai policy dan service untuk proteksi arsip.

### 3.3 Service, Controller, dan Request

- `CompetencyUnitService`: CRUD unit, perubahan status, pengarsipan bertingkat, CRUD elemen/KUK, penentuan urutan otomatis, dan audit.
- `CompetencyImportService`: parsing CSV, validasi header/baris, deteksi duplikat, agregasi unit→elemen→KUK, commit transaksional, dan audit import.
- Controller:
  - `CompetencyUnitController` (index, create, store, show, edit, update, status, destroy);
  - `CompetencyElementController` (store, update, destroy);
  - `PerformanceCriterionController` (store, update, destroy);
  - `CompetencyImportController` (index, template, preview, confirm, cancel, history);
  - `CompetencyExportController` (units, hierarchy).
- Form Request: unit store/update, status, elemen store/update, KUK store/update, preview import.
- 22 route unit kompetensi dengan middleware permission dan otorisasi policy di backend.

### 3.4 Tampilan

- `competency-units/index`, `create`, `edit`, `_form`, `show`, `import`, `import-preview`, `import-history`.
- Komponen badge `x-competency-unit-status`.
- Daftar mendukung pencarian, filter skema/status, pagination, badge status, dan empty state.
- Detail unit menampilkan ringkasan, identitas, status, accordion elemen, tabel KUK, form tambah/edit/arsip, dan riwayat aktivitas.
- Daftar skema menampilkan jumlah unit; detail skema memiliki tab Unit Kompetensi.
- Menu sidebar “Unit Kompetensi” aktif menuju `competency-units.index`.
- Validasi server-side dan pesan berbahasa Indonesia.

### 3.5 Hak Akses

| Role | Kemampuan |
| --- | --- |
| Superadmin | Seluruh operasi, termasuk arsip unit tanpa riwayat/dependensi. |
| Admin LSP | Melihat, membuat, mengubah, mengubah status, mengelola elemen/KUK, import, export, dan arsip tanpa riwayat. |
| Direktur | Melihat dan export; tidak dapat membuat/mengubah. |
| Admin Mitra | Tidak memiliki akses master unit kompetensi. |
| Admin TUK | Tidak memiliki akses master unit kompetensi. |
| Asesor | Melihat unit pada skema dengan kewenangan aktif dan belum kedaluwarsa. |
| Asesi | Melihat unit pada skema yang ia daftarkan. |

Policy, middleware, dan DataScope diterapkan konsisten. ID pada URL tidak dapat memperluas akses; elemen/KUK yang tidak cocok dengan unit menghasilkan HTTP 404.

### 3.6 Status dan Pengarsipan

- Unit baru default `aktif`; status nonaktif menyelaraskan `is_active = false` tanpa menghapus data.
- Unit dengan riwayat asesmen/APL-02 tidak dapat diubah skema/kodenya; field deskriptif dan status tetap dapat diperbarui.
- Unit, elemen, dan KUK diarsipkan memakai soft delete.
- Arsip diblokir bila ada item/hasil asesmen, jawaban APL-02, atau instrumen.
- Pengarsipan unit ikut mengarsipkan elemen dan KUK turunannya secara terkontrol.

### 3.7 Import dan Export

- Import CSV: satu baris = satu KUK; unit/element berulang dikelompokkan otomatis.
- Header wajib divalidasi; header tidak dikenal diabaikan.
- Validasi: kode skema, format kode unit, duplikat kode unit (termasuk arsip), konsistensi judul, duplikat KUK per elemen, dan status unit.
- Pratinjau disimpan di sesi; konfirmasi ditolak bila tidak valid; import berjalan dalam transaksi.
- Export CSV daftar unit dan hierarki lengkap, mengikuti DataScope dan filter.
- Template import tersedia dalam format CSV.

### 3.8 Audit

Aksi yang dicatat: `competency_unit.created`, `competency_unit.updated`, `competency_unit.status_changed`, `competency_unit.archived`, `competency_element.created`, `competency_element.updated`, `competency_element.archived`, `performance_criterion.created`, `performance_criterion.updated`, `performance_criterion.archived`, `competency.imported`, dan `competency_units.exported`.

Audit tidak menyimpan data sensitif.

## 4. Pengujian

- `tests/Feature/Competency/CompetencyUnitManagementTest.php`: **13 test, 120 assertion**.
- Seluruh suite: **202 test lulus, 1187 assertion**.
- Cakupan: CRUD unit, relasi skema–unit, CRUD elemen/KUK, validasi kode/status, urutan, integritas foreign key, pengarsipan, import valid/tidak valid/duplikat, export, permission seluruh role, IDOR, akses lintas skema, dan perlindungan data historis.
- Perintah: `C:\laragon\bin\php\php-8.2.29\php.exe artisan test`.
- `vendor/bin/pint` dijalankan pada berkas Sprint 10.

## 5. Kendala

- Verifikasi runtime Docker Compose tidak dapat dijalankan karena Docker CLI tidak tersedia. Pengujian dilakukan langsung terhadap PostgreSQL 14.5.
- Pustaka Excel/PDF belum tersedia, sehingga import/export memakai CSV. Penambahan pustaka harus mempertimbangkan kompatibilitas Laravel 12/PHP 8.3.
- Import bersifat create-only; pembaruan massal data lama belum termasuk sprint ini.

## 6. Data dan Aturan yang Perlu Konfirmasi LSP

- Kode unit, judul, standar, dan referensi asesmen harus diisi dari dokumen resmi LSP; aplikasi tidak mengarang data.
- Format kode unit yang diterima saat ini: huruf, angka, titik, garis bawah, dan tanda hubung.
- Kebijakan retensi data arsip dan kebutuhan pembaruan massal perlu dikonfirmasi dengan SOP LSP.
- Kebutuhan export PDF dan format Excel resmi perlu dikonfirmasi sebelum menambah pustaka.

## 7. Berkas Utama

- `app/Enums/CompetencyUnitStatus.php`
- `app/Modules/SchemeManagement/Models/CompetencyUnit.php`
- `app/Modules/SchemeManagement/Models/CompetencyElement.php`
- `app/Modules/SchemeManagement/Models/PerformanceCriterion.php`
- `app/Modules/SchemeManagement/Services/CompetencyUnitService.php`
- `app/Modules/SchemeManagement/Services/CompetencyImportService.php`
- `app/Modules/SchemeManagement/Http/Controllers/Competency*.php`
- `app/Modules/SchemeManagement/Http/Controllers/PerformanceCriterionController.php`
- `app/Modules/SchemeManagement/Http/Requests/*Competency*.php`
- `app/Modules/SchemeManagement/Database/Migrations/2026_12_10_000001_*`
- `app/Policies/CompetencyUnitPolicy.php`
- `app/Support/Rbac/DataScope.php`
- `app/Support/Rbac/PermissionCatalog.php`
- `app/Support/Rbac/RolePermissionMatrix.php`
- `app/Modules/SchemeManagement/routes/web.php`
- `resources/views/competency-units/*`
- `docs/competency-units/*`
- `tests/Feature/Competency/CompetencyUnitManagementTest.php`
