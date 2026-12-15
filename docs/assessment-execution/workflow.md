# Alur Kerja Pelaksanaan Asesmen

## Status

Pelaksanaan memakai dua status terpisah pada tabel `assessments`:

- `status` (`AssessmentStatus`): posisi pelaksanaan.
- `documentation_status` (`AssessmentDocumentationStatus`): posisi dokumentasi.

Pemisahan ini mencegah status dokumentasi dianggap sebagai hasil kompetensi.

### Status pelaksanaan

`not_started` → `preparation` → `in_progress` → `documentation` →
`submitted` → `returned_for_correction` → `submitted` → `completed`.

Status `cancelled` dan `closed` disediakan untuk penghentian administratif.
Status `reviewed` dipertahankan untuk kompatibilitas data historis.

### Status dokumentasi

`draft` → `submitted` (dikunci) → `returned` (dibuka kembali) atau `accepted`.

## Pembuatan catatan pelaksanaan

`AssessmentExecutionService::ensureFor()` bersifat idempoten per pasangan
`assessment_schedule_id + registration_id`. Partial unique index
`assessments_schedule_registration_unique` mencegah duplikasi di level database.

Pembuatan otomatis menyalin snapshot skema, membuat kriteria KUK dari unit
kompetensi skema, dan melampirkan instrumen yang aktif untuk skema/versi/tanggal
asesmen.

## Prasyarat memulai

`start()` menolak pelaksanaan apabila salah satu belum terpenuhi:

1. APL-01 berstatus `verified`.
2. APL-02 berstatus `accepted`.
3. Pendaftaran berstatus `verified`.
4. Asesi berstatus aktif.
5. Penugasan asesor pada jadwal sudah dikonfirmasi dan memenuhi kebutuhan
   minimum (`AssignmentReadinessService`).

## Alur dokumentasi

1. **Rencana asesmen** disimpan melalui `savePlan()`; status berpindah dari
   `not_started` ke `preparation`.
2. **Instrumen** diisi sebagai draf. Jawaban disimpan per butir menggunakan
   snapshot butir.
3. **Kriteria KUK** diperbarui catatan dan status pendokumentasiannya.
4. **Bukti** ditambahkan (berkas privat atau konten teks) dan dapat diverifikasi
   secara administratif.
5. **Observasi** dicatat per aktivitas, metode, dan waktu.
6. **Catatan pelaksanaan** diisi.
7. **Penyerahan** hanya diizinkan bila `DocumentationCompletenessService`
   menyatakan dokumentasi lengkap.
8. Setelah diserahkan, dokumentasi **dikunci**; perubahan ditolak sampai
   dikembalikan untuk perbaikan.
9. **Pengembalian** wajib menyertakan alasan minimal 10 karakter dan menambah
   `correction_count`.
10. **Penerimaan administratif** memindahkan status ke `completed` dan
    dokumentasi ke `accepted`.

## Kelengkapan dokumentasi

`DocumentationCompletenessService` memeriksa:

- rencana asesmen tersedia (dapat dinonaktifkan lewat konfigurasi),
- seluruh instrumen wajib terisi lengkap,
- minimal satu KUK terdokumentasi,
- minimal satu bukti asesmen,
- catatan observasi bila metode observasi digunakan,
- catatan pelaksanaan terisi.

Persentase kelengkapan **bukan** persentase kompetensi asesi.

## Riwayat dan audit

Setiap transisi menulis `assessment_execution_histories` (aksi, status lama/baru,
pelaku, metadata) dan audit log aplikasi. Aksi yang dicatat antara lain
`created`, `started`, `plan_saved`, `instrument_filled`, `criterion_updated`,
`evidence_added`, `observation_created`, `observation_updated`, `notes_updated`,
`submitted`, `resubmitted`, `returned_for_correction`, `documentation_accepted`,
dan `printed`.
