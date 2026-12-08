# Kamus Data Dashboard

Dokumen ini memetakan setiap metrik dashboard ke tabel dan kolom sumbernya. Seluruh perhitungan dilakukan di server dengan SQL/PG.

## 1. Konvensi Umum

| Istilah | Definisi |
| --- | --- |
| Rentang tanggal | Ditentukan `DateRange`; default `this_year`, zona waktu `Asia/Jakarta`. |
| `in range` | Kolom tanggal berada di antara awal dan akhir rentang yang dipilih. |
| `scope` | Pembatas data role: `mitra_id`, `tuk_id`, `assessor_id`, atau `applicant.user_id`. |
| KPI | Angka tunggal hasil `COUNT` atau agregasi lain. |
| Deret bulanan | `COUNT` per bulan dengan label `Mmm YYYY`; bulan kosong diisi nol. |
| Distribusi | `COUNT` per nilai enum; semua nilai dikenal ditampilkan. |

## 2. Sumber Data

### Pengguna dan Organisasi

| Data | Tabel | Kolom kunci |
| --- | --- | --- |
| Pengguna | `users` | `id`, `name`, `mitra_id`, `tuk_id`, `created_at`, `deleted_at` |
| Role pengguna | `model_has_roles`, `roles` | `model_id`, `model_type`, `role_id`, `name` |
| Mitra | `mitras` | `id`, `name`, `status`, `deleted_at` |
| TUK | `tuks` | `id`, `mitra_id`, `name`, `status`, `deleted_at` |
| Skema | `schemes` | `id`, `name`, `status`, `deleted_at` |
| Asesor | `assessors` | `id`, `user_id`, `mitra_id`, `tuk_id`, `name`, `is_active` |

### Pendaftaran dan Formulir

| Data | Tabel | Kolom kunci |
| --- | --- | --- |
| Pendaftaran | `registrations` | `id`, `registration_number`, `applicant_id`, `mitra_id`, `tuk_id`, `scheme_id`, `status`, `registered_at` |
| Peserta | `applicants` | `id`, `user_id`, `name` |
| APL-01 | `apl01_forms` | `registration_id`, `status`, `submitted_at` |
| APL-02 | `apl02_forms` | `registration_id`, `status`, `submitted_at` |
| Dokumen APL-01 | `apl01_documents` | `registration_id`, `document_type`, `status`, `is_current`, `title`, `original_name` |
| Verifikasi dokumen | `document_verifications` | `apl01_document_id`, `status`, `verified_at` |

### Penjadwalan

| Data | Tabel | Kolom kunci |
| --- | --- | --- |
| Jadwal asesmen | `assessment_schedules` | `id`, `schedule_number`, `tuk_id`, `scheme_id`, `assessment_date`, `start_time`, `end_time`, `status` |
| Peserta jadwal | `schedule_applicants` | `assessment_schedule_id`, `registration_id`, `applicant_id`, `status` |
| Asesor jadwal | `schedule_assessors` | `assessment_schedule_id`, `assessor_id`, `role`, `assigned_at` |

### Asesmen dan Sertifikasi

| Data | Tabel | Kolom kunci |
| --- | --- | --- |
| Asesmen | `assessments` | `id`, `registration_id`, `assessment_schedule_id`, `assessor_id`, `status`, `created_at`, `started_at`, `closed_at` |
| Hasil asesmen | `assessment_results` | `assessment_id`, `result`, `assessed_by`, `assessed_at` |
| Rekomendasi asesor | `assessor_recommendations` | `assessment_id`, `assessor_id`, `recommendation`, `submitted_at` |
| Keputusan sertifikasi | `certification_decisions` | `id`, `registration_id`, `assessment_id`, `decision_number`, `status`, `decided_at` |
| Sertifikat | `certificates` | `id`, `certificate_number`, `certification_decision_id`, `registration_id`, `applicant_id`, `scheme_id`, `status`, `issued_at`, `valid_until` |

### Audit

| Data | Tabel | Kolom kunci |
| --- | --- | --- |
| Audit log | `audit_logs` | `user_id`, `actor_name`, `action`, `entity_type`, `entity_id`, `summary`, `created_at` |

## 3. Definisi KPI

### Superadmin

| KPI | Sumber / rumus |
| --- | --- |
| Total Pengguna | `COUNT(users)` tanpa soft-deleted. |
| Per Role | `COUNT(DISTINCT users.id)` per `roles.name` melalui `model_has_roles`. |
| Total Mitra / TUK / Skema | `COUNT` tabel terkait. |
| Total Pendaftaran / Asesmen | `COUNT` seluruh record. |
| Sertifikat Diterbitkan | `COUNT(certificates WHERE issued_at IS NOT NULL)`. |

### Admin LSP

