# Arsitektur RBAC SIM-SERTI KOMSINDO

Dokumen ini menjelaskan desain, komponen, dan aturan otorisasi Sprint 04. Seluruh keputusan otorisasi dilakukan di backend; tampilan hanya membantu pengguna memahami hak aksesnya.

## 1. Ringkasan

- Framework: Laravel 12, guard `web`, sesi autentikasi Sprint 03.
- Paket: `spatie/laravel-permission` **6.25.0** (kompatibel dengan Laravel 12 dan PHP 8.2/8.3).
- Tabel: `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` (sudah dimigrasikan sebelum Sprint 04).
- Model `App\Models\User` memakai trait `HasRoles`.
- Tujuh role inti dan 51 permission dengan pola `module.action`.
- Middleware: `auth`, `role`, `permission`, `role_or_permission`.
- Policy: User, Mitra, TUK, Registration, Assessment, AssessmentSchedule, Certificate, Applicant.
- Data scope terpusat: `App\Support\Rbac\DataScope`.
- Katalog permission: `App\Support\Rbac\PermissionCatalog`.
- Matriks default: `App\Support\Rbac\RolePermissionMatrix`.

Tidak ada sistem role manual yang berjalan paralel dengan Spatie. Kolom organisasi (`mitra_id`, `tuk_id`) tetap berada di tabel `users`, bukan tabel role.

## 2. Komponen Utama

| Komponen | Lokasi | Tanggung jawab |
| --- | --- | --- |
| Katalog permission | `app/Support/Rbac/PermissionCatalog.php` | Nama, label, dan pengelompokan permission berdasarkan prefix modul. |
| Matriks default | `app/Support/Rbac/RolePermissionMatrix.php` | Permission minimum tiap role inti. Superadmin selalu seluruh katalog. |
| Data scope | `app/Support/Rbac/DataScope.php` | Query builder yang sudah dibatasi mitra/TUK/penugasan/akun. |
| Menu builder | `app/Support/Rbac/MenuBuilder.php` | Sidebar berdasarkan permission dan label dashboard per role. |
| Seeder | `database/seeders/{Role,Permission,RolePermission,Rbac}Seeder.php` | Seeding idempoten, aman dijalankan berulang. |
| Management service | `app/Modules/UserManagement/Services/RoleManagementService.php` | CRUD role, sinkronisasi permission, audit, proteksi role inti. |
| Controller | `RoleController`, `PermissionController` | Halaman `/roles` dan `/permissions`. |
| Policy | `app/Policies/*.php` | Otorisasi record-level dan pencegahan IDOR. |

## 3. Tujuh Role Inti

| Slug | Label | Cakupan data |
| --- | --- | --- |
| `superadmin` | Superadmin | Seluruh sistem dan konfigurasi. |
| `admin_lsp` | Admin LSP | Seluruh operasional LSP, tanpa konfigurasi inti Superadmin. |
| `direktur` | Direktur | Monitoring, laporan, keputusan; tanpa CRUD operasional penuh. |
| `admin_mitra` | Admin Mitra | Hanya data dengan `mitra_id` miliknya. |
| `admin_tuk` | Admin TUK | Hanya data dengan `tuk_id` miliknya. |
| `asesor` | Asesor | Hanya jadwal/asesmen yang ditugaskan kepadanya. |
| `asesi` | Asesi | Hanya data pribadi yang terhubung ke akunnya. |

Role inti tidak dapat diganti nama atau dihapus melalui aplikasi. Role kustom boleh dibuat, tetapi perilaku data scope hanya tersedia untuk role inti; role kustom harus diberi permission secara eksplisit dan tidak otomatis mendapat akses data.

## 4. Permission

Permission memakai pola `module.action` agar dapat dikelompokkan tanpa kolom tambahan. Total katalog Sprint 04 adalah **51 permission** pada 18 modul:

`dashboard`, `users`, `roles`, `permissions`, `mitras`, `tuks`, `assessors`, `schemes`, `applicants`, `registrations`, `schedules`, `assessments`, `assessment_results`, `certification_decisions`, `certificates`, `reports`, `settings`, `audit_logs`.

Daftar lengkap dan matriks role tersedia di [role-permission-matrix.md](role-permission-matrix.md).

Aturan penting:

- Tidak ada permission global `manage_all`.
- Permission `roles.update` mencakup perubahan identitas role dan sinkronisasi permission.
- Permission `users.assign_role` wajib ada untuk mengubah role pengguna.
- Permission `registrations.verify`, `certificates.issue`, dan `certification_decisions.manage` tetap dibatasi policy dan status bisnis.
- Superadmin selalu memegang seluruh katalog; perubahan permission untuk role Superadmin akan dikembalikan ke seluruh katalog.

## 5. Middleware

Alias middleware terdaftar di `bootstrap/app.php`:

```php
'role' => RoleMiddleware::class,
'permission' => PermissionMiddleware::class,
'role_or_permission' => RoleOrPermissionMiddleware::class,
```

Contoh proteksi route:

```php
Route::middleware(['auth', 'permission:users.view'])->group(function () {
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
});

Route::middleware(['auth', 'permission:roles.update'])->group(function () {
    Route::get('/roles/{role}/permissions', [RoleController::class, 'editPermissions'])
        ->name('roles.permissions.edit');
});
```

Aturan:

1. `auth` wajib untuk seluruh halaman internal.
2. `permission` melindungi route berdasarkan aksi.
3. Guest diarahkan ke `/login`; pengguna login tanpa permission menerima **403**.
4. Middleware bukan satu-satunya pertahanan; policy dan data scope tetap dijalankan.

Dashboard memakai `auth` + `permission:dashboard.view`. Pengguna tanpa role yang sah tidak dapat membuka dashboard.

## 6. Policy

Policy didaftarkan di `AppServiceProvider::boot()`:

| Model | Policy | Pemeriksaan utama |
| --- | --- | --- |
| `User` | `UserPolicy` | Permission, larangan mengelola Superadmin oleh non-Superadmin, larangan menonaktifkan diri sendiri, assign role. |
| `Mitra` | `MitraPolicy` | `mitras.*` dan data scope mitra. |
| `Tuk` | `TukPolicy` | `tuks.*` dan kepemilikan TUK/mitra. |
| `Registration` | `RegistrationPolicy` | `registrations.*`, scope mitra/TUK/asesor/asesi, verifikasi hanya LSP/Superadmin. |
| `Assessment` | `AssessmentPolicy` | `assessments.*`, penugasan asesor, submit hasil. |
| `AssessmentSchedule` | `AssessmentSchedulePolicy` | `schedules.*`, scope TUK/penugasan/akun. |
| `Certificate` | `CertificatePolicy` | `certificates.*`, scope data dan penerbitan/pencabutan. |
| `Applicant` | `ApplicantPolicy` | `applicants.*` dan kepemilikan data. |

Policy memanggil `DataScope` sehingga ID yang dimanipulasi dari browser tidak dapat memperlebar akses.

## 7. Data Scope

`DataScope` menyediakan builder untuk registrations, assessments, certificates, applicants, schedules, mitras, tuks, dan assessors.

| Role | Aturan query |
| --- | --- |
| Superadmin, Admin LSP, Direktur | Seluruh data operasional. |
| Admin Mitra | `registrations.mitra_id = user.mitra_id`; data turunan melalui registrasi mitra tersebut. Tanpa `mitra_id`, query mengembalikan nol baris. |
| Admin TUK | `registrations.tuk_id = user.tuk_id` atau `assessment_schedules.tuk_id = user.tuk_id`. Tanpa `tuk_id`, query mengembalikan nol baris. |
| Asesor | Assessment dengan `assessor_id` milik profil asesor, atau jadwal dengan penugasan di `schedule_assessors`. |
| Asesi | Registrasi dengan `applicant.user_id = user.id`; sertifikat melalui applicant atau registrasi milik akun. |

