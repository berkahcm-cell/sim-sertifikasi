# Rekomendasi dan Keputusan Sertifikasi

## Rekomendasi Asesor

Route `admin.assessment-admin.recommendations.{index,show,print,pdf,docx}` dengan izin `assessment-admin.recommendations.view` dan `...print`.

Aturan bisnis:

- Rekomendasi hanya tersedia untuk hasil asesmen berstatus **submitted** (telah diajukan resmi). `RecommendationDocumentService::assertSubmitted` menolak hasil lain dengan **422** pada detail/cetak dan menyembunyikannya dari daftar.
- Rekomendasi adalah usulan asesor, bukan keputusan sertifikasi final.
- Admin TUK tidak memiliki izin modul rekomendasi (403) dan tidak dapat mengubah data rekomendasi.
- Admin LSP/Superadmin dan Asesor (dalam scope hasilnya) dapat melihat/mencetak.
- Nomor default `REK/KOM/...`; pratinjau berlabel `DRAFT`, PDF privat `rekomendasi-asesor-{nomor-hasil}.pdf`, DOCX privat `rekomendasi-asesor-{nomor-hasil}.docx`.
- Halaman memuat penegasan bahwa rekomendasi tidak dapat diubah Admin TUK dan bukan keputusan final.

## Keputusan Sertifikasi

Route `admin.assessment-admin.decisions.{index,show,print,pdf,docx}` dengan izin `assessment-admin.decisions.view` dan `...print`.

Aturan bisnis:

- Hanya keputusan berstatus **final** dan **diratifikasi** yang dapat diakses (`DecisionDocumentService::assertPrintable`). Keputusan draf atau yang sudah digantikan (`superseded`) ditolak **422**.
- Admin TUK tidak memiliki izin keputusan sertifikasi (403).
- Scope keputusan memakai `DataScope::certificationDecisions`; Admin LSP/Superadmin melihat seluruh keputusan printable.
- Daftar menampilkan keputusan printable dan menandai yang belum final/diratifikasi sebagai tidak dapat dicetak.
- Data keputusan diambil dari Sprint 19 (`certification_decisions`) tanpa penulisan balik.
- Nomor default `KEP/KOM/...`; pratinjau berlabel `DRAFT`, PDF privat `keputusan-sertifikasi-{nomor-keputusan}.pdf`, DOCX privat `keputusan-sertifikasi-{nomor-keputusan}.docx`.
- Semua dokumen berlabel `DOKUMEN INTERNAL LSP KOMSINDO` dan bukan format resmi BNSP.