| KPI | Sumber / rumus |
| --- | --- |
| Pendaftaran Baru | `COUNT(registrations)` dengan `registered_at in range`. |
| Menunggu Verifikasi | Registrasi `status = submitted` dalam rentang. |
| Perlu Revisi | Registrasi `status = revision` dalam rentang. |
| Terverifikasi | Registrasi `status = verified` dalam rentang. |
| APL-01/02 Belum Lengkap | Registrasi tanpa formulir atau formulir berstatus selain `approved`. |
| Jadwal Mendatang | Jadwal `scheduled`/`rescheduled` dengan tanggal ≥ hari ini dan ≤ akhir rentang. |
| Asesmen Berlangsung | Asesmen `status = in_progress` dengan `created_at in range`. |
| Asesmen Selesai | Asesmen `status = closed` dengan `created_at in range`. |
| Keputusan Menunggu | Keputusan `status = pending` dengan `created_at in range`. |
| Sertifikat Diterbitkan | `COUNT(certificates)` dengan `issued_at in range`. |

### Direktur

| KPI | Sumber / rumus |
| --- | --- |
| Total Peserta / Mitra / TUK | `COUNT` tabel terkait. |
| Asesor Aktif | `COUNT(assessors WHERE is_active = true)`. |
| Asesmen Selesai | Asesmen `closed` dengan `created_at in range`. |
| Sertifikat Diterbitkan | Sertifikat dengan `issued_at in range`. |
| Persentase Kompeten | `kompeten / (kompeten + belum kompeten) × 100` dari keputusan `decided_at in range`. |
| Persentase Belum Kompeten | `belum kompeten / total keputusan × 100`. |

### Admin Mitra

| KPI | Sumber / rumus |
| --- | --- |
| Total Peserta | `COUNT(DISTINCT applicant_id)` registrasi dalam scope mitra. |
| Pendaftaran Baru | Registrasi scope mitra dengan `registered_at in range`. |
| Status verifikasi | Registrasi scope mitra per status dalam rentang. |
| Peserta Terjadwal | `COUNT(DISTINCT schedule_applicants.applicant_id)` untuk mitra pada jadwal dalam rentang. |
| Kompeten / Belum Kompeten | Keputusan registrasi mitra dengan `decided_at in range`. |
| Sertifikat Diterbitkan | Sertifikat registrasi mitra dengan `issued_at in range`. |

### Admin TUK

| KPI | Sumber / rumus |
| --- | --- |
| Jumlah Jadwal | Jadwal `tuk_id` pengguna dengan `assessment_date in range`. |
| Jadwal Hari Ini | Jadwal `tuk_id` pada tanggal hari ini. |
| Jadwal Mendatang | Jadwal `tuk_id` setelah hari ini dan ≤ akhir rentang. |
| Jumlah Peserta | `COUNT(DISTINCT applicant_id)` pada `schedule_applicants` jadwal TUK dalam rentang. |
| Asesor Bertugas | `COUNT(DISTINCT assessor_id)` pada `schedule_assessors` jadwal TUK dalam rentang. |
| Asesmen Berlangsung / Selesai | Asesmen melalui `schedule.tuk_id` dengan status terkait dan `created_at in range`. |
| Jumlah Hasil Asesmen | `COUNT(assessment_results)` melalui asesmen TUK dengan `assessed_at in range`. |

### Asesor

| KPI | Sumber / rumus |
| --- | --- |
| Total Penugasan | `COUNT(schedule_assessors WHERE assessor_id = pengguna)`. |
| Jadwal Hari Ini / Mendatang | Jadwal yang ditugaskan ke asesor. |
| Asesmen per status | Asesmen dengan `assessor_id` pengguna dan `created_at in range`. |

### Asesi

| KPI | Sumber / rumus |
| --- | --- |
| Status Pendaftaran | `registrations.status` terbaru milik pengguna. |
| Status APL-01 / APL-02 | `apl01_forms.status` / `apl02_forms.status` terbaru. |
| Kelengkapan Dokumen | Jumlah dokumen `is_current` dengan status `valid` dibanding total dokumen. |
| Jadwal Asesmen | Jadwal terbaru yang memuat registrasi pengguna. |
| Status Asesmen | `assessments.status` terbaru. |
| Status Keputusan | `certification_decisions.status` terbaru. |
| Status Sertifikat | `certificates.status` terbaru. |

## 4. Definisi Grafik

