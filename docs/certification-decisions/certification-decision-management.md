# Manajemen Keputusan Sertifikasi

Dokumen ini menjelaskan modul **Keputusan Sertifikasi** (Sprint 19) pada SIM-SERTI KOMSINDO.

## Tujuan

Modul ini mengelola keputusan sertifikasi secara manual dan berversi berdasarkan laporan hasil asesmen K/BK yang telah lengkap. Keputusan sertifikasi dipisahkan tegas dari:

1. **Hasil asesmen K/BK** (`assessment_result_details`) dan **rekomendasi asesor** (`assessment_results.assessor_recommendation`) dari Sprint 18.
2. **Penerbitan sertifikat** (`certificates`), yang tetap menjadi lingkup Sprint 20.

Keputusan tidak pernah dibuat otomatis dari K/BK, persentase KUK, atau rekomendasi asesor. Tidak ada endpoint Sprint 19 yang membuat baris `certificates`.

## Ketergantungan dan Integrasi

| Sprint | Objek | Integrasi |
| --- | --- | --- |
| 03–04 | Pengguna, role, permission | Semua endpoint memakai `auth`, permission, policy, dan `DataScope`. |
| 06–07 | Mitra dan TUK | Keputusan menyimpan `mitra_id` dan `tuk_id` dari pendaftaran; scoping Mitra/TUK memakai relasi pendaftaran. |
| 08 | Asesor | Pemeriksaan kewenangan asesor dan scoping asesor memakai penugasan/asesor aktif. |
| 09–10 | Skema, versi skema, KUK | Pemeriksaan skema/versi berlaku; KUK dinilai dengan bukti pada laporan hasil asesmen. |
| 11–14 | Pendaftaran, APL-01, APL-02, dokumen | Pemeriksaan kelayakan administratif sebelum draf dapat dibuat. |
| 15–17 | Jadwal, penugasan asesor, pelaksanaan asesmen | Pemeriksaan pelaksanaan selesai/ditutup dan kewenangan asesor. |
| 18 | Hasil asesmen K/BK dan rekomendasi | Sumber satu-satunya untuk membuat draf keputusan; `assessment_result_id` dan snapshot kelayakan disimpan. |
| 20 | Penerbitan sertifikat | `CertificateIssuanceQueryService` menyediakan kontrak baca keputusan final `competent` yang aktif. |

## Struktur Modul

```text
app/Modules/CertificationDecisions/
├── Database/Migrations/
│   ├── 2026_12_18_000001_add_management_fields_to_certification_decisions_table.php
│   ├── 2026_12_18_000002_create_certification_decision_reviews_table.php
│   ├── 2026_12_18_000003_create_certification_decision_histories_table.php
│   └── 2026_12_18_000004_create_certification_decision_approvals_table.php
├── Http/Controllers/
│   ├── CertificationDecisionController.php
│   └── CertificationDecisionPrintController.php
├── Http/Requests/ (9 FormRequest)
├── Models/
│   ├── CertificationDecisionApproval.php
│   ├── CertificationDecisionHistory.php
│   └── CertificationDecisionReview.php
├── Services/
│   ├── CertificationDecisionService.php
│   ├── CertificateIssuanceQueryService.php
│   ├── DecisionEligibilityService.php
│   ├── DecisionHistoryRecorder.php
│   └── DecisionNumberGenerator.php
└── routes/web.php
```

Model utama `App\Modules\Certification\Models\CertificationDecision` tetap memakai tabel warisan `certification_decisions` dan diperluas secara aditif.

## Status Keputusan

Status resmi (`decision_status`): `draft`, `pending_review`, `under_review`, `returned`, `deferred`, `competent`, `not_yet_competent`, `cancelled`.

Status `issued` **tidak pernah digunakan**. Penerbitan sertifikat adalah status/entitas terpisah.

Kolom warisan `status` (`DecisionStatus`) tetap disinkronkan dari `decision_status` agar dashboard dan aturan lama tetap bekerja.

## Fitur Utama

