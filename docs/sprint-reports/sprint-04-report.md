# Laporan Sprint 04 — Role-Based Access Control (RBAC)

Tanggal penyelesaian: 6 Desember 2026

## 1. Status

Sprint 04 **selesai secara fungsional** untuk lingkungan pengembangan lokal berbasis PostgreSQL. Seluruh acceptance criteria yang dapat diuji tanpa route modul Sprint 05–22 telah dipenuhi. Verifikasi runtime Docker belum dilakukan karena Docker tidak tersedia pada mesin pengembangan.

## 2. Temuan Audit Sprint 01–03

| Area | Temuan | Tindakan Sprint 04 |
| --- | --- | --- |
| Framework | Laravel 12 berjalan, timezone `Asia/Jakarta`, locale `id`. | Dipertahankan. |
| Database | PostgreSQL 14.5, database `sim_serti_komsindo` dan test `sim_serti_komsindo_test`. | Seluruh pengujian memakai PostgreSQL. |
| Autentikasi | Login email/username, reset password, throttling, profil, riwayat login berjalan. | Dipertahankan; tidak ada regresi. |
| Spatie | `spatie/laravel-permission` 6.25.0 sudah terpasang, trait `HasRoles` aktif, tabel permission sudah dimigrasikan. | Dipakai sebagai satu-satunya sistem role. |
| Middleware | Alias `role`, `permission`, `role_or_permission` sudah terdaftar; route pengguna masih memakai `role:superadmin\|admin_lsp`. | Route pengguna dipindah ke permission granular. |
| Role | `RoleSeeder` membuat 7 role, tetapi belum ada katalog permission dan matriks role-permission. | Ditambahkan `PermissionSeeder`, `RolePermissionSeeder`, `RbacSeeder`. |
| Permission | Tabel permission ada, tetapi data permission belum di-seed pada database pengembangan. | 51 permission di-seed dan diverifikasi. |
| Dashboard | Hanya dilindungi `auth`. | Ditambah `permission:dashboard.view`. |
| Data scope | Belum ada pembatasan backend per mitra/TUK/penugasan/akun. | Ditambahkan `DataScope` dan policy. |
| Sidebar | Menu statis dan pengecekan `canManageUsers()`. | Diganti `MenuBuilder` berbasis permission. |
| Model User | Import `AssessmentSchedule` memakai namespace yang salah. | Diperbaiki ke `App\Modules\Scheduling\Models\AssessmentSchedule`. |
| Audit | `audit_logs` sudah tersedia dan append-only. | Dipakai untuk perubahan role/permission. |
| Docker | Docker tidak terpasang di mesin pengembangan. | Tidak diklaim sebagai terverifikasi. |

## 3. Paket dan Versi

| Komponen | Versi |
| --- | --- |
| Laravel | 12.x |
| PHP lokal | 8.2.29 (Laragon, dengan `pdo_pgsql`) |
| Target PHP | 8.3 (Docker) |
| PostgreSQL | 14.5 |
| `spatie/laravel-permission` | 6.25.0 |
| AdminLTE | 4.10 |
| Bootstrap | 5.3 |
| Node.js / Vite | 22 / 7 |

Catatan: paket tidak dinaikkan ke versi 8 karena versi tersebut mensyaratkan PHP 8.3, sedangkan lingkungan pengembangan lokal memakai PHP 8.2.29. Versi 6.25.0 kompatibel dengan Laravel 12.

## 4. Role yang Dibuat

1. `superadmin` — Superadmin
2. `admin_lsp` — Admin LSP
3. `direktur` — Direktur
4. `admin_mitra` — Admin Mitra
5. `admin_tuk` — Admin TUK
6. `asesor` — Asesor
7. `asesi` — Asesi

Semua role memakai guard `web`. Seeder bersifat idempoten; menjalankan `RbacSeeder` berulang tidak menggandakan role atau permission.

## 5. Permission

Total **51 permission** pada 18 modul:

