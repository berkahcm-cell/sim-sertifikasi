# Kalender dan Tampilan Asesi

## Kalender Admin

- Halaman: `/admin/assessment-schedules/calendar`.
- Endpoint event: `GET /admin/assessment-schedules/calendar/events`.
- Parameter wajib: `start` dan `end` (rentang tanggal).
- Filter opsional: `scheme_id`, `mitra_id`, `tuk_id`, `status`.
- Library: FullCalendar v6 (`@fullcalendar/core`, `daygrid`, `timegrid`, `list`, `interaction`) dengan locale `id`.
- Entry Vite: `resources/js/schedule-calendar.js`.
- Tampilan awal: bulan; tersedia tampilan minggu dan daftar.

Setiap event memuat nomor jadwal, judul, status, skema, TUK, dan kapasitas. Warna event mengikuti status jadwal. Seluruh query kalender dimulai dari `DataScope`, sehingga Admin Mitra/TUK/Asesor hanya menerima event dalam kewenangannya.

## Halaman Jadwal Asesi

- Daftar: `/asesi/jadwal-asesmen`.
- Detail: `/asesi/jadwal-asesmen/{schedule}`.
- Nama route: `assessment-schedules.my.index` dan `assessment-schedules.my.show`.

Asesi hanya melihat jadwal yang terhubung dengan pendaftaran miliknya. Jadwal berstatus `draft` dan `unscheduled` tidak ditampilkan sebagai jadwal resmi. Upaya membuka jadwal milik Asesi lain atau jadwal yang belum resmi menghasilkan `404` agar keberadaan data tidak bocor.

Halaman Asesi bersifat baca-saja:

- tidak ada tombol ubah, batalkan, atau pindahkan;
- menampilkan tanggal, waktu, skema, TUK, lokasi/ruang, alamat, dan catatan;
- menampilkan alasan bila jadwal dibatalkan atau merupakan hasil penjadwalan ulang;
- menampilkan nomor pendaftaran milik Asesi.

Tampilan responsif memakai grid Bootstrap sehingga tetap terbaca pada perangkat seluler.

## Notifikasi

Notifikasi ditampilkan melalui mekanisme notifikasi in-app yang sudah ada. Pesan penjadwalan memakai tipe:

- `schedule.participant_added`
- `schedule.participant_confirmed`
- `schedule.participant_cancelled`
- `schedule.changed`
- `schedule.rescheduled`
- `schedule.confirmed`
- `schedule.cancelled`
- `schedule.upcoming`

Deduplikasi memakai kombinasi penerima, objek jadwal, tipe, dan `data.event_key`, sehingga event yang sama tidak dikirim dua kali.
