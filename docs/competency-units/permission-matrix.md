# Matriks Permission — Unit Kompetensi

Modul ini memakai RBAC Sprint 04 (`spatie/laravel-permission`) tanpa sistem permission baru. Otorisasi diterapkan di tiga lapis:

1. **Middleware route** — menolak request tanpa permission dasar.
2. **Policy** (`CompetencyUnitPolicy`) — memeriksa permission + role LSP + DataScope + riwayat.
3. **DataScope** — membatasi query daftar/detail agar ID pada URL tidak memperluas akses.

## 1. Permission Baru

| Permission | Label |
| --- | --- |
| `competency_units.view` | Melihat unit kompetensi |
| `competency_units.create` | Menambah unit kompetensi |
| `competency_units.update` | Mengubah unit kompetensi |
| `competency_units.delete` | Mengarsipkan unit kompetensi |
| `competency_units.import` | Mengimpor unit kompetensi |
| `competency_units.export` | Mengekspor unit kompetensi |
| `competency_elements.manage` | Mengelola elemen kompetensi |
| `performance_criteria.manage` | Mengelola kriteria unjuk kerja (KUK) |

Permission ditambahkan pada grup katalog `competency_units`. Superadmin otomatis menerima seluruh permission karena `RolePermissionMatrix` memakai `PermissionCatalog::all()`.

## 2. Matriks Role

| Kemampuan | Superadmin | Admin LSP | Direktur | Admin Mitra | Admin TUK | Asesor | Asesi |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Lihat daftar/detail unit | Ya | Ya | Ya | Tidak | Tidak | Ya (skema berwenang) | Ya (skema terdaftar) |
| Tambah unit | Ya | Ya | Tidak | Tidak | Tidak | Tidak | Tidak |
| Ubah unit | Ya | Ya | Tidak | Tidak | Tidak | Tidak | Tidak |
| Ubah status unit | Ya | Ya | Tidak | Tidak | Tidak | Tidak | Tidak |
| Arsipkan unit | Ya | Ya (bila tanpa riwayat/dependensi) | Tidak | Tidak | Tidak | Tidak | Tidak |
| Kelola elemen | Ya | Ya | Tidak | Tidak | Tidak | Tidak | Tidak |
| Kelola KUK | Ya | Ya | Tidak | Tidak | Tidak | Tidak | Tidak |
| Import CSV | Ya | Ya | Tidak | Tidak | Tidak | Tidak | Tidak |
| Export CSV | Ya | Ya | Ya | Tidak | Tidak | Tidak | Tidak |

Catatan:
- Walaupun Admin LSP memiliki permission `competency_units.delete`, Policy tetap memblokir arsip bila unit memiliki riwayat asesmen, APL-02, atau instrumen.
- Direktur memiliki `competency_units.view` dan `competency_units.export` untuk kebutuhan baca/laporan, tanpa hak mengubah.
- Admin Mitra dan Admin TUK sengaja tidak memiliki permission unit kompetensi karena unit bersifat master LSP, bukan data mitra/TUK.
- Asesor dan Asesi hanya mendapat `competency_units.view`; pembatasan skema dilakukan DataScope.

## 3. DataScope

`DataScope::competencyUnits(User)`:

| Role | Query |
| --- | --- |
| Superadmin, Admin LSP, Direktur | Semua unit. |
| Asesor | Unit pada skema dengan `assessor_schemes.is_active = true` dan belum kedaluwarsa untuk asesor terkait. |
| Asesi | Unit pada skema yang memiliki `registrations` milik applicant dengan `user_id` pengguna. |
| Admin Mitra, Admin TUK, lainnya | Tidak ada hasil (`1 = 0`). |

Daftar skema pada form/filter memakai `DataScope::schemes(User)` yang konsisten dengan aturan di atas.

## 4. Policy

`app/Policies/CompetencyUnitPolicy.php`:

| Method | Aturan |
| --- | --- |
| `viewAny` | Punya `competency_units.view`. |
| `view` | Punya `competency_units.view` dan unit berada dalam DataScope pengguna. |
| `create` | Punya `competency_units.create` dan role Superadmin/Admin LSP. |
| `update` | Punya `competency_units.update`, role LSP, dan unit terlihat. |
| `delete` | Punya `competency_units.delete`, role LSP, unit terlihat, tanpa riwayat operasional, tanpa dependensi referensi. |
| `changeStatus` | Sama dengan `update`. |
| `manageElements` | Punya `competency_elements.manage`, role LSP, unit terlihat. |
| `manageCriteria` | Punya `performance_criteria.manage`, role LSP, unit terlihat. |
| `import` | Punya `competency_units.import`, role Superadmin/Admin LSP. |
| `export` | Punya `competency_units.export`, role Superadmin/Admin LSP/Direktur. |

## 5. Proteksi IDOR dan Lintas Skema

- Route elemen/KUK memakai parameter `{unit}/{element}/{criterion}` dengan `whereNumber`.
- Controller memverifikasi `element.competency_unit_id == unit.id` dan `criterion.competency_element_id == element.id`; ketidaksesuaian menghasilkan HTTP 404.
- Policy `view`/`update` memakai DataScope sehingga unit milik skema di luar kewenangan menghasilkan HTTP 403.
- Tidak ada endpoint yang menerima `scheme_id` dari URL tanpa pemeriksaan DataScope pada query unit.

## 6. Audit

Aksi yang dicatat: `competency_unit.created`, `competency_unit.updated`, `competency_unit.status_changed`, `competency_unit.archived`, `competency_element.created`, `competency_element.updated`, `competency_element.archived`, `performance_criterion.created`, `performance_criterion.updated`, `performance_criterion.archived`, `competency.imported`, dan `competency_units.exported`.

Audit tidak menyimpan kata sandi, token, atau data sensitif lain.
