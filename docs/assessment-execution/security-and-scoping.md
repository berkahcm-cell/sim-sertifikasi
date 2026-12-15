# Keamanan dan Perlindungan IDOR

## Prinsip

1. **Defense in depth**: middleware permission, policy per objek, dan query
   scoping dijalankan berlapis.
2. **Least privilege**: aksi tulis pelaksanaan hanya untuk asesor yang
   ditugaskan; admin hanya membaca dan memeriksa dokumentasi.
3. **Child belongs to parent**: setiap route bersarang memverifikasi bahwa objek
   anak memang milik pelaksanaan pada URL.

## Scoping data

`DataScope::assessments()` membatasi query berdasarkan role:

| Role | Cakupan |
| --- | --- |
| Superadmin, Admin LSP, Direktur | Seluruh data sesuai permission |
| Admin Mitra | Pendaftaran dengan `mitra_id` miliknya |
| Admin TUK | Pendaftaran dengan `tuk_id` miliknya |
| Asesor | `assessor_id` atau penugasan aktif pada jadwal |
| Asesi | Pendaftaran milik akunnya |
| Role lain | Query ditolak (`deny`) |

`AssessmentPolicy::isAssignedAssessor()` juga memeriksa `lead_assessor_id`,
`assessment_execution_assessors`, dan `schedule_assessors`, sehingga akses
asesor konsisten di semua tahap.

## Pencegahan IDOR

- Route pelaksanaan memakai `{execution}` dengan `whereNumber`.
- `fillInstrument` memastikan `executionInstrument.assessment_execution_id`
  sama dengan `execution`; jika tidak, 404.
- `updateCriterion` dan observasi melakukan pemeriksaan induk yang sama.
- Bukti diverifikasi melalui `assessment_id` sebelum policy dijalankan.
- Unduhan bukti memeriksa keberadaan file pada disk privat dan policy
  `downloadEvidence`.
- `ensure()` memeriksa `DataScope::schedules()` sebelum membuat catatan baru.

## Berkas privat

- Bukti tidak pernah disajikan dari `public/`.
- Nama file disimpan dengan path acak; nama asli hanya metadata.
- MIME dan ukuran dibatasi; checksum dicatat untuk integritas.
- Respons unduhan memakai `Cache-Control: private, no-store` dan
  `X-Content-Type-Options: nosniff`.

## Validasi input

- Seluruh FormRequest memakai aturan tipe, panjang, dan `exists` yang eksplisit.
- Opsi instrumen menolak payload script/atribut event.
- Alasan pengembalian minimal 10 karakter.
- Status enum divalidasi melalui `Rule::in(...)`.

## Audit

Aksi penting dicatat pada `assessment_execution_histories` dan audit log
aplikasi (`AuditLogService`) dengan pelaku, waktu, status lama/baru, dan
metadata. Riwayat tidak dihapus ketika dokumentasi dikembalikan; justru menjadi
jejak perbaikan.

## Notifikasi

Notifikasi in-app memakai deduplikasi `user_id + notifiable_type +
notifiable_id + type + data->event_key` untuk mencegah pengiriman ganda saat
aksi diulang.
