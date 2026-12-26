# Formulir dan Hasil Asesmen

## Formulir Pelaksanaan Asesmen (11 Jenis)

Route `admin.assessment-admin.forms.{index,show,print,pdf,docx}` dengan izin `assessment-admin.forms.view` dan `...print`.

Katalog 11 jenis (`AssessmentFormService::FORM_TYPES`):

1. `mapa_01` — MAPA 01 Peta Kompetensi
2. `mapa_02` — MAPA 02 Rencana Asesmen
3. `observation` — Formulir Observasi
4. `interview` — Formulir Wawancara
5. `demonstration` — Formulir Demonstrasi
6. `written_test` — Formulir Tes Tertulis
7. `practical_test` — Formulir Tes Praktik
8. `portfolio` — Formulir Portofolio
9. `product_review` — Formulir Pemeriksaan Produk
10. `case_study` — Formulir Studi Kasus
11. `other` — Formulir Lainnya

Sumber data adalah snapshot instrumen pelaksanaan Sprint 17 (`assessment_execution_instruments`), bagian (`assessment_instrument_sections`), item (`assessment_instrument_items`), dan jawaban (`assessment_instrument_responses`). Formulir menampilkan pertanyaan, jenis jawaban, status wajib, jawaban terisi, atau label `Belum diisi`. Ringkasan kelengkapan menandai bagian yang belum lengkap.

Filter `form_type` memfilter daftar berdasarkan jenis yang dipetakan dari snapshot. Pratinjau menampilkan `DRAFT`; cetak/PDF/DOCX memakai nomor default `FRM/KOM/...` dan scan scope pelaksanaan melalui `DataScope`/`AssessmentAdminScopeService`.

## Hasil Asesmen Individu

Route `admin.assessment-admin.results.{index,show,print,pdf,docx}` dengan izin `assessment-admin.results.view` dan `...print`.

- Sumber data: `assessment_results` dan `assessment_result_details` (nilai per kriteria unjuk kerja).
- Hanya menampilkan hasil resmi asesmen (`DataScope::assessmentResults`).
- Nilai K/BK penilaian mandiri APL-02 tidak pernah dicampur dan tidak pernah menjadi sumber laporan hasil. Halaman menegaskan hal ini.
- Admin TUK hanya dapat membaca/mencetak hasil pada TUK sendiri; hasil TUK lain 404.
- Nomor default `HSL/KOM/...`; cetak/PDF/DOCX privat dan tercatat.

## Rekapitulasi Hasil

Route `admin.assessment-admin.results.recap`, `...recap-print`, `...recap-pdf`, `...recap-docx` dengan izin view/print hasil.

- Rekap dapat difilter per jadwal, TUK, skema, mitra, asesor, periode, dan status hasil.
- Filter `schedule_id` divalidasi berada dalam scope; `tuk_id` lintas TUK ditolak.
- Setiap baris memuat nomor hasil, jadwal, tanggal, TUK, skema/versi, asesi, pendaftaran, hasil, status, dan asesor.
- Rekap tidak pernah mencampur nilai APL-02 dan hanya memuat hasil dari pelaksanaan asesmen resmi.
- PDF rekap memakai nama berkas `rekap-hasil-asesmen.pdf` dan header privat; DOCX rekap memakai `rekap-hasil-asesmen.docx` dan header privat yang sama.
