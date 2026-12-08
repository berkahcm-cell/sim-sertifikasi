# Laporan Sprint 06 — Manajemen Mitra LSP

## 1. Ringkasan

Sprint 06 menambahkan modul Manajemen Mitra pada SIM-SERTI KOMSINDO tanpa membuat tabel, model, route, atau halaman duplikat. Modul mencakup CRUD mitra, data kelembagaan, dokumen legalitas/kerja sama pada penyimpanan privat, alur status terkontrol, relasi satu mitra satu TUK, akun Admin Mitra, riwayat audit, serta pembatasan akses berbasis permission, Policy, dan DataScope.

Status: **selesai** untuk seluruh acceptance criteria yang dapat diverifikasi pada lingkungan pengembangan lokal (PHP 8.2.29, PostgreSQL 14.5). Verifikasi Docker tidak dapat dijalankan karena Docker CLI tidak tersedia pada mesin ini.

## 2. Temuan Audit Sprint 01–05

| Area | Temuan | Tindakan Sprint 06 |
| --- | --- | --- |
| Tabel `mitras` | Sudah ada sejak Sprint 02 (`code`, `name`, `legal_name`, `email`, `phone`, `address`, `city`, `province`, `postal_code`, `contact_person`, `contact_phone`, `status`, kerja sama, `notes`, `is_active`, soft delete). | Field baru hanya ditambahkan melalui migration aman. Tidak ada tabel mitra baru. |
| Status mitra | Memakai `EntityStatus` generik (`active`, `inactive`, `suspended`, dst.). | Ditambahkan enum `MitraStatus` dengan nilai Indonesia yang diwajibkan; data lama dipetakan tanpa penghapusan baris. |
| Tabel `tuks` | `tuks.mitra_id` sudah memiliki foreign key `restrictOnDelete` dan unique constraint. | Relasi satu-satu dipertahankan; service dan request menolak TUK kedua. |
| Tabel `users` | `users.mitra_id` dan `users.tuk_id` sudah tersedia; role dikelola Spatie. | Akun Admin Mitra dibuat melalui `UserManagementService`; role tidak pernah lewat mass assignment. |
| `file_attachments` | Sudah polymorphic (`attachable_type`, `attachable_id`), memiliki `disk`, `path`, `original_name`, `mime_type`, `size`, `checksum`, `is_private`, `uploaded_by`, `metadata`. | Dipakai ulang untuk dokumen mitra. Tidak ada tabel dokumen baru. |
| Audit log | `audit_logs` append-only dengan `entity_type`/`entity_id`, `old_values`, `new_values`, `summary`, `request` metadata. | Dipakai ulang untuk seluruh aksi mitra. |
| RBAC | 51 permission, tujuh role inti, middleware `permission`, Policy, dan `DataScope`. | Ditambah 5 permission mitra (total 56) dan Policy mitra diperluas. |
| Dashboard | Dashboard Admin Mitra sudah dibatasi `mitra_id` dan memakai `is_active`. | `is_active` tetap disinkronkan dari status mitra agar dashboard tidak regresi. |
| Docker | Docker Compose tersedia, tetapi Docker CLI tidak terpasang di mesin pengembangan. | Tidak ada klaim verifikasi Docker. |

## 3. Migration dan Perubahan Skema

Migration baru: `app/Modules/PartnerManagement/Database/Migrations/2026_12_08_000001_add_management_fields_to_mitras_table.php`.

Field yang ditambahkan ke `mitras`:

- `institution_type` (string 50, nullable, index)
- `district`, `village` (string 100, nullable)
- `website` (string 150, nullable)
- `leader_name`, `leader_position`
- `contact_position`, `contact_email`
- `legal_number` (string 100), `legal_date` (date)

Pemetaan status aman:

- `active` → `aktif`
- `inactive` → `nonaktif`
- `suspended` → `ditangguhkan`
- `terminated`, `expired`, `archived`, `rejected` → `nonaktif`
- `is_active` diset `true` hanya untuk status `aktif`
- default kolom `status` menjadi `draft`

Migration dijalankan pada database pengembangan dengan `php artisan migrate --force` (bukan `migrate:fresh`) dan berhasil dalam 141,81 ms. `down()` tersedia untuk rollback terkontrol, tetapi tidak dijalankan pada data pengembangan.

## 4. Model dan Relasi

`App\Modules\PartnerManagement\Models\Mitra`:

- Cast `status` ke `MitraStatus`, tanggal ke `date`.
- `tuk(): HasOne` — satu mitra maksimal satu TUK.
- `users(): HasMany`, `adminUsers(): HasMany` (difilter role `admin_mitra`).
- `registrations(): HasMany`, `assessors(): HasMany`.
- `documents(): MorphMany(FileAttachment)`, `auditLogs(): MorphMany(AuditLog)`.
- Scope `active()`, `status()`, `search()`.
- `hasOperationalHistory()` mencegah penghapusan fisik bila sudah ada TUK, user, asesor, atau pendaftaran.

Enum baru:

- `App\Enums\MitraStatus` — nilai, label, badge, transisi, aturan alasan.
- `App\Enums\MitraDocumentType` — jenis dokumen pada kolom `category`.

## 5. Fitur Manajemen Mitra

- Daftar mitra dengan pencarian nama/kode/email/legalitas/PIC, filter status dan jenis lembaga, sorting tervalidasi, pagination 15 baris, badge status, empty state, dan aksi sesuai permission.
- Form tambah dan edit dengan validasi server-side: kode unik, nama wajib, email valid, telepon wajar, kode pos numerik, tanggal akhir kerja sama tidak mendahului tanggal mulai.
- Kode mitra dapat dikosongkan dan dibuat otomatis (`MTR-YYYYMM-XXXXX`), selalu unik termasuk terhadap data soft-deleted.
- Detail mitra dengan tab profil, kerja sama/TUK, dokumen, akun Admin Mitra, ringkasan peserta, dan riwayat.
- Ringkasan peserta/sertifikat hanya menghitung `registrations.mitra_id` milik mitra tersebut.
- Tidak ada penghapusan fisik melalui UI. `MitraPolicy::delete` hanya mengizinkan Superadmin bila tidak ada riwayat operasional.

## 6. Pengelolaan Dokumen

- Menggunakan `file_attachments` dengan relasi polymorphic ke `Mitra`.
- Jenis: legalitas, surat permohonan kerja sama, MOU/perjanjian, penetapan/penunjukan, pendukung.
- Validasi MIME/ekstensi (`pdf,jpg,jpeg,png,doc,docx`) dan ukuran maksimum 5 MB (dapat dikonfigurasi).
- Disimpan pada disk `local` (`storage/app/private`), path `mitras/{id}/documents/{nama-acak}`.
- Nama file asli hanya disimpan sebagai metadata tampilan; path tidak pernah diterima dari request.
- Unduhan melalui route `mitras.documents.download` yang memeriksa Policy dan memastikan dokumen benar-benar milik mitra pada URL.
- Respons unduhan memakai `Cache-Control: private, no-store` dan `X-Content-Type-Options: nosniff`.
- Status verifikasi dan catatan disimpan pada `metadata`, bukan tabel baru.
- Unggah, verifikasi, dan penghapusan dicatat pada audit log.

## 7. Akun Admin Mitra

- Akun baru dibuat melalui `UserManagementService` agar aturan RBAC yang ada tetap berlaku.
- Password acak 24 karakter di-hash; password tidak pernah ditampilkan atau dicatat.
- Role `admin_mitra` diberikan melalui mekanisme Spatie, bukan mass assignment.
- `mitra_id` diisi dari route, bukan dari input pengguna.
- Tautan reset/aktivasi dikirim melalui `Password::sendResetLink`; kegagalan pengiriman email dicatat sebagai warning dan tidak membatalkan pembuatan akun.
- Status akun dapat diaktifkan/dinonaktifkan; aksi dicatat audit.
- Halaman akun hanya dapat dibuka pemegang `mitras.manage_admin_users` dan Policy pada mitra terkait.
- Admin Mitra tidak dapat mengelola akun, dokumen, status, atau data mitranya.

## 8. Relasi Satu Mitra Satu TUK

- Database: `tuks.mitra_id` unik dan foreign key `restrictOnDelete` (sudah ada sejak Sprint 02).
- Aplikasi: `Mitra::tuk()` `HasOne`; `MitraManagementService::createTuk()` mengunci baris mitra (`lockForUpdate`), menolak bila sudah ada TUK, dan menangkap `QueryException` menjadi error validasi.
- Halaman detail menampilkan TUK terhubung atau “TUK belum terdaftar”, serta form buat/hubungkan TUK bila pengguna berwenang.
- Mitra tetap dapat disimpan tanpa TUK.
- Modul TUK lengkap tetap menjadi lingkup Sprint 07.

## 9. Permission dan Policy

Permission baru (total 56):

