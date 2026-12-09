# Matriks Role dan Permission

Matriks ini adalah baseline yang diterapkan oleh `App\Support\Rbac\RolePermissionMatrix` melalui `RolePermissionSeeder`. Perubahan melalui halaman `/roles/{role}/permissions` akan menggantikan default untuk role tersebut; seeder hanya menjadi baseline.

> **Catatan:** tabel di bawah memuat baseline Sprint 04 ditambah permission asesor dari Sprint 08. Katalog permission terkini berjumlah **65** dan bersumber dari `App\Support\Rbac\PermissionCatalog`; angka per role pada tabel ringkas di bawah belum diperbarui untuk seluruh sprint lanjutan.

## Legenda

| Kode | Role |
| --- | --- |
| SA | `superadmin` |
| LSP | `admin_lsp` |
| DIR | `direktur` |
| MIT | `admin_mitra` |
| TUK | `admin_tuk` |
| ASR | `asesor` |
| ASI | `asesi` |

Total permission: **51**.

Jumlah permission default per role:

| Role | Jumlah |
| --- | ---: |
| `superadmin` | 51 |
| `admin_lsp` | 40 |
| `direktur` | 14 |
| `admin_mitra` | 13 |
| `admin_tuk` | 11 |
| `asesor` | 10 |
| `asesi` | 12 |

## Matriks Lengkap

| Permission | SA | LSP | DIR | MIT | TUK | ASR | ASI |
| --- | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **Dashboard** | | | | | | | |
| `dashboard.view` | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| **Pengguna** | | | | | | | |
| `users.view` | ✓ | ✓ | — | — | — | — | — |
| `users.create` | ✓ | ✓ | — | — | — | — | — |
| `users.update` | ✓ | ✓ | — | — | — | — | — |
| `users.delete` | ✓ | — | — | — | — | — | — |
| `users.assign_role` | ✓ | ✓ | — | — | — | — | — |
| **Role** | | | | | | | |
| `roles.view` | ✓ | ✓ | — | — | — | — | — |
| `roles.create` | ✓ | — | — | — | — | — | — |
| `roles.update` | ✓ | — | — | — | — | — | — |
| `roles.delete` | ✓ | — | — | — | — | — | — |
| **Permission** | | | | | | | |
| `permissions.view` | ✓ | ✓ | — | — | — | — | — |
| **Mitra** | | | | | | | |
| `mitras.view` | ✓ | ✓ | ✓ | ✓ | — | — | — |
| `mitras.create` | ✓ | ✓ | — | — | — | — | — |
| `mitras.update` | ✓ | ✓ | — | — | — | — | — |
| `mitras.delete` | ✓ | — | — | — | — | — | — |
| **TUK** | | | | | | | |
| `tuks.view` | ✓ | ✓ | ✓ | — | ✓ | — | — |
| `tuks.create` | ✓ | ✓ | — | — | — | — | — |
| `tuks.update` | ✓ | ✓ | — | — | ✓ | — | — |
| `tuks.delete` | ✓ | — | — | — | — | — | — |
| **Asesor** | | | | | | | |
| `assessors.view` | ✓ | ✓ | ✓ | — | ✓ | ✓ | — |
| `assessors.create` | ✓ | ✓ | — | — | — | — | — |
| `assessors.update` | ✓ | ✓ | — | — | — | — | — |
| `assessors.delete` | ✓ | — | — | — | — | — | — |
| `assessors.change_status` | ✓ | ✓ | — | — | — | — | — |
| `assessors.manage_qualifications` | ✓ | ✓ | — | — | — | — | — |
| `assessors.manage_schemes` | ✓ | ✓ | — | — | — | — | — |
| `assessors.manage_documents` | ✓ | ✓ | — | — | — | — | — |
| **Skema Sertifikasi** | | | | | | | |
| `schemes.view` | ✓ | ✓ | ✓ | — | — | ✓ | ✓ |
| `schemes.create` | ✓ | ✓ | — | — | — | — | — |
| `schemes.update` | ✓ | ✓ | — | — | — | — | — |
| `schemes.delete` | ✓ | — | — | — | — | — | — |
| **Asesi / Peserta** | | | | | | | |
| `applicants.view` | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `applicants.create` | ✓ | ✓ | — | ✓ | — | — | — |
| `applicants.update` | ✓ | ✓ | — | ✓ | — | — | ✓ |
| **Pendaftaran** | | | | | | | |
| `registrations.view` | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `registrations.create` | ✓ | ✓ | — | ✓ | — | — | ✓ |
| `registrations.update` | ✓ | ✓ | — | ✓ | — | — | ✓ |
| `registrations.verify` | ✓ | ✓ | — | — | — | — | — |
| **Jadwal** | | | | | | | |
| `schedules.view` | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `schedules.create` | ✓ | ✓ | — | — | — | — | — |
| `schedules.update` | ✓ | ✓ | — | — | — | — | — |
| **Asesmen** | | | | | | | |
| `assessments.view` | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `assessments.manage` | ✓ | ✓ | — | — | — | ✓ | — |
| **Hasil Asesmen** | | | | | | | |
| `assessment_results.view` | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `assessment_results.submit` | ✓ | — | — | — | — | ✓ | — |
| **Keputusan Sertifikasi** | | | | | | | |
| `certification_decisions.view` | ✓ | ✓ | ✓ | — | — | — | ✓ |
| `certification_decisions.manage` | ✓ | ✓ | — | — | — | — | — |
| **Sertifikat** | | | | | | | |
| `certificates.view` | ✓ | ✓ | ✓ | ✓ | ✓ | — | ✓ |
| `certificates.issue` | ✓ | ✓ | — | — | — | — | — |
| `certificates.revoke` | ✓ | ✓ | — | — | — | — | — |
| **Laporan** | | | | | | | |
| `reports.view` | ✓ | ✓ | ✓ | ✓ | ✓ | — | — |
| `reports.export` | ✓ | ✓ | ✓ | — | — | — | — |
| **Pengaturan Sistem** | | | | | | | |
| `settings.view` | ✓ | — | — | — | — | — | — |
| `settings.update` | ✓ | — | — | — | — | — | — |
| **Audit Log** | | | | | | | |
| `audit_logs.view` | ✓ | ✓ | — | — | — | — | — |

