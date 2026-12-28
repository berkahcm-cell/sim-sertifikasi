# Publikasi Skema dan Jadwal Uji

## 1. Aturan Visibilitas Skema

Skema tampil di portal hanya jika memenuhi seluruh kondisi berikut (scope `Scheme::published()` yang sudah ada):

1. `status = active`;
2. `is_active = true`;
3. `published_at` tidak null;
4. `effective_until` null atau tanggalnya hari ini/sesudahnya.

Admin dapat mempublikasikan skema aktif melalui layar **Publikasi Skema & Jadwal** atau menariknya kembali. Skema draft/nonaktif ditolak dengan pesan validasi.

Komponen skema yang dibatasi:
- Unit kompetensi: hanya status aktif dan `is_active = true`, diurutkan `sort_order`, `id`.
- Persyaratan APL01: hanya yang aktif.
- Biaya: `is_public = true`, status aktif, dan masa berlaku mencakup tanggal hari ini.
- TUK/Mitra pada detail skema berasal dari jadwal publik, bukan daftar master internal.

## 2. Aturan Visibilitas Jadwal

Jadwal dianggap publik bila:

1. `is_public = true`;
2. `public_published_at` tidak null dan `<= now('Asia/Jakarta')`;
3. Skema jadwal tersebut lolos `Scheme::published()`.

Jadwal yang belum pernah disetujui publik (default `is_public = false`) tidak tampil. Jika publikasi dijadwalkan untuk waktu mendatang, jadwal belum tampil sampai waktunya tiba.

## 3. Kontrol Publikasi per Jadwal

Kolom baru pada `assessment_schedules`:

| Kolom | Fungsi |
| --- | --- |
| `is_public` | Sakelar utama publikasi jadwal. |
| `public_published_at` | Waktu mulai tampil; default saat disimpan bila kosong. |
| `show_schedule_number_public` | Menampilkan nomor jadwal di halaman publik. |
| `show_mitra_public` | Menampilkan nama Mitra pada jadwal/detail/skema. |
| `show_assessor_public` | Menampilkan nama asesor pada halaman uji berlangsung. |

Kontrol tersedia di:
- Halaman detail jadwal modul Assessment Scheduling (bagian **Publikasi Portal Publik**).
- Halaman **Publikasi Skema & Jadwal** di portal admin.

Keduanya memakai `PublicPublicationService::updateSchedulePublication()` dan route/permission yang sama sehingga aturan konsisten.

## 4. Status Pendaftaran Publik

Method `AssessmentSchedule::publicRegistrationStatus()` menentukan label:

| Kondisi | Label |
| --- | --- |
| Status `cancelled` | Dibatalkan |
| Status `draft`/`unscheduled` | Akan dibuka |
| Status `completed` atau `registration_deadline` sudah lewat | Pendaftaran ditutup |
| Status `full` atau `participant_count >= participant_capacity` (kapasitas > 0) | Kuota penuh |
| Status `open` atau `scheduled` | Pendaftaran dibuka |
| Status `confirmed`, `in_progress`, atau `rescheduled` | Dijadwalkan |

`registrationIsOpen()` bernilai true hanya untuk label **Pendaftaran dibuka**. Tombol pendaftaran juga mensyaratkan pengaturan global `public_portal_registration_enabled` aktif.

## 5. Pengaturan Publikasi Global

Disimpan pada `system_settings` grup `public_portal`:

| Key | Default | Fungsi |
| --- | --- | --- |
| `public_portal_ongoing_publication` | `1` | Menampilkan/menyembunyikan halaman uji berlangsung. |
| `public_portal_registration_enabled` | `1` | Menampilkan tautan/tombol pendaftaran ke `/register/asesi`. |

Keduanya dapat diubah melalui **Pengaturan Portal**. Perubahan mencatat audit log `public_portal.settings.updated` dan riwayat publikasi bertipe `settings`.

## 6. Kalender dan Filter

- Kalender bulanan dibentuk dari jadwal publik pada bulan terpilih (default bulan berjalan `Asia/Jakarta`).
- Kalender menampilkan minggu-minggu bulan tersebut dan tautan ke detail jadwal.
- Filter daftar: skema, TUK, tanggal, dan bulan; pagination mempertahankan query string.
- Ringkasan kalender menyertakan jumlah event publik pada bulan tersebut.

## 7. Audit dan Riwayat

- Publikasi/tarik skema: audit `public_portal.scheme.published` / `public_portal.scheme.unpublished`.
- Perubahan publikasi jadwal: audit `public_portal.schedule.updated`.
- Semua perubahan juga dicatat di `public_publication_histories` dengan tipe `scheme` atau `schedule`, status lama/baru, catatan, aktor, dan waktu.
