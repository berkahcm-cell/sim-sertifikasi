# Laporan Sprint 16 - Penugasan Asesor

**Tanggal:** 14 Desember 2026
**Versi aplikasi:** `1.0.0-sprint16`
**Status:** Selesai dan lulus pengujian PostgreSQL.

## 1. Tujuan Sprint

Membangun modul penugasan asesor di atas penjadwalan Sprint 15, meliputi:

- daftar asesor aktif dengan status, kualifikasi, kewenangan skema, dan masa berlaku dokumen;
- pemeriksaan kelayakan asesor di backend;
- penugasan satu atau lebih asesor per jadwal;
- peran asesor utama, anggota tim, dan pengamat;
- deteksi benturan jadwal dan ketersediaan asesor;
- penawaran penugasan, penerimaan, dan penolakan dengan alasan;
- konfirmasi, penggantian, dan pembatalan dengan riwayat;
- dashboard Admin LSP dan daftar jadwal yang membutuhkan asesor;
- menu **Penugasan Saya** untuk asesor;
- penegakan jumlah asesor minimum sebelum asesmen dimulai.

Sprint ini tidak menjalankan asesmen, tidak mengisi instrumen, tidak menetapkan hasil kompetensi, dan tidak menerbitkan sertifikat. Hal tersebut menjadi ruang lingkup Sprint 17.

## 2. Temuan Audit Sprint 15

| Area | Temuan | Tindakan |
| --- | --- | --- |
| Tabel penugasan | `schedule_assessors` sudah ada sejak Sprint 02. | Diperluas secara aditif; tidak ada tabel penugasan duplikat. |
| Status | Pivot lama hanya memiliki `role` default `member`. | Ditambah `status`, kolom respons, penggantian, dan pembatalan; data lama menjadi `confirmed`. |
| Keunikan | Unique `(assessment_schedule_id, assessor_id)` menghalangi riwayat penggantian. | Diganti partial unique index untuk penugasan aktif. |
| Asesor utama | Belum ada aturan satu asesor utama. | Partial unique index dan validasi service. |
| Kesiapan | `start()` belum memeriksa asesor. | Ditambah `AssignmentReadinessService::assertReady()`. |
| Ketersediaan | Belum ada penyimpanan cuti/blokir asesor. | Tabel `assessor_availability`. |
| Syarat jumlah | Belum ada konfigurasi minimum per jadwal. | Tabel `assignment_requirements` dengan default minimal 1 asesor dan asesor utama wajib. |

## 3. Implementasi

### 3.1 Database

Migration baru:

1. `2026_12_15_000001_add_assignment_fields_to_schedule_assessors_table.php`
2. `2026_12_15_000002_create_assessor_assignment_histories_table.php`
3. `2026_12_15_000003_create_assessor_availability_table.php`
4. `2026_12_15_000004_create_assignment_requirements_table.php`

Semua migration bersifat aditif. Database terisi tidak dijalankan dengan `migrate:fresh`.

### 3.2 Backend

- `AssessorAssignmentService` — penawaran, penerimaan, penolakan, konfirmasi, penggantian, pembatalan, penyelesaian, dan perubahan ketentuan.
- `AssessorEligibilityService` — status asesor, akun, kewenangan skema, sertifikat, kualifikasi, benturan, duplikasi, dan asesor utama.
- `AssessorScheduleConflictService` — konflik interval `start_a < end_b AND end_a > start_b` dan blokir ketersediaan.
- `AssignmentReadinessService` — snapshot kesiapan dan penegakan saat jadwal dimulai.
- `AssignmentNumberGenerator` — nomor `TGS-YYYYMMDD-NNNN` dengan advisory lock PostgreSQL.
- `AssessorAssignmentNotificationService` — notifikasi in-app dengan deduplikasi `event_key`.
- `ScheduleAssessor` — status/role enum, scope aktif/siap/lead, pencarian, dan relasi riwayat.
- `AssessmentScheduleService` — `start()` memeriksa kesiapan; `complete()` menyelesaikan penugasan.

### 3.3 Otorisasi

- Permission `assessor-assignment.*` ditambahkan ke katalog dan matriks role.
- `ScheduleAssessorPolicy` mengatur view, create, confirm, replace, cancel, respond, requirement, dan availability.
- `DataScope::scheduleAssignments()` membatasi data berdasarkan Mitra, TUK, atau asesor.
- Route admin memakai permission dan policy; route asesor memakai `role:asesor` serta pemeriksaan kepemilikan.

### 3.4 UI

**Admin LSP**

- Dashboard statistik penugasan dan jadwal yang belum siap.
- Filter nomor, status, peran, skema, Mitra, TUK, asesor, dan rentang tanggal.
- Daftar jadwal yang membutuhkan asesor, dengan filter tanpa asesor utama dan di bawah minimum.
- Form penugasan dengan indikator kelayakan, alasan, dan persetujuan pemeriksaan manual.
- Detail penugasan: informasi jadwal, daftar asesor, kesiapan, form ketentuan, penggantian, pembatalan, dan riwayat.
- Halaman ketersediaan asesor.

**Asesor**

- Daftar **Penugasan Saya** dengan filter status dan jadwal mendatang.
- Detail penugasan, peserta, riwayat, dan jejak waktu.
- Tombol terima dan form penolakan dengan alasan wajib.

