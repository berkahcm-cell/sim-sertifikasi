# Laporan Sprint 09 — Manajemen Skema Sertifikasi

**Tanggal:** 11 Desember 2026
**Versi aplikasi:** `1.0.0-sprint09`
**Status:** Selesai dan lulus pengujian PostgreSQL.

## 1. Tujuan Sprint

Membangun modul Manajemen Skema Sertifikasi pada SIM-SERTI KOMSINDO untuk:

- mengelola identitas, deskripsi, persyaratan, jenis, nomor dokumen, versi, dan masa berlaku skema;
- mengatur status skema melalui transisi resmi yang tervalidasi dan diaudit;
- menyimpan dokumen skema secara privat dengan unduhan terotorisasi;
- mempertahankan riwayat versi tanpa menimpa snapshot lama;
- melindungi skema yang sudah dipakai transaksi sertifikasi;
- membatasi akses per role melalui permission, policy, dan DataScope yang sudah ada;
- mencatat seluruh perubahan penting pada audit log.

Sprint ini **tidak** membangun pengelolaan unit kompetensi penuh, penjadwalan, penugasan asesor, atau pengelolaan TUK. Relasi yang sudah ada hanya dibaca untuk deteksi riwayat dan otorisasi.

## 2. Temuan Audit Sebelum Implementasi

| Area | Temuan | Tindakan |
| --- | --- | --- |
| Tabel `schemes` | Sudah ada sejak Sprint 02 dengan kode unik, nama, jenis, deskripsi, persyaratan, tanggal berlaku, `is_active`, dan status `EntityStatus`. | Reuse tabel; migration aditif menambah field manajemen dan memetakan status lama. |
| `scheme_versions` | Belum tersedia. | Membuat tabel snapshot versi imutabel; pendaftaran/asesmen belum memakai `scheme_version_id`. |
| `assessor_schemes` | Pivot kewenangan skema sudah ada sejak Sprint 08. | Reuse pivot; tidak membuat relasi asesor–skema kedua. |
| `file_attachments` | Sudah dipakai Mitra, TUK, dan Asesor. | Reuse relasi morph dan penyimpanan privat `local`. |
| `audit_logs` | Append-only dan dipakai lintas modul. | Reuse `AuditLogService`. |
| Permission | Katalog berisi 65 permission. | Menambah 3 permission menjadi 68; `schemes.delete` sudah ada. |
| Data lama | Seeder pengembangan memakai skema contoh. | Status lama dipetakan, data tidak dihapus; seeder menandai data sebagai data pengembangan. |
| Modul Assessment | Model jadwal berada di `App\Modules\Scheduling`, bukan `App\Modules\Assessment`. | Relasi riwayat memakai namespace yang benar. |

## 3. Hasil Implementasi

### 3.1 Skema Database

- `2026_12_09_000005_add_management_fields_to_schemes_table`
  - menambah `document_number`, `review_date`, `notes`, `submitted_at`, `verified_at`, `verified_by`, dan `published_at`;
  - menambah index `review_date` dan `published_at`;
  - memetakan status lama: `active → aktif`, `inactive → nonaktif`, `suspended → ditangguhkan`, `expired → kedaluwarsa`, `terminated/archived → nonaktif`;
  - status default menjadi `draft`.
- `2026_12_09_000006_create_scheme_versions_table`
  - snapshot versi dengan unique `(scheme_id, version)`;
  - menyimpan `is_current`, `change_reason`, `created_by`, `published_at`, dan `superseded_at`;
  - index `(scheme_id, is_current)`.

Migration bersifat aditif. Tidak ada `migrate:fresh` pada database pengembangan dan tidak ada penghapusan data.

### 3.2 Enum, Model, dan Relasi