- Dashboard: `dashboard.view`
- Pengguna: `users.view`, `users.create`, `users.update`, `users.delete`, `users.assign_role`
- Role: `roles.view`, `roles.create`, `roles.update`, `roles.delete`
- Permission: `permissions.view`
- Mitra: `mitras.view`, `mitras.create`, `mitras.update`, `mitras.delete`
- TUK: `tuks.view`, `tuks.create`, `tuks.update`, `tuks.delete`
- Asesor: `assessors.view`, `assessors.create`, `assessors.update`, `assessors.delete`
- Skema: `schemes.view`, `schemes.create`, `schemes.update`, `schemes.delete`
- Asesi: `applicants.view`, `applicants.create`, `applicants.update`
- Pendaftaran: `registrations.view`, `registrations.create`, `registrations.update`, `registrations.verify`
- Jadwal: `schedules.view`, `schedules.create`, `schedules.update`
- Asesmen: `assessments.view`, `assessments.manage`
- Hasil Asesmen: `assessment_results.view`, `assessment_results.submit`
- Keputusan Sertifikasi: `certification_decisions.view`, `certification_decisions.manage`
- Sertifikat: `certificates.view`, `certificates.issue`, `certificates.revoke`
- Laporan: `reports.view`, `reports.export`
- Pengaturan: `settings.view`, `settings.update`
- Audit Log: `audit_logs.view`

Distribusi default: Superadmin 51, Admin LSP 40, Direktur 14, Admin Mitra 13, Admin TUK 11, Asesor 10, Asesi 12. Matriks lengkap ada di [role-permission-matrix.md](../security/role-permission-matrix.md).

## 6. Implementasi Middleware dan Policy

### Middleware

- `auth` melindungi seluruh halaman internal.
- `permission` melindungi route pengguna, role, permission, dan dashboard.
- `role` dan `role_or_permission` tetap tersedia untuk kebutuhan modul berikutnya.
- Guest diarahkan ke login; pengguna login tanpa permission menerima 403.

Contoh route:

- `GET /dashboard` → `auth`, `permission:dashboard.view`
- `GET /users` → `auth`, `permission:users.view`
- `POST /users` → `auth`, `permission:users.create`
- `PUT /users/{user}` → `auth`, `permission:users.update`
- `GET /roles` → `auth`, `permission:roles.view`
- `GET /roles/{role}/permissions` → `auth`, `permission:roles.update`
- `GET /permissions` → `auth`, `permission:permissions.view`

### Policy

Policy terdaftar di `AppServiceProvider`:

- `UserPolicy`
- `MitraPolicy`
- `TukPolicy`
- `RegistrationPolicy`
- `AssessmentPolicy`
- `AssessmentSchedulePolicy`
- `CertificatePolicy`
- `ApplicantPolicy`

Policy memeriksa permission, kepemilikan data, relasi mitra/TUK, penugasan asesor, dan relevansi status. Policy memakai `DataScope` agar ID yang dimanipulasi tidak membuka akses.

## 7. Implementasi Data Scope

`DataScope` menyediakan query terbatas untuk:

- registrations
- assessments
- certificates
- applicants
- schedules
- mitras
- tuks
- assessors

Aturan utama:

- Admin Mitra: `mitra_id` pengguna.
- Admin TUK: `tuk_id` pengguna.
- Asesor: `assessor_id` atau `schedule_assessors`.
- Asesi: `applicant.user_id = user.id`.
- Superadmin, Admin LSP, Direktur: seluruh data operasional.
- Role tanpa relasi valid: query mengembalikan nol baris (fail closed).

Pengujian IDOR membuktikan Admin Mitra tidak dapat melihat atau mengubah registrasi mitra lain meskipun mengetahui ID record.

## 8. Pengelolaan Role

Halaman yang dibuat:

- `/roles` — daftar role, jumlah permission, jumlah pengguna, penanda role inti.
- `/roles/create` — tambah role kustom.
- `/roles/{role}` — detail role, permission per modul, daftar pengguna.
- `/roles/{role}/edit` — edit nama role (role inti dikunci).
- `/roles/{role}/permissions` — checkbox permission per modul, pilih semua, simpan.
- `/permissions` — katalog permission, pencarian, filter modul, jumlah role.

Pengamanan:

- Role inti tidak dapat diganti nama atau dihapus.
- Role yang masih memiliki pengguna tidak dapat dihapus.
- Superadmin selalu memegang semua permission.
- Hanya Superadmin yang dapat membuat/mengubah/menghapus role pada matriks default.
- Admin LSP hanya dapat melihat.
- Perubahan dicatat ke `audit_logs`.

## 9. Sidebar Dinamis

`MenuBuilder` membangun sidebar berdasarkan permission:

