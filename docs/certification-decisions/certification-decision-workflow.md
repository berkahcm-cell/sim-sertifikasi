# Alur Kerja Keputusan Sertifikasi

Dokumen ini menjelaskan status, transisi, aktor, dan aturan alur kerja keputusan sertifikasi Sprint 19.

## Diagram Status

```text
draft ──assign──▶ pending_review ──startReview──▶ under_review
  │                   │                              │
  │                   ├─return──▶ returned ──assign──┤
  │                   │                              ├─defer──▶ deferred ──assign──▶ pending_review
  │                   │                              ├─cancel──▶ cancelled
  │                   │                              └─decide──▶ competent / not_yet_competent (FINAL)
  ├─cancel──▶ cancelled
  └─defer──▶ deferred
```

`returned`, `deferred`, `pending_review`, `draft` dapat ditugaskan kembali. `cancelled` dan status final tidak dapat dikembalikan ke alur biasa; perubahan setelah final hanya melalui koreksi versi baru.

## Daftar Status

| Status | Label | Final | Dapat ditugaskan | Dapat dikoreksi | Keterangan |
| --- | --- | :---: | :---: | :---: | --- |
| `draft` | Draf | Tidak | Ya | Tidak | Dibuat manual setelah 13 pemeriksaan valid. |
| `pending_review` | Menunggu Review | Tidak | Ya | Tidak | Pengambil keputusan ditugaskan. |
| `under_review` | Sedang Direview | Tidak | Tidak | Tidak | Review dimulai oleh pengambil keputusan yang ditugaskan. |
| `returned` | Dikembalikan | Tidak | Ya | Tidak | Dikembalikan untuk perbaikan. |
| `deferred` | Ditunda | Tidak | Ya | Tidak | Ditunda dengan alasan. |
| `competent` | Kompeten | Ya | Tidak | Ya | Keputusan final; bukan penerbitan sertifikat. |
| `not_yet_competent` | Belum Kompeten | Ya | Tidak | Ya | Keputusan final negatif. |
| `cancelled` | Dibatalkan | Ya | Tidak | Ya | Dibatalkan dengan alasan; tidak dihitung sebagai keputusan aktif. |

## Transisi dan Endpoint

| Aksi | Method & Path | Permission | Status asal | Status hasil |
| --- | --- | --- | --- | --- |
| Buat draf | `POST /certification-decisions` | `certification-decision.create` | — | `draft` |
| Tugaskan | `POST /certification-decisions/{id}/assign` | `certification-decision.assign` | `draft`, `pending_review`, `returned`, `deferred` | `pending_review` |
| Mulai review | `POST /certification-decisions/{id}/review/start` | `certification-decision.review` | `pending_review` | `under_review` |
| Setujui | `POST /certification-decisions/{id}/review/approve` | `certification-decision.review` | `pending_review`, `under_review` | Status tetap; approval tercatat |
| Kembalikan | `POST /certification-decisions/{id}/return` | `certification-decision.return` | `pending_review`, `under_review` | `returned` |
| Tunda | `POST /certification-decisions/{id}/defer` | `certification-decision.defer` | status dalam proses | `deferred` |
| Batalkan | `POST /certification-decisions/{id}/cancel` | `certification-decision.cancel` | belum final | `cancelled` |
| Tetapkan final | `POST /certification-decisions/{id}/decide` | `certification-decision.decide` | `under_review` | `competent` / `not_yet_competent` |
| Koreksi | `POST /certification-decisions/{id}/correct` | `certification-decision.correct` | final aktif | `draft` (versi baru) |
| Unggah lampiran | `POST /certification-decisions/{id}/attachments` | `certification-decision.manage-documents` | semua status | — |
| Hapus lampiran | `DELETE /certification-decisions/{id}/attachments/{attachment}` | `certification-decision.manage-documents` | semua status | — |

## Aturan Setiap Tahap

### 1. Pembuatan draf

