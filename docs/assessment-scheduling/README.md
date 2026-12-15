# Penjadwalan Asesmen (Sprint 15)

Modul penjadwalan asesmen menghubungkan pendaftaran yang sudah lolos verifikasi administrasi dengan pelaksanaan asesmen di TUK. Modul ini **tidak** menetapkan hasil kompetensi, tidak menugaskan asesor secara penuh, dan tidak menerbitkan sertifikat.

## Ruang Lingkup

- Daftar pendaftaran yang siap dijadwalkan.
- Pembuatan jadwal: skema, versi skema, Mitra, TUK, tanggal, waktu, kapasitas, lokasi, ruang, dan catatan.
- Pengelolaan peserta jadwal (satuan dan massal) dengan hasil per peserta.
- Kalender asesmen dengan filter dan endpoint rentang tanggal.
- Monitoring kapasitas dan benturan jadwal TUK.
- Penjadwalan ulang dan pembatalan dengan alasan wajib.
- Riwayat perubahan jadwal.
- Halaman jadwal milik Asesi (baca-saja).
- Notifikasi in-app untuk peserta dan perubahan jadwal.

## Prinsip Implementasi

1. **Tidak menduplikasi tabel.** Modul memakai `assessment_schedules` dan `schedule_applicants` yang sudah ada dan menambah kolom secara aditif.
2. **Gerbang administrasi.** Peserta hanya dapat ditambahkan bila pendaftaran berstatus `verified`, APL-01 `verified`, dan APL-02 `accepted`.
3. **Relasi Mitra-TUK satu-ke-satu.** TUK yang dipilih harus benar-benar milik Mitra jadwal.
4. **TUK aktif dan operasional.** TUK maupun Mitra harus berstatus aktif.
5. **Validasi backend.** Semua aturan waktu, kapasitas, konflik, dan status ditegakkan di service, bukan hanya di form.
6. **Riwayat tidak hilang.** Pembatalan dan penjadwalan ulang tidak menghapus data lama.

## Struktur Modul

| Komponen | Lokasi |
| --- | --- |
| Service orkestrasi | `app/Modules/AssessmentScheduling/Services/AssessmentScheduleService.php` |
| Generator nomor | `app/Modules/AssessmentScheduling/Services/ScheduleNumberGenerator.php` |
| Deteksi konflik | `app/Modules/AssessmentScheduling/Services/ScheduleConflictDetectionService.php` |
| Notifikasi | `app/Modules/AssessmentScheduling/Services/ScheduleNotificationService.php` |
| Controller admin | `app/Modules/AssessmentScheduling/Http/Controllers/AssessmentScheduleController.php` |
| Controller peserta | `app/Modules/AssessmentScheduling/Http/Controllers/ScheduleParticipantController.php` |
| Controller Asesi | `app/Modules/AssessmentScheduling/Http/Controllers/AsesiScheduleController.php` |
| Route | `app/Modules/AssessmentScheduling/routes/web.php` |
| Model | `app/Modules/Scheduling/Models/` |
| Tampilan admin | `resources/views/assessment-schedules/admin/` |
| Tampilan Asesi | `resources/views/assessment-schedules/my/` |
| Kalender | `resources/js/schedule-calendar.js` |
| Policy | `app/Policies/AssessmentSchedulePolicy.php` |

## Dokumentasi Terkait

- [Alur Kerja Penjadwalan](scheduling-workflow.md)
- [Kapasitas dan Deteksi Benturan](capacity-and-conflicts.md)
- [Kalender dan Tampilan Asesi](calendar-and-applicant-view.md)
- [Hak Akses dan Matriks Permission](permissions.md)
- [Kamus Data Penjadwalan](data-dictionary.md)
- [Laporan Sprint 15](../sprint-reports/sprint-15-report.md)