- `mitras.activate`
- `mitras.suspend`
- `mitras.archive`
- `mitras.manage_documents`
- `mitras.manage_admin_users`

Distribusi:

- Superadmin: seluruh permission.
- Admin LSP: view, create, update, activate, suspend, archive, manage documents, manage admin users.
- Direktur: `mitras.view`.
- Admin Mitra: `mitras.view` dengan DataScope ke mitra sendiri.
- Admin TUK, Asesor, Asesi: tanpa permission manajemen mitra.

`MitraPolicy` memeriksa permission, role administrator LSP, dan DataScope. Transisi status dipetakan ke ability yang sesuai (`activate`, `suspend`, `archive`, `update`) sehingga status tidak dapat diubah hanya dengan menebak payload. Middleware route tetap memakai `permission:*`; Policy tidak digantikan oleh penyembunyian tombol.

## 10. Route dan Halaman

18 route mitra terdaftar (`php artisan route:list --except-vendor --json`):

- `GET/POST /mitras`, `GET /mitras/create`
- `GET/PUT /mitras/{mitra}`, `GET /mitras/{mitra}/edit`
- `PATCH /mitras/{mitra}/status`
- `GET/POST /mitras/{mitra}/documents`
- `GET /mitras/{mitra}/documents/{document}/download`
- `PATCH /mitras/{mitra}/documents/{document}/verify`
- `DELETE /mitras/{mitra}/documents/{document}`
- `GET/POST /mitras/{mitra}/admin-users`
- `POST /mitras/{mitra}/admin-users/{user}/reset-password`
- `PATCH /mitras/{mitra}/admin-users/{user}/status`
- `GET /mitras/{mitra}/activity`
- `POST /mitras/{mitra}/tuk`

Halaman Blade: `index`, `create`, `edit`, `show`, `documents`, `admin-users`, `activity`, komponen `_form`, dan `x-mitra-status`.

## 11. Aturan Status

Transisi yang diizinkan:

| Dari | Ke |
| --- | --- |
| `draft` | `menunggu_verifikasi` |
| `menunggu_verifikasi` | `aktif`, `ditolak` |
| `aktif` | `ditangguhkan`, `nonaktif` |
| `ditangguhkan` | `aktif`, `nonaktif` |
| `ditolak` | `draft` |
| `nonaktif` | — |

Alasan wajib untuk `ditangguhkan`, `ditolak`, dan `nonaktif`. Setiap perubahan mencatat aktor, waktu, status lama, status baru, alasan, dan ringkasan pada audit log. Perubahan status tidak menghapus pendaftaran, asesmen, atau sertifikat. Tanggal akhir kerja sama tidak mengubah status secara otomatis.

## 12. Hasil Pengujian

Perintah: `php artisan test` (PostgreSQL `sim_serti_komsindo_test`).

- Full suite: **146 passed, 661 assertions**.
- Test modul Mitra: **18 passed, 116 assertions**.
- Cakupan: CRUD, kode duplikat, validasi wajib/tanggal, 403, transisi status, alasan wajib, satu mitra satu TUK, scoping Admin Mitra, larangan ubah/status oleh Admin Mitra, akun Admin Mitra, dokumen privat, tipe/ukuran ditolak, unduhan lintas mitra ditolak, verifikasi/penghapusan dokumen, audit, pencarian/filter/pagination.
- `vendor/bin/pint` pada file Sprint 06: berhasil.
- `php artisan migrate --force`: berhasil (hanya migration baru).
- `php artisan db:seed --class=RbacSeeder --force`: berhasil, 7 role dan 56 permission idempoten.

## 13. Kendala dan Pekerjaan Tertunda

- **Docker tidak tersedia** pada mesin pengembangan (Docker CLI tidak ditemukan). Verifikasi Docker/Compose/Nginx belum dijalankan dan tidak diklaim berhasil.
- Modul TUK lengkap (CRUD, verifikasi, penugasan) tetap menjadi lingkup Sprint 07; Sprint 06 hanya menyediakan pembuatan/penautan TUK minimum.
- Email reset/aktivasi bergantung pada konfigurasi SMTP. Pada `MAIL_MAILER=log`, tautan hanya ditulis ke log.
- Fitur ubah `mitra_id` untuk akun existing belum disediakan sebagai UI; pembuatan akun baru selalu menggunakan `mitra_id` dari route. Bila diperlukan di masa depan, harus melalui service dengan validasi dan audit.
- Penghapusan fisik mitra tetap tidak memiliki UI dan hanya diizinkan untuk Superadmin tanpa riwayat operasional.
