# Administrasi Asesmen dan Cetak Dokumen (Sprint 22 Addendum)

Addendum ini menambahkan modul `App\Modules\CertificationAdministration` untuk administrasi asesmen internal dan pencetakan dokumen dari data nyata Sprint 15-19. Modul bersifat aditif: tidak membuat ulang tabel jadwal, peserta, pelaksanaan, hasil, atau keputusan, dan tidak pernah mengubah data transaksi tersebut.

## Prinsip Utama

- **Sumber data nyata**: seluruh dokumen disusun dari tabel PostgreSQL yang sudah ada (jadwal, peserta, kehadiran, penugasan asesor, unit kompetensi, instrumen, hasil, keputusan).
- **Dokumen internal**: semua halaman cetak, pratinjau, PDF, DOCX, dan registri diberi label `DOKUMEN INTERNAL LSP KOMSINDO` dan tidak mengklaim format resmi BNSP/LSP.
- **Registry tunggal**: seluruh dokumen administrasi tercatat pada `assessment_admin_documents` beserta `assessment_admin_document_histories` dan `assessment_admin_print_logs`.
- **Ekspor privat**: setiap dokumen yang dapat dicetak tersedia dalam HTML cetak, PDF, dan DOCX (OOXML/ZIP native tanpa dependensi Composer baru). PDF dan DOCX dikirim sebagai attachment dengan header `Cache-Control: must-revalidate, no-cache, no-store, private` dan `X-Content-Type-Options: nosniff`. Setiap halaman PDF memuat nomor `Halaman N dari M`.
- **Imutabilitas final**: dokumen final tidak diubah isinya; perubahan hanya melalui revisi beralasan dengan riwayat.
- **Scope server-side**: Superadmin/Admin LSP melihat seluruh data; Admin TUK hanya TUK sendiri; Asesor hanya jadwal dengan penugasan valid miliknya. ID lintas scope ditolak 404.
- **Privat**: PDF dan DOCX dikirim sebagai attachment dengan header `Cache-Control: must-revalidate, no-cache, no-store, private` dan `X-Content-Type-Options: nosniff`; tidak ada resource jaringan eksternal.

## Struktur Modul

| Bagian | Lokasi |
| --- | --- |
| Migration aditif (5 berkas, 6 tabel) | `app/Modules/CertificationAdministration/Database/Migrations/` |
| Model | `app/Modules/CertificationAdministration/Models/` |
| Support enum | `app/Modules/CertificationAdministration/Support/` |
| Service domain | `app/Modules/CertificationAdministration/Services/` |
| Controller (12) | `app/Modules/CertificationAdministration/Http/Controllers/` |
| Route (72 named route) | `app/Modules/CertificationAdministration/routes/web.php` |
| Policy (3) | `app/Modules/CertificationAdministration/Policies/` |
| Tampilan Blade (23 berkas + partial) | `resources/views/certification-administration/` |
| Pengujian integrasi PostgreSQL (24 skenario) | `tests/Feature/CertificationAdministration/` |

## Navigasi

Sidebar grup **Administrasi Sertifikasi** berisi 14 item untuk Superadmin/Admin LSP, 9 item untuk Admin TUK, dan 11 item untuk Asesor. Direktur, Admin Mitra, dan Asesi tidak melihat grup ini. Item yang izinnya tidak dimiliki pengguna tidak dirender.

## Daftar Dokumentasi

1. [Ikhtisar Administrasi Asesmen](assessment-administration-overview.md)
2. [Permission dan Scope](permissions-and-scope.md)
3. [Data Model dan Migration](data-model-and-migrations.md)
4. [Dashboard dan Filter](dashboard-and-filters.md)
5. [Dokumen Kehadiran](attendance-documents.md)
6. [Surat Tugas dan Dokumen Persiapan](assignment-and-preparation-documents.md)
7. [Formulir dan Hasil Asesmen](forms-and-results-documents.md)
8. [Rekomendasi dan Keputusan Sertifikasi](recommendations-and-decisions.md)
9. [Berita Acara Asesmen](assessment-minutes.md)
10. [Template Dokumen](document-templates.md)
11. [Penomoran dan Registry Dokumen](numbering-and-registry.md)
12. [Riwayat Cetak dan Keamanan](print-history-security.md)
13. [Pengujian dan Batasan](testing-and-limitations.md)

## Referensi Terkait

- `docs/security/role-permission-matrix.md`
- `docs/sprint-reports/sprint-22-report.md`
- `docs/reports/report-permissions.md`
- `docs/security/` untuk kebijakan akses dan audit internal.
