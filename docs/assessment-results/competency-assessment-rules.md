# Aturan Penilaian Kompetensi (K/BK)

## Prinsip

1. Penilaian dilakukan **per KUK** (Kriteria Unjuk Kerja), bukan per persentase otomatis.
2. Setiap KUK berstatus salah satu dari:
   - **Kompeten (K)** — `competent`
   - **Belum Kompeten (BK)** — `not_yet_competent`
   - **Belum Dinilai** — `not_assessed` (default)
3. Sistem **tidak** menetapkan rekomendasi Kompeten hanya karena mayoritas KUK bernilai K.
4. Penilaian harus berdasarkan bukti asesmen dan ketentuan skema/SOP LSP.

## Cakupan KUK

- Saat laporan dibuat, sistem menyalin seluruh KUK dari `assessment_execution_criteria` milik pelaksanaan asesmen.
- Bila pelaksanaan belum memiliki baris kriteria, sistem memakai fallback seluruh unit/element/KUK milik skema pelaksanaan.
- Setiap detail unik per (`assessment_result_id`, `performance_criteria_id`), sehingga KUK tidak dapat dinilai ganda.
- Setiap detail menyimpan `competency_unit_id`, `competency_element_id`, dan `performance_criteria_id` sesuai versi skema pendaftaran/pelaksanaan.

## Validasi Penilaian

| Aturan | Implementasi |
| --- | --- |
| Hasil hanya K/BK/Belum Dinilai | `SaveAssessmentResultDetailsRequest` memakai `Rule::in(CompetencyResult::values())`. |
| Detail harus milik laporan | `AssessmentResultService::saveDetails` mencari detail dengan `assessment_result_id` laporan; ID laporan lain ditolak. |
| Justifikasi wajib untuk KUK yang dinilai | Minimal 10 karakter setelah trim; divalidasi di service dengan `ValidationException` pada key `details`. |
| Justifikasi dikosongkan bila Belum Dinilai | Service mengisi `null` dan mempertahankan `assessed_by`/`assessed_at` sebelumnya. |
| Identitas penilai | `assessed_by` diisi ID asesor dari user yang login; `assessed_at` diisi waktu sekarang. |
| Perubahan dicatat | Service mencatat diff `old`/`new` pada metadata histori `details_saved`. |

## Bukti Asesmen

- Bukti diambil dari `assessment_evidences` milik pelaksanaan yang sama; berkas tidak digandakan.
- Tautan disimpan di `assessment_result_evidences` dengan unique (`assessment_result_detail_id`, `assessment_evidence_id`).
- Bukti dari pelaksanaan lain ditolak dengan error validasi `assessment_evidence_id`.
- Detail dari laporan lain ditolak dengan error validasi `detail_ids`.
- Menautkan ulang pasangan yang sama bersifat idempoten (`firstOrCreate`).
- Untuk KUK yang berstatus Belum Dinilai, justifikasi boleh kosong; bukti tetap dapat dikaitkan sebagai persiapan.

## Kelengkapan Sebelum Pengajuan

`ResultCompletenessService::evaluate()` menghitung:

- `total`, `assessed`, `competent`, `not_yet_competent`, `not_assessed`, `percentage`;
- `missing_justification`;
- `has_summary`, `has_recommendation_notes`, `recommendation_decided`;
- `reasons`.

Syarat wajib sebelum pengajuan:

1. Terdapat minimal satu KUK.
2. Seluruh KUK sudah dinilai (`not_assessed = 0`).
3. Semua KUK yang dinilai memiliki justifikasi.
4. Ringkasan hasil asesmen terisi (FormRequest minimal 20 karakter, maksimal 5000).
5. Rekomendasi dipilih (`competent` atau `not_yet_competent`).
6. Justifikasi profesional asesor terisi (FormRequest minimal 20 karakter, maksimal 5000).
7. Catatan khusus opsional (maksimal 5000 karakter).

Saat pengajuan, pemeriksaan kelengkapan header (`summary`, rekomendasi, justifikasi) dilakukan oleh `SubmitAssessorRecommendationRequest`, sedangkan pemeriksaan KUK diambil dari service (`includeHeader: false`).

## Konsistensi Rekomendasi

Konfigurasi `sim_serti.assessment_result_require_consistent_recommendation` (default `true`):

- Rekomendasi **Kompeten** ditolak bila masih ada minimal satu KUK **Belum Kompeten**.
- Rekomendasi **Belum Kompeten** ditolak bila tidak ada satu pun KUK **Belum Kompeten**.

Jika SOP LSP mengizinkan kebijakan berbeda (misalnya mempertimbangkan aturan unit), nilai konfigurasi dapat diubah tanpa mengubah kode. Perubahan kebijakan harus didokumentasikan pada SOP dan laporan sprint terkait.

## Metode Asesmen

Nilai yang disarankan pada formulir: `observation`, `interview`, `written_test`, `practical_test`, `portfolio`, `demonstration`, `other`. Kolom berupa string maksimal 60 karakter.

## Yang Tidak Dilakukan Sistem

- Tidak menghitung skor atau persentase untuk menentukan K/BK.
- Tidak menjumlahkan KUK untuk menetapkan rekomendasi.
- Tidak menetapkan keputusan sertifikasi final.
- Tidak menerbitkan sertifikat.
