# Manajemen Hasil Asesmen K/BK

Dokumen ini menjelaskan modul **Hasil Asesmen K/BK dan Rekomendasi Asesor** (Sprint 18) pada SIM-SERTI KOMSINDO.

## Tujuan

Modul ini dipakai asesor untuk menilai setiap Kriteria Unjuk Kerja (KUK) sebagai **Kompeten (K)** atau **Belum Kompeten (BK)**, mengaitkan bukti asesmen, menulis justifikasi, lalu mengajukan rekomendasi asesor. Admin LSP atau reviewer berwenang memeriksa kelengkapan administrasi, menerima, mengembalikan untuk revisi, dan menutup laporan.

Modul **tidak** menetapkan keputusan sertifikasi final dan **tidak** menerbitkan sertifikat. Kedua hal itu menjadi lingkup Sprint 19.

## Integrasi dengan Sprint Sebelumnya

| Sprint | Objek | Integrasi |
| --- | --- | --- |
| 09 | Skema & versi skema | Header menyimpan `scheme_id` dan `scheme_version_id`. |
| 10 | Unit kompetensi, elemen, KUK | Detail penilaian merujuk `competency_unit_id`, `competency_element_id`, `performance_criteria_id`. |
| 11 | Pendaftaran asesi | Header merujuk `registration_id`; data asesi diambil dari pendaftaran. |
| 12–14 | APL-01, APL-02, verifikasi | Laporan dibuat dari pelaksanaan asesmen yang sudah lolos prasyarat Sprint 17. |
| 15 | Jadwal asesmen | Tanggal, TUK, dan Mitra ditampilkan dari jadwal pelaksanaan. |
| 16 | Penugasan asesor | Asesor hanya dapat membuka dan mengubah laporan untuk pelaksanaan yang ditugaskan. |
| 17 | Pelaksanaan asesmen | `assessment_execution_id` unik merujuk `assessments`; bukti diambil dari `assessment_evidences` tanpa menggandakan berkas. |

## Struktur Modul

```text
app/Modules/AssessmentResults/
├── Database/Migrations/
├── Http/Controllers/AssessmentResultController.php
├── Http/Controllers/AssessmentResultPrintController.php
├── Http/Requests/
├── Models/AssessmentResultDetail.php
├── Models/AssessmentResultEvidence.php
├── Models/AssessmentResultHistory.php
├── Models/AssessmentResultReview.php
├── Services/AssessmentResultService.php
├── Services/ResultCompletenessService.php
├── Services/ResultHistoryRecorder.php
├── Services/ResultNumberGenerator.php
└── routes/web.php
```

Header laporan memakai model `App\Modules\Assessment\Models\AssessmentResult` karena tabel `assessment_results` sudah ada sejak skema awal.

## Fitur Antarmuka

### Dashboard dan Daftar

- **Admin LSP / role baca** (`/admin/assessment-results`, permission `assessment-result.view`) menampilkan statistik laporan yang tidak tercakup filter (total, menunggu review, dikembalikan, selesai review, rekomendasi K, rekomendasi BK) serta tabel dengan filter tanggal, skema, TUK, asesor, status, rekomendasi, pencarian, dan pagination.
- **Asesor** (`/asesor/hasil-asesmen`, permission `assessment-result.view-assigned`) menampilkan statistik penugasan dan daftar pelaksanaan asesmen yang ditugaskan, termasuk tombol buka/buat laporan.

### Halaman Detail Laporan

Halaman `/assessment-results/{result}` memiliki tab:

1. Ringkasan.
2. Profil Asesi.
3. Skema Sertifikasi.
4. Unit Kompetensi.
5. Hasil Penilaian KUK.
6. Bukti Asesmen.
7. Justifikasi Asesor.
8. Rekomendasi.
9. Riwayat Perubahan.

Tab Riwayat hanya tampil bagi pengguna dengan permission `assessment-result.view-history`. Catatan internal asesor hanya tampil bagi pengguna dengan permission `assessment-result.view-internal-notes` dan bukan role `asesi`. Asesi tidak menerima daftar bukti internal asesor pada halaman ini.

### Form Penilaian KUK

- Menampilkan semua KUK dari pelaksanaan (sesuai versi skema pendaftaran), dikelompokkan per unit dan elemen.
- Input hasil (Belum Dinilai / Kompeten / Belum Kompeten), justifikasi, ringkasan bukti, catatan internal, dan metode asesmen.
- Bukti dapat dikaitkan ke satu atau beberapa KUK dari pelaksanaan yang sama; tautan dapat dilepas selama laporan masih dapat diedit.
- Tombol simpan menyimpan draf (status `draft` menjadi `in_progress`).

### Form Rekomendasi

- Menampilkan ringkasan hasil, rekomendasi, justifikasi profesional, catatan khusus, dan asesor penanggung jawab.
- Form rekomendasi memuat konfirmasi JavaScript sebelum pengajuan (peringatan bahwa data akan dikunci).
- Tombol pengajuan dinonaktifkan sampai pemeriksaan kelengkapan bernilai siap.

### Laporan Cetak dan PDF

- Pratinjau cetak: `/assessment-results/{result}/print`.
- Unduh PDF server-side (Dompdf): `/assessment-results/{result}/pdf`.
- Dokumen selalu berlabel `DRAFT INTERNAL` dan mencatat hash SHA-256 pada metadata.

## Konfigurasi

`config/sim_serti.php`:

| Key | Default | Keterangan |
| --- | --- | --- |
| `assessment_result_require_consistent_recommendation` | `true` | Menolak rekomendasi yang bertentangan dengan hasil KUK. Dapat disesuaikan dengan SOP LSP. |
| `assessment_result_pdf_template_version` | `1.0` | Versi template PDF internal. |
| `assessment_result_pdf_label` | `DRAFT INTERNAL` | Label pada dokumen cetak/PDF. |
| `version` | `1.0.0-sprint18` | Versi aplikasi. |

## Batasan

- Template resmi LSP/BNSP, logo, alamat, nomor lisensi, dan mekanisme tanda tangan belum tersedia. Dokumen internal tidak mengklaim format resmi BNSP dan tidak mengarang tanda tangan.
- Ekspor daftar hasil asesmen (permission `assessment-result.export`) baru disiapkan pada katalog; belum ada endpoint ekspor khusus.
- Status `under_review` tersedia pada enum dan ditampilkan, tetapi alur saat ini berpindah dari `submitted`/`resubmitted` langsung ke `reviewed` atau `returned`.
