# Alur Kerja Laporan Hasil Asesmen

## Ringkasan Alur

1. Admin LSP/asesor membuat pelaksanaan asesmen melalui Sprint 17.
2. Asesor membuka pelaksanaan yang ditugaskan lalu menekan **Buat Laporan** (atau **Buka Laporan**).
3. Sistem membuat header laporan unik untuk pelaksanaan tersebut dan menyalin seluruh KUK dari pelaksanaan/skema ke detail dengan status `not_assessed`.
4. Asesor memeriksa data asesi, skema, dan bukti, lalu mengisi K/BK, justifikasi, metode, ringkasan bukti, dan mengaitkan bukti.
5. Asesor mengisi ringkasan, rekomendasi, justifikasi profesional, dan catatan khusus, lalu mengajukan laporan.
6. Admin LSP/reviewer memeriksa kelengkapan administrasi: menerima (`reviewed`) atau mengembalikan (`returned`) dengan alasan.
7. Jika dikembalikan, asesor memperbaiki laporan; pengajuan ulang menaikkan versi laporan dan mencatat snapshot versi sebelumnya pada histori.
8. Laporan yang telah direview dapat ditutup (`closed`).
9. Rekomendasi asesor **tidak** membuat keputusan sertifikasi atau sertifikat.

## State Machine

```text
draft ──(simpan detail)──> in_progress ──(ajukan)──> submitted
                                                     │
                          ┌──────────────────────────┴───────────────────────┐
                          │                                                  │
                   (kembalikan)                                      (terima administratif)
                          │                                                  │
                          ▼                                                  ▼
                      returned ──(simpan revisi)──> (edit) ──(ajukan ulang)──> resubmitted
                          │                                                      │
                          └──────────────────(kembalikan / terima)──────────────┤
                                                                                 ▼
                                                                             reviewed ──(tutup)──> closed
```

Status `under_review` tersedia pada enum dan dianggap menunggu review, tetapi transisi saat ini tidak memakainya secara eksplisit (pengajuan langsung dari `submitted`/`resubmitted` ke `reviewed` atau `returned`).

## Aturan Transisi

| Aksi | Aktor | Status awal | Status akhir | Service |
| --- | --- | --- | --- | --- |
| Buat/buka laporan | Asesor ditugaskan / Superadmin | — | `draft` | `AssessmentResultService::ensureFor` |
| Simpan detail KUK | Asesor ditugaskan | `draft`, `in_progress`, `returned` | `in_progress` (dari `draft`) | `saveDetails` |
| Kaitkan/lepas bukti | Asesor ditugaskan | `draft`, `in_progress`, `returned` | tetap | `linkEvidence`, `unlinkEvidence` |
| Ajukan laporan | Asesor ditugaskan | `draft`, `in_progress` | `submitted` | `submitRecommendation` |
| Ajukan revisi | Asesor ditugaskan | `returned` | `resubmitted` (versi +1) | `submitRecommendation` |
| Terima administratif | Reviewer berwenang | `submitted`, `resubmitted`, `under_review` | `reviewed` | `acceptReview` |
| Kembalikan | Reviewer berwenang | `submitted`, `resubmitted`, `under_review` | `returned` | `returnForRevision` |
| Tutup laporan | Reviewer berwenang | `reviewed` | `closed` | `close` |

Semua transisi memakai transaksi database dan mengunci baris header dengan `lockForUpdate()` sebelum memeriksa ulang status. Percobaan kedua pada saat bersamaan akan ditolak karena status sudah berubah.

## Penguncian Setelah Pengajuan

Setelah pengajuan berhasil, status menjadi `submitted` dan data terkunci:

- Policy `update`, `submit`, `linkEvidence` mengembalikan `false`.
- Route detail/bukti/submit memakai middleware permission dan policy.
- Service `assertEditable()` tetap menjadi pertahanan berlapis dan menolak perubahan dengan pesan validasi.

Perubahan hanya dapat dilakukan setelah reviewer mengembalikan laporan dengan alasan (`returned`).

## Alur Revisi dan Versi

1. Reviewer mengembalikan laporan; sistem mencatat `assessment_result_reviews` dan histori `returned`.
2. Asesor memperbaiki detail KUK/bukti dan mengisi ulang form rekomendasi.
3. Saat pengajuan ulang:
   - status menjadi `resubmitted`;
   - `version_number` bertambah 1;
   - histori `resubmitted` menyimpan snapshot detail terbaru;
   - histori `submitted` sebelumnya tetap tersimpan lengkap dengan snapshot justifikasi/nilai versi lama.
4. Versi lama tidak dihapus.

## Pembuatan Laporan Idempoten dan Aman Concurrency

- `ensureFor()` mencari header berdasarkan `assessment_execution_id` terlebih dahulu.
- Jika belum ada, dalam transaksi baris `assessments` dikunci (`lockForUpdate`), lalu header dibuat.
- Unique index `assessment_results_execution_unique` mencegah dua header untuk pelaksanaan yang sama.
- Bila terjadi `QueryException` akibat balapan request, service mengambil header yang sudah dibuat pihak lain dan mengembalikannya.

## Audit Trail

Setiap aksi penting dicatat pada dua lapis:

1. `assessment_result_histories`: pembuatan, simpan detail (dengan diff perubahan), kait/lepas bukti, pengajuan, pengajuan ulang, pengembalian, review, penutupan, pembuatan dokumen. Setiap baris memiliki aktor (`changed_by`) dan waktu (`changed_at`).
2. Audit log aplikasi melalui `AuditLogService` dengan event `assessment_result.*`.

## Batas Tanggung Jawab

- Reviewer administratif tidak dapat mengubah K/BK atau justifikasi asesor melalui endpoint mana pun; tidak ada route reviewer untuk menyimpan detail.
- Asesi tidak memiliki permission ubah dan tidak dapat membuka/membuat laporan (route `open` memerlukan `assessment-result.update`).
- Rekomendasi tidak memanggil layanan Sprint 19 dan tidak membuat baris `certification_decisions` atau `certificates`.
