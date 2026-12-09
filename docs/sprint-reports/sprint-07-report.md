# Laporan Sprint 07 — Manajemen TUK

**Tanggal:** 9 Desember 2026  
**Versi aplikasi:** `1.0.0-sprint07`  
**Status:** Selesai dan lulus pengujian PostgreSQL.

## 1. Tujuan Sprint

Membangun modul Manajemen TUK pada SIM-SERTI KOMSINDO untuk:

- mengelola profil TUK dan relasinya dengan mitra;
- mengelola fasilitas/sarana uji;
- mengelola dokumen TUK secara privat;
- mengatur status dan verifikasi TUK;
- mencatat seluruh perubahan penting pada audit log;
- membatasi Admin TUK, Admin Mitra, Asesor, dan Asesi sesuai DataScope.

Sprint ini tidak membangun modul penjadwalan asesmen secara lengkap. Relasi jadwal yang sudah ada hanya dibaca untuk ringkasan dan DataScope.

## 2. Temuan Audit Sebelum Implementasi

| Area | Temuan | Tindakan |
| --- | --- | --- |
| Migration `tuks` | Tabel, foreign key, dan unique index `tuks.mitra_id` sudah ada sejak Sprint 02. | Tidak membuat tabel duplikat; menambah kolom profil/verifikasi melalui migration baru. |
| Model `Tuk` | Model hanya memiliki field dasar dan cast status lama `EntityStatus`. | Model diperluas, status dipindah ke `TukStatus`, relasi domain ditambahkan. |
| Controller/route | Belum ada controller, route, service, request, atau halaman TUK. Hanya `MitraTukController` untuk membuat TUK dari halaman mitra. | Membangun modul TUK lengkap dan mempertahankan route mitra. |
| Fasilitas | Hanya tersedia kolom `jsonb facilities` lama; belum ada tabel fasilitas terstruktur. | Kolom lama dipertahankan; dibuat tabel `tuk_facilities` dan relasi `facilityItems()`. |
| Dokumen | `file_attachments` sudah polimorfik dan dipakai modul Mitra. | Dokumen TUK memakai tabel dan pola storage/audit yang sama. |
| RBAC | Permission `tuks.view/create/update/delete` sudah ada. | Menambah 5 permission operasional TUK; total menjadi 61. |
| Policy | `TukPolicy` hanya memeriksa permission dasar. | Policy diperluas dengan scope, transisi status, fasilitas, dokumen, dan larangan hapus fisik. |
| DataScope | Scoping TUK belum membedakan Asesor/Asesi. | `DataScope::tuks()` diperluas untuk Admin TUK, Admin Mitra, Asesor, dan Asesi. |
| Docker | Docker CLI tidak tersedia pada mesin pengembangan. | Verifikasi dilakukan dengan PHP 8.2.29 + PostgreSQL 14.5; Docker tidak diklaim berhasil. |

Dependensi Sprint 06 tersedia dan lulus pengujian. Relasi mitra–TUK diperiksa langsung pada migration dan database sebelum implementasi.

## 3. Migration dan Perubahan Skema

### `2026_12_09_000001_add_management_fields_to_tuks_table.php`

Menambah kolom berikut secara aman tanpa menghapus data:

- `type`, `district`, `village`;
- `contact_position`, `contact_phone`, `contact_email`;
- `submitted_at`, `verified_at`, `verified_by` (FK `users`, `nullOnDelete`);
- `valid_from`, `valid_until`, `notes`;
- index pada `type`.

Migration juga memetakan status lama:

| Status lama | Status baru |
| --- | --- |
| `active` | `aktif` |
| `inactive` | `nonaktif` |
| `suspended` | `ditangguhkan` |
| `terminated`, `expired`, `archived` | `nonaktif` |
| `rejected` | `ditolak` |

`is_active` disinkronkan: hanya status `aktif` bernilai `true`. Default status menjadi `draft`. Migration **tidak** memakai `migrate:fresh` dan tidak menghapus baris.

### `2026_12_09_000002_create_tuk_facilities_table.php`

Membuat tabel `tuk_facilities`:

- `id`, `tuk_id` (FK `tuks`, cascade delete);
- `name`, `category`, `description`, `quantity`, `condition`, `notes`;
- `timestamps`;
- index `category` dan `condition`.

Kolom `tuks.facilities` (jsonb) tetap dipertahankan untuk kompatibilitas data lama dan dashboard.

## 4. Model dan Relasi