## Catatan Kewenangan

### Superadmin

Memegang seluruh 51 permission, termasuk `users.delete`, `roles.*`, `settings.*`, dan `audit_logs.view`. Role Superadmin tidak dapat dikurangi permission-nya melalui aplikasi.

### Admin LSP

Memiliki operasional LSP: pengguna, mitra, TUK, asesor, skema, pendaftaran, jadwal, asesmen, keputusan, sertifikat, laporan, dan audit log. Tidak memiliki `users.delete`, `roles.create/update/delete`, `mitras.delete`, `tuks.delete`, `assessors.delete`, `schemes.delete`, atau `settings.*`.

### Direktur

Akses monitoring dan laporan: melihat mitra, TUK, asesor, skema, peserta, pendaftaran, jadwal, asesmen, hasil, keputusan, sertifikat, serta mengekspor laporan. Tidak memiliki CRUD operasional.

### Admin Mitra

Melihat profil mitra sendiri, mengelola peserta mitra, membuat/mengubah pendaftaran, melihat jadwal, asesmen, hasil, sertifikat, dan laporan mitra. Seluruh query dibatasi `mitra_id` pengguna.

### Admin TUK

Melihat profil TUK sendiri, memperbarui administrasi TUK, melihat asesor, peserta, pendaftaran, jadwal, asesmen, hasil, sertifikat, dan laporan TUK. Seluruh query dibatasi `tuk_id` pengguna.

### Asesor

Melihat skema, peserta, pendaftaran, jadwal, asesmen yang ditugaskan, mengelola instrumen asesmen, dan mengirim hasil/rekomendasi. Tidak dapat menerbitkan sertifikat atau mengubah keputusan resmi.

### Asesi

Melihat skema, profil sendiri, pendaftaran sendiri, jadwal, hasil, keputusan, dan sertifikat milik sendiri. Tidak dapat melihat data asesi lain.

## Permission yang Wajib Dikombinasikan dengan Policy

Permission berikut tidak cukup berdiri sendiri:

| Permission | Tambahan pemeriksaan |
| --- | --- |
| `users.assign_role` | Hanya Superadmin boleh memberikan role Superadmin; target Superadmin hanya boleh dikelola Superadmin. |
| `registrations.verify` | Hanya Superadmin/Admin LSP dan registration harus dalam scope yang sah. |
| `assessments.manage` | Asesor hanya untuk assessment yang ditugaskan; LSP/Superadmin untuk lingkup LSP. |
| `assessment_results.submit` | Harus lulus `assessments.manage`. |
| `certificates.issue` / `certificates.revoke` | Hanya Superadmin/Admin LSP dan sertifikat dalam scope. |
| `mitras.*`, `tuks.*`, `applicants.*` | Harus lulus data scope dan policy record. |
