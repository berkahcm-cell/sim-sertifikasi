# Dokumen Kehadiran

## Daftar Hadir Asesi

Route:

- `GET /admin/administrasi-asesmen/daftar-hadir-asesi` — daftar jadwal (`admin.assessment-admin.attendance.applicant.index`)
- `GET .../{schedule}` — pratinjau HTML (`...show`)
- `GET .../{schedule}/cetak` — halaman cetak (`...print`)
- `GET .../{schedule}/pdf` — PDF privat (`...pdf`)
- `GET .../{schedule}/docx` — DOCX privat (`...docx`)

Izin: `assessment-admin.attendance.applicant.view` untuk daftar/pratinjau dan `assessment-admin.attendance.applicant.print` untuk cetak/PDF/DOCX.

Isi dokumen berasal dari peserta jadwal (`schedule_applicants`) dan catatan kehadiran (`attendance_records`). Status kehadiran ditampilkan sebagai:

| Status database | Label Indonesia |
| --- | --- |
| `present` | Hadir |
| `absent` | Tidak Hadir |
| `late` | Terlambat |
| `excused` | Izin |
| tanpa catatan kehadiran | Belum dikonfirmasi |

Kolom lain: nama asesi, nomor pendaftaran, check-in, check-out, dan catatan. Ringkasan jumlah per status ditampilkan pada dokumen.

## Daftar Hadir Asesor

Route `admin.assessment-admin.attendance.assessor.{index,show,print,pdf,docx}` dengan izin `assessment-admin.attendance.assessor.view` dan `...print`.

Daftar hanya memuat penugasan asesor berstatus valid: `accepted`, `confirmed`, `completed`. Penugasan `cancelled` atau status tidak valid tidak pernah ditampilkan. Untuk Admin TUK dibatasi jadwal pada TUK sendiri; untuk Asesor dibatasi jadwal dengan penugasan valid miliknya.

## Perilaku Cetak

- Pratinjau HTML selalu menampilkan label `DRAFT` sampai dokumen dicetak.
- Cetak HTML, PDF, dan DOCX memfinalisasi registry (nomor `DHA/KOM/...` untuk asesi, `DHT/KOM/...` untuk asesor), menambah `print_count`, dan menulis `assessment_admin_print_logs`.
- Nomor tidak berubah pada pencetakan ulang; hanya counter dan riwayat yang bertambah.
- Semua halaman memuat `DOKUMEN INTERNAL LSP KOMSINDO` dan catatan bukan dokumen resmi BNSP.
- PDF memakai header privat dan nama berkas `daftar-hadir-asesi-{nomor-jadwal}.pdf` atau `daftar-hadir-asesor-{nomor-jadwal}.pdf`; DOCX memakai nama serupa dengan ekstensi `.docx`.

## Validasi dan Keamanan

- ID jadwal lintas TUK/penugasan menghasilkan 404.
- Filter jadwal/tanggal memakai validasi terpusat; periode default dashboard juga berlaku pada daftar.
- Log cetak menyimpan `printed_by`, waktu, format, dan hash SHA-256 alamat IP/user-agent.
