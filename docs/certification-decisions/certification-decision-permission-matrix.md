# Matriks Permission Keputusan Sertifikasi

Dokumen ini melengkapi `docs/security/role-permission-matrix.md` untuk Sprint 19.

## Permission Baru (15)

| Permission | Keterangan |
| --- | --- |
| `certification-decision.view` | Melihat daftar dan detail keputusan sesuai scope. |
| `certification-decision.create` | Membuat draf keputusan dari hasil asesmen layak. |
| `certification-decision.manage` | Mengelola administrasi keputusan (policy update). |
| `certification-decision.assign` | Menugaskan pengambil keputusan. |
| `certification-decision.review` | Memulai review dan memberikan persetujuan. |
| `certification-decision.decide` | Menetapkan keputusan final. |
| `certification-decision.return` | Mengembalikan keputusan untuk perbaikan. |
| `certification-decision.defer` | Menunda keputusan. |
| `certification-decision.cancel` | Membatalkan keputusan belum final. |
| `certification-decision.correct` | Membuat versi koreksi setelah final. |
| `certification-decision.print` | Mencetak pratinjau dan PDF. |
| `certification-decision.export` | Mengekspor CSV daftar keputusan. |
| `certification-decision.view-history` | Melihat riwayat perubahan. |
| `certification-decision.view-internal-notes` | Melihat catatan internal. |
| `certification-decision.manage-documents` | Mengunggah/menghapus lampiran pendukung. |

Katalog total menjadi **166 permission**.

## Baseline Role

| Role | Permission Keputusan Sertifikasi | Jumlah Total Permission |
| --- | --- | ---: |
| `superadmin` | Seluruh 15 permission. | 166 |
| `admin_lsp` | `view`, `create`, `manage`, `assign`, `return`, `defer`, `cancel`, `correct`, `print`, `export`, `view-history`, `view-internal-notes`, `manage-documents`. Tidak termasuk `review`/`decide` secara default. | 137 |
| `direktur` | `view`, `review`, `decide`, `return`, `defer`, `print`, `export`, `view-history`, `view-internal-notes`. Tidak termasuk `create`, `assign`, `cancel`, `correct`, `manage-documents`. | 47 |
| `admin_mitra` | `view`, `print`. | 34 |
| `admin_tuk` | `view`, `print`. | 32 |
| `asesor` | `view`. | 46 |
| `asesi` | `view`. | 29 |

Catatan: role `direktur` tetap tidak memiliki `certification-decision.create` dan `assign`, sehingga pemisahan tugas pembuat draf dan penetap terjaga. `admin_lsp` tidak dapat review/decide secara default; konfigurasi role dapat diubah melalui `sim_serti.certification_decision_decider_roles` dan `certification_decision_reviewer_roles`.

## Peta Route ke Permission

| Route | Permission Middleware | Policy/Aturan Tambahan |
| --- | --- | --- |
| `GET /certification-decisions` | `certification-decision.view` | Scope `DataScope::certificationDecisions()`. |
| `GET /certification-decisions/export` | `certification-decision.export` | Scope dan filter. |
| `GET /certification-decisions/create` | `certification-decision.create` | Hasil asesmen dalam `DataScope::assessmentResults()`. |
| `POST /certification-decisions` | `certification-decision.create` | 13 kelayakan + transaksi + lock. |
| `GET /certification-decisions/{decision}` | `certification-decision.view` | `view` + scope; tampilan Asesi disanitasi. |
| `POST .../{decision}/assign` | `certification-decision.assign` | `assign` + role decider + independensi. |
| `POST .../{decision}/review/start` | `certification-decision.review` | `startReview` + penugasan. |
| `POST .../{decision}/review/approve` | `certification-decision.review` | `approve` + independensi + approval tunggal. |
| `POST .../{decision}/decide` | `certification-decision.decide` | `decide` + status + penugasan + approval kedua bila diaktifkan. |
| `POST .../{decision}/return` | `certification-decision.return` | `returnDecision` + status. |
| `POST .../{decision}/defer` | `certification-decision.defer` | `defer` + belum final. |
| `POST .../{decision}/cancel` | `certification-decision.cancel` | `cancel` + belum final + bukan cancelled. |
| `POST .../{decision}/correct` | `certification-decision.correct` | `correct` + current + dapat dikoreksi. |
| `GET .../{decision}/print` | `certification-decision.print` | `print` + scope. |
| `GET .../{decision}/pdf` | `certification-decision.print` | `print` + scope. |
| `POST .../{decision}/attachments` | `certification-decision.manage-documents` | `manageDocuments` + scope. |
| `DELETE .../{decision}/attachments/{attachment}` | `certification-decision.manage-documents` | `manageDocuments` + kecocokan lampiran. |
| `GET .../{decision}/attachments/{attachment}/download` | `certification-decision.view` | `downloadAttachment` + scope + bukan Asesi + kecocokan lampiran. |

## Data Scope

`DataScope::certificationDecisions()`:

- `superadmin`, `admin_lsp`, `direktur`: seluruh keputusan (LSP-wide).
- `admin_mitra`: keputusan pada pendaftaran dengan `mitra_id` pengguna.
- `admin_tuk`: keputusan pada pendaftaran dengan `tuk_id` pengguna.
- `asesor`: keputusan pada pendaftaran yang pelaksanaan/jadwalnya ditugaskan kepada asesor tersebut.
- `asesi`: keputusan pada pendaftaran dengan `applicant.user_id` pengguna.

## Pembatasan Khusus Asesi

Asesi dengan `certification-decision.view` hanya dapat:

- melihat daftar keputusan miliknya,
- membuka detail keputusan miliknya tanpa catatan internal, alasan internal, riwayat, review, approval, lampiran, atau rincian kelayakan.

Asesi ditolak (403) untuk cetak, PDF, unduh lampiran, dan seluruh aksi tulis.

## Seeder

`PermissionSeeder`, `RolePermissionSeeder`, dan `RbacSeeder` perlu dijalankan ulang setelah migration agar 15 permission baru tersedia dan baseline role diterapkan:

```powershell
php artisan db:seed --class=PermissionSeeder --force
php artisan db:seed --class=RolePermissionSeeder --force
```
