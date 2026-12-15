# Kapasitas dan Deteksi Benturan

## Aturan Kapasitas

- `participant_capacity` wajib bilangan bulat positif (minimal 1, maksimal 500 pada form).
- `participant_count` dihitung dari peserta yang menempati kapasitas.
- Status peserta yang menempati kapasitas: `registered`, `confirmed`, dan nilai historis `scheduled`, `attended`, `absent`.
- Status `cancelled`, `transferred`, dan `completed` tidak menempati kapasitas.
- Kapasitas tidak boleh diperkecil di bawah jumlah peserta aktif saat ini.
- Jadwal otomatis menjadi `full` ketika jumlah peserta aktif mencapai kapasitas, dan kembali `open` ketika peserta aktif berkurang.

## Pencegahan Overbooking

Penambahan peserta berjalan dalam transaksi database:

1. Baris `assessment_schedules` dikunci dengan `lockForUpdate()`.
2. Daftar peserta aktif dihitung ulang di dalam transaksi.
3. Bila jumlah aktif sudah mencapai kapasitas, permintaan ditolak.
4. Unique partial index `schedule_applicants_one_active_registration` mencegah satu pendaftaran menempati dua jadwal aktif.

Dengan kombinasi tersebut, dua request yang datang bersamaan tidak dapat melampaui kapasitas.

## Aturan Waktu

- Tanggal asesmen tidak boleh di masa lalu.
- `end_time` harus lebih besar daripada `start_time`.
- `registration_deadline` tidak boleh melewati tanggal asesmen.
- Form memakai format `H:i`; service menormalkan ke `H:i:s`.

## Deteksi Benturan TUK

Dua jadwal pada TUK dan tanggal yang sama dianggap bentrok bila interval waktunya beririsan:

```
start_a < end_b DAN end_a > start_b
```

Jadwal yang bersentuhan tepat di batas (misalnya 08:00–10:00 dan 10:00–12:00) **tidak** dianggap bentrok. Jadwal berstatus `completed`, `rescheduled`, dan `cancelled` tidak dihitung sebagai benturan aktif.

Validasi benturan dijalankan dua kali saat membuat jadwal: sebelum dan sesudah advisory lock. Advisory lock PostgreSQL per kombinasi TUK+tanggal menutup celah race condition antar-request.

## Benturan Peserta

Peserta tidak boleh memiliki dua keikutsertaan aktif pada jadwal berbeda. Pemeriksaan memakai status peserta yang menempati kapasitas dan status jadwal aktif. Unique partial index menjadi pengaman terakhir di level database.

## Batasan

- Kapasitas bersifat per jadwal, belum per ruang atau per sesi.
- Benturan yang dideteksi adalah benturan TUK, belum benturan asesor (disiapkan untuk Sprint 16).
- Zona waktu aplikasi mengikuti `Asia/Jakarta`.
