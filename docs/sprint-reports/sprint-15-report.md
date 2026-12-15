# Laporan Sprint 15 - Penjadwalan Asesmen

**Tanggal:** 14 Desember 2026
**Versi aplikasi:** `1.0.0-sprint15`
**Status:** Selesai dan lulus pengujian PostgreSQL.

## 1. Tujuan Sprint

Membangun modul penjadwalan asesmen di atas fondasi Sprint 01-14, meliputi:

- daftar pendaftaran yang siap dijadwalkan;
- pembuatan jadwal dengan skema, versi skema, Mitra, TUK, tanggal, waktu, kapasitas, dan lokasi;
- pengelolaan peserta jadwal secara satuan dan massal;
- kalender asesmen dengan filter dan endpoint rentang tanggal;
- monitoring kapasitas dan benturan jadwal TUK;
- penjadwalan ulang dan pembatalan dengan alasan wajib;
- notifikasi in-app;
- halaman jadwal milik Asesi yang baca-saja;
- kesiapan penugasan asesor untuk Sprint 16.

Penjadwalan hanya boleh dilakukan untuk pendaftaran yang sudah lolos verifikasi administrasi. Sprint ini tidak menetapkan hasil kompetensi dan tidak menerbitkan sertifikat.

## 2. Temuan Audit Sprint 01-14

| Area | Temuan | Tindakan |
| --- | --- | --- |
| Tabel jadwal | `assessment_schedules` dan `schedule_applicants` sudah dibuat sejak Sprint 02. | Diperluas secara aditif; tidak ada tabel jadwal duplikat. |
| Status | Enum lama hanya memiliki `unscheduled`, `scheduled`, `rescheduled`, `completed`, `cancelled`. | Nilai lama dipertahankan; ditambah status alur Sprint 15. |
| Peserta | `schedule_applicants` hanya memiliki `status` dan `notes`. | Ditambah timestamp konfirmasi/pembatalan/pemindahan dan alasan. |
| Nomor jadwal | Belum ada generator nomor. | Ditambah `ScheduleNumberGenerator` dengan format `JAD-YYYYMMDD-NNNN`. |
| Policy | `AssessmentSchedulePolicy` hanya mendukung view/create/update generik. | Diperluas untuk seluruh aksi Sprint 15. |
| RBAC | Permission `schedules.*` lama belum granular. | Ditambah grup `assessment-schedule.*`. |
| Kalender | Belum ada kalender asesmen. | Ditambah FullCalendar v6 dan endpoint event. |
| Halaman Asesi | Belum ada halaman jadwal khusus Asesi. | Ditambah route dan tampilan baca-saja. |
| Docker | Docker CLI tidak tersedia di lingkungan ini. | Pengujian memakai PHP lokal dan PostgreSQL; verifikasi container belum dilakukan. |

## 3. Hasil Implementasi

### 3.1 Database

Tiga migration aditif:

1. `2026_12_14_000001_add_scheduling_management_fields.php`
   - menambah `scheme_version_id`, `mitra_id`, `registration_deadline`, `location_name`, `room_name`, `address_snapshot`, `participant_capacity`, `participant_count`, snapshot skema/TUK, `updated_by`, `published_at`, `confirmed_at`, `cancelled_at`, dan `cancellation_reason` pada `assessment_schedules`;
   - mengisi snapshot dan `mitra_id` untuk data lama dari relasi TUK.
2. `2026_12_14_000002_add_participant_workflow_fields.php`
   - menambah timestamp dan alasan pada `schedule_applicants`;
   - membuat unique partial index `schedule_applicants_one_active_registration` untuk status `registered`/`confirmed`.
3. `2026_12_14_000003_create_assessment_schedule_histories_table.php`
   - membuat `assessment_schedule_histories` untuk riwayat append-only.

Tidak ada `migrate:fresh` pada database terisi. Migration dijalankan pada database pengujian PostgreSQL dan lolos `MigrationTest`.

### 3.2 Enum dan Model

- `App\Enums\ScheduleStatus`: `draft`, `open`, `full`, `confirmed`, `in_progress`, `completed`, `rescheduled`, `cancelled`, plus nilai lama.
- `App\Enums\ScheduleApplicantStatus`: `registered`, `confirmed`, `cancelled`, `transferred`, `completed`, plus nilai lama.
- `AssessmentSchedule` diperluas dengan relasi Mitra, SchemeVersion, history, scope filter, helper kapasitas, dan status.
- `ScheduleApplicant` diperluas dengan timestamp workflow dan relasi jadwal tujuan.
- `AssessmentScheduleHistory` baru dengan label aksi Bahasa Indonesia.

### 3.3 Service dan Aturan Bisnis

`ScheduleNumberGenerator`
- nomor harian unik;
- advisory lock PostgreSQL per prefix;
- unique constraint sebagai pengaman terakhir.

`ScheduleConflictDetectionService`
- validasi tanggal tidak di masa lalu;
- validasi `end_time > start_time`;
- validasi `registration_deadline <= assessment_date`;
- validasi kapasitas positif;
- validasi skema published;
- validasi Mitra/TUK aktif dan relasi satu-ke-satu;
- deteksi benturan TUK dengan aturan interval `start_a < end_b && end_a > start_b`;
- validasi kelayakan peserta: status pendaftaran, skema, Mitra/TUK, APL-01, APL-02, dan jadwal aktif lain.