- `App\Enums\SchemeStatus`: `draft`, `menunggu_verifikasi`, `aktif`, `perlu_perbaikan`, `ditangguhkan`, `nonaktif`, `kedaluwarsa`, lengkap dengan label, badge, transisi, dan aturan alasan wajib.
- `App\Enums\SchemeDocumentType`: dokumen skema, penetapan, pendukung, dan revisi.
- `App\Modules\SchemeManagement\Models\SchemeVersion`: snapshot versi dan relasi pembuat.
- `Scheme` diperluas: cast status, relasi `versions`, `currentVersion`, `documents`, `auditLogs`, `verifier`, `assessorSchemes`, scope `published` dan `search`, serta `hasOperationalHistory()` dan `hasReferenceDependencies()`.
- Tidak ada relasi asesor–skema baru; pivot Sprint 08 dipakai ulang.

### 3.3 Service, Controller, dan Request

- `SchemeManagementService`: pembuatan draft, pembaruan dengan proteksi field identitas, transisi status, pembuatan versi, dan pengarsipan.
- `SchemeDocumentService`: unggah/ganti, unduh terotorisasi, dan hapus dokumen privat.
- `SchemeController`, `SchemeDocumentController`, `SchemeVersionController`.
- Form Request: `StoreSchemeRequest`, `UpdateSchemeRequest`, `ChangeSchemeStatusRequest`, `StoreSchemeDocumentRequest`, `StoreSchemeVersionRequest`.
- 14 route skema dengan middleware permission dan otorisasi policy di backend.

### 3.4 Tampilan

- `schemes/index`, `create`, `edit`, `_form`, `show`, `documents`, `activity`.
- Komponen badge `x-scheme-status`.
- Daftar mendukung pencarian kode/nama/nomor dokumen/deskripsi, filter status dan jenis, sorting tervalidasi, pagination, badge status, dan empty state.
- Detail memuat tab identitas, status, versi, dokumen, asesor, dan riwayat aktivitas.
- Menu sidebar “Skema Sertifikasi” aktif menuju `schemes.index`.
- Validasi server-side dan pesan kesalahan berbahasa Indonesia.

### 3.5 Hak Akses

| Role | Kemampuan |
| --- | --- |
| Superadmin | Seluruh operasi, termasuk pengarsipan skema tanpa riwayat dan tanpa dependensi referensi. |
| Admin LSP | Melihat, membuat, mengubah, mengubah status, mengelola dokumen, dan membuat versi. Tidak dapat mengarsipkan. |
| Direktur | Melihat daftar dan detail skema. Tidak ada aksi persetujuan karena tidak dinyatakan eksplisit pada PRD. |
| Admin Mitra | Tidak memiliki akses manajemen skema global. |
| Admin TUK | Tidak memiliki akses manajemen skema global. |
| Asesor | Hanya melihat skema dengan kewenangan aktif dan belum kedaluwarsa. |
| Asesi | Hanya melihat skema aktif, dipublikasikan, dan masih berlaku. |

Policy memeriksa permission, role LSP, DataScope, dan status riwayat. ID pada URL tidak dapat memperluas akses.

### 3.6 Status dan Pengarsipan

- Skema baru selalu berstatus `draft`; tidak pernah aktif otomatis.
- Transisi divalidasi dari status asal ke status tujuan.
- Alasan wajib untuk `perlu_perbaikan`, `ditangguhkan`, `nonaktif`, dan `kedaluwarsa`.
- Aktivasi memerlukan verifikasi dan mencatat `verified_at`, `verified_by`, serta `published_at`.
- Skema dengan riwayat operasional tidak boleh diubah identitasnya secara destruktif; perubahan harus melalui versi baru.
- Pengarsipan memakai soft delete dan hanya untuk Superadmin tanpa riwayat operasional serta tanpa unit kompetensi/instrumen.
- Status aktif tidak otomatis menyatakan pemenuhan seluruh persyaratan regulasi atau akreditasi.

### 3.7 Versi dan Dokumen