- Label dashboard berubah per role (Dashboard Eksekutif, Dashboard Mitra, Dashboard TUK, Dashboard Asesor, Dashboard Asesi).
- Menu Pengguna hanya muncul dengan `users.view`.
- Menu Role hanya muncul dengan `roles.view`.
- Menu Permission hanya muncul dengan `permissions.view`.
- Menu operasional mengikuti permission masing-masing.
- Modul yang route-nya belum tersedia ditampilkan sebagai item nonaktif dengan label “Modul berikutnya”.
- Route dan aksi tetap diperiksa backend.

## 10. Migration dan Seeder

Tidak ada migration baru pada Sprint 04. Tabel Spatie sudah tersedia dari Sprint 02–03.

Seeder:

- `RoleSeeder` — 7 role inti.
- `PermissionSeeder` — 51 permission dari `PermissionCatalog`.
- `RolePermissionSeeder` — sinkronisasi matriks default; Superadmin selalu seluruh katalog.
- `RbacSeeder` — agregator Role → Permission → RolePermission.
- `DatabaseSeeder` diperbarui untuk memanggil ketiga seeder RBAC secara berurutan.

Perintah yang dijalankan pada database pengembangan:

```bash
php artisan db:seed --class=RbacSeeder --force
```

Hasil: 7 role, 51 permission, tanpa duplikasi. Tidak memakai `migrate:fresh`.

## 11. File Baru dan Diubah

### Baru

- `app/Support/Rbac/PermissionCatalog.php`
- `app/Support/Rbac/RolePermissionMatrix.php`
- `app/Support/Rbac/DataScope.php`
- `app/Support/Rbac/MenuBuilder.php`
- `app/Policies/UserPolicy.php`
- `app/Policies/MitraPolicy.php`
- `app/Policies/TukPolicy.php`
- `app/Policies/RegistrationPolicy.php`
- `app/Policies/AssessmentPolicy.php`
- `app/Policies/AssessmentSchedulePolicy.php`
- `app/Policies/CertificatePolicy.php`
- `app/Policies/ApplicantPolicy.php`
- `app/Modules/UserManagement/Services/RoleManagementService.php`
- `app/Modules/UserManagement/Http/Controllers/RoleController.php`
- `app/Modules/UserManagement/Http/Controllers/PermissionController.php`
- `app/Modules/UserManagement/Http/Requests/StoreRoleRequest.php`
- `app/Modules/UserManagement/Http/Requests/UpdateRoleRequest.php`
- `app/Modules/UserManagement/Http/Requests/UpdateRolePermissionsRequest.php`
- `database/seeders/PermissionSeeder.php`
- `database/seeders/RolePermissionSeeder.php`
- `database/seeders/RbacSeeder.php`
- `resources/views/roles/index.blade.php`
- `resources/views/roles/create.blade.php`
- `resources/views/roles/edit.blade.php`
- `resources/views/roles/show.blade.php`
- `resources/views/roles/permissions.blade.php`
- `resources/views/roles/_permission-groups.blade.php`
- `resources/views/permissions/index.blade.php`
- `tests/Feature/Rbac/RbacSeederTest.php`
- `tests/Feature/Rbac/RoleManagementTest.php`
- `tests/Feature/Rbac/AuthorizationTest.php`
- `tests/Feature/Rbac/DataScopeTest.php`
- `tests/Feature/Rbac/SidebarTest.php`
- `tests/Feature/Rbac/UserRoleAssignmentTest.php`
- `docs/security/rbac-architecture.md`
- `docs/security/role-permission-matrix.md`
- `docs/user-guide/role-permission-management.md`
- `docs/sprint-reports/sprint-04-report.md`

### Diubah

- `app/Providers/AppServiceProvider.php` — registrasi policy.
- `app/Models/User.php` — perbaikan import `AssessmentSchedule`.
- `app/Console/Commands/BootstrapSuperadminCommand.php` — memastikan permission dan role Superadmin lengkap saat bootstrap.
- `app/Modules/UserManagement/routes/web.php` — route permission granular, role, permission.
- `app/Modules/UserManagement/Http/Controllers/UserController.php` — Gate policy untuk show/edit/photo/status.
- `app/Modules/UserManagement/Http/Requests/StoreUserRequest.php` — otorisasi policy dan guard role.
- `app/Modules/UserManagement/Http/Requests/UpdateUserRequest.php` — otorisasi policy dan guard perubahan role.
- `app/Modules/UserManagement/Services/UserManagementService.php` — guard assign role dan proteksi Superadmin.
- `database/seeders/DatabaseSeeder.php` — pemanggilan seeder RBAC.
- `routes/web.php` — dashboard memakai `permission:dashboard.view`.
- `resources/views/components/sidebar.blade.php` — sidebar dinamis.
- `resources/views/users/_form.blade.php` — opsi Superadmin hanya untuk Superadmin.
- `resources/views/users/index.blade.php` — tombol berbasis policy.
- `resources/views/users/show.blade.php` — tombol edit berbasis policy.
- `tests/Feature/Auth/UserManagementTest.php` — seed RBAC dan ekspektasi 403 untuk pelanggaran policy.
- `tests/Feature/DashboardTest.php` — seed RBAC.
- `README.md` — status, route, keamanan, hasil verifikasi.
- `.env`, `.env.example`, `config/sim_serti.php` — versi `1.0.0-sprint04`.

