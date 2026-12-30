# Integrasi Progress Sertifikasi

## 1. Prinsip

Progress **tidak disimpan** sebagai kolom/status manual. `CertificationProgressService::evaluate(Registration)` menghitung ulang 10 indikator dari data aktual modul terkait setiap kali halaman atau pesan disiapkan, sehingga tidak ada duplikasi status dan tidak ada progress yang bisa dimanipulasi langsung.

## 2. Sepuluh Tahap dan Sumber Data

| # | Key | Label | Sumber data aktual | Aturan status |
| --- | --- | --- | --- | --- |
| 1 | `pendaftaran` | Pendaftaran | `registrations.status`, `registration_number`, `submitted_at`/`registered_at` | `verified` selesai; `submitted`/`under_review` berjalan; `revision` perlu perhatian; `rejected`/`withdrawn` dibatalkan; lainnya menunggu |
| 2 | `apl01` | APL-01 | `Apl01Form` (relasi `apl01Form`): `status`, `form_number`, `submitted_at`/`reviewed_at` | `verified`/`approved` selesai; `submitted`/`under_review` berjalan; `revision` perhatian; `rejected` dibatalkan; tidak ada formulir = menunggu |
| 3 | `verifikasi_administrasi` | Verifikasi administrasi | `registrations.status`, `verified_at`, dan `AdministrativeVerificationService::checklist()` | `verified` selesai; checklist siap saat `submitted`/`under_review` berjalan; `revision`/`rejected` perhatian; lainnya menunggu |
| 4 | `apl02` | APL-02 | `Apl02Form` (relasi `apl02Form`): `status`, `form_number`, `submitted_at`/`reviewed_at` | `accepted` selesai; `submitted`/`under_review`/`resubmitted` berjalan; `revision` perhatian; `rejected` dibatalkan. **Hanya administratif, bukan kompetensi** |
| 5 | `penjadwalan` | Penjadwalan | `ScheduleApplicant` terbaru dengan jadwal tidak `cancelled` → `AssessmentSchedule.status`, `displayTitle()`, `assessment_date`, `start_time`, `published_at`/`confirmed_at` | `completed` selesai; `confirmed`/`in_progress`/`open`/`full`/`scheduled` berjalan; `rescheduled` perhatian |
| 6 | `penugasan_asesor` | Penugasan asesor | `schedule.scheduleAssessors` dengan status aktif atau `completed` | Ada penugasan `accepted`/`confirmed`/`completed` = selesai; penugasan aktif lain = berjalan; tidak ada = menunggu |
| 7 | `pelaksanaan_asesmen` | Pelaksanaan asesmen | `Assessment` terbaru per `registration_id`: `status`, `execution_number`, `started_at`/`submitted_at` | `completed`/`closed`/`reviewed` selesai; `in_progress`/`preparation`/`documentation`/`submitted` berjalan; `returned_for_correction` perhatian; `cancelled` dibatalkan |
| 8 | `rekomendasi_asesor` | Rekomendasi asesor | `AssessmentResult` terbaru (urut `version_number` desc, `id` desc) untuk pendaftaran atau pelaksanaannya: `assessor_recommendation`, `result_status` | Rekomendasi sudah ditetapkan (`competent`/`not_yet_competent`) = selesai; laporan berstatus proses = berjalan. **Bukan keputusan final** |
| 9 | `keputusan_sertifikasi` | Keputusan sertifikasi | `CertificationDecision` terbaru (urut `is_current` desc, `id` desc): `decision_status`, `decision_number`, `decided_at` | Hanya `competent`/`not_yet_competent` yang menandai selesai; `draft` menunggu; `pending_review`/`under_review` berjalan; `returned`/`deferred` perhatian; `cancelled` dibatalkan |
| 10 | `penerbitan_sertifikat` | Penerbitan sertifikat | `Certificate` terbaru per `registration_id`: `status`, `issued_at`, `revoked_at`, `certificate_number` | `issued_at` terisi dan tidak dicabut = selesai; dicabut = perhatian; belum ada = menunggu |

## 3. Ringkasan, Persentase, dan Tahap Berjalan

- `completed` = jumlah tahap berstatus `completed`; `total` = 10; `percent = round(completed / total * 100)`.
- `current_step` = label tahap pertama yang belum `completed`, atau `Selesai` bila semua selesai.
- Setiap item memuat `key`, `label`, `status` (`completed`/`active`/`attention`/`cancelled`/`pending`), `status_label`, `detail`, dan `at`.

## 4. Aturan Anti-Salah-Tafsir Kompetensi

- `Apl02Status::Accepted` hanya menandai tahap **APL-02** selesai secara administratif; pesan detail menegaskan “Status administratif APL-02 (bukan keputusan kompetensi)”.
- Rekomendasi asesor (`AssessorRecommendationStatus::Competent`/`NotYetCompetent`) menandai tahap **Rekomendasi asesor** selesai, tetapi tahap **Keputusan sertifikasi** tetap `pending` (`Belum ada`) sampai ada `CertificationDecision` resmi.
- Tahap **Penerbitan sertifikat** tetap `pending` sampai ada `Certificate` yang diterbitkan.
- Persentase progress maksimum tanpa keputusan final bukan 100%.

## 5. Konteks Placeholder

`evaluate()` mengembalikan `context` berisi 15 nilai aktual untuk merender template:

- Identitas: `nama_asesi`, `nomor_pendaftaran`, `nama_skema`, `nama_mitra`, `nama_tuk`.
- Jadwal: `tanggal_uji` (`d-m-Y`), `waktu_uji` (`HH:MM - HH:MM`), `lokasi_uji` (`location_name` lalu `location`).
- Asesor: gabungan nama asesor dari penugasan aktif dan asesor pelaksanaan (`lead_assessor_id`/`assessor_id`), unik dipisah koma; fallback `-`.
- Status: `status_aplikasi`, `status_apl01`, `status_apl02`, `status_asesmen` (label status asesmen, ditambah `Rekomendasi: ...` bila rekomendasi sudah ditetapkan), `status_keputusan`, `nomor_sertifikat`.
- Nilai kosong/`null` dirender `-` oleh layanan placeholder.

## 6. Tampilan

- **Progress Sertifikasi** (`/whatsapp/progress`): daftar pendaftaran dalam lingkup pengguna (Admin LSP seluruh, Asesor hanya yang ditugaskan) dengan filter pencarian/status/skema/TUK, progress bar, persentase, tahap berjalan, dan tombol detail.
- **Detail Progress** (`/whatsapp/progress/{registration}`): kartu progress lengkap dan tabel 15 data placeholder aktual.
- **Detail Pendaftaran Admin** (`registrations.show`): menyertakan kartu progress (`whatsapp._progress_card`) bagi pengguna dengan `whatsapp.view`.
- **Pratinjau Notifikasi**: menampilkan kartu progress yang sama sebelum pesan disiapkan.
