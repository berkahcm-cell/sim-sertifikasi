# Kamus Data Laporan

Dokumen ini merangkum kolom, sumber data, dan aturan domain setiap laporan. Nama kolom mengikuti `App\Modules\Reports\Support\ReportCatalog`.

## 1. Laporan Asesi (`applicants`)

Sumber: `applicants`, relasi `registrations`, `certificates`.

| Kolom | Sumber | Catatan |
| --- | --- | --- |
| `applicant_number` | `applicants.applicant_number` | Nomor induk asesi. |
| `name` | `applicants.name` | Nama lengkap. |
| `nik` | `applicants.nik` | Disamarkan default (`maskedNik()`). |
| `email`, `phone` | kolom terkait | Kontak. |
| `education_level`, `occupation` | kolom terkait | Pendidikan dan pekerjaan. |
| `profile_status` | `applicants.profile_status` | `ApplicantProfileStatus`, terpisah dari status akun. |
| `created_at` | `applicants.created_at` | Tanggal registrasi master. |

Filter tambahan: `education`, `occupation`. Status: `ApplicantProfileStatus`.

## 2. Laporan Pendaftaran (`registrations`)

Sumber: `registrations`, `apl01_forms`, `apl02_forms`, `document_verifications`.

| Kolom | Catatan |
| --- | --- |
| `registration_number` | Nomor pendaftaran. |
| `applicant_name`, `scheme_name`, `scheme_version`, `mitra_name`, `tuk_name` | Relasi. |
| `registered_at` | Tanggal pendaftaran. |
| `status` | `RegistrationStatus` (draft, submitted, under_review, revision, verified, rejected, withdrawn). |
| `apl01_status`, `apl02_status` | Status formulir terbaru. |
| `admin_status` | Ringkasan verifikasi administrasi. |

Filter tambahan: `admin_status`.

## 3. Laporan APL-01 (`apl01`)

Sumber: `apl01_forms`, `apl01_documents` (hanya dokumen `is_current = true`).

| Kolom | Catatan |
| --- | --- |
| `form_number` | Nomor formulir. |
| `registration_number`, `applicant_name`, `scheme_name` | Relasi. |
| `purpose` | Tujuan formulir (konfigurasi `apl01_purposes`). |
| `status` | `FormStatus`; nilai warisan `approved` ditangani. |
| `documents_count` | Jumlah dokumen terkini. |
| `submitted_at`, `reviewed_at` | Waktu pengajuan/pemeriksaan. |

## 4. Laporan APL-02 (`apl02`)

Sumber: `apl02_forms`, `apl02_answers`.

| Kolom | Catatan |
| --- | --- |
| `form_number`, `registration_number`, `applicant_name`, `scheme_name` | Identitas formulir. |
| `status` | `Apl02Status`. |
| `submitted_at` | Waktu pengajuan. |
| `k_count`, `bk_count`, `unanswered_count` | Agregat jawaban mandiri. |

**Penting:** K/BK di sini adalah asesmen mandiri Asesi, bukan hasil asesmen atau keputusan kompetensi. Laporan tidak menggabungkannya dengan `assessment_result_details`.

## 5. Laporan Mitra (`mitras`)

Sumber: `mitras`, relasi `tuk`, `registrations`, `assessments`, `certificates`.

| Kolom | Catatan |
| --- | --- |
| `code`, `name`, `status`, `cooperation_started_at` | Identitas dan status (`MitraStatus`). |
| `applicants_count` | `COUNT(DISTINCT applicants.id)`. |
| `registrations_count` | Jumlah pendaftaran. |
| `assessments_count` | Jumlah asesmen. |
| `certificates_count` | Jumlah sertifikat. |

Satu Mitra memiliki satu TUK (`tuks.mitra_id` unik). Agregasi memakai subquery/`COUNT(DISTINCT)` agar tidak menggandakan baris.

## 6. Laporan TUK (`tuks`)

Sumber: `tuks`, `mitras`, `assessment_schedules`, `schedule_applicants`, `assessments`.

| Kolom | Catatan |
| --- | --- |
| `code`, `name`, `mitra_name`, `type`, `city`, `province`, `status`, `capacity` | Identitas dan kapasitas. |
| `schedules_count` | Jumlah jadwal. |
| `applicants_count` | Jumlah asesi unik pada jadwal TUK. |
| `completed_assessments_count` | Asesmen selesai. |

## 7. Laporan Kinerja Asesor (`assessors`)

Sumber: `assessors`, `assessor_schemes`, `schedule_assessors`, `assessments`, `assessment_results`.

| Kolom | Catatan |
| --- | --- |
| `name`, `registration_number`, `status` | Identitas asesor. |
| `schemes_mastered` | Daftar skema aktif. |
| `assignments_count` | Jumlah penugasan. |
| `completed_assessments_count`, `in_progress_assessments_count` | Status pelaksanaan. |
| `cancelled_assignments_count` | Penugasan dibatalkan. |
| `competent_recommendations_count`, `not_yet_competent_recommendations_count` | Rekomendasi asesor, bukan keputusan. |

Tidak ada skor kinerja otomatis. Angka rekomendasi bukan satu-satunya indikator kinerja.

## 8. Laporan Pelaksanaan dan Hasil Asesmen (`assessments`)

Sumber: `assessments` (header pelaksanaan), `assessment_results`, `schedule_assessors`.

| Kolom | Catatan |
| --- | --- |
| `execution_number`, `registration_number`, `applicant_name`, `scheme_name`, `mitra_name`, `tuk_name` | Identitas pelaksanaan. |
| `assessment_date`, `assessor_name` | Jadwal dan asesor. |
| `status` | `AssessmentStatus`. |
| `result_status` | `AssessmentResultStatus` (jika ada). |
| `assessor_recommendation` | `AssessorRecommendationStatus`, terpisah dari keputusan. |

Filter tambahan: `result_status`, `recommendation_status`.

## 9. Laporan Keputusan Sertifikasi (`decisions`)

Sumber: `certification_decisions`.

| Kolom | Catatan |
| --- | --- |
| `decision_number` | Nomor keputusan. |
| `registration_number`, `applicant_name`, `scheme_name` | Identitas. |
| `decided_at`, `decision_maker` | Waktu dan pejabat. |
| `decision_status` | `CertificationDecisionStatus`. |
| `decision_reason`, `assessment_reference` | Dasar dan referensi. |

Statistik final hanya menghitung `is_current = true` dan status `competent`/`not_yet_competent`. Versi tersupersede, draft, review, returned, deferred, dan cancelled tidak dihitung final.

## 10. Laporan Sertifikat (`certificates`)

Sumber: `certificates`, `certification_decisions`.

| Kolom | Catatan |
| --- | --- |
| `certificate_number`, `applicant_name`, `scheme_name` | Identitas sertifikat. |
| `issued_at`, `valid_until` | Masa berlaku. |
| `status` | `CertificateStatus` aktual. |
| `registration_number`, `decision_status` | Referensi. |

Status nyata: `not_issued`, `issued`, `active`, `expired`, `suspended`, `revoked`, `replaced`.

## 11. Laporan Keuangan (`finance`, `finance_invoices`, `finance_payments`)

Lihat [Laporan Keuangan](financial-reports.md) untuk aturan lengkap.

## Status dan Label

Semua status dirender melalui enum domain dan `ReportFormatter`. Nilai mentah tetap tersedia untuk ekspor, sedangkan tampilan memakai label berbahasa Indonesia. Laporan tidak mengarang status baru; nilai yang tidak dikenal ditampilkan apa adanya dengan peringatan bila perlu.