1. **Pemeriksaan kelayakan 13 butir** sebelum draf dibuat, dengan snapshot pada `metadata.eligibility`.
2. **Pembuatan draf manual** oleh pengguna dengan permission `certification-decision.create`.
3. **Penomoran keputusan** `KEP-YYYYMMDD-####` memakai advisory transaction lock PostgreSQL.
4. **Versi dan riwayat** setiap pendaftaran; satu keputusan aktif per pendaftaran.
5. **Penugasan pengambil keputusan** yang memenuhi role, permission, status aktif, dan independensi.
6. **Workflow review dan persetujuan** termasuk persetujuan kedua opsional melalui konfigurasi.
7. **Penetapan final manual** `competent` atau `not_yet_competent` dengan alasan wajib.
8. **Pengembalian, penundaan, dan pembatalan** dengan alasan dan audit.
9. **Koreksi setelah final** melalui versi baru; versi lama tidak diubah isinya.
10. **Imutabilitas keputusan final** pada level model dan policy.
11. **Lampiran pendukung privat** pada disk `local` dengan validasi tipe/ukuran dan checksum.
12. **Pratinjau cetak dan PDF** berlabel `DRAFT INTERNAL` dengan hash dokumen.
13. **Ekspor CSV** daftar keputusan sesuai filter, scope, dan permission.
14. **Audit log dan riwayat keputusan** untuk seluruh aksi penting.
15. **Kontrak query Sprint 20** tanpa membuat sertifikat.

## Halaman Antarmuka

| Halaman | Path | Keterangan |
| --- | --- | --- |
| Daftar keputusan | `/certification-decisions` | Statistik, filter status/rekomendasi/skema/TUK/tanggal/pencarian, pagination. |
| Buat draf | `/certification-decisions/create` | Daftar laporan hasil asesmen layak dan pemeriksaan 13 butir. |
| Detail keputusan | `/certification-decisions/{decision}` | Ringkasan, status, aksi workflow, kelayakan, lampiran, riwayat, review, persetujuan. Tampilan asesi dibatasi. |
| Pratinjau cetak | `/certification-decisions/{decision}/print` | Label `DRAFT INTERNAL`, template internal v1.0, tanpa tanda tangan palsu. |
| PDF | `/certification-decisions/{decision}/pdf` | Dompdf server-side, `private, no-store`, `nosniff`. |
| Ekspor CSV | `/certification-decisions/export` | Maksimal 5.000 baris, `private, no-store`. |

## Keamanan Ringkas

- Setiap route memakai middleware permission, policy, dan query scoping `DataScope::certificationDecisions()`.
- Asesi hanya dapat melihat daftar dan detail keputusan miliknya; tidak melihat catatan internal, alasan internal, riwayat, review, approval, lampiran, atau rincian kelayakan; tidak dapat mengakses cetak/PDF/unduh lampiran.
- Admin Mitra/TUK/Asesor dibatasi pada objek dalam cakupannya; upaya lintas objek menghasilkan 403/404.
- Semua aksi tulis berada dalam transaksi dan tercatat pada `certification_decision_histories` dan `audit_logs`.
- `pass.txt` dan berkas kredensial tidak menjadi bagian commit.

## Konfigurasi

Kunci pada `config/sim_serti.php`:

- `certification_decision_pdf_label` (default `DRAFT INTERNAL`)
- `certification_decision_pdf_template_version` (default `1.0`)
- `certification_decision_decider_roles` (default `direktur`)
- `certification_decision_reviewer_roles` (default `direktur,superadmin`)
- `certification_decision_require_independent_decider` (default `true`)
- `certification_decision_require_second_approval` (default `false`)
- `certification_decision_allow_correction_after_final` (default `true`)
- `certification_decision_cancellation_requires_reason` (default `true`)
- `certification_decision_attachment_max_kb` (default `5120`)
- `certification_decision_attachment_mimes` (default `pdf,jpg,jpeg,png,doc,docx`)

## Batasan

- Template resmi LSP/BNSP, logo, alamat, lisensi, dan tanda tangan belum tersedia; dokumen selalu `DRAFT INTERNAL` dan tidak mengklaim sebagai formulir resmi BNSP.
- Docker CLI tidak tersedia di lingkungan pengembangan; verifikasi memakai PostgreSQL lokal.
- Target runtime tetap PHP 8.3; pengujian lokal dijalankan dengan PHP 8.2.29 yang memiliki `pdo_pgsql`.
- Penerbitan sertifikat dan alur lanjutan berada di Sprint 20.
