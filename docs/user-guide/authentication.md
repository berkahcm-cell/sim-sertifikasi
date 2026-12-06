# Panduan Pengguna — Autentikasi dan Akun

Dokumen ini menjelaskan cara masuk, keluar, memulihkan password, mengelola profil, dan membuat pengguna pada SIM-SERTI KOMSINDO.

---

## 1. Cara Login

1. Buka alamat aplikasi, lalu pilih **Masuk**.
2. Isi **Email atau Username** dan **Password**.
3. Gunakan ikon mata untuk menampilkan atau menyembunyikan password.
4. Centang **Ingat saya** jika ingin sesi dipertahankan pada perangkat ini.
5. Klik **Masuk**.

Setelah berhasil, Anda diarahkan ke dashboard. Jika akun dinonaktifkan, sistem menampilkan pesan bahwa akun tidak aktif dan Anda tidak dapat masuk.

> Demi keamanan, pesan kesalahan login tidak membedakan antara email salah dan password salah.

Jika lupa password, klik **Lupa password?** pada halaman login.

---

## 2. Cara Logout

1. Klik nama pengguna di kanan atas navbar.
2. Pilih **Keluar**.

Sesi akan diakhiri dan Anda kembali ke halaman login. Selalu keluar setelah menggunakan komputer bersama.

---

## 3. Cara Reset Password

1. Pada halaman login, klik **Lupa password?**.
2. Masukkan email terdaftar, lalu klik **Kirim Tautan Reset**.
3. Sistem selalu menampilkan pesan generik, baik email terdaftar maupun tidak.
4. Buka email dan klik tautan reset. Tautan berlaku **60 menit** dan hanya dapat dipakai sekali.
5. Isi password baru dan konfirmasinya, lalu klik **Simpan Password Baru**.
6. Masuk kembali menggunakan password baru.

Jika email tidak diterima, periksa folder spam atau hubungi administrator. Pada lingkungan lokal dengan `MAIL_MAILER=log`, tautan reset tercatat di `storage/logs/laravel.log` dan email tidak benar-benar dikirim.

---

## 4. Cara Mengubah Profil

1. Buka menu **Profil Saya** di sidebar atau navbar.
2. Klik **Ubah Profil**.
3. Perbarui nama, email, nomor telepon, atau foto profil.
4. Klik **Simpan Profil**.

Ketentuan foto:

- Format JPG, JPEG, PNG, atau WEBP.
- Ukuran maksimal 2 MB.
- Foto disimpan privat dan hanya ditampilkan kepada pengguna yang berhak.

Jika email diubah, status verifikasi email direset sampai email baru diverifikasi. Email harus unik dan tidak boleh dipakai akun lain.

---

## 5. Cara Mengubah Password

1. Buka **Profil Saya** lalu klik **Ubah Password** (atau langsung ke bagian password pada halaman ubah profil).
2. Masukkan password saat ini.
3. Masukkan password baru dan konfirmasinya.
4. Klik **Perbarui Password**.

Password minimal 8 karakter dan harus memenuhi aturan keamanan aplikasi. Jika password lama salah, perubahan ditolak.

---

## 6. Cara Admin Membuat Pengguna

Hanya **Superadmin** dan **Admin LSP** yang dapat membuka manajemen pengguna.

1. Buka menu **Manajemen Pengguna**.
2. Klik **Tambah Pengguna**.
3. Isi nama lengkap, email, username (opsional), dan nomor telepon.
4. Pilih **Role**:
   - **Admin Mitra** wajib memilih mitra.
   - **Admin TUK** wajib memilih TUK; mitra akan mengikuti mitra TUK tersebut.
5. Masukkan password awal yang kuat dan konfirmasinya. Jangan gunakan password default yang sama untuk banyak akun.
6. Tentukan status **Akun aktif**.
7. Klik **Simpan Pengguna**.

### Mengubah dan menonaktifkan pengguna

- Gunakan **Edit** untuk mengubah data, role, mitra/TUK, atau mereset password. Perubahan role dicatat pada audit log.
- Gunakan tombol **Nonaktifkan** pada detail pengguna agar akun tidak dapat login tanpa menghapus riwayatnya.
- Pengguna tidak dapat menonaktifkan akun sendiri.
- Superadmin aktif terakhir tidak dapat dinonaktifkan atau diturunkan role-nya tanpa Superadmin pengganti.

### Melihat riwayat login

Buka detail pengguna untuk melihat maksimal 10 catatan login terbaru (waktu, status, IP, dan perangkat). Riwayat hanya dapat diakses role yang berwenang.

---

## 7. Membuat Superadmin Pertama

Jika belum ada akun sama sekali, jalankan dari server:

```bash
php artisan app:bootstrap-superadmin
```

Command akan meminta nama, email, username opsional, dan password minimal 12 karakter dengan huruf besar/kecil serta angka. Tidak ada password default yang dibuat otomatis.

Setelah akun dibuat, masuk dan gunakan menu Manajemen Pengguna untuk membuat akun lain.