| Grafik | Tipe | Data |
| --- | --- | --- |
| Distribusi Pengguna per Role | doughnut | Jumlah pengguna per role inti. |
| Pendaftaran per Bulan | line | `COUNT(registrations)` per bulan `registered_at`. |
| Asesmen per Bulan | bar/line | `COUNT(assessments)` per bulan `created_at`. |
| Sertifikat per Bulan | line | `COUNT(certificates)` per bulan `issued_at`. |
| Distribusi Status Pendaftaran | doughnut | `COUNT(registrations)` per `status`. |
| Hasil Asesmen K/BK | doughnut | `COUNT(assessment_results)` per `result`. |
| Sertifikasi berdasarkan Skema | bar | Sertifikat per `schemes.name`. |
| Asesmen berdasarkan TUK | bar | Asesmen per `tuks.name`. |
| Produktivitas Mitra | bar | Registrasi per `mitras.name`. |
| Produktivitas TUK | bar | Asesmen per TUK. |
| Distribusi Skema Sertifikasi | bar | Registrasi/peserta per skema. |
| Penugasan per Bulan | line | Jadwal asesor per bulan `assessment_date`. |
| Hasil Rekomendasi K/BK | doughnut | Rekomendasi asesor per `recommendation`. |
| Aktivitas TUK | bar | Jadwal TUK per bulan. |

## 5. Definisi Tabel

| Tabel | Kolom | Sumber |
| --- | --- | --- |
| Pengguna Terbaru | Nama, Role, Bergabung | `users`, `roles` |
| Riwayat Perubahan Sistem | Waktu, Aksi, Entitas, Ringkasan | `audit_logs` |
| Pendaftaran Terbaru | Nomor, Peserta, Skema, Status, Tanggal | `registrations`, `applicants`, `schemes` |
| Jadwal Terdekat | Tanggal, Waktu, TUK, Skema, Status | `assessment_schedules`, `tuks`, `schemes` |
| Asesmen Belum Selesai | Peserta, Skema, Asesor, Status | `assessments`, `registrations`, `applicants`, `schemes`, `assessors` |
| Proses Keputusan Sertifikasi | Nomor, Peserta, Status, Tanggal | `certification_decisions`, `registrations`, `applicants` |
| Ringkasan Kinerja Mitra | Mitra, Pendaftaran, Sertifikat, Status | `mitras`, `registrations`, `certificates` |
| Ringkasan Kinerja TUK | TUK, Jadwal, Asesmen, Status | `tuks`, `assessment_schedules`, `registrations`, `assessments` |
| Peserta Terbaru | Peserta, Nomor, Skema, Status, Tanggal | `registrations`, `applicants`, `schemes` |
| Rekap Status Pendaftaran | Status, Jumlah | `registrations` |
| Jadwal Peserta | Tanggal, Waktu, Peserta, Skema, Status | `schedule_applicants`, `assessment_schedules`, `applicants`, `schemes` |
| Sertifikat Terbaru | Nomor, Peserta, Skema, Status, Terbit | `certificates`, `applicants`, `schemes` |
| Jadwal Hari Ini | Waktu, Skema, Peserta, Status | `assessment_schedules`, `schemes` |
| Jadwal Mendatang | Tanggal, Waktu, Skema, Peserta, Status | `assessment_schedules`, `schemes` |
| Peserta Terdaftar | Peserta, Skema, Tanggal, Status | `schedule_applicants`, `applicants`, `assessment_schedules` |
| Asesor yang Bertugas | Asesor, Peran, Skema, Tanggal | `schedule_assessors`, `assessors`, `assessment_schedules` |
| Jadwal Asesmen Terdekat | Tanggal, Waktu, TUK, Skema, Peserta | `assessment_schedules`, `tuks`, `schemes` |
| Asesi yang Ditugaskan | Peserta, Skema, Tanggal, Status | `schedule_applicants`, `applicants`, `assessment_schedules` |
| Asesmen yang Perlu Diselesaikan | Peserta, Skema, Status, Tanggal | `assessments`, `registrations`, `applicants`, `schemes` |
| Riwayat Rekomendasi | Peserta, Rekomendasi, Tanggal | `assessor_recommendations`, `assessments`, `registrations`, `applicants` |
| Riwayat Pendaftaran | Nomor, Skema, TUK, Status, Tanggal | `registrations`, `schemes`, `tuks` |
| Dokumen yang Perlu Dilengkapi | Dokumen, Jenis, Status | `apl01_documents`, `apl01_forms`, `apl02_forms` |
| Jadwal Asesmen (Asesi) | Tanggal, Waktu, TUK, Skema, Status | `assessment_schedules`, `tuks`, `schemes` |
| Riwayat Sertifikat | Nomor, Skema, Status, Terbit, Berlaku sampai | `certificates`, `schemes` |

## 6. Catatan Integritas

- Dashboard tidak membuat tabel atau view baru; semua data berasal dari skema Sprint 01–04.
- `audit_logs` tetap append-only dan hanya dibaca untuk aktivitas.
- Perhitungan menggunakan `COUNT`, `GROUP BY`, dan `TO_CHAR` PostgreSQL sehingga konsisten dengan database produksi.
- Cache dashboard tidak menyimpan salinan data lintas tenant; key selalu memuat scope.
- Bila sumber data kosong, KPI bernilai `0` dan komponen terkait menampilkan empty state.
