# Permission dan Scope Administrasi Asesmen

Katalog permission total setelah addendum: **252** permission. Addendum menambahkan **23 permission** `assessment-admin.*` dan menyesuaikannya pada `App\Support\Rbac\PermissionCatalog`, `RolePermissionMatrix`, `MenuBuilder`, serta policy modul.

## Daftar 23 Permission

| Area | Permission |
| --- | --- |
| Dashboard | `assessment-admin.dashboard.view` |
| Kehadiran asesi | `assessment-admin.attendance.applicant.view`, `assessment-admin.attendance.applicant.print` |
| Kehadiran asesor | `assessment-admin.attendance.assessor.view`, `assessment-admin.attendance.assessor.print` |
| Surat tugas | `assessment-admin.assignment-letter.view`, `assessment-admin.assignment-letter.print` |
| Dokumen persiapan | `assessment-admin.preparation-documents.view`, `assessment-admin.preparation-documents.print` |
| Formulir | `assessment-admin.forms.view`, `assessment-admin.forms.print` |
| Berita acara | `assessment-admin.minutes.create`, `assessment-admin.minutes.review`, `assessment-admin.minutes.finalize`, `assessment-admin.minutes.print` |
| Hasil asesmen | `assessment-admin.results.view`, `assessment-admin.results.print` |
| Rekomendasi | `assessment-admin.recommendations.view`, `assessment-admin.recommendations.print` |
| Keputusan | `assessment-admin.decisions.view`, `assessment-admin.decisions.print` |
| Dokumen/riwayat | `assessment-admin.document-history.view` |
| Template | `assessment-admin.templates.manage` |

## Matriks Role

| Role | Jumlah total permission | Permission baru addendum | Cakupan data |
| --- | ---: | ---: | --- |
| `superadmin` | 252 | 23 | Seluruh data LSP |
| `admin_lsp` | 221 | 23 | Seluruh data LSP |
| `direktur` | 80 | 0 | Tidak akses modul administrasi asesmen |
| `admin_mitra` | 59 | 0 | Tidak akses modul administrasi asesmen |
| `admin_tuk` | 65 | 12 | Hanya `tuk_id` milik pengguna |
| `asesor` | 71 | 16 | Hanya jadwal dengan penugasan valid milik sendiri |
| `asesi` | 40 | 0 | Tidak akses modul administrasi asesmen |

### Permission Admin TUK (12)

`dashboard.view`, `attendance.applicant.view`, `attendance.applicant.print`, `attendance.assessor.view`, `attendance.assessor.print`, `preparation-documents.view`, `preparation-documents.print`, `minutes.create`, `minutes.print`, `results.view`, `results.print`, `document-history.view`.

Admin TUK tidak memiliki izin surat tugas, formulir, rekomendasi, keputusan, review/finalisasi/revisi/arsip berita acara, template, penomoran, atau pengelolaan dokumen. Endpoint terkait mengembalikan **403**.

### Permission Asesor (16)

`dashboard.view`, `attendance.applicant.view`, `attendance.applicant.print`, `attendance.assessor.view`, `attendance.assessor.print`, `assignment-letter.view`, `assignment-letter.print`, `preparation-documents.view`, `preparation-documents.print`, `forms.view`, `forms.print`, `results.view`, `results.print`, `recommendations.view`, `recommendations.print`, `document-history.view`.

Asesor tidak memiliki izin berita acara, keputusan sertifikasi, template, penomoran, maupun pengelolaan dokumen. Endpoint terkait mengembalikan **403**.

## Scoping `AssessmentAdminScopeService`

- **Superadmin/Admin LSP**: seluruh jadwal, dokumen, berita acara, dan riwayat cetak.
- **Admin TUK**: hanya baris dengan `tuk_id` sama dengan `users.tuk_id`. Bila pengguna tidak memiliki `tuk_id`, seluruh query di-deny. Filter `tuk_id` di luar scope ditolak validasi.
- **Asesor**:
  - Jadwal: hanya jadwal dengan `schedule_assessors` berstatus valid (`accepted`, `confirmed`, `completed`) milik asesor yang terhubung ke pengguna.
  - Dokumen: hanya dokumen yang dibuat sendiri, atau dokumen tanpa asesor spesifik yang jadwalnya memiliki penugasan valid miliknya.
  - Riwayat cetak: hanya log yang dicetak sendiri atau memenuhi aturan jadwal di atas.
  - Penugasan (surat tugas): hanya penugasan berstatus valid miliknya.
  - Berita acara: hanya berita acara pada jadwal dalam scope.
- **Hasil asesmen** memakai `DataScope::assessmentResults`; **keputusan sertifikasi** memakai `DataScope::certificationDecisions`. Keputusan dan rekomendasi tidak dapat dimodifikasi oleh Admin TUK (izin tidak dimiliki dan tidak ada endpoint tulis).

## Policy dan Gate

- `AssessmentAdminDocumentPolicy`: `view` mensyaratkan `assessment-admin.document-history.view` dan scope dokumen; `print` mensyaratkan izin cetak sesuai jenis dokumen dan scope.
- `AssessmentAdminMinutePolicy`: memisahkan `view/create/review/finalize/revise/archive/print`; aksi tulis memerlukan izin dan scope jadwal.
- `AssessmentAdminTemplatePolicy`: seluruh aksi hanya untuk `assessment-admin.templates.manage`.

## Penanganan Error

- Validasi web GET/POST gagal: redirect 302 dengan error session.
- Validasi JSON (`getJson`/`postJson`): 422 JSON.
- ID di luar scope atau tidak ditemukan: 404.
- Rekomendasi dari hasil belum submitted dan keputusan belum final/diratifikasi: 422.
- Pelanggaran izin role/permission: 403.
