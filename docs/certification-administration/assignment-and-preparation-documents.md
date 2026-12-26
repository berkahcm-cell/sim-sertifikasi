# Surat Tugas dan Dokumen Persiapan

## Surat Tugas Asesor

Route `admin.assessment-admin.assignment-letters.{index,show,print,pdf,docx}` dengan izin `assessment-admin.assignment-letter.view` dan `...print`.

Aturan:

- Hanya penugasan berstatus valid (`accepted`, `confirmed`, `completed`) yang dapat diakses dan dicetak.
- Penugasan `cancelled` ditolak 404.
- Admin TUK tidak memiliki izin surat tugas (403).
- Asesor hanya dapat melihat dan mencetak penugasan miliknya; penugasan asesor lain 404.
- Data diambil dari `schedule_assessors`, jadwal, TUK, mitra, skema, dan profil asesor.
- Nomor default surat tugas berprefix `ST/KOM/...` dan dibuat saat cetak/finalisasi.
- Halaman memuat judul `SURAT TUGAS ASESOR`, label `DOKUMEN INTERNAL LSP KOMSINDO`, dan status `DRAFT` sebelum dicetak.

## Dokumen Persiapan Asesmen

Route `admin.assessment-admin.preparation.{index,show,print,pdf,docx}` dengan izin `assessment-admin.preparation-documents.view` dan `...print`.

Dokumen persiapan terdiri dari sembilan blok (A-I) yang dihitung dari data nyata:

| Blok | Isi |
| --- | --- |
| A | Identitas jadwal dan penyelenggara: nomor jadwal, judul, skema/versi, tanggal/waktu, status, TUK, alamat, mitra, kapasitas, lokasi/ruang |
| B | Peserta dan kelengkapan administrasi |
| C | Ringkasan kelengkapan administrasi peserta |
| D | Distribusi peserta per mitra |
| E | Asesor bertugas berdasarkan penugasan valid |
| F | Unit kompetensi, elemen, dan kriteria unjuk kerja |
| G | Kesiapan TUK dan fasilitas |
| H | Instrumen asesmen aktif |
| I | Snapshot instrumen pelaksanaan |

Karakteristik:

- Hanya membaca data; tidak menulis ke tabel jadwal/peserta/asesmen.
- Penugasan asesor tidak valid dikecualikan dari blok E.
- Nomor dokumen default berprefix `PRS/KOM/...` saat dicetak/difinalisasi.
- Admin TUK hanya melihat jadwal TUK sendiri; filter `tuk_id` lintas TUK ditolak dengan error validasi.
- Pratinjau menampilkan `DRAFT`; cetak/PDF/DOCX bersifat privat dan tercatat di registry serta riwayat cetak.
