# Matriks Hak Akses — Sprint 21A

Prinsip: otorisasi dijaga berlapis pada route middleware (`permission`), FormRequest `authorize`,
Policy (`ApplicantPolicy`, `AssessorPolicy`), dan validasi/lingkup data di service (`DataScope`).
Katalog permission (`PermissionCatalog`, total tetap 262) tidak ditambah pada sprint ini: import
Asesi memakai `applicants.import`, import Asesor memakai `assessors.create`.

| Peran | Daftar/unduh template Asesi | Import Asesi | Riwayat/Laporan Asesi | Import Asesor | Pendaftaran publik | Aktivasi undangan |
| --- | --- | --- | --- | --- | --- | --- |
| Superadmin | Ya (semua) | Ya, semua mode, seluruh data | Semua batch | Ya, semua mode | Ya (sebagai tamu) | Ya |
| Admin LSP | Ya (semua) | Ya, semua mode, seluruh data | Semua batch | Ya, semua mode | Ya (sebagai tamu) | Ya |
| Admin Mitra | Hanya jika diberi permission `applicants.import` eksplisit | Terbatas: hanya `update_limited`, hanya data dalam lingkup mitra, tidak dapat menambah Asesi baru | Hanya batch miliknya sendiri; laporan batch lain `404` | Tidak (Policy menolak; meski diberi `assessors.create`, bukan admin LSP) | Ya (sebagai tamu) | Ya untuk email yang diundang |
| Admin TUK | Tidak | Tidak | Tidak | Tidak | Ya (sebagai tamu) | Ya untuk email yang diundang |
| Direktur | Tidak | Tidak | Tidak | Tidak | Ya (sebagai tamu) | Ya untuk email yang diundang |
| Asesor | Tidak | Tidak | Tidak | Tidak | Ya (sebagai tamu) | Ya untuk email yang diundang |
| Asesi | Tidak | Tidak | Tidak | Tidak | Ya (sebagai tamu) | Ya untuk email yang diundang |

Catatan:

- Role Admin Mitra secara default pada `RolePermissionMatrix` **tidak** memiliki `applicants.import`
  maupun `assessors.create`. Pemberian `applicants.import` secara eksplisit membuka akses import
  terbatas sesuai aturan di atas; `assessors.create` tetap tidak cukup karena `AssessorPolicy::import`
  mensyaratkan administrator LSP/Superadmin.
- Semua route import dan laporan berada di balik middleware `auth` dan `permission:...`; Policy
  `Gate::authorize('import', ...)` dijalankan juga di controller. FormRequest Asesor menjalankan
  `Gate::allows('import', Assessor::class)` sebelum validasi sehingga pengguna tanpa izin mendapat
  `403`, bukan redirect validasi.
- Pendaftaran publik hanya dapat membuat role `asesi`; input role/status dari klien diabaikan.
- Aktivasi undangan tidak pernah menaikkan role akun yang sudah memiliki role lain.

## Policy dan Service

- `ApplicantPolicy::import(User)` — membutuhkan permission `applicants.import` (role Admin Mitra
  dengan izin eksplisit lolos; pembatasan data dilakukan service).
- `AssessorPolicy::import(User)` — membutuhkan `assessors.create` **dan** peran administrator
  LSP/Superadmin.
- `MenuBuilder` menampilkan menu **Import Asesi** hanya untuk pengguna berizin
  `applicants.import` dan **Import Asesor** hanya untuk pengguna berizin `assessors.create` yang
  lolos Policy/visibilitas menu.
- Setiap akses baca/tulis data penting dicatat ke audit log (`AuditLogService`).