Prinsip:

- Pembatasan dilakukan pada query/service/policy, bukan hanya menyembunyikan tombol.
- Endpoint baru wajib memakai builder ini atau constraint eksplisit yang setara.
- Respons 403 digunakan untuk akses tidak sah.
- Query yang tidak memiliki relasi organisasi valid mengembalikan nol baris, bukan seluruh data.

## 8. Manajemen Role dan Permission

- `/roles` — daftar role, jumlah permission, jumlah pengguna, dan penanda role inti.
- `/roles/{role}` — detail role, permission yang dimiliki, serta pengguna dengan role tersebut.
- `/roles/{role}/permissions` — checkbox permission per modul, pilih semua per modul, validasi, dan audit.
- `/permissions` — katalog permission dengan pencarian, filter modul, dan jumlah role yang memakai permission.

Aturan keamanan:

- Hanya Superadmin yang memiliki `roles.create`, `roles.update`, dan `roles.delete` pada matriks default.
- Admin LSP hanya memiliki `roles.view` dan `permissions.view`.
- Role inti tidak dapat diganti nama atau dihapus.
- Role yang masih dipakai pengguna tidak dapat dihapus.
- Role Superadmin selalu memiliki semua permission.
- Setiap perubahan role/permission dicatat ke `audit_logs`.

## 9. Audit

`AuditLogService` menulis ke tabel `audit_logs` yang sudah ada. Action Sprint 04:

- `role.created`
- `role.updated`
- `role.permissions.updated`
- `role.deleted`
- `user.created`, `user.updated`, `user.activated`, `user.deactivated` (Sprint 03)

Nilai sensitif seperti password, token reset, dan hash tidak pernah dimasukkan ke `old_values`/`new_values`. Audit log bersifat append-only.

## 10. Cache Permission

Spatie menyimpan cache permission. Setiap perubahan role atau permission memanggil `PermissionRegistrar::forgetCachedPermissions()`. Seeder juga membersihkan cache sebelum dan sesudah seeding agar hasil perubahan langsung berlaku tanpa restart aplikasi.

## 11. Kombinasi Role

Aplikasi saat ini menggunakan satu role efektif per pengguna pada alur manajemen pengguna (`syncRoles([$role])`). Skema Spatie mendukung multi-role, tetapi kombinasi role belum diaktifkan karena PRD Sprint 03–04 belum menetapkan aturan kombinasi. Jika multi-role diaktifkan pada sprint berikutnya, aturan konflik dan data scope harus diuji ulang.

## 12. Batasan Sprint 04

- Halaman operasional mitra/TUK/asesmen/sertifikat belum memiliki route karena modulnya dijadwalkan pada sprint berikutnya. Data scope dan policy sudah siap dipakai saat route tersebut dibuat.
- Endpoint ekspor belum ada; proteksi `reports.export` sudah tersedia di katalog dan matriks.
- Logging percobaan akses tidak sah belum ditambahkan karena belum ada mekanisme terpusat; Laravel tetap mencatat exception 403 pada log aplikasi.
- Verifikasi runtime Docker belum dilakukan karena Docker tidak tersedia pada mesin pengembangan. Lihat laporan sprint.

## 13. Checklist untuk Endpoint Baru

1. Tambahkan route dengan `auth` dan permission yang tepat.
2. Gunakan `DataScope` pada query daftar dan pencarian.
3. Tambahkan policy jika endpoint memakai route model binding.
4. Uji positif (punya permission) dan negatif (tanpa permission).
5. Uji IDOR dengan ID record milik organisasi lain.
6. Jangan mengandalkan `@can` di Blade sebagai satu-satunya kontrol.
7. Catat perubahan status penting ke `audit_logs`.
