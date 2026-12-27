# Aturan Validasi Import dan Pendaftaran

## 1. Validasi Berkas Impor (Asesi & Asesor)

- Ekstensi yang diizinkan: `csv`, `txt`, `xlsx` (huruf besar/kecil diterima).
- Ukuran maksimal: `applicant_import_max_kb` / `assessor_import_max_kb` (default 5120 KB).
- Berkas harus valid diunggah, tidak kosong, dan memiliki baris header.
- CSV: dideteksi sebagai teks; pembacaan streaming per baris dengan `fgetcsv`.
- XLSX: divalidasi sebagai arsip ZIP yang berisi worksheet; dibaca streaming dengan `XMLReader`
  setelah ekstraksi sementara, sehingga berkas besar tidak dimuat utuh ke memori.
- Ekstensi tidak didukung, berkas kosong, XLSX rusak, atau ukuran berlebih ditolak dengan error
  validasi pada field `file`; tidak ada batch yang dibuat.

## 2. Pemetaan Kolom

- Header dinormalisasi (lowercase, trim, spasi/tanda baca → underscore) dan dicocokkan ke alias.
- Kolom wajib:
  - Asesi: `nik`, `name`, `email`, `phone`.
  - Asesor: `registration_number`, `name`, `email`.
- Bila kolom wajib belum terpetakan, batch disimpan berstatus `mapping` dan pemetaan manual wajib
  menyertakan seluruh kolom wajib; jika tidak, request pemetaan ditolak dengan error `mapping`.
- Indeks kolom hasil pemetaan harus berada dalam rentang header berkas.

## 3. Validasi Baris Asesi

Ringkasan pesan validasi utama:

- `NIK harus 16 digit angka.`
- `Nama lengkap wajib diisi.` / panjang maksimal 150 karakter.
- `Format email tidak valid.` / maksimal 150 karakter.
- `Nomor telepon wajib diisi.` / format nomor telepon tidak valid.
- Tanggal lahir tidak valid atau berada di masa depan.
- Jenis kelamin harus `L`/`P` (atau padanan yang dikenali).
- Jenjang pendidikan harus dikenali bila diisi (mis. SD, SMP, SMA/SMK, D1–D3, S1–S3).
- Panjang alamat/teks dibatasi sesuai kolom database.
- Duplikasi:
  - `NIK sudah terdaftar di database` (mode `add_only`, termasuk data soft-deleted).
  - `NIK duplikat di dalam berkas`
  - `Email duplikat di dalam berkas` / email sudah dipakai data atau akun lain.
  - `Email sudah digunakan akun dengan role lain` (tidak boleh mengambil alih akun role lain).
- Mode `update_limited`:
  - NIK dicocokkan ke data dalam lingkup akses; di luar lingkup ditolak.
  - Hanya `phone`, `address`, `education_level`, `occupation`, `institution_name` yang diperbarui.
  - Nilai kosong (`null`/string kosong) tidak menimpa data lama.
  - Nama, NIK, email identitas tidak diubah.
- Admin Mitra: baris baru ditolak (`Admin Mitra tidak dapat menambah asesi baru melalui impor.`);
  data di luar lingkup ditolak (`di luar lingkup mitra`).

## 4. Validasi Baris Asesor

- `Nomor identitas asesor wajib diisi.` dan unik di database serta di dalam berkas
  (`Nomor identitas asesor duplikat di dalam berkas`, `Nomor identitas asesor sudah terdaftar di database`).
- Nama dan email wajib; format email valid; email keunikan akun diperiksa.
- NIK bila diisi 16 digit angka dan unik (`NIK duplikat di dalam berkas`).
- Nomor HP bila diisi harus sesuai format 6–30 karakter angka/tanda yang diizinkan.
- `Skema sertifikasi tidak dikenal: {token}.` bila kode/nama skema tidak ada di tabel `schemes`.
- `Tanggal mulai otorisasi tidak valid (gunakan YYYY-MM-DD).`
- `Tanggal akhir otorisasi tidak valid (gunakan YYYY-MM-DD).`
- `Tanggal akhir otorisasi tidak boleh sebelum tanggal mulai.`
- `Status asesor tidak dikenal.` untuk status di luar `active`/`aktif`/`inactive`/`nonaktif`.
- `Email sudah digunakan akun dengan role lain`.
- Mode `update_limited`: hanya `email`, `phone`, `address`, `competency_field`, `notes` yang
  diperbarui; kolom kosong tidak menimpa; status lama tidak diubah.

## 5. Perilaku Import Sebagian (Partial Import)

- Setiap baris diproses dalam transaksi database sendiri sehingga kegagalan satu baris tidak
  membatalkan baris lain.
- Baris error/skip dicatat pada `errors` JSON dengan nomor baris dan daftar pesan.
- Ringkasan batch menghitung `total_rows`, `imported_rows`, `updated_rows`, `skipped_rows`,
  `error_rows`, serta `valid_rows`/`invalid_rows`.
- Pelanggaran constraint database (mis. balapan data unik) ditangkap per baris dan dilaporkan
  sebagai baris dilewati dengan pesan yang dapat dibaca.
- Bila berkas hilang saat pemrosesan, batch ditandai `failed` dengan pesan error.
- Konfirmasi ulang batch yang sudah selesai/queued bersifat idempoten (tidak memproses ganda).

## 6. Validasi Pendaftaran Akun dan Aktivasi

- NIK harus 16 digit; email valid; password minimal 8 karakter dengan huruf dan angka serta
  konfirmasi; umur/tanggal lahir sebelum hari ini; `terms` wajib disetujui; honeypot `website`
  harus kosong.
- Duplikat NIK/email terhadap `users`, `applicants` (termasuk soft-deleted), dan permintaan
  pending yang belum kedaluwarsa ditolak.
- Tautan verifikasi wajib memiliki signature valid dan belum melewati `expires_at`.
- Token aktivasi harus ada, belum kedaluwarsa, belum digunakan, dan akun target belum memiliki role
  lain.