### `App\Modules\TUKManagement\Models\Tuk`

- Cast: `status` → `TukStatus`, tanggal, `is_active`, `capacity`, `facilities`.
- Relasi: `mitra`, `verifier`, `users`, `adminUsers`, `assessors`, `registrations`, `assessmentSchedules`, `facilityItems`, `documents`, `auditLogs`.
- Scope: `active`, `status`, `forMitra`, `search`.
- Method: `hasOperationalHistory()`, `isOperational()`, `statusLabel()`.
- `mitra_id` tidak pernah dimasukkan ke atribut update sehingga relasi mitra tidak dapat dipindahkan.

### `App\Modules\TUKManagement\Models\TukFacility`

- Cast `condition` → `TukFacilityStatus`.
- Relasi `tuk`, scope `category`, `goodCondition`.

### Enum baru

- `TukStatus`: `draft`, `menunggu_verifikasi`, `aktif`, `perlu_perbaikan`, `ditangguhkan`, `nonaktif`, `ditolak`.
- `TukFacilityStatus`: `baik`, `rusak_ringan`, `rusak_berat`, `tidak_tersedia`.
- `TukDocumentType`: `tuk_pengajuan`, `tuk_penetapan`, `tuk_fasilitas`, `tuk_foto_fasilitas`, `tuk_legalitas`, `tuk_pendukung`.

## 5. Fitur Profil TUK

- CRUD profil TUK dengan pencarian nama/kode/email/PIC/mitra, filter status, jenis, mitra, sorting tervalidasi, pagination, badge status, dan empty state.
- Field: identitas, jenis, alamat lengkap, kontak, penanggung jawab, kapasitas, masa berlaku, catatan.
- Kode TUK unik dan dapat dibuat otomatis (`TUK-YYYYMM-XXXXX`).
- TUK selalu dibuat sebagai `draft`; tidak otomatis aktif.
- Admin TUK tidak dapat mengubah `mitra_id`.
- Halaman detail menampilkan profil, mitra, alamat/kontak, status/verifikasi, fasilitas, dokumen, ringkasan jadwal, dan riwayat aktivitas.

## 6. Fitur Fasilitas

- CRUD fasilitas per TUK dengan kategori terkonfigurasi di `config/sim_serti.php`.
- Field: nama, kategori, deskripsi, jumlah, kondisi, catatan.
- Fasilitas selalu diambil melalui relasi `$tuk->facilityItems()`, sehingga ID fasilitas TUK lain menghasilkan 404.
- Setiap perubahan fasilitas dicatat pada audit log.

## 7. Fitur Dokumen

- Memakai `file_attachments` polimorfik, bukan tabel dokumen baru.
- Disimpan di disk privat `local`, path `tuks/{id}/documents`, nama file acak.
- Validasi MIME/ekstensi/ukuran melalui `StoreTukDocumentRequest`; default maksimum 5 MB.
- Unduhan hanya melalui route terotorisasi; path tidak pernah diambil dari request.
- Mendukung unggah, verifikasi, dan penghapusan dengan audit.
- Status verifikasi dokumen memakai `DocumentStatus` yang sudah ada.

## 8. Status dan Verifikasi

Transisi yang diizinkan:

```text
draft                -> menunggu_verifikasi
menunggu_verifikasi  -> aktif | perlu_perbaikan | ditolak
perlu_perbaikan      -> menunggu_verifikasi
aktif                -> ditangguhkan | nonaktif
ditangguhkan         -> aktif | nonaktif
ditolak              -> draft
nonaktif             -> (final)
```

Alasan wajib untuk `perlu_perbaikan`, `ditolak`, `ditangguhkan`, dan `nonaktif`. Setiap transisi mencatat aktor, waktu, status lama/baru, dan alasan pada `audit_logs`. Perubahan status tidak menghapus fasilitas, dokumen, jadwal, atau riwayat.

## 9. Permission, Policy, dan DataScope

Permission TUK:

- `tuks.view`, `tuks.create`, `tuks.update`, `tuks.delete`;
- `tuks.verify`, `tuks.activate`, `tuks.suspend`;
- `tuks.manage_facilities`, `tuks.manage_documents`.

Distribusi:

| Role | Akses TUK |
| --- | --- |
| Superadmin | Seluruh permission TUK. |
| Admin LSP | View, create, update, verify, activate, suspend, fasilitas, dokumen. |
| Direktur | View-only. |
| Admin Mitra | View TUK milik mitranya. |
| Admin TUK | View/update TUK sendiri, fasilitas, dokumen; tanpa verify/activate/suspend. |
| Asesor | View TUK yang terkait penugasan sah. |
| Asesi | View TUK yang terkait pendaftaran miliknya. |

`TukPolicy` memeriksa permission **dan** DataScope. Route dijaga middleware `permission`; controller memanggil `Gate::authorize`. Penyembunyian tombol tidak menjadi dasar keamanan.

Hapus fisik hanya diizinkan untuk Superadmin dan hanya jika tidak ada riwayat operasional (`users`, `assessors`, `registrations`, `assessmentSchedules`).

## 10. Route dan Halaman

17 route `tuks.*` terdaftar:

- `GET/POST /tuks`, `GET /tuks/create`, `GET /tuks/{tuk}`, `GET/PUT /tuks/{tuk}/edit`;
- `PATCH /tuks/{tuk}/status`;
- `GET/POST /tuks/{tuk}/facilities`, `PUT/DELETE /tuks/{tuk}/facilities/{facility}`;
- `GET/POST /tuks/{tuk}/documents`, `GET .../download`, `PATCH .../verify`, `DELETE ...`;
- `GET /tuks/{tuk}/activity`.

Halaman: daftar, tambah, edit, detail, fasilitas, dokumen, riwayat aktivitas. Seluruhnya memakai AdminLTE 4, Bootstrap 5, dan bahasa Indonesia.

## 11. Hasil Pengujian Aktual

Dijalankan dengan PHP 8.2.29 (memiliki `pdo_pgsql`) dan PostgreSQL 14.5, tanpa SQLite.

| Pemeriksaan | Hasil |
| --- | --- |
| `php artisan migrate --force` | Berhasil; 2 migration Sprint 07 diterapkan. |
| `php artisan db:seed --class=RbacSeeder --force` | Berhasil; 7 role, 61 permission. |
| `php artisan test tests/Feature/Tuk/TukManagementTest.php` | **19 passed, 122 assertions**. |
| `php artisan test` (seluruh suite) | **165 passed, 786 assertions**. |
| `vendor/bin/pint` pada file Sprint 07 | Berhasil. |
| `php artisan route:list --path=tuks` | 17 route terdaftar. |

Cakupan test Sprint 07:

- data dan relasi: FK valid, unique `mitra_id`, TUK tanpa fasilitas;
- otorisasi: tanpa permission, Admin TUK, Admin Mitra, Asesor, Asesi, IDOR fasilitas/dokumen;
- fasilitas: CRUD, scoping, audit;
- dokumen: unggah valid, file invalid, unduhan tidak sah, verifikasi, hapus, audit;
- status: transisi valid/tidak valid, alasan wajib, preservasi data historis;
- regresi: login, dashboard, Manajemen Mitra.

## 12. Kendala dan Pekerjaan Tertunda

### Kendala

- Docker CLI tidak tersedia pada mesin ini. `docker compose exec app ...` tidak dapat dijalankan; konfigurasi Docker dipertahankan tetapi belum diverifikasi pada Sprint 07.
- PHP default pada PATH tidak memiliki `pdo_pgsql`; seluruh perintah memakai `C:\laragon\bin\php\php-8.2.29\php.exe`.

### Pekerjaan tertunda (di luar cakupan Sprint 07)

- Modul penjadwalan asesmen lengkap dan penugasan asesor.
- UI khusus verifikasi TUK terpisah dari halaman detail (saat ini terintegrasi pada tab status).
- Laporan/ekspor daftar TUK.
- Kebijakan retensi dan penggantian dokumen TUK otomatis.
- Uji Docker/Compose/Nginx pada mesin dengan Docker.

## 13. Kesimpulan

Seluruh acceptance criteria Sprint 07 terpenuhi:

1. Profil TUK dikelola sesuai permission.
2. Relasi mitra–TUK ditegakkan database.
3. Satu mitra tidak dapat memiliki TUK kedua.
4. Admin TUK hanya mengakses TUK sendiri.
5. Fasilitas TUK dapat dikelola.
6. Dokumen TUK tersimpan privat.
7. Verifikasi dan transisi status terkontrol.
8. Perubahan penting tercatat pada audit log.
9. Data historis tetap terjaga.
10. Pengujian PostgreSQL lulus.
11. Tidak ada regresi Sprint 01–06.
12. Dokumentasi tersedia.
