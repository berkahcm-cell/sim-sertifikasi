# Manajemen Unit Kompetensi

Dokumen ini menjelaskan modul Manajemen Unit Kompetensi SIM-SERTI KOMSINDO yang dibangun pada Sprint 10. Modul ini mengelola struktur **Skema Sertifikasi → Unit Kompetensi → Elemen Kompetensi → Kriteria Unjuk Kerja (KUK)**.

> Catatan: seluruh contoh data pada dokumen ini bersifat ilustratif, bukan data resmi LSP Komsindo.

## 1. Ruang Lingkup

Sprint 10 menyediakan:

- CRUD (tambah, lihat, ubah, arsipkan) unit kompetensi yang selalu terikat pada skema sertifikasi.
- Pengelolaan elemen kompetensi di dalam unit.
- Pengelolaan KUK di dalam elemen.
- Pengurutan unit, elemen, dan KUK.
- Status unit `aktif` / `nonaktif`.
- Pencarian dan filter daftar unit.
- Import CSV dengan pratinjau, validasi, deteksi duplikat, dan konfirmasi.
- Export CSV daftar unit dan struktur hierarki lengkap.
- Audit log untuk pembuatan, perubahan, perubahan status, pengarsipan, import, dan export.
- Pembatasan akses berbasis role, permission, policy, dan DataScope.

Sprint 10 **tidak** membangun proses APL-02, penilaian mandiri, instrumen asesmen, atau keputusan kompeten/belum kompeten. Relasi ke tabel asesmen/APL-02 hanya dipakai untuk mendeteksi riwayat dan melindungi data historis.

## 2. Fondasi yang Digunakan Ulang

| Komponen | Sumber | Perlakuan |
| --- | --- | --- |
| `competency_units` | Sprint 02 | Reuse; migration aditif menambah field manajemen, status, audit user, soft delete. |
| `competency_elements` | Sprint 02 | Reuse; migration aditif menambah soft delete dan index urutan. |
| `performance_criteria` | Sprint 02 | Reuse; migration aditif menambah soft delete dan index urutan. |
| `assessment_instruments` | Sprint 02 | Reuse sebagai referensi asesmen; tidak diduplikasi. |
| `assessor_schemes` | Sprint 08 | Reuse untuk scoping Asesor; tidak membuat tabel otorisasi baru. |
| `audit_logs` | Sprint 04 | Reuse `AuditLogService`; tidak membuat tabel audit baru. |
| RBAC (`PermissionCatalog`, `RolePermissionMatrix`) | Sprint 04 | Reuse; menambah permission unit kompetensi. |

## 3. Alur Penggunaan

1. Admin LSP menyiapkan skema sertifikasi (Sprint 09).
2. Admin LSP membuat unit kompetensi dan memilih skema induk.
3. Pada halaman detail unit, Admin LSP menambah elemen kompetensi.
4. Pada setiap elemen, Admin LSP menambah KUK dan mengatur urutannya.
5. Unit dapat dinonaktifkan tanpa menghapus elemen/KUK.
6. Import massal dapat dilakukan melalui CSV dengan pratinjau terlebih dahulu.
7. Data dapat diekspor untuk pelaporan atau migrasi.

## 4. Aturan Bisnis

- Unit kompetensi **wajib** memiliki skema induk yang valid dan belum diarsipkan.
- Kode unit unik secara global di tabel `competency_units`.
- Skema dan kode unit tidak dapat diubah bila unit sudah dipakai pada asesmen atau APL-02.
- Field deskriptif, standar, referensi asesmen, dan status tetap dapat diperbarui walaupun unit sudah dipakai.
- Unit, elemen, dan KUK tidak dihapus permanen. Pengarsipan memakai soft delete.
- Unit tidak dapat diarsipkan bila memiliki:
  - item asesmen (`assessment_items`),
  - hasil asesmen (`assessment_results`),
  - jawaban APL-02 (`apl02_answers`),
  - instrumen asesmen (`assessment_instruments`).
- Elemen tidak dapat diarsipkan bila memiliki riwayat asesmen/APL-02 atau instrumen.
- KUK tidak dapat diarsipkan bila sudah dipakai pada asesmen atau APL-02.
- Status `nonaktif` menyelaraskan flag lama `is_active = false`, tetapi tidak menghapus data.
- Urutan kosong diisi otomatis dengan nilai maksimum + 1 pada lingkup induknya.

## 5. Integrasi Modul Lain

| Modul | Integrasi |
| --- | --- |
| Skema Sertifikasi | Daftar skema menampilkan jumlah unit; detail skema memiliki tab Unit Kompetensi. |
| Asesor | Asesor hanya melihat unit pada skema dengan kewenangan aktif dan belum kedaluwarsa. |
| Pendaftaran/Asesi | Asesi hanya melihat unit pada skema yang ia daftarkan. |
| Asesmen | Tabel asesmen mereferensikan unit/element/KUK; modul ini hanya membaca referensi untuk proteksi arsip. |
| APL-02 | Jawaban APL-02 direferensikan untuk proteksi arsip; pengelolaan APL-02 berada di sprint terpisah. |

## 6. Struktur Berkas Utama

- `app/Enums/CompetencyUnitStatus.php`
- `app/Modules/SchemeManagement/Models/CompetencyUnit.php`
- `app/Modules/SchemeManagement/Models/CompetencyElement.php`
- `app/Modules/SchemeManagement/Models/PerformanceCriterion.php`
- `app/Modules/SchemeManagement/Services/CompetencyUnitService.php`
- `app/Modules/SchemeManagement/Services/CompetencyImportService.php`
- `app/Modules/SchemeManagement/Http/Controllers/CompetencyUnitController.php`
- `app/Modules/SchemeManagement/Http/Controllers/CompetencyElementController.php`
- `app/Modules/SchemeManagement/Http/Controllers/PerformanceCriterionController.php`
- `app/Modules/SchemeManagement/Http/Controllers/CompetencyImportController.php`
- `app/Modules/SchemeManagement/Http/Controllers/CompetencyExportController.php`
- `app/Policies/CompetencyUnitPolicy.php`
- `app/Support/Rbac/DataScope.php`
- `resources/views/competency-units/*`
- `tests/Feature/Competency/CompetencyUnitManagementTest.php`

## 7. Batasan dan Pekerjaan Lanjutan

- Import/export memakai CSV karena belum ada pustaka Excel/PDF yang terpasang. Penambahan pustaka harus mempertimbangkan kompatibilitas Laravel 12 dan PHP 8.3.
- Import bersifat create-only. Pembaruan massal data yang sudah ada tidak termasuk Sprint 10.
- Kode unit, standar, dan referensi resmi harus diisi dari dokumen LSP; aplikasi tidak mengarang data.
- Relasi `scheme_version_id` pada unit/asesmen disiapkan untuk sprint berikutnya, belum diaktifkan.
