# Matriks Permission Hasil Asesmen

## Permission Baru (Sprint 18)

Grup `assessment-result` (10 permission):

| Permission | Keterangan |
| --- | --- |
| `assessment-result.view` | Melihat laporan hasil asesmen dalam scope. |
| `assessment-result.view-all` | Melihat seluruh laporan hasil asesmen dalam lingkup LSP. |
| `assessment-result.view-assigned` | Melihat laporan hasil asesmen sesuai penugasan asesor. |
| `assessment-result.update` | Mengisi dan mengubah penilaian K/BK. |
| `assessment-result.submit` | Mengajukan rekomendasi dan laporan hasil asesmen. |
| `assessment-result.link-evidence` | Mengaitkan/melenyapkan bukti asesmen dengan penilaian KUK. |
| `assessment-result.print` | Mencetak dan mengekspor PDF laporan hasil asesmen. |
| `assessment-result.view-history` | Melihat riwayat perubahan laporan. |
| `assessment-result.view-internal-notes` | Melihat catatan internal asesor. |
| `assessment-result.export` | Mengekspor data laporan hasil asesmen (disiapkan; belum ada endpoint). |

Grup `assessment-result-review` (4 permission):

| Permission | Keterangan |
| --- | --- |
| `assessment-result-review.view` | Melihat antrean review laporan (disiapkan). |
| `assessment-result-review.review` | Menerima laporan secara administratif. |
| `assessment-result-review.return` | Mengembalikan laporan untuk perbaikan. |
| `assessment-result-review.close` | Menutup laporan yang telah direview. |

## Baseline Role

| Permission | SA | LSP | DIR | MIT | TUK | ASR | ASI |
| --- | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| `assessment-result.view` | ✓ | ✓ | ✓ | ✓ | ✓ | — | ✓ |
| `assessment-result.view-all` | ✓ | ✓ | ✓ | — | — | — | — |
| `assessment-result.view-assigned` | ✓ | — | — | — | — | ✓ | — |
| `assessment-result.update` | ✓ | — | — | — | — | ✓ | — |
| `assessment-result.submit` | ✓ | — | — | — | — | ✓ | — |
| `assessment-result.link-evidence` | ✓ | — | — | — | — | ✓ | — |
| `assessment-result.print` | ✓ | ✓ | ✓ | — | — | ✓ | — |
| `assessment-result.view-history` | ✓ | ✓ | ✓ | — | — | ✓ | — |
| `assessment-result.view-internal-notes` | ✓ | ✓ | ✓ | — | — | ✓ | — |
| `assessment-result.export` | ✓ | ✓ | — | — | — | — | — |
| `assessment-result-review.view` | ✓ | ✓ | — | — | — | — | — |
| `assessment-result-review.review` | ✓ | ✓ | — | — | — | — | — |
| `assessment-result-review.return` | ✓ | ✓ | — | — | — | — | — |
| `assessment-result-review.close` | ✓ | ✓ | — | — | — | — | — |

Keterangan role: SA = Superadmin, LSP = Admin LSP, DIR = Direktur, MIT = Admin Mitra, TUK = Admin TUK, ASR = Asesor, ASI = Asesi. Superadmin selalu memperoleh seluruh permission katalog.

## Scoping Data (`DataScope::assessmentResults`)

`DataScope::assessmentResults(User $user)` membatasi laporan berdasarkan `assessment_execution_id`/`assessment_id` yang berasal dari `DataScope::assessments($user)`:

| Role | Cakupan data |
| --- | --- |
| Superadmin | Seluruh data. |
| Admin LSP | Seluruh data dalam lingkup LSP. |
| Direktur | Sesuai kebijakan baca LSP (monitoring). |
| Admin Mitra | Hanya pendaftaran/pelaksanaan pada `mitra_id` miliknya. |
| Admin TUK | Hanya pendaftaran/pelaksanaan pada `tuk_id` miliknya. |
| Asesor | Hanya pelaksanaan/laporan yang ditugaskan kepadanya. |
| Asesi | Hanya laporan milik pendaftarannya sendiri. |

Filter `scheme_id`, `tuk_id`, `assessor_id`, `status`, `recommendation`, `search`, dan tanggal selalu diterapkan di atas query yang sudah di-scope.

## Policy (`AssessmentResultPolicy`)

| Ability | Aturan |
| --- | --- |
| `viewAny` | Memiliki `assessment-result.view`, `view-all`, atau `view-assigned`. |
| `view` | `viewAny` dan laporan berada dalam scope. |
| `update` / `submit` / `linkEvidence` | Permission terkait + dalam scope + asesor yang ditugaskan (atau Superadmin) + status dapat diedit asesor. |
| `review` / `returnResult` | Permission review terkait + dalam scope + status menunggu review (`submitted`, `resubmitted`, `under_review`). |
| `close` | Permission close + dalam scope + status `reviewed`. |
| `print` | (`assessment-result.print` atau `view-all`) + dalam scope. |
| `viewHistory` | Permission `assessment-result.view-history` + dalam scope. |
| `viewInternalNotes` | Permission `assessment-result.view-internal-notes` + dalam scope + bukan Asesi. |

## Perlindungan IDOR dan Manipulasi

- Route model binding memakai ID numerik dengan constraint `whereNumber`.
- Semua aksi memanggil `Gate::authorize` dengan policy laporan.
- Route `open` memerlukan `assessment-result.update`; Asesi dan role baca tidak dapat membuat laporan.
- `saveDetails` memvalidasi setiap `detail_id` harus milik laporan yang sedang diubah.
- `linkEvidence` memvalidasi bukti harus milik pelaksanaan laporan dan `detail_ids` harus milik laporan.
- `unlinkEvidence` mencari detail dengan `whereKey` pada relasi laporan lalu menghapus tautan berdasarkan `assessment_evidence_id`.
- FormRequest memvalidasi tipe dan rentang input; output Blade memakai escaping default.
- PDF memakai `isRemoteEnabled = false` dan header `no-store`, `nosniff`.
- Asesi tidak menerima daftar bukti internal dan tidak melihat catatan internal, riwayat internal, atau alasan pengembalian.

## Permission yang Perlu Dikombinasikan dengan Policy/Scope

| Permission | Pemeriksaan tambahan |
| --- | --- |
| `assessment-result.view` / `view-all` / `view-assigned` | Policy `view` dan `DataScope::assessmentResults`. |
| `assessment-result.update`, `submit`, `link-evidence` | Kepemilikan penugasan asesor dan status laporan yang dapat diedit. |
| `assessment-result-review.review`, `return`, `close` | Status laporan (menunggu review / `reviewed`) dan scope. |
| `assessment-result.print` | Policy `print` dan scope; Asesi ditolak. |
| `assessment-result.view-internal-notes` | Policy dan bukan Asesi. |
