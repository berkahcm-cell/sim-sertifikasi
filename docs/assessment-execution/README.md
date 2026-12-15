# Pelaksanaan Asesmen dan Instrumen (Sprint 17)

Dokumentasi modul pelaksanaan asesmen SIM-SERTI KOMSINDO. Modul ini mencatat
pelaksanaan asesmen, membekukan instrumen sebagai snapshot, menyimpan bukti
secara privat, mencatat observasi, dan menegakkan alur penyerahan/pengembalian
dokumentasi.

## Batas lingkup

Sprint 17 **hanya menangani dokumentasi pelaksanaan**. Modul ini tidak
menetapkan keputusan kompeten/belum kompeten (K/BK), tidak membuat rekomendasi
asesor final, dan tidak menerbitkan sertifikat. Keputusan dan rekomendasi
menjadi ruang lingkup Sprint 18.

Status KUK (`assessment_execution_criteria.assessment_status`) hanya menunjukkan
kondisi pendokumentasian, bukan hasil kompetensi. Kompetensi hanya dicatat pada
`assessment_results` dan `assessor_recommendations` pada sprint berikutnya.

## Isi dokumentasi

- [Alur kerja pelaksanaan](workflow.md)
- [Instrumen dan snapshot](instruments.md)
- [Bukti dan observasi](evidence-and-observations.md)
- [Hak akses dan scoping](permissions.md)
- [Keamanan dan perlindungan IDOR](security-and-scoping.md)
- [Pratinjau dan cetak](printing-and-preview.md)
- [Kamus data](data-dictionary.md)
- [Pengujian](testing.md)
- [Keterbatasan dan tindak lanjut](limitations.md)

## Ringkasan teknis

- Modul: `app/Modules/AssessmentExecution/`.
- Tabel pelaksanaan memakai kembali `assessments` (tidak ada tabel duplikat).
- Tabel baru: `assessment_instrument_sections`, `assessment_instrument_items`,
  `assessment_execution_assessors`, `assessment_execution_instruments`,
  `assessment_instrument_responses`, `assessment_execution_criteria`,
  `assessment_execution_plans`, `assessment_observations`, dan
  `assessment_execution_histories`.
- Tabel yang diperluas: `assessments`, `assessment_instruments`,
  `assessment_evidences`.
- Penyimpanan bukti memakai disk privat `local` (`storage/app/private`).
- Seluruh aksi penting dicatat pada audit log dan riwayat pelaksanaan.
- Notifikasi in-app memakai deduplikasi `user_id + notifiable + type + event_key`.

## Laporan sprint

- [Laporan Sprint 17](../sprint-reports/sprint-17-report.md)
