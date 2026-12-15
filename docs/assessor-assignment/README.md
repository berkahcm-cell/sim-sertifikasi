# Penugasan Asesor (Sprint 16)

Modul penugasan asesor menghubungkan jadwal asesmen Sprint 15 dengan asesor yang berwenang. Modul ini menentukan **siapa yang boleh mengasesmen**, menawarkan penugasan kepada asesor, mencatat respons asesor, dan memastikan syarat jumlah asesor terpenuhi sebelum asesmen dimulai.

Modul ini **tidak** menjalankan asesmen, tidak mengisi instrumen, tidak menetapkan hasil kompetensi, dan tidak menerbitkan sertifikat. Pelaksanaan asesmen dan instrumen menjadi ruang lingkup Sprint 17.

## Ruang Lingkup

- Daftar asesor aktif beserta status, kualifikasi, kewenangan skema, dan masa berlaku dokumen.
- Pemeriksaan kelayakan asesor di backend dengan hasil `eligible`, `ineligible`, atau `needs_review` beserta alasan.
- Penugasan satu atau lebih asesor pada satu jadwal.
- Peran asesor: asesor utama (`lead_assessor`), anggota tim (`member_assessor`), dan pengamat (`observer`).
- Deteksi benturan jadwal asesor dan ketersediaan asesor.
- Penawaran penugasan, penerimaan/penolakan oleh asesor dengan alasan wajib saat menolak.
- Konfirmasi penugasan oleh Admin LSP.
- Penggantian asesor dengan alasan dan riwayat yang tetap tersimpan.
- Pembatalan penugasan dengan alasan.
- Riwayat penugasan dan audit trail.
- Pemenuhan jumlah asesor minimum sebelum jadwal dapat dimulai.
- Dashboard Admin LSP: statistik, filter, dan daftar jadwal yang membutuhkan asesor.
- Menu **Penugasan Saya** untuk asesor.

## Prinsip Implementasi

1. **Tidak menduplikasi tabel.** Penugasan memakai `schedule_assessors` yang sudah ada dan ditambah kolom secara aditif.
2. **Validasi backend.** Kelayakan, benturan jadwal, duplikasi, dan asesor utama diperiksa di service, bukan hanya di tampilan.
3. **Riwayat tidak hilang.** Penggantian dan pembatalan mengubah status, bukan menghapus baris.
4. **Pemisahan kewenangan.** Admin LSP mengelola penugasan; asesor hanya merespons penugasannya sendiri dan tidak dapat mengubah jadwal atau menugaskan asesor lain.
5. **Kesiapan pelaksanaan.** Jadwal tidak dapat berstatus berlangsung sebelum jumlah asesor minimum dan asesor utama terpenuhi.
6. **Alasan wajib.** Penolakan, penggantian, dan pembatalan penugasan mensyaratkan alasan yang tercatat.

## Struktur Modul

| Komponen | Lokasi |
| --- | --- |
| Service orkestrasi penugasan | `app/Modules/AssessorAssignment/Services/AssessorAssignmentService.php` |
| Pemeriksaan kelayakan | `app/Modules/AssessorAssignment/Services/AssessorEligibilityService.php` |
| Deteksi benturan dan ketersediaan | `app/Modules/AssessorAssignment/Services/AssessorScheduleConflictService.php` |
| Kesiapan jumlah asesor | `app/Modules/AssessorAssignment/Services/AssignmentReadinessService.php` |
| Generator nomor penugasan | `app/Modules/AssessorAssignment/Services/AssignmentNumberGenerator.php` |
| Notifikasi penugasan | `app/Modules/AssessorAssignment/Services/AssessorAssignmentNotificationService.php` |
| Controller Admin LSP | `app/Modules/AssessorAssignment/Http/Controllers/AssessorAssignmentController.php` |
| Controller asesor | `app/Modules/AssessorAssignment/Http/Controllers/MyAssignmentController.php` |
| Route | `app/Modules/AssessorAssignment/routes/web.php` |
| Model | `app/Modules/Scheduling/Models/ScheduleAssessor.php`, `app/Modules/AssessorAssignment/Models/` |
| Tampilan Admin LSP | `resources/views/assessor-assignments/admin/` |
| Tampilan asesor | `resources/views/assessor-assignments/my/` |
| Policy | `app/Policies/ScheduleAssessorPolicy.php` |

## Alur Singkat

1. Admin LSP membuka jadwal yang membutuhkan asesor.
2. Sistem mengevaluasi seluruh asesor aktif dan menampilkan hasil kelayakan beserta alasannya.
3. Admin LSP mengirim penawaran penugasan. Asesor menerima notifikasi in-app.
4. Asesor menerima atau menolak penugasan melalui menu **Penugasan Saya**.
5. Admin LSP mengonfirmasi penugasan yang diterima.
6. Bila asesor berhalangan, Admin LSP mengganti asesor dengan alasan; penugasan lama berstatus `replaced`.
7. Saat jadwal akan dimulai, sistem memeriksa jumlah asesor minimum dan keberadaan asesor utama yang sudah menerima/dikonfirmasi.
8. Saat jadwal selesai, seluruh penugasan aktif ditandai `completed`.

## Dokumentasi Terkait

- [Alur Kerja Penugasan](assignment-workflow.md)
- [Kelayakan, Benturan, dan Ketersediaan](eligibility-and-conflicts.md)
- [Kesiapan Pelaksanaan](readiness.md)
- [Hak Akses dan Matriks Permission](permissions.md)
- [Kamus Data Penugasan](data-dictionary.md)
- [Laporan Sprint 16](../sprint-reports/sprint-16-report.md)