## 4. Pengujian

File baru: `tests/Feature/AssessorAssignment/AssessorAssignmentTest.php`.

Skenario yang diuji:

1. Dashboard Admin LSP dapat dirender.
2. Asesor aktif dengan kewenangan, kualifikasi, dan sertifikat valid dinyatakan `eligible`.
3. Asesor tanpa kewenangan skema dinyatakan `ineligible`.
4. Kewenangan skema kedaluwarsa dinyatakan `ineligible`.
5. Kualifikasi tidak ada/kedaluwarsa memerlukan pemeriksaan manual.
6. Jadwal bertumpang tindih terdeteksi.
7. Jadwal bersambung tanpa tumpang tindih diizinkan.
8. Blokir ketersediaan asesor terdeteksi.
9. Admin LSP dapat mengirim penawaran dan asesor menerima notifikasi.
10. Penugasan aktif ganda ditolak.
11. Hanya satu asesor utama aktif yang diizinkan.
12. Asesor dapat menerima penugasannya sendiri.
13. Penolakan tanpa alasan ditolak; penolakan dengan alasan tersimpan.
14. Asesor tidak dapat merespons penugasan asesor lain.
15. Admin LSP dapat mengonfirmasi penugasan.
16. Penggantian menyimpan penugasan lama, alasan, penugasan baru, dan riwayat.
17. Pembatalan membebaskan slot asesor.
18. Jadwal tidak dapat dimulai tanpa asesor utama terkonfirmasi.
19. Jadwal dapat dimulai setelah asesor utama terkonfirmasi.
20. Menaikkan minimum asesor menghalangi `start()`.
21. Matriks permission memisahkan aksi admin dan asesor.
22. Admin LSP dapat mencatat ketersediaan asesor.
23. Asesor nonaktif tidak dapat ditawari penugasan.
24. Admin Mitra dan Admin TUK tidak dapat mengakses penugasan di luar cakupannya.
25. Asesi tidak dapat mengakses pengelolaan penugasan.
26. Regresi legacy role `lead` dan isolasi TUK antar-Mitra tetap berjalan.

Hasil:

```text
Tests: 26 passed (97 assertions) — suite terarah Assessor, Dashboard, TUK, AssessorAssignment
```
```text
Tests: 342 passed (2101 assertions) — seluruh suite regresi PostgreSQL
Duration: 564.52s
```

Pemeriksaan tambahan:

- `vendor/bin/pint --dirty`: berhasil.
- `php artisan view:cache`: seluruh template Blade berhasil dikompilasi.
- `php artisan route:list --path=assessor-assignments` dan `--path=penugasan-saya`: route terdaftar.
- `php -l` pada seluruh berkas PHP baru/berubah: lolos.

## 5. Keputusan Teknis

| Keputusan | Alasan |
| --- | --- |
| Memperluas `schedule_assessors` | Menghindari duplikasi tabel dan mempertahankan relasi lama. |
| Partial unique index | Mengizinkan riwayat penggantian tanpa duplikasi penugasan aktif. |
| Enum hasil kelayakan tiga nilai | `needs_review` memberi ruang pemeriksaan manual tanpa melanggar aturan backend. |
| Penolakan/penggantian/pembatalan wajib alasan | Mendukung audit dan pertanggungjawaban LSP. |
| Kesiapan diperiksa di `start()` | Mencegah asesmen berjalan tanpa asesor yang memenuhi syarat. |
| Notifikasi database | Tidak mengasumsikan SMTP terkonfigurasi. |

## 6. Batasan

- Belum ada pelaksanaan asesmen, instrumen, unjuk kerja, atau keputusan kompetensi (Sprint 17).
- Docker Compose belum diverifikasi karena Docker CLI tidak tersedia di lingkungan pengembangan ini.
- Template resmi LSP, logo, alamat, dan lisensi belum tersedia.
- Ketersediaan asesor dicatat manual; belum ada integrasi kalender eksternal.

## 7. Berkas Utama

- `app/Modules/AssessorAssignment/`
- `app/Modules/Scheduling/Models/ScheduleAssessor.php`
- `app/Modules/Scheduling/Models/AssessmentSchedule.php`
- `app/Modules/AssessmentScheduling/Services/AssessmentScheduleService.php`
- `app/Policies/ScheduleAssessorPolicy.php`
- `app/Support/Rbac/DataScope.php`
- `app/Support/Rbac/PermissionCatalog.php`
- `app/Support/Rbac/RolePermissionMatrix.php`
- `app/Support/Rbac/MenuBuilder.php`
- `resources/views/assessor-assignments/`
- `tests/Feature/AssessorAssignment/AssessorAssignmentTest.php`
- `docs/assessor-assignment/`

## 8. Dokumentasi

- [Ikhtisar Penugasan Asesor](../assessor-assignment/README.md)
- [Alur Kerja Penugasan](../assessor-assignment/assignment-workflow.md)
- [Kelayakan, Benturan, dan Ketersediaan](../assessor-assignment/eligibility-and-conflicts.md)
- [Kesiapan Pelaksanaan](../assessor-assignment/readiness.md)
- [Hak Akses dan Matriks Permission](../assessor-assignment/permissions.md)
- [Kamus Data Penugasan](../assessor-assignment/data-dictionary.md)
