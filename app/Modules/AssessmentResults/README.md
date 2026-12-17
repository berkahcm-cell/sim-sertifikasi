# Modul Assessment Results

Modul Sprint 18 untuk hasil asesmen K/BK per Kriteria Unjuk Kerja (KUK),
evaluasi bukti, rekomendasi asesor, review administratif, revisi, serta laporan
cetak/PDF internal.

- Header laporan: `assessment_results` (diperluas, bukan tabel baru).
- Penilaian KUK: `assessment_result_details`.
- Kaitan bukti: `assessment_result_evidences` (referensi ke `assessment_evidences`).
- Riwayat: `assessment_result_histories`.
- Review: `assessment_result_reviews`.

Rekomendasi asesor **tidak** menerbitkan sertifikat. Keputusan sertifikasi
final merupakan lingkup Sprint 19.