- Hanya dari `AssessmentResult` yang berada dalam `DataScope::assessmentResults()` pengguna.
- Seluruh **13 pemeriksaan kelayakan** harus `valid`.
- Nomor keputusan `KEP-YYYYMMDD-####` dibuat dengan PostgreSQL advisory transaction lock.
- `version_number` dihitung `max + 1` per pendaftaran; `is_current = true`.
- Snapshot kelayakan, nomor laporan, dan status enum disimpan pada `metadata`.
- `assessor_recommendation` disalin sebagai snapshot, bukan disamakan dengan keputusan.

### 2. Penugasan

- Pengguna tujuan harus aktif, memiliki role yang diizinkan (`certification_decision_decider_roles`), dan permission terkait.
- Pembuat draf, asesi, dan asesor yang ditugaskan tidak boleh menjadi pengambil keputusan (independensi).
- `assigned_decider_id`, `assigned_by`, `assigned_at` diisi; status menjadi `pending_review`.

### 3. Review dan persetujuan

- Review hanya dapat dimulai oleh pengguna yang ditugaskan (`assigned_decider_id`).
- Penyetuju harus memiliki role reviewer dan permission review.
- Penyetuju tidak boleh sama dengan pembuat draf, asesi, asesor, atau pengambil keputusan yang ditugaskan.
- Persetujuan kedua hanya diwajibkan jika `certification_decision_require_second_approval = true`; persetujuan ganda ditolak.
- Setiap approval tercatat di `certification_decision_approvals` dan riwayat.

### 4. Penetapan final

- Hanya pengguna dengan permission `certification-decision.decide`, role yang diizinkan, dan yang ditugaskan sebagai `assigned_decider_id`.
- Status harus `under_review`.
- Alasan `decision_reason` wajib (minimal 10 karakter).
- Jika persetujuan kedua diwajibkan, harus sudah ada approval `approved`.
- Status final hanya `competent` atau `not_yet_competent`; `issued` ditolak validasi.
- Kolom warisan `status` disinkronkan, `decided_by`, `decided_by_name`, `decided_at` diisi.
- Tidak ada pembuatan `certificates`.

### 5. Pengembalian, penundaan, pembatalan

- Wajib alasan yang memadai sesuai FormRequest.
- Pembatalan mengisi `revoked_at` dan `revocation_reason`, status menjadi `cancelled`, dan `is_current = false`.
- Keputusan final tidak dapat dikembalikan/ditunda/dibatalkan langsung; gunakan koreksi versi baru.

### 6. Koreksi

- Hanya untuk keputusan `is_current` yang dapat dikoreksi dan belum dikoreksi.
- Membuat baris baru `version_number + 1` berstatus `draft`.
- Baris lama dinonaktifkan (`is_current = false`, `superseded_by_decision_id` diisi) tetapi isi dan status finalnya tetap.
- Versi baru harus melewati alur review/penetapan ulang sebelum dapat dipakai Sprint 20.

### 7. Lampiran dan dokumen

- Lampiran disimpan privat di disk `local`, dengan validasi MIME/ukuran dan checksum SHA-256.
- Lampiran terkait ketat pada satu keputusan; akses lintas keputusan menghasilkan 404.
- Dokumen PDF dicatat pertama kali (`document_hash`, `document_generated_at`, `document_template_version`); pembuatan ulang tidak mengubah hash versi.

## Audit dan Riwayat

Setiap aksi penting dicatat pada:

- `certification_decision_histories`: status sebelum/sesudah, aktor, waktu, catatan, metadata.
- `audit_logs`: aksi `certification_decision.*` dengan aktor dan entitas.

Tidak ada riwayat yang dibiarkan tanpa `changed_by`/`changed_at` pada alur normal.

## Integrasi Sprint 20

`CertificateIssuanceQueryService::currentDecisionFor()` hanya mengembalikan keputusan `competent` yang `is_current = true` dan status keputusan `competent`. Keputusan draf, belum kompeten, dibatalkan, atau versi koreksi draf tidak memenuhi syarat penerbitan sertifikat.