## 12. Hasil Pengujian

Perintah:

```bash
php artisan test
```

Hasil akhir:

```text
Tests: 114 passed (486 assertions)
Duration: 65.04s
```

Cakupan baru Sprint 04:

- Seeder: 7 role, 51 permission, idempoten, matriks sesuai, Superadmin lengkap.
- Role management: guest redirect, 403 tanpa permission, Admin LSP read-only, CRUD role kustom, audit, proteksi role inti, proteksi role yang dipakai, sinkronisasi permission, Superadmin selalu lengkap.
- Permission: grouping per modul, pencarian/filter.
- Middleware: guest redirect, 403 tanpa permission, akses dengan permission, refresh cache permission.
- Data scope: isolasi mitra, isolasi TUK, penugasan asesor, data pribadi asesi, IDOR ditolak.
- Sidebar: menu Admin Mitra, Superadmin, dan Asesi sesuai permission.
- Manajemen role pengguna: `users.assign_role` wajib, Admin TUK wajib TUK, Admin Mitra wajib mitra, konsistensi mitra-TUK, superadmin terakhir tidak dapat diturunkan.

Pemeriksaan tambahan:

- `php artisan route:list --except-vendor`: 34 route terdaftar, termasuk 13 route RBAC/pengguna.
- `php artisan db:seed --class=RbacSeeder --force`: berhasil.
- Query verifikasi database: `roles=7`, `permissions=51`, `superadmin=51`.
- `php -l` pada seluruh file RBAC baru: tanpa syntax error.
- `vendor/bin/pint`: dijalankan pada tahap akhir (lihat bagian verifikasi commit).
- `npm run build`: dijalankan pada tahap akhir.

## 13. Kendala dan Pekerjaan Tertunda

1. **Docker tidak tersedia.** `docker compose up`, `docker compose ps`, dan test di container tidak dapat dijalankan. Verifikasi dilakukan langsung dengan PHP 8.2.29, PostgreSQL 14.5, dan Node.js. Konfigurasi Docker dipertahankan dan harus diverifikasi pada mesin dengan Docker.
2. **Route modul operasional belum ada.** Mitra, TUK, pendaftaran, jadwal, asesmen, keputusan, dan sertifikat baru tersedia sebagai model, policy, dan data scope. Route/controller modul tersebut mengikuti sprint berikutnya.
3. **Endpoint ekspor belum ada.** Permission `reports.export` sudah tersedia; proteksi endpoint harus ditambahkan saat endpoint dibuat.
4. **Logging percobaan akses tidak sah belum terpusat.** Laravel mencatat exception 403 pada log aplikasi, tetapi belum ada tabel khusus percobaan akses.
5. **Multi-role belum diaktifkan.** Alur pengguna masih memakai satu role efektif. Aturan kombinasi role perlu ditetapkan sebelum multi-role diaktifkan.
6. **Validasi profil Asesor/Asesi.** Relasi `assessor.user_id` dan `applicant.user_id` sudah dipakai data scope, tetapi pembuatan otomatis profil saat pembuatan akun belum diimplementasikan. Hal ini bergantung pada modul Asesor/Asesi sprint berikutnya.
7. **Screenshot UI belum tersedia.** Lingkungan tidak menyediakan proses pengambilan screenshot otomatis; halaman dapat diakses manual pada server lokal.

## 14. Kesimpulan

Seluruh acceptance criteria Sprint 04 yang relevan telah dipenuhi dan diuji: tujuh role inti, 51 permission, middleware, policy, data scope mitra/TUK/asesor/asesi, sidebar dinamis, pengelolaan role terproteksi, audit, serta pengujian positif dan negatif. Tidak ada regresi pada 82 pengujian Sprint 01–03; total pengujian menjadi 114 dan seluruhnya lulus. Sprint 04 siap di-commit dengan pesan yang ditentukan.
