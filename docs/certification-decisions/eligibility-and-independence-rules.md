# Aturan Kelayakan dan Independensi

Dokumen ini menjelaskan 13 pemeriksaan kelayakan dan kebijakan independensi pada Sprint 19.

## Prinsip

Kelayakan hanya memeriksa prasyarat administratif dan proses. Kelayakan **tidak** menetapkan keputusan dan **tidak** mengubah K/BK atau rekomendasi asesor. Rekomendasi asesor hanya menjadi snapshot pada keputusan.

## 13 Pemeriksaan Kelayakan

Diimplementasikan di `App\Modules\CertificationDecisions\Services\DecisionEligibilityService`.

| No. | Key | Nama | Kriteria Lulus | Status Gagal |
| ---: | --- | --- | --- | --- |
| 1 | `registration_verified` | Pendaftaran terverifikasi | `registrations.status = verified`. | `invalid` |
| 2 | `scheme_version_valid` | Skema dan versi berlaku | Skema aktif (`is_active` dan status `aktif`), versi milik skema yang sama, `is_current`, tanggal efektif sudah mulai dan belum berakhir. | `invalid` |
| 3 | `applicant_profile_complete` | Profil asesi lengkap | Profil asesi memenuhi `isProfileComplete()` (field wajib tidak kosong). | `incomplete` |
| 4 | `apl01_verified` | APL-01 terverifikasi | Form APL-01 tersedia dan berstatus terverifikasi. | `incomplete` |
| 5 | `apl02_accepted` | APL-02 diterima administratif | Form APL-02 tersedia dan status `accepted`. | `incomplete` |
| 6 | `documents_valid` | Dokumen aktif dan verifikasi valid | Ada minimal satu dokumen aktif; seluruh verifikasi terakhir dokumen aktif berstatus `valid`. | `incomplete` |
| 7 | `execution_completed` | Pelaksanaan asesmen selesai | Pelaksanaan berstatus `completed` atau `closed`. | `incomplete` |
| 8 | `result_exists` | Laporan hasil asesmen tersedia | `AssessmentResult` terkait pelaksanaan/registrasi tersedia. | `incomplete` |
| 9 | `result_submitted_reviewed` | Hasil asesmen diajukan/direview | Status laporan `submitted`, `resubmitted`, `under_review`, `reviewed`, atau `closed`. | `incomplete` |
| 10 | `recommendation_complete` | Rekomendasi asesor lengkap | Rekomendasi `competent`/`not_yet_competent`, `summary` dan `recommendation_notes` terisi. | `incomplete` |
| 11 | `details_complete_evidence` | Seluruh KUK dinilai dengan justifikasi dan bukti | Ada detail KUK; seluruh detail berstatus `competent`/`not_yet_competent`; justifikasi minimal 10 karakter; minimal satu detail memiliki bukti tertaut. | `incomplete` |
| 12 | `assessor_authorized` | Asesor aktif berwenang pada skema | Ada asesor pada pelaksanaan/jadwal berstatus aktif (`status = active`, `is_active = true`) dengan `AssessorScheme` aktif untuk skema dan belum kedaluwarsa. | `invalid` |
| 13 | `no_conflicting_current_decision` | Tidak ada keputusan aktif lain | Tidak ada keputusan lain pada pendaftaran yang sama dengan `is_current = true` dan status bukan `cancelled` (kecuali keputusan yang sedang diperiksa). | `invalid` |

### Ringkasan Hasil

`evaluate()` mengembalikan `eligible`, `passed`, `total` (13), `checks`, dan `reasons`. Draf tidak dapat dibuat jika `eligible = false`.

### Snapshot

Saat draf dibuat, hasil kelayakan disimpan pada `certification_decisions.metadata['eligibility']`, termasuk status enum yang dikonversi ke nilai string. Snapshot memuat `result_number` untuk jejak audit.

## Konfigurasi Role Pengambil Keputusan

- `certification_decision_decider_roles` default `['direktur']` (dapat diubah lewat env).
- `certification_decision_reviewer_roles` default `['direktur', 'superadmin']`.
- Pengguna juga wajib memiliki permission yang sesuai (`certification-decision.review` / `certification-decision.decide`).

## Kebijakan Independensi

### Pengambil keputusan

Tidak boleh sama dengan:

- pembuat draf (`created_by`),
- asesi pemilik pendaftaran (`registration.applicant.user_id`),
- asesor yang ditugaskan pada pelaksanaan/jadwal.

Dapat diaktifkan/dinonaktifkan secara global melalui `certification_decision_require_independent_decider` (default `true`). Pemeriksaan tetap dilakukan pada jalur approval dengan `force = true`.

### Penyetuju

Penyetuju tidak boleh sama dengan:

- pembuat draf,
- asesi,
- asesor yang ditugaskan,
- pengambil keputusan yang ditugaskan (`assigned_decider_id`).

Persetujuan harus diberikan atas nama sendiri; satu keputusan hanya dapat memiliki satu approval `approved`; approval ganda ditolak.

### Persetujuan kedua

Jika `certification_decision_require_second_approval = true`, penetapan final ditolak sampai ada approval `approved` dari penyetuju independen. Secara default opsi ini `false`, namun pengujian otomatis mencakup jalur ini.

## Pengujian Kelayakan

Test `test_eligibility_passes_all_thirteen_checks_for_a_complete_report` memastikan laporan lengkap lulus 13/13. Test `test_eligibility_blocks_draft_creation_when_required_checks_fail` membuktikan variasi kegagalan (pendaftaran belum verified, profil tidak lengkap, APL-02 draft, dokumen tidak valid, pelaksanaan belum selesai, kewenangan asesor kedaluwarsa, bukti dihapus) menolak pembuatan draf.
