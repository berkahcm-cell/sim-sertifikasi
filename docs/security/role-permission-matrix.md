# Matriks Role dan Permission

Matriks ini adalah baseline yang diterapkan oleh `App\Support\Rbac\RolePermissionMatrix` melalui `RolePermissionSeeder`. Perubahan melalui halaman `/roles/{role}/permissions` akan menggantikan default untuk role tersebut; seeder hanya menjadi baseline.

> **Catatan:** tabel di bawah memuat baseline Sprint 04 ditambah permission asesor dari Sprint 08. Katalog permission terkini berjumlah **262** dan bersumber dari `App\Support\Rbac\PermissionCatalog`; angka per role pada tabel ringkas di bawah belum diperbarui untuk seluruh sprint lanjutan. Ringkasan jumlah permission per role terkini dapat dilihat pada bagian [Ringkasan Jumlah Permission Terkini](#ringkasan-jumlah-permission-terkini) di akhir dokumen. Ringkasan per sprint, termasuk Sprint 11A, Sprint 20, Sprint 21, Sprint 22, Addendum Sprint 22 Administrasi Asesmen dan Cetak Dokumen, serta Sprint 23A Modul Backup & Restore, dijelaskan pada bagian setelah tabel.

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
| `assessment-schedule.create/update/delete-draft/publish/confirm/cancel/reschedule/manage-participants` | Hanya Superadmin/Admin LSP dan jadwal harus dalam `DataScope`. |
| `assessment-schedule.view` / `view-calendar` / `export` | Tetap dibatasi `DataScope` per Mitra/TUK/Asesor. |
| `assessment-schedule.view-own` | Hanya untuk jadwal yang memuat pendaftaran milik Asesi. |
| `assessor-assignment.create` / `confirm` / `replace` / `cancel` | Hanya Superadmin/Admin LSP dan jadwal harus dalam `DataScope` serta memenuhi pemeriksaan kelayakan backend. |
| `assessor-assignment.manage-requirements` / `manage-availability` | Hanya Superadmin/Admin LSP dan objek harus dalam `DataScope`. |
| `assessor-assignment.view` / `view-own` | `view` dibatasi `DataScope`; `view-own` hanya untuk penugasan milik Asesor yang sedang login. |
| `certification-decision.create` / `assign` / `review` / `decide` / `return` / `defer` / `cancel` / `correct` | Wajib lulus policy (status, penugasan, independensi, approval kedua bila diaktifkan) dan objek harus dalam `DataScope`. |
| `certification-decision.print` / `export` / `view-history` / `view-internal-notes` / `manage-documents` | Dibatasi `DataScope`; Asesi tidak boleh mengakses cetak, PDF, lampiran, riwayat, atau catatan internal. |
| `assessor-assignment.respond-own` | Hanya untuk penugasan milik Asesor yang sedang login dan status masih dapat direspons. |

## Sprint 15 - Penjadwalan Asesmen

Permission baru: `assessment-schedule.view`, `assessment-schedule.view-own`, `assessment-schedule.create`, `assessment-schedule.update`, `assessment-schedule.delete-draft`, `assessment-schedule.publish`, `assessment-schedule.confirm`, `assessment-schedule.cancel`, `assessment-schedule.reschedule`, `assessment-schedule.manage-participants`, `assessment-schedule.view-calendar`, dan `assessment-schedule.export`.

Baseline role:

- **Superadmin:** seluruh permission.
- **Admin LSP:** seluruh permission penjadwalan.
- **Direktur:** `view`, `view-calendar`, `export`.
- **Admin Mitra:** `view`, `view-calendar`, `export` dengan scope `mitra_id`.
- **Admin TUK:** `view`, `view-calendar` dengan scope `tuk_id`.
- **Asesor:** `view`, `view-calendar` untuk jadwal yang ditugaskan.
- **Asesi:** `view-own` untuk jadwal miliknya, baca-saja.

Detail lengkap: [Hak Akses Penjadwalan](../assessment-scheduling/permissions.md).

## Sprint 16 - Penugasan Asesor

Permission baru: `assessor-assignment.view`, `assessor-assignment.view-own`, `assessor-assignment.create`, `assessor-assignment.confirm`, `assessor-assignment.replace`, `assessor-assignment.cancel`, `assessor-assignment.respond-own`, `assessor-assignment.manage-requirements`, dan `assessor-assignment.manage-availability`.

Baseline role:

- **Superadmin:** seluruh 9 permission penugasan asesor.
- **Admin LSP:** seluruh 9 permission penugasan asesor.
- **Direktur:** `assessor-assignment.view` (dibatasi `DataScope`).
- **Admin Mitra:** `assessor-assignment.view` (scope `mitra_id`).
- **Admin TUK:** `assessor-assignment.view` (scope `tuk_id`).
- **Asesor:** `assessor-assignment.view-own` dan `assessor-assignment.respond-own` untuk penugasan miliknya sendiri.
- **Asesi:** tidak memiliki permission penugasan asesor.

Detail lengkap: [Hak Akses Penugasan Asesor](../assessor-assignment/permissions.md).

## Sprint 17 - Pelaksanaan Asesmen dan Instrumen

Permission baru: `assessment-execution.*` (9), `assessment-instrument.*` (3), `assessment-evidence.*` (5), dan `assessment-observation.*` (3).

Baseline role:

- **Superadmin:** seluruh 20 permission pelaksanaan, instrumen, bukti, dan observasi.
- **Admin LSP:** `assessment-execution.view`, `view-all`, `review-documentation`, `return-documentation`, `view-history`; `assessment-instrument.view`, `manage`; `assessment-evidence.view`, `download`, `verify`; `assessment-observation.view`. Tidak dapat memulai pelaksanaan atau mengubah catatan asesor.
- **Direktur:** `assessment-execution.view`, `view-all`, `view-history`; `assessment-instrument.view`; `assessment-evidence.view`, `download`; `assessment-observation.view`.
- **Admin Mitra:** `assessment-execution.view`, `view-history`; `assessment-instrument.view`; `assessment-evidence.view`, `download`; `assessment-observation.view` dengan scope `mitra_id`.
- **Admin TUK:** `assessment-execution.view`, `view-history`; `assessment-instrument.view`; `assessment-evidence.view`, `download`; `assessment-observation.view` dengan scope `tuk_id`.
- **Asesor:** `assessment-execution.view`, `view-assigned`, `start`, `update`, `submit`, `view-history`; `assessment-instrument.view`, `fill`; `assessment-evidence.view`, `create`, `update`, `download`; `assessment-observation.view`, `create`, `update` untuk penugasan miliknya.
- **Asesi:** tidak memiliki permission pelaksanaan asesmen.

Detail lengkap: [Hak Akses Pelaksanaan Asesmen](../assessment-execution/permissions.md).

## Sprint 18 - Hasil Asesmen K/BK dan Rekomendasi Asesor

Permission baru: `assessment-result.*` (10) dan `assessment-result-review.*` (4).

Baseline role:

- **Superadmin:** seluruh 14 permission hasil asesmen dan review.
- **Admin LSP:** `assessment-result.view`, `view-all`, `print`, `view-history`, `view-internal-notes`, `export`; serta `assessment-result-review.view`, `review`, `return`, `close`.
- **Direktur:** `assessment-result.view`, `view-all`, `print`, `view-history`, `view-internal-notes`.
- **Admin Mitra:** `assessment-result.view` (scope `mitra_id`).
- **Admin TUK:** `assessment-result.view` (scope `tuk_id`).
- **Asesor:** `assessment-result.view`, `view-assigned`, `update`, `submit`, `link-evidence`, `print`, `view-history`, `view-internal-notes` hanya untuk penugasan miliknya.
- **Asesi:** `assessment-result.view` (hanya laporan miliknya, baca-saja, tanpa catatan internal/riwayat/PDF).

Detail lengkap: [Matriks Permission Hasil Asesmen](../assessment-results/assessment-result-permission-matrix.md).

## Sprint 19 - Keputusan Sertifikasi

Permission baru: `certification-decision.*` (15). Katalog permission menjadi **166**.

Baseline role:

- **Superadmin:** seluruh 15 permission keputusan sertifikasi.
- **Admin LSP:** `view`, `create`, `manage`, `assign`, `return`, `defer`, `cancel`, `correct`, `print`, `export`, `view-history`, `view-internal-notes`, `manage-documents`. Tidak termasuk `review` dan `decide` secara default.
- **Direktur:** `view`, `review`, `decide`, `return`, `defer`, `print`, `export`, `view-history`, `view-internal-notes`. Tidak termasuk `create`, `assign`, `cancel`, `correct`, `manage-documents`.
- **Admin Mitra:** `view`, `print` dengan scope `mitra_id`.
- **Admin TUK:** `view`, `print` dengan scope `tuk_id`.
- **Asesor:** `view` dengan scope penugasan asesmen/jadwal.
- **Asesi:** `view` hanya keputusan miliknya; tanpa catatan internal, riwayat, lampiran, cetak, atau PDF.

Kebijakan independensi dan role pengambil keputusan dapat diatur lewat `sim_serti.certification_decision_decider_roles` (default `direktur`) dan `sim_serti.certification_decision_reviewer_roles` (default `direktur,superadmin`). Detail lengkap: [Matriks Permission Keputusan Sertifikasi](../certification-decisions/certification-decision-permission-matrix.md).

## Sprint 11A - Master Data Asesi dan Profil Peserta

Permission baru: `applicants.view_all`, `applicants.update_identity`, `applicants.verify`, `applicants.reject_revision`, `applicants.manage_documents`, `applicants.export`, `applicants.import`, dan `applicants.view_history` (8 permission). Katalog permission menjadi **174**. Grup `applicants.*` kini berisi 11 permission (3 lama + 8 baru).

Baseline role:

- **Superadmin:** seluruh 11 permission asesi.
- **Admin LSP:** seluruh 11 permission asesi.
- **Direktur:** `applicants.view`, `view_all`, `export`, `view_history` (scope LSP-wide).
- **Admin Mitra:** `applicants.view`, `create`, `update`, `manage_documents`, `export`, `view_history`; hanya asesi yang memiliki pendaftaran pada `mitra_id` miliknya. Tidak dapat memverifikasi, mengubah identitas langsung, atau mengimpor.
- **Admin TUK:** `applicants.view`, `view_history`; hanya asesi pada `tuk_id` miliknya.
- **Asesor:** `applicants.view`, `view_history`; hanya asesi yang ditugaskan pada asesmen/jadwalnya.
- **Asesi:** `applicants.view`, `update`, `manage_documents`, `view_history`; hanya data sendiri. Perubahan identitas sensitif harus melalui permintaan persetujuan Admin LSP/Superadmin.

Policy `App\Policies\ApplicantPolicy` dan `DataScope::applicants()` menegakkan scope server-side. Rute dokumen admin memakai ability `manageDocumentsAsAdmin` agar Asesi tidak dapat memanggil endpoint unggah/arsip/verifikasi admin meskipun memiliki `applicants.manage_documents` untuk portal. Detail: [Matriks Permission Master Asesi](../applicants/applicant-permission-matrix.md).

## Sprint 21 - Pembayaran, Invoice, dan Notifikasi

Permission baru: `certification-fees.*` (4), `invoices.*` (7), `payments.*` (9), `payment-settings.*` (2), `payment-reports.*` (2), dan `notifications.*` (2), total **26** permission. Katalog permission menjadi **200**.

Baseline role:

- **Superadmin:** seluruh 26 permission baru.
- **Admin LSP:** seluruh permission tarif, invoice, pembayaran, pengaturan, laporan keuangan, dan notifikasi.
- **Direktur:** `certification-fees.view`, `invoices.view`, `invoices.print`, `payments.view`, `payments.print`, `payment-settings.view`, `payment-reports.view`, `payment-reports.export`, `notifications.view`, `notifications.preferences`.
- **Admin Mitra:** `invoices.view`, `invoices.print`, `payments.view`, `payments.create`, `payments.submit`, `payments.print`, `notifications.view`, `notifications.preferences`; seluruh query dibatasi `mitra_id`.
- **Admin TUK:** `invoices.view`, `invoices.print`, `payments.view`, `payments.print`, `notifications.view`, `notifications.preferences`; seluruh query dibatasi `tuk_id`.
- **Asesor:** tidak memiliki permission finansial; hanya `notifications.view` dan `notifications.preferences`.
- **Asesi:** `invoices.view`, `invoices.print`, `payments.view`, `payments.create`, `payments.submit`, `payments.print`, `notifications.view`, `notifications.preferences`; hanya data sendiri.

Route admin pembayaran memakai `role:superadmin|admin_lsp|direktur|admin_mitra|admin_tuk` agar Asesi tidak dapat memanggil endpoint admin meskipun memiliki `invoices.print`/`payments.print` untuk portal. Webhook gateway berada di `/api/payments/webhook/{provider?}` tanpa sesi/CSRF dan hanya memverifikasi pembayaran dari HMAC signature yang valid. Detail lengkap: [Matriks Permission Pembayaran](../payments/payment-permission-matrix.md).

## Sprint 20 - Sertifikat Digital dan Verifikasi QR Code

Permission baru: `certificates.check-eligibility`, `certificates.download`, `certificates.print`, `certificates.export`, `certificates.view-history`, `certificates.view-verifications`, `certificates.activate`, `certificates.suspend`, `certificates.reactivate`, `certificates.request-replacement`, `certificates.approve-replacement`, `certificates.manage-templates`, `certificates.manage-settings`, dan `certificates.manage-numbering` (14 permission). Grup `certificates.*` kini berisi 17 permission dan katalog permission menjadi **214**.

Baseline role:

- **Superadmin:** seluruh 17 permission sertifikat, termasuk `certificates.manage-settings` dan `certificates.manage-numbering`.
- **Admin LSP:** 15 permission sertifikat (seluruh permission sertifikat kecuali `certificates.manage-settings` dan `certificates.manage-numbering`).
- **Direktur:** `certificates.view`, `certificates.download`, `certificates.print`, `certificates.export`, `certificates.view-history`, dan `certificates.view-verifications`.
- **Admin Mitra:** `certificates.view`, `certificates.download`, dan `certificates.print`; seluruh query dibatasi `mitra_id`.
- **Admin TUK:** `certificates.view`, `certificates.download`, dan `certificates.print`; seluruh query dibatasi `tuk_id`.
- **Asesor:** tidak memiliki permission sertifikat.
- **Asesi:** `certificates.view` dan `certificates.download`; hanya sertifikat milik sendiri.

Policy `App\Policies\CertificatePolicy` dan `App\Support\Rbac\DataScope::certificates()` menegakkan scope server-side. Aksi siklus hidup (`activate`, `suspend`, `reactivate`, `revoke`, `request-replacement`, `approve-replacement`) mensyaratkan role `superadmin` atau `admin_lsp`; pengaturan dan penomoran hanya untuk `superadmin`. Pengelolaan template mensyaratkan `certificates.manage-templates` dengan role `superadmin` atau `admin_lsp`. Halaman verifikasi publik `/verify/{token}` menggunakan rate limiter `certificate-verification` dan tidak memerlukan autentikasi, tetapi hanya mengembalikan ringkasan tanpa PII atau data internal. Detail lengkap: [Sertifikat Digital](../certificates/certificate-permission-matrix.md).

## Sprint 22 - Laporan dan Rekapitulasi

Permission baru: `reports.dashboard.view`, `reports.applicants.view`, `reports.registrations.view`, `reports.apl01.view`, `reports.apl02.view`, `reports.mitra.view`, `reports.tuk.view`, `reports.assessors.view`, `reports.assessments.view`, `reports.decisions.view`, `reports.certificates.view`, `reports.finance.view`, `reports.export.pdf`, `reports.export.xlsx`, dan `reports.export.csv` (15 permission). Dua permission warisan `reports.view` dan `reports.export` tetap dipertahankan. Katalog permission menjadi **229**.

Baseline role:

- **Superadmin:** seluruh 17 permission laporan (15 baru + 2 warisan).
- **Admin LSP:** seluruh 17 permission laporan.
- **Direktur:** seluruh 17 permission laporan (baca-saja dan ekspor).
- **Admin Mitra:** 13 permission laporan (`dashboard.view`, `applicants.view`, `registrations.view`, `apl01.view`, `apl02.view`, `mitra.view`, `tuk.view`, `assessments.view`, `certificates.view`, `reports.view`, `reports.export.pdf`, `reports.export.xlsx`, `reports.export.csv`), scope `mitra_id`.
- **Admin TUK:** 13 permission laporan yang sama dengan Admin Mitra, scope `tuk_id`.
- **Asesor:** 6 permission laporan (`dashboard.view`, `assessors.view`, `assessments.view`, dan 3 permission format ekspor), scope penugasan asesmen/jadwal miliknya.
- **Asesi:** tidak memiliki akses modul laporan internal.

Policy `App\Modules\Reports\Policies\ReportPolicy` memeriksa permission laporan dan format ekspor; seluruh kueri memakai `DataScope` dan filter ID di luar scope ditolak. Ekspor PDF/XLSX/CSV bersifat privat, dicatat sebagai `report.export` di `audit_logs` tanpa PII atau istilah pencarian, dan tidak mengubah data. Detail: [Permission Laporan](../reports/report-permissions.md).

## Addendum Sprint 22 - Administrasi Asesmen dan Cetak Dokumen

Permission baru: `assessment-admin.dashboard.view`, `assessment-admin.attendance.applicant.view`, `assessment-admin.attendance.applicant.print`, `assessment-admin.attendance.assessor.view`, `assessment-admin.attendance.assessor.print`, `assessment-admin.assignment-letter.view`, `assessment-admin.assignment-letter.print`, `assessment-admin.preparation-documents.view`, `assessment-admin.preparation-documents.print`, `assessment-admin.forms.view`, `assessment-admin.forms.print`, `assessment-admin.minutes.create`, `assessment-admin.minutes.review`, `assessment-admin.minutes.finalize`, `assessment-admin.minutes.print`, `assessment-admin.results.view`, `assessment-admin.results.print`, `assessment-admin.recommendations.view`, `assessment-admin.recommendations.print`, `assessment-admin.decisions.view`, `assessment-admin.decisions.print`, `assessment-admin.document-history.view`, dan `assessment-admin.templates.manage` (23 permission). Katalog permission menjadi **252**.

Baseline role:

- **Superadmin:** seluruh 23 permission administrasi asesmen (total 252).
- **Admin LSP:** seluruh 23 permission administrasi asesmen (total 221).
- **Direktur:** 0 permission administrasi asesmen (total 80).
- **Admin Mitra:** 0 permission administrasi asesmen (total 59).
- **Admin TUK:** 12 permission (`dashboard.view`, `attendance.applicant.view/print`, `attendance.assessor.view/print`, `preparation-documents.view/print`, `minutes.create`, `minutes.print`, `results.view/print`, `document-history.view`), scope `tuk_id` (total 65). Tanpa surat tugas, formulir, rekomendasi, keputusan, review/finalisasi/revisi/arsip berita acara, template, atau penomoran; endpoint terkait 403.
- **Asesor:** 16 permission (`dashboard.view`, `attendance.applicant.view/print`, `attendance.assessor.view/print`, `assignment-letter.view/print`, `preparation-documents.view/print`, `forms.view/print`, `results.view/print`, `recommendations.view/print`, `document-history.view`), scope penugasan valid miliknya (total 71). Tanpa berita acara, keputusan sertifikasi, template, atau penomoran; endpoint terkait 403.
- **Asesi:** 0 permission administrasi asesmen (total 40).

Policy `AssessmentAdminDocumentPolicy`, `AssessmentAdminMinutePolicy`, dan `AssessmentAdminTemplatePolicy` bersama `AssessmentAdminScopeService` menegakkan permission, scope TUK/penugasan, larangan tulis balik ke data Sprint 15-19, serta pencatatan audit. Sidebar **Administrasi Sertifikasi** berisi 14 item untuk Superadmin/Admin LSP, 9 item untuk Admin TUK, dan 11 item untuk Asesor. Detail: [Administrasi Asesmen dan Cetak Dokumen](../certification-administration/assessment-administration-overview.md).

## Sprint 23A - Modul Backup & Restore

Permission baru: `backup.view`, `backup.create`, `backup.download`, `backup.verify`, `backup.delete`, `backup.manage_schedule`, `backup.manage_retention`, `backup.restore`, `backup.view_history`, dan `backup.manage_storage` (10 permission). Katalog permission menjadi **262**.

Baseline role:

- **Superadmin:** seluruh 10 permission backup (total 262), termasuk `backup.restore`, `backup.verify`, `backup.delete`, `backup.manage_schedule`, `backup.manage_retention`, dan `backup.manage_storage`.
- **Admin LSP:** 4 permission (`backup.view`, `backup.create`, `backup.download`, `backup.view_history`); tanpa restore, verifikasi, hapus, jadwal, retensi, atau penyimpanan (total 225).
- **Direktur:** 2 permission baca-saja (`backup.view`, `backup.view_history`); tanpa restore atau aksi perubahan (total 82).
- **Admin Mitra, Admin TUK, Asesor, Asesi:** tidak memiliki permission backup; seluruh endpoint `admin/backup-restore/*` mengembalikan 403.

Policy `App\Modules\BackupRestore\Policies\BackupPolicy` bersama middleware `permission:backup.*` dan role internal menegakkan akses. Restore hanya untuk Superadmin melalui `POST` dengan re-autentikasi password, alasan wajib, konfirmasi eksplisit, dan token otorisasi sekali pakai; restore tidak pernah dieksekusi lewat `GET`. Seluruh aksi membuat/mengubah/menghapus/restore diverifikasi/diunduh dicatat ke `audit_logs` tanpa secret (password, kunci enkripsi, atau isi backup). Detail: [Modul Backup & Restore](../backup-restore/README.md) dan [Enkripsi dan Keamanan](../backup-restore/encryption-and-security.md).

## Addendum - Verifikasi Pendaftaran Akun dan Modul Fisik

Katalog mencakup permission modul administrasi sertifikasi fisik (26 permission `physical-admin.*`) dan verifikasi pendaftaran akun Asesi (4 permission baru: `applicant_registrations.view`, `applicant_registrations.verify`, `applicant_registrations.resend`, `applicant_registrations.reject`).

Baseline role untuk verifikasi pendaftaran akun:

- **Superadmin:** seluruh 4 permission.
- **Admin LSP:** seluruh 4 permission.
- **Admin TUK:** seluruh 4 permission; akses dibatasi pada antrean verifikasi pendaftaran akun (tidak mengubah data master Asesi di luar cakupan verifikasi).
- **Direktur, Admin Mitra, Asesor, Asesi:** tidak memiliki permission verifikasi pendaftaran akun.

Route `admin/verifikasi-pendaftaran-akun/*` dilindungi middleware `auth` dan permission masing-masing aksi. Verifikasi manual, kirim ulang email, dan penolakan tercatat pada audit log.

## Addendum - Verifikasi Pendaftaran Akun Asesor

Ditambahkan 4 permission baru untuk verifikasi pendaftaran akun Asesor publik: `assessor_registrations.view`, `assessor_registrations.verify`, `assessor_registrations.resend`, dan `assessor_registrations.reject`.

Baseline role untuk verifikasi pendaftaran akun Asesor:

- **Superadmin:** seluruh 4 permission.
- **Admin LSP:** seluruh 4 permission.
- **Admin TUK:** seluruh 4 permission; akses dibatasi pada antrean verifikasi pendaftaran akun Asesor.
- **Direktur, Admin Mitra, Asesor, Asesi:** tidak memiliki permission verifikasi pendaftaran akun Asesor.

Route `admin/verifikasi-pendaftaran-asesor/*` dilindungi middleware `auth` dan permission masing-masing aksi. Verifikasi manual, kirim ulang email, dan penolakan tercatat pada audit log.

## Ringkasan Jumlah Permission Terkini

Katalog permission: **316**.

| Role | Jumlah |
| --- | ---: |
| `superadmin` | 316 |
| `admin_lsp` | 270 |
| `direktur` | 82 |
| `admin_mitra` | 59 |
| `admin_tuk` | 88 |
| `asesor` | 75 |
| `asesi` | 40 |
