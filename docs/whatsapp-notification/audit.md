# Audit Sprint 21C — WhatsApp Notification & Certification Progress

Tanggal audit: 28 Desember 2026

## 1. Ruang Lingkup yang Diaudit

- PRD dan modul Sprint 21 (Notifikasi), Sprint 21A/21B, Sprint 23A (Backup & Restore), serta modul pendaftaran, APL-01, APL-02, penjadwalan, penugasan asesor, pelaksanaan asesmen, hasil asesmen, keputusan sertifikasi, dan sertifikat.
- Struktur tabel `users`, `applicants`, `assessors`, `registrations`, `apl01_forms`, `apl01_verifications`, `apl01_documents`, `document_verifications`, `apl02_forms`, `assessment_schedules`, `schedule_applicants`, `schedule_assessors`, `assessments`, `assessment_results`, `assessor_recommendations`, `certification_decisions`, dan `certificates`.
- RBAC (`PermissionCatalog`, `RolePermissionMatrix`, `DataScope`, `RbacSeeder`), Policy yang terdaftar di `AppServiceProvider`, menu sidebar `MenuBuilder`, modul `Notifications`/`Notification`, serta pola view AdminLTE 4/Bootstrap 5 (`resources/views/backup-restore`, `registrations/admin/show`).

## 2. Temuan Sumber Data Nomor

| Pihak | Sumber nomor | Catatan |
| --- | --- | --- |
| Admin LSP / Superadmin | `users.phone` | Nomor profil akun pengguna; perlu normalisasi E.164. |
| Asesor | `assessors.phone` (relasi `User::assessor()`) | Nomor pada profil Asesor di database; bukan nomor bebas dari input form. |
| Asesi penerima | `applicants.whatsapp` lalu fallback `applicants.phone` | Keduanya kolom teks bebas; harus divalidasi sebelum membuka WhatsApp. |

Tidak ada tabel/kolom khusus WhatsApp yang sudah tersedia. Kolom nomor telepon yang ada tidak dinormalisasi dan tidak memiliki constraint format, sehingga validasi harus dilakukan di service sebelum membuat URL `wa.me`.

## 3. Temuan Modul & Alur yang Ada

- **Notifikasi internal** (`app/Modules/Notifications`, `app/Modules/Notification`) adalah notifikasi database/email internal, bukan WhatsApp. Tidak ada integrasi WhatsApp API/gateway.
- **Pendaftaran**: `Registration` memiliki relasi `apl01Form`, `apl02Form`, `scheduleApplicants`, `assessments`, `decisions`, `certificates`.
- **APL-01**: `Apl01Form.status` (`FormStatus`) dan `Apl01Verification`; verifikasi administrasi memakai `AdministrativeVerificationService::checklist()`.
- **APL-02**: `Apl02Form.status` (`Apl02Status::Accepted` hanya berarti diterima administratif, bukan kompeten).
- **Penjadwalan & penugasan**: `ScheduleApplicant` menghubungkan pendaftaran ke `AssessmentSchedule`; `ScheduleAssessor` menyimpan penugasan asesor dengan `status` aktif (`pending`, `offered`, `accepted`, `confirmed`).
- **Pelaksanaan & hasil asesmen**: `Assessment` (status pelaksanaan) dan `AssessmentResult` (status laporan serta `assessor_recommendation`). Rekomendasi asesor bukan keputusan final.
- **Keputusan sertifikasi**: `CertificationDecision` dengan `decision_status` final (`competent`, `not_yet_competent`, `cancelled`) dan `is_current`.
- **Sertifikat**: `Certificate` dengan status (`issued`, `active`, dst.) dan nomor sertifikat.

## 4. Temuan RBAC & Keamanan

- Permission baru yang dibutuhkan belum ada di `PermissionCatalog`/`RolePermissionMatrix`: `whatsapp.view`, `whatsapp.send.admin`, `whatsapp.send.assessor`, `whatsapp.template.view`, `whatsapp.template.manage`, `whatsapp.history.view`, `whatsapp.history.export`.
- `DataScope` sudah menyediakan scoping `registrations()` berbasis role: Admin LSP/Superadmin/Direktur luas, Asesor hanya pendaftaran pada pelaksanaan/penjadwalan yang ditugaskan, Admin Mitra/TUK per mitra/TUK, Asesi milik sendiri.
- Policy modul-backup menjadi contoh pola `Gate::policy` + `Gate::authorize` di controller dan middleware permission di route.
- `MenuBuilder` menyusun menu berdasarkan permission dan `Route::has()`; modul baru dapat ditambahkan sebagai section baru.
- `AuditLogService::record()` tersedia untuk mencatat perubahan template (dan perubahan nomor pengirim).

## 5. Keputusan Implementasi

1. Membuat modul `app/Modules/WhatsAppNotification/` dengan dua tabel baru: `whatsapp_message_templates` dan `whatsapp_notification_logs` (JSONB untuk `allowed_placeholders` dan `metadata`), sesuai spesifikasi sprint.
2. Tidak menduplikasi modul notifikasi internal maupun tabel profil; nomor diambil dari kolom yang sudah ada dan dinormalisasi di `PhoneNumberService`.
3. URL Click-to-Chat dibangun di `WhatsAppUrlBuilder` dengan format `https://wa.me/{nomor}?text={pesan_encoded}`.
4. Progress sertifikasi dihitung dari data aktual modul terkait (bukan input manual) melalui `CertificationProgressService`, dan tidak menyimpulkan kompeten dari APL-02/rekomendasi asesor.
5. Pengiriman hanya berupa penyiapan pesan, membuka WhatsApp, dan konfirmasi manual; status `confirmed_sent` bukan bukti pengiriman/diterima WhatsApp.
6. Template default 13 buah di-seed melalui migration agar tersedia pada semua lingkungan dan pengujian.
7. Permission WhatsApp hanya diberikan kepada Superadmin (semua), Admin LSP (semua permission WhatsApp), dan Asesor (lihat kirim, kirim sesuai penugasan, lihat template, lihat riwayat sendiri tanpa ekspor). Admin Mitra, Admin TUK, Direktur, dan Asesi tidak mendapat permission WhatsApp.
