# Alur Kerja Penjadwalan Asesmen

## 1. Sumber Peserta

Halaman **Peserta** pada detail jadwal menampilkan pendaftaran yang memenuhi seluruh syarat berikut:

- `registrations.status = verified`;
- skema pendaftaran sama dengan skema jadwal;
- Mitra pendaftaran sama dengan Mitra jadwal (bila jadwal memiliki Mitra);
- APL-01 berstatus `verified`;
- APL-02 berstatus `accepted`;
- pendaftaran belum menempati jadwal aktif lain.

Daftar ini dibatasi oleh `DataScope`, sehingga Admin Mitra/TUK hanya melihat pendaftaran dalam kewenangannya.

## 2. Membuat Jadwal

1. Admin LSP membuka **Jadwal Asesmen → Buat Jadwal** (`/admin/assessment-schedules/create`).
2. Pilih skema, versi skema, Mitra, lalu TUK. Pilihan TUK otomatis mengikuti Mitra terpilih.
3. Isi tanggal, waktu mulai/selesai, batas pendaftaran, kapasitas, lokasi, ruang, dan catatan.
4. Sistem memvalidasi aturan waktu, skema published, Mitra/TUK aktif, relasi Mitra-TUK, kapasitas positif, dan benturan TUK.
5. Jadwal disimpan sebagai `draft` dengan nomor `JAD-YYYYMMDD-NNNN`.

Pembuatan jadwal memakai transaksi PostgreSQL dan advisory lock per TUK+tanggal agar dua request bersamaan tidak lolos validasi benturan secara bersamaan.

## 3. Status Jadwal

| Status | Arti |
| --- | --- |
| `draft` | Jadwal baru, belum terbuka untuk peserta. |
| `open` | Jadwal dibuka untuk pendaftaran/pengelolaan peserta. |
| `full` | Kapasitas terisi penuh. |
| `confirmed` | Jadwal dikonfirmasi dan siap dilaksanakan. |
| `in_progress` | Asesmen sedang berlangsung. |
| `completed` | Asesmen selesai; peserta aktif menjadi `completed`. |
| `rescheduled` | Jadwal lama yang sudah digantikan jadwal baru. |
| `cancelled` | Jadwal dibatalkan dengan alasan. |

Nilai lama `unscheduled` dan `scheduled` tetap dikenali untuk data historis.

## 4. Mengelola Peserta

- **Tambah satuan:** tombol **Tambah** pada baris pendaftaran siap jadwal.
- **Tambah massal:** centang beberapa pendaftaran lalu **Tambah Peserta Terpilih**. Setiap peserta mendapat hasil sendiri (berhasil/gagal beserta alasan).
- **Konfirmasi peserta:** mengubah `registered` menjadi `confirmed`.
- **Batalkan peserta:** wajib alasan; status menjadi `cancelled` dan kapasitas berkurang.
- **Pindahkan peserta:** membuat baris baru pada jadwal tujuan, menandai baris asal `transferred`, dan mencatat riwayat pada kedua jadwal.

Penambahan peserta selalu mengunci baris jadwal (`lockForUpdate`) lalu menghitung ulang jumlah peserta aktif sehingga kapasitas tidak terlampaui meskipun ada request bersamaan.

## 5. Penjadwalan Ulang

1. Buka detail jadwal lalu pilih **Jadwalkan Ulang**.
2. Isi tanggal/waktu/kapasitas/lokasi baru dan alasan wajib.
3. Sistem membuat jadwal baru dengan `rescheduled_from_id` menunjuk jadwal lama.
4. Peserta aktif dipindahkan: baris lama menjadi `transferred`, baris baru berstatus `registered`.
5. Jadwal lama menjadi `rescheduled` dan tetap tersimpan sebagai riwayat.

Kapasitas jadwal baru tidak boleh lebih kecil daripada jumlah peserta aktif yang dipindahkan.

## 6. Pembatalan

Pembatalan mewajibkan alasan. Jadwal menjadi `cancelled`, seluruh peserta aktif menjadi `cancelled` dengan alasan yang sama, dan riwayat mencatat alasan tersebut. Jadwal `completed` tidak dapat dibatalkan.

## 7. Penghapusan Draf

Hanya jadwal `draft`/`unscheduled` tanpa riwayat peserta yang dapat dihapus. Jadwal yang sudah pernah memiliki peserta harus dibatalkan agar jejak tetap utuh.

## 8. Notifikasi

Notifikasi in-app dikirim saat peserta ditambahkan, dikonfirmasi, dibatalkan, jadwal berubah, jadwal dikonfirmasi, jadwal dijadwalkan ulang, jadwal dibatalkan, dan pengingat jadwal mendekati. Setiap event memakai `event_key` unik sehingga pemanggilan ulang tidak membuat notifikasi ganda. Email tidak diasumsikan terkirim; kanal default adalah `database`.

Pengingat jadwal H-1 dijalankan oleh command `app:send-schedule-reminders` yang dijadwalkan setiap pukul 08:00 melalui `routes/console.php`. Command dapat dijalankan manual:

```
php artisan app:send-schedule-reminders --days=1
```

## 9. Kesiapan Sprint 16

Tabel `schedule_assessors` dan relasi `AssessmentSchedule::assessors()` sudah tersedia. Sprint 15 belum membangun alur penugasan asesor penuh; Sprint 16 dapat menambah penugasan, konfirmasi asesor, dan validasi benturan asesor di atas struktur yang sama.
