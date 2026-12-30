# Alur Dokumen dan Persetujuan

## 1. Diagram Status

```
draft ──ajukan──> under_review ──minta revisi──> need_revision
  ^                    │                              │
  │                    └──setujui──> approved        │
  │                                      │            │
  └──────────── koreksi berversi ────────┤            │
                                         v            │
                                       final <──finalisasi (approved)
                                         │
                                         ├─ cetak (bukan pratinjau) ─> printed
                                         └─ arsip ─> archived
draft / need_revision / under_review / approved ──batalkan──> cancelled
```

Label: Draft, Menunggu Pemeriksaan, Perlu Revisi, Disetujui, Final, Dicetak,
Diarsipkan, Dibatalkan.

## 2. Transisi dan Kewenangan

| Aksi | Status asal | Status tujuan | Permission / policy | Role |
| --- | --- | --- | --- | --- |
| Buat draft | — | `draft` | `documents.create` | Superadmin, Admin LSP, Admin TUK (TUK sendiri) |
| Ubah draft | `draft`, `need_revision` | tetap | `documents.edit` | idem |
| Segarkan data sumber | `draft`, `need_revision` | tetap | `documents.edit` | idem |
| Ajukan pemeriksaan | `draft`, `need_revision` | `under_review` | `documents.edit` | idem |
| Minta revisi | `under_review` | `need_revision` | `documents.review` | Superadmin, Admin LSP |
| Setujui | `under_review` | `approved` | `documents.approve` | Superadmin, Admin LSP |
| Finalisasi | `approved` | `final` | `documents.finalize` | Superadmin, Admin LSP |
| Cetak/PDF | final/printed/archived | `printed` (final → printed) | `documents.print` | Semua role modul sesuai scope |
| Pratinjau | semua | tidak mengubah | `documents.print` | idem |
| Koreksi berversi | `final`, `printed` | `draft` (versi +1, nomor tetap) | `documents.correct` | Superadmin, Admin LSP |
| Batalkan | non-final | `cancelled` (nomor dipertahankan) | `documents.cancel` | Superadmin, Admin LSP |
| Arsipkan | `final`, `printed` | `archived` | `documents.archive` | Superadmin, Admin LSP |

## 3. Aturan Finalisasi

`PhysicalDocumentWorkflowService::validateFinalization()` memeriksa data sumber
terkini:

- Jadwal `cancelled` → semua jenis ditolak.
- Berita Acara Pelaksanaan Asesmen → jadwal harus `completed` dan
  `verification.execution_data_verified` benar (ada hasil selesai atau keputusan
  final). Saat finalisasi, bagian `verification`, status kegiatan, dan ringkasan
  disinkronkan dari sumber terkini; draft sebelum kegiatan tetap berlabel draft
  dan tidak menyatakan asesmen telah dilaksanakan.
- Surat Tugas Asesor → minimal satu penugasan sah (`accepted`, `confirmed`,
  `completed`).
- Rekap Hasil Asesmen → minimal satu hasil berstatus `reviewed`/`closed`.
- Rekap Keputusan Sertifikasi → minimal satu keputusan `is_current` berstatus
  `competent` atau `not_yet_competent`.
- Surat Keterangan TUK → jadwal wajib memiliki `tuk_id`.

Dokumen yang gagal divalidasi tetap pada status `approved` dan pesan kesalahan
ditampilkan.

## 4. Imutabilitas dan Koreksi Berversi

- Model `PhysicalDocumentRecord` menolak `updating` kolom konten/judul/nomor/
  versi/hash dan `deleting` saat status asal final/printed/archived, kecuali
  flag internal `allowVersionedCorrection` yang hanya diset service koreksi.
- Koreksi menyimpan salinan versi lama ke `physical_document_versions`, menaikkan
  `version` pada record yang sama, mempertahankan `document_number`, mengosongkan
  metadata persetujuan/finalisasi, dan mengembalikan status ke `draft` dengan
  `revision_reason`.
- Finalisasi ulang memakai `document_number` yang sudah ada (`??=`), sehingga
  nomor tidak berubah dan tidak diterbitkan ulang.

## 5. Penomoran

- `PhysicalDocumentNumberService::generate()` berjalan dalam transaksi DB,
  memakai `pg_advisory_xact_lock(hashtext(...))` dan `lockForUpdate()` pada
  PostgreSQL, serta retry untuk pelanggaran unique.
- Tipe nomor: 11 jenis dokumen, `laporan_kegiatan`, dan `paket_laporan`.
- Format default mengikuti pengaturan aplikasi (`assessment_admin_number_format`,
  `assessment_admin_organization_code`, `assessment_admin_sequence_length`) dan
  dapat dikonfigurasi per jenis/periode melalui menu Penomoran Dokumen.
- Token yang didukung: `{prefix}`, `{org}`, `{year}`, `{period}`, `{sequence}`;
  format wajib memuat `{sequence}`.
- Nomor yang sudah terbit tidak berubah saat konfigurasi diubah. Nomor dokumen
  yang dibatalkan tetap tersimpan dan tidak dipakai ulang; generator juga
  memeriksa bentrok dengan nomor dokumen dan nomor paket yang ada.

## 6. Audit Log

Setiap aksi menulis `audit_logs` melalui `AuditLogService` dengan action
berawalan `physical_admin.` (mis. `document_created`, `document_updated`,
`document_submitted`, `document_revision_requested`, `document_approved`,
`document_finalized`, `document_corrected`, `document_cancelled`,
`document_archived`, `document_printed`, `package_created`, `package_updated`,
`package_pdf_generated`, `package_finalized`, `package_archived`,
`checklist_created`, `checklist_updated`, `checklist_finalized`,
`template_created`, `template_updated`, `template_reviewed`,
`numbering_updated`, `documentation_uploaded`, `documentation_deleted`).
Konteks memuat user, role, TUK, jadwal, jenis dokumen, nomor, versi, status,
dan alasan revisi/koreksi tanpa data pribadi sensitif.