`AssessmentScheduleService`
- create, update, publish, confirm, start, complete, cancel, reschedule, delete draft;
- tambah peserta satuan/massal, konfirmasi, pembatalan, dan pemindahan;
- transaksi database dan `lockForUpdate()`;
- sinkronisasi `participant_count` dan status `open`/`full`;
- pencatatan `assessment_schedule_histories` dan audit log;
- pemanggilan notifikasi setelah perubahan berhasil.

`ScheduleNotificationService`
- notifikasi in-app untuk penambahan, konfirmasi, pembatalan peserta, perubahan jadwal, penjadwalan ulang, konfirmasi jadwal, pembatalan jadwal, dan pengingat;
- deduplikasi berdasarkan penerima, jadwal, tipe, dan `data.event_key`;
- kanal `database`; email tidak diasumsikan terkirim;
- command `app:send-schedule-reminders` untuk pengingat H-1, dijadwalkan harian pukul 08:00 melalui `routes/console.php`.

### 3.4 Route

Admin (`auth` + permission):

- `GET /admin/assessment-schedules` - daftar;
- `GET /admin/assessment-schedules/create` - form;
- `POST /admin/assessment-schedules` - simpan draf;
- `GET /admin/assessment-schedules/{schedule}` - detail;
- `GET /admin/assessment-schedules/{schedule}/edit` - ubah;
- `PUT /admin/assessment-schedules/{schedule}` - perbarui;
- `DELETE /admin/assessment-schedules/{schedule}` - hapus draf;
- `POST /admin/assessment-schedules/{schedule}/publish|confirm|start|complete|cancel|reschedule`;
- `GET|POST /admin/assessment-schedules/{schedule}/participants`;
- `POST /admin/assessment-schedules/{schedule}/participants/bulk`;
- `POST /admin/assessment-schedules/{schedule}/participants/{participant}/confirm|cancel|transfer`;
- `GET /admin/assessment-schedules/calendar`;
- `GET /admin/assessment-schedules/calendar/events`;
- `GET /admin/assessment-schedules/export`.

Asesi (`auth` + `role:asesi` + `permission:assessment-schedule.view-own`):

- `GET /asesi/jadwal-asesmen`;
- `GET /asesi/jadwal-asesmen/{schedule}`.

### 3.5 Permission dan Policy

Permission baru: `assessment-schedule.view`, `view-own`, `create`, `update`, `delete-draft`, `publish`, `confirm`, `cancel`, `reschedule`, `manage-participants`, `view-calendar`, dan `export`.

Policy memeriksa permission, role manajerial, dan `DataScope`. DataScope membatasi:

- Admin Mitra pada `mitra_id` jadwal atau peserta dari Mitra-nya;
- Admin TUK pada `tuk_id`;
- Asesor pada jadwal yang ditugaskan;
- Asesi pada jadwal yang memuat pendaftarannya.

### 3.6 UI

**Admin**

- Dashboard statistik status dan peserta.
- Pencarian, filter status/skema/Mitra/TUK/rentang tanggal, pengurutan, dan paginasi.
- Form dengan pilihan Mitra → TUK bertingkat, versi skema mengikuti skema, pratinjau jadwal, dan validasi error.
- Detail jadwal: informasi lengkap, peserta, riwayat perubahan, aksi status, pembatalan, dan penjadwalan ulang.
- Halaman peserta: daftar siap dijadwalkan, tambah satuan/massal, hasil per peserta, konfirmasi, pembatalan, dan pemindahan.
- Kalender FullCalendar dengan filter dan legenda status.

**Asesi**

- Kartu jadwal berikutnya.
- Daftar jadwal dengan filter status.
- Detail jadwal baca-saja, alasan pembatalan/penjadwalan ulang, dan nomor pendaftaran.

### 3.7 Kesiapan Sprint 16

`schedule_assessors` dan relasi `AssessmentSchedule::assessors()` sudah tersedia dan tidak diubah. Sprint 16 dapat menambahkan penugasan asesor, konfirmasi, serta validasi benturan asesor tanpa migrasi tabel jadwal baru.

## 4. Pengujian

File baru: `tests/Feature/AssessmentScheduling/AssessmentSchedulingTest.php`.

Skenario yang diuji:

1. Admin LSP dapat membuat jadwal sebagai draf.
2. Nomor jadwal unik dan mengikuti format `JAD-YYYYMMDD-NNNN`.
3. TUK harus milik Mitra yang dipilih.
4. Jadwal tidak boleh dibuat pada tanggal masa lalu.
5. Waktu selesai harus lebih besar daripada waktu mulai.
6. Benturan waktu TUK terdeteksi.
7. Jadwal bersebelahan tanpa irisan tetap diizinkan.
8. Peserta tidak dapat didaftarkan dua kali pada jadwal yang sama.
9. Peserta tidak dapat memiliki dua jadwal aktif yang bertentangan.
10. Pendaftaran tanpa verifikasi administrasi tidak dapat dijadwalkan.
11. Peserta dengan skema berbeda ditolak.
12. Kapasitas tidak dapat dilampaui.
13. Penambahan berulang/bersamaan tidak menyebabkan overbooking.
14. Perubahan jadwal tercatat pada riwayat.
15. Pembatalan mewajibkan alasan dan tercatat.
16. Penjadwalan ulang membuat jadwal baru dan mempertahankan riwayat.
17. Asesi hanya melihat jadwal miliknya; jadwal Asesi lain menghasilkan 404.
18. Admin Mitra tidak melihat jadwal Mitra lain.
19. Admin TUK tidak dapat mengelola jadwal TUK lain.
20. Jadwal draf tidak tampil sebagai jadwal resmi Asesi.
21. Notifikasi yang sama tidak dikirim dua kali.
22. Endpoint kalender menghormati DataScope.
23. Snapshot skema/TUK tetap konsisten setelah data master berubah.
24. Pengingat jadwal mendekati dikirim sekali meskipun command dijalankan berulang.
25. Halaman daftar, form, detail, ubah, kalender, dan peserta berhasil dirender.
26. Matriks permission dan proteksi route sesuai role.

**Hasil:**

- Test Sprint 15: **25 passed (95 assertions)**.
- Full suite PostgreSQL: **315 passed (1.993 assertions)**.
- `vendor/bin/pint --dirty`: berhasil.
- `php artisan view:cache`: seluruh template Blade berhasil dikompilasi.
- `npm run build`: berhasil; bundle `schedule-calendar` dihasilkan.
- `php artisan route:list --name=assessment-schedule`: 24 route terdaftar.

## 5. Acceptance Criteria

| Kriteria | Status |
| --- | --- |
| Daftar pendaftaran siap dijadwalkan | Terpenuhi |
| Pembuatan jadwal dengan skema, TUK, tanggal, waktu, kapasitas, lokasi | Terpenuhi |
| Hanya pendaftaran terverifikasi administrasi yang dapat dijadwalkan | Terpenuhi |
| Skema sama, Mitra-TUK satu-ke-satu, TUK aktif/operasional | Terpenuhi |
| Tidak ada jadwal aktif ganda/bertentangan untuk peserta yang sama | Terpenuhi |
| Kapasitas positif dan tidak overbooking saat konkurensi | Terpenuhi |
| Tanggal tidak di masa lalu, selesai > mulai, batas daftar ≤ tanggal | Terpenuhi |
| Benturan TUK memakai logika interval | Terpenuhi |
| Status jadwal dan peserta sesuai kebutuhan | Terpenuhi |
| UI admin: statistik, filter, pencarian, sort, paginasi | Terpenuhi |
| Detail jadwal dan riwayat | Terpenuhi |
| Pengelolaan peserta satuan/massal dengan hasil per peserta | Terpenuhi |
| Kalender dengan endpoint rentang tanggal dan filter | Terpenuhi |
| Penjadwalan ulang dan pembatalan mewajibkan alasan | Terpenuhi |
| Kapasitas tidak dapat diperkecil di bawah peserta aktif | Terpenuhi |
| Jadwal selesai tidak dapat diubah/dibatalkan | Terpenuhi |
| Riwayat tetap tersimpan | Terpenuhi |
| Asesi hanya melihat jadwal sendiri, baca-saja, responsif | Terpenuhi |
| Notifikasi in-app dan bebas duplikasi | Terpenuhi |
| Kesiapan Sprint 16 tanpa penugasan asesor penuh | Terpenuhi |
| Permission `assessment-schedule.*` dan policy | Terpenuhi |
| Pengujian, formatter, view cache, route/permission | Terpenuhi |
| Tanpa regresi Sprint 01-14 | Terpenuhi (seluruh suite lulus) |

## 6. Dokumentasi

- [Penjadwalan Asesmen](../assessment-scheduling/README.md)
- [Alur Kerja Penjadwalan](../assessment-scheduling/scheduling-workflow.md)
- [Kapasitas dan Deteksi Benturan](../assessment-scheduling/capacity-and-conflicts.md)
- [Kalender dan Tampilan Asesi](../assessment-scheduling/calendar-and-applicant-view.md)
- [Hak Akses Penjadwalan](../assessment-scheduling/permissions.md)
- [Kamus Data Penjadwalan](../assessment-scheduling/data-dictionary.md)
- [Matriks Role dan Permission](../security/role-permission-matrix.md)

## 7. Catatan dan Batasan

- Penugasan asesor belum dibangun penuh; baru disiapkan melalui tabel dan relasi yang sudah ada.
- Benturan yang dideteksi adalah benturan TUK, belum benturan asesor.
- Kapasitas bersifat per jadwal, belum per ruang/sesi.
- Email tidak diasumsikan terkirim; notifikasi default memakai kanal database.
- Template/teks resmi, logo, alamat, dan lisensi LSP masih menunggu konfirmasi LSP KOMSINDO.
- Verifikasi runtime Docker belum dapat dilakukan karena Docker CLI tidak tersedia di lingkungan pengembangan ini.
