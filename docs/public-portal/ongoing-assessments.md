# Uji Berlangsung dan Perlindungan Data Asesi

## 1. Tujuan

Halaman `/uji-berlangsung` memberi informasi publik tentang jadwal asesmen yang sedang/telah dilaksanakan tanpa membuka data pribadi asesi maupun hasil individual.

## 2. Sumber Data

Hanya jadwal yang memenuhi `AssessmentSchedule::publiclyVisible()` **dan** skemanya lolos `Scheme::published()`. Tidak ada tabel baru untuk uji berlangsung; seluruh data berasal dari jadwal internal.

## 3. Derivasi Status Kegiatan

`AssessmentSchedule::ongoingStatus()` menentukan status dengan urutan:

1. `cancelled` → **Dibatalkan**.
2. `rescheduled` → **Ditunda**.
3. `completed` → **Selesai**.
4. Tanpa `assessment_date` → **Belum dimulai**.
5. Status `in_progress`: jika waktu selesai sudah lewat → **Selesai**, selain itu → **Sedang berlangsung**.
6. Status `draft`/`unscheduled` → **Belum dimulai**.
7. Sebelum jam mulai → **Belum dimulai**.
8. Di antara jam mulai dan selesai:
   - Confirmed/Open/Full/Scheduled → **Sedang berlangsung**;
   - status lain → **Belum dimulai**.
9. Setelah jam selesai → **Selesai**.

Perhitungan memakai zona waktu `Asia/Jakarta`. Jam kosong diperlakukan `00:00` untuk mulai dan `23:59` untuk selesai.

## 4. Data yang Ditampilkan

- Nama/kode skema.
- Nama dan kota TUK.
- Nama Mitra hanya jika `show_mitra_public = true`.
- Nomor jadwal hanya jika `show_schedule_number_public = true`.
- Tanggal dan jam pelaksanaan.
- Status kegiatan (lihat bagian 3).
- Nama asesor hanya jika `show_assessor_public = true`.

## 5. Data yang Tidak Boleh Ditampilkan

- Nama asesi, NIK, email, nomor telepon, alamat, atau dokumen identitas.
- Jumlah/daftar peserta individual dan hasil asesmen per orang.
- Dokumen internal, file hasil asesmen, atau catatan asesor.
- Nama asesor yang jadwalnya tidak mengaktifkan `show_assessor_public`.

Pengujian regresi memastikan nama dan NIK asesi yang terdaftar pada jadwal tidak muncul di halaman publik.

## 6. Pengaturan Penayangan

Sakelar `public_portal_ongoing_publication` (default aktif) diatur lewat **Pengaturan Portal**:
- `1`: halaman menampilkan daftar uji berlangsung sesuai filter publik.
- `0`: halaman tetap dapat dibuka namun menampilkan pesan bahwa informasi sedang tidak ditampilkan; data jadwal tidak dirender.

## 7. Pengujian

`PublicPortalTest::test_ongoing_page_derives_statuses_from_time_and_protects_asesi_privacy` memverifikasi:
- lima status waktu/status jadwal;
- nama asesor publik tampil, asesor privat tidak;
- nama dan NIK asesi tidak tampil;
- pengaturan penayangan nonaktif menyembunyikan data.
