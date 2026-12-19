# Events Notifikasi

Dokumen ini memetakan event yang diwajibkan Sprint 21 ke tipe notifikasi, pemicu, penerima, dan kunci idempotensi.

## Pembayaran dan Invoice

| Event | Tipe | Pemicu | Penerima | Kunci idempotensi |
| --- | --- | --- | --- | --- |
| Invoice diterbitkan | `invoice.issued` | `InvoiceService::issue` | Asesi | `invoice.issued:{invoice_id}` |
| Invoice mendekati jatuh tempo | `invoice.due_soon` | `app:send-invoice-due-soon` | Asesi | `invoice.due_soon:{invoice_id}:{due_date}` |
| Invoice lunas | `invoice.paid` | Verifikasi yang membuat invoice `paid` | Asesi | `invoice.paid:{invoice_id}` |
| Pembayaran diajukan | `payment.submitted` | `PaymentService::create/submit/submitProof` | Asesi dan Admin LSP aktif | `payment.submitted:{payment_id}` |
| Pembayaran direview | `payment.under_review` | `PaymentVerificationService::startReview` | Asesi | `payment.under_review:{payment_id}` |
| Pembayaran terverifikasi | `payment.verified` | `PaymentVerificationService::verify` | Asesi | `payment.verified:{payment_id}` |
| Pembayaran ditolak | `payment.rejected` | `PaymentVerificationService::reject` | Asesi | `payment.rejected:{payment_id}:{md5(reason)}` |

## Jadwal dan Penugasan

| Event | Tipe | Pemicu | Penerima | Kunci idempotensi |
| --- | --- | --- | --- | --- |
| Jadwal dibuat | `schedule.created` | `AssessmentScheduleService` saat membuat jadwal | Pembuat jadwal | `schedule.created:{schedule_id}` |
| Jadwal berubah | `schedule.changed` | `AssessmentScheduleService` saat jadwal dipublikasikan/diubah | Peserta yang menempati kapasitas | `schedule.changed:{schedule_id}:{updated_at}` |
| Jadwal mendekati | `schedule.upcoming` | Command pengingat jadwal; service `scheduleUpcoming` tersedia | Asesi peserta | `schedule.upcoming:{schedule_id}:{registration_id}` |
| Penugasan dibuat | `assessor_assignment.created` | `AssessorAssignmentService::persistOffer` | Asesor yang ditugaskan | `assignment.created:{assignment_id}` |

Catatan: command `app:send-schedule-reminders` tetap memakai `ScheduleNotificationService` warisan untuk `schedule.upcoming` agar tidak mengirim dua notifikasi dengan tipe yang sama. Platform `NotificationService::scheduleUpcoming` tersedia dan diuji untuk pemakaian langsung.

## Hasil Asesmen dan Keputusan

| Event | Tipe | Pemicu | Penerima | Kunci idempotensi |
| --- | --- | --- | --- | --- |
| Laporan hasil diajukan | `assessment_result.submitted` | `AssessmentResultService` saat submit | Admin LSP aktif | `assessment_result.submitted:{result_id}:{version}` |
| Laporan hasil dikembalikan | `assessment_result.returned` | `AssessmentResultService` saat return | Asesor penanggung jawab | `assessment_result.returned:{result_id}:{version}` |
| Keputusan ditetapkan | `certification_decision.decided` | `CertificationDecisionService::decide` | Asesi | `certification_decision.decided:{decision_id}:{status}` |

## Siklus Sertifikat

Dipancarkan oleh `CertificateObserver` tanpa mengubah modul sertifikat.

| Event | Tipe | Pemicu | Penerima | Kunci idempotensi |
| --- | --- | --- | --- | --- |
| Sertifikat diterbitkan | `certificate.issued` | Status menjadi `issued`/`active` saat create/update | Asesi | `certificate.issued:{certificate_id}` |
| Sertifikat siap | `certificate.ready` | `file_path` terisi atau saat issued dengan file | Asesi | `certificate.ready:{certificate_id}` |
| Sertifikat ditangguhkan | `certificate.suspended` | Status menjadi `suspended` | Asesi | `certificate.suspended:{certificate_id}:{updated_at}` |
| Sertifikat dicabut | `certificate.revoked` | Status menjadi `revoked` | Asesi | `certificate.revoked:{certificate_id}:{revoked_at}` |
| Sertifikat diganti | `certificate.replaced` | Metadata `replacement_certificate_id` terisi | Asesi | `certificate.replaced:{certificate_id}:{replacement_id}` |

## Kategori dan Kanal

`NotificationService::categoryFor` memetakan:

- `invoice.*`, `payment.*` → `payment`
- `certificate.*`, `certification_decision.*` → `certificate`
- `schedule.*`, `assessor_assignment.*`, `assessment_result.*`, `assessment_execution.*` → `assessment`
- lainnya → `general`

Preferensi kategori hanya memengaruhi kategori pembayaran, sertifikat, dan asesmen. Kategori `general` selalu dikirim ke kanal database (kecuali `database_enabled` dimatikan).

## Idempotensi

- Pemeriksaan dilakukan sebelum pengiriman di `NotificationService` dan diulang di `PlatformDatabaseChannel`.
- Kunci event memuat ID objek dan, bila relevan, versi/status/waktu sehingga perubahan berbeda tetap dapat diberitahukan.
- Mengirim event yang sama dua kali tidak menambah baris `notifications`.

## Tautan

- URL memakai `routeOrNull` untuk event sertifikat agar tidak gagal bila route modul belum tersedia.
- Setiap notifikasi dapat menyimpan `url` untuk tombol aksi di pusat notifikasi dan email.
