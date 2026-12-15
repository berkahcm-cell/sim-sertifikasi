# Kesiapan Pelaksanaan Asesmen

Jadwal asesmen tidak boleh dimulai hanya karena tanggalnya tiba. Penugasan asesor harus memenuhi ketentuan minimum terlebih dahulu.

## Ketentuan Default

`AssignmentRequirement` menyimpan kebutuhan per jadwal. Bila belum diatur, nilai default:

| Kolom | Default | Keterangan |
| --- | ---: | --- |
| `minimum_assessor_count` | 1 | Jumlah asesor yang sudah menerima/dikonfirmasi |
| `required_lead_assessor` | true | Wajib memiliki asesor utama yang sudah menerima/dikonfirmasi |

Admin LSP dapat mengubah ketentuan melalui halaman detail penugasan (permission `assessor-assignment.manage-requirements`).

## Snapshot Kesiapan

`AssignmentReadinessService::snapshot()` mengembalikan:

| Field | Keterangan |
| --- | --- |
| `minimum_assessor_count` | Minimum efektif (minimal 1) |
| `required_lead_assessor` | Apakah asesor utama wajib |
| `active_count` | Jumlah penugasan aktif |
| `ready_count` | Jumlah penugasan `accepted`/`confirmed` |
| `lead_present` | Ada asesor utama aktif |
| `ready_lead_present` | Ada asesor utama `accepted`/`confirmed` |
| `meets_minimum` | `ready_count >= minimum_assessor_count` |
| `missing_lead` | Wajib asesor utama tetapi belum ada yang siap |
| `is_ready` | `meets_minimum && ! missing_lead` |
| `reasons` | Daftar alasan bila belum siap |

Snapshot ditampilkan pada dashboard, daftar jadwal, halaman detail, dan form penugasan.

## Penegakan Saat Mulai

`AssessmentScheduleService::start()` memanggil `AssignmentReadinessService::assertReady()` sebelum mengubah status jadwal menjadi `in_progress`.

Bila belum siap, proses dibatalkan dengan `ValidationException` pada key `assignments` dan status jadwal tidak berubah. Contoh pesan:

- “Jadwal membutuhkan minimal 2 asesor terkonfirmasi, baru tersedia 1.”
- “Jadwal belum memiliki asesor utama yang menerima atau dikonfirmasi.”

## Penyelesaian

Saat jadwal diselesaikan (`completed`), seluruh penugasan aktif pada jadwal tersebut diubah menjadi `completed` dan riwayatnya dicatat.

## Catatan

- Penugasan berstatus `offered` atau `pending` belum dihitung sebagai kesiapan.
- Asesor `observer` dapat menambah `active_count`, tetapi tidak memenuhi syarat asesor utama.
- Mengubah ketentuan minimum setelah asesmen berlangsung tidak membatalkan proses yang sudah berjalan.