- Versi awal dibuat saat skema dibuat dan ditandai `is_current`.
- Aksi “Buat Versi Baru” menonaktifkan snapshot lama dengan `superseded_at`, membuat snapshot baru, dan mengembalikan skema ke `draft`/`menunggu_verifikasi`.
- Versi lama tidak ditimpa dan tetap dapat dibaca pada riwayat.
- Dokumen disimpan pada `storage/app/private/schemes/{id}/documents` dengan nama acak, validasi MIME/ekstensi/ukuran, dan tanpa URL publik permanen.
- Penggantian dokumen menghapus file lama secara terkontrol dan mencatat audit; penghapusan dokumen juga diaudit.

### 3.8 Audit

Aksi yang dicatat: `scheme.created`, `scheme.updated`, `scheme.status_changed`, `scheme.document_uploaded`, `scheme.document_replaced`, `scheme.document_deleted`, `scheme.version_created`, dan `scheme.archived`.

Audit tidak menyimpan password, token, atau isi dokumen.

## 4. Pengujian

- `tests/Feature/Scheme/SchemeManagementTest.php`: **11 test, 140 assertion**.
- Seluruh suite: **189 test lulus, 1059 assertion**.
- Cakupan: CRUD, field wajib, keunikan kode, validasi tanggal, transisi status dan alasan, versi, dokumen privat dan otorisasi unduh, permission role, IDOR, akses asesi ke skema tidak dipublikasikan, integritas relasi asesor, perlindungan skema terpakai, dan regresi modul sebelumnya.
- Perintah: `C:\laragon\bin\php\php-8.2.29\php.exe artisan test`.
- `vendor/bin/pint` dijalankan pada berkas Sprint 09.

## 5. Kendala

- Verifikasi runtime Docker Compose tidak dapat dijalankan karena Docker CLI tidak tersedia di lingkungan pengembangan ini. Pengujian dilakukan langsung terhadap PostgreSQL 14.5.
- `scheme_versions` belum dirujuk oleh tabel pendaftaran/asesmen. Integrasi `scheme_version_id` disiapkan untuk sprint pendaftaran dan asesmen, bukan diaktifkan pada sprint ini.
- Relasi skema–TUK belum dibuat karena aturannya belum disetujui LSP dan berada di luar lingkup sprint.

## 6. Data dan Aturan yang Perlu Konfirmasi LSP

- Daftar jenis skema (`okupasi`, `klaster`, `lainnya`) masih katalog awal, bukan klasifikasi resmi.
- Kode skema, nama resmi, nomor penetapan, dan masa berlaku harus diisi dari dokumen resmi LSP; aplikasi tidak mengarang data tersebut.
- Kewenangan verifikasi/aktivasi saat ini melekat pada Admin LSP. Bila SOP LSP mewajibkan persetujuan Direktur, permission dan alur approval perlu ditambahkan pada sprint berikutnya.
- Ketentuan retensi versi dan dokumen lama perlu disesuaikan dengan SOP arsip LSP.
- Kebutuhan relasi skema–TUK dan aturan penugasan asesor per skema perlu dikonfirmasi sebelum diaktifkan.

## 7. Berkas Utama

- `app/Enums/SchemeStatus.php`
- `app/Enums/SchemeDocumentType.php`
- `app/Modules/SchemeManagement/Models/Scheme.php`
- `app/Modules/SchemeManagement/Models/SchemeVersion.php`
- `app/Modules/SchemeManagement/Services/SchemeManagementService.php`
- `app/Modules/SchemeManagement/Services/SchemeDocumentService.php`
- `app/Modules/SchemeManagement/Http/Controllers/Scheme*.php`
- `app/Modules/SchemeManagement/Http/Requests/*Scheme*.php`
- `app/Modules/SchemeManagement/Database/Migrations/2026_12_09_000005_*`
- `app/Modules/SchemeManagement/Database/Migrations/2026_12_09_000006_*`
- `app/Policies/SchemePolicy.php`
- `app/Support/Rbac/DataScope.php`
- `app/Modules/SchemeManagement/routes/web.php`
- `resources/views/schemes/*`
- `tests/Feature/Scheme/SchemeManagementTest.php`
