# Panduan Pengelolaan Role dan Permission

Panduan ini ditujukan untuk Superadmin dan Admin LSP yang mengelola akses pengguna SIM-SERTI KOMSINDO. Seluruh perubahan berlaku langsung setelah disimpan dan tercatat pada audit log.

## 1. Siapa yang Boleh Melakukan Apa

| Tindakan | Superadmin | Admin LSP | Role lain |
| --- | :---: | :---: | :---: |
| Melihat daftar role | ✓ | ✓ | — |
| Melihat detail role | ✓ | ✓ | — |
| Melihat katalog permission | ✓ | ✓ | — |
| Menambah role | ✓ | — | — |
| Mengubah nama role | ✓ | — | — |
| Mengubah permission role | ✓ | — | — |
| Menghapus role kustom | ✓ | — | — |
| Memberikan role ke pengguna | ✓ | ✓ (kecuali Superadmin) | — |

Jika tombol tidak terlihat, berarti akun Anda tidak memiliki permission terkait. Ini bukan satu-satunya pengaman: backend tetap menolak akses dengan **403** apabila URL dibuka langsung.

## 2. Membuka Halaman Role

1. Masuk sebagai Superadmin atau Admin LSP.
2. Pada sidebar, pilih **Role**.
3. Halaman `/roles` menampilkan:
   - nama role dan slug;
   - guard (`web`);
   - jumlah permission;
   - jumlah pengguna;
   - penanda **Role inti** atau **Kustom**.

Gunakan kolom pencarian untuk menemukan role tertentu.

## 3. Melihat Detail Role

Klik nama role atau ikon mata. Halaman `/roles/{role}` menampilkan:

- ringkasan role;
- daftar permission per modul (centang hijau = dimiliki);
- daftar pengguna yang memakai role tersebut.

Role inti diberi penanda dan tidak memiliki tombol hapus.

## 4. Menambah Role Kustom

Hanya Superadmin yang dapat menambah role.

1. Buka `/roles`.
2. Klik **Tambah Role**.
3. Isi nama role dengan huruf kecil, angka, dan garis bawah. Contoh: `koordinator_asesmen`.
4. Klik **Simpan Role**.
5. Buka role yang baru dibuat, lalu klik **Atur Permission**.

Role baru tidak otomatis memiliki permission. Tanpa permission, pengguna dengan role tersebut tidak dapat membuka halaman internal mana pun.

> Role kustom tidak memiliki perilaku data scope otomatis. Data scope mitra/TUK/asesor/asesi hanya berlaku untuk role inti. Berikan permission role kustom secara hati-hati.

## 5. Mengubah Nama Role

1. Buka detail role.
2. Klik **Edit Role**.
3. Ubah nama, lalu simpan.

Nama role inti dikunci dan tidak dapat diubah. Jika memerlukan variasi kewenangan, buat role kustom baru.

## 6. Mengatur Permission Role

1. Buka detail role.
2. Klik **Atur Permission**.
3. Permission dikelompokkan per modul, misalnya Dashboard, Pengguna, Pendaftaran, Sertifikat.
4. Centang permission yang diinginkan.
5. Gunakan **Pilih modul** untuk memilih seluruh permission dalam satu modul.
6. Gunakan **Pilih semua** atau **Kosongkan** untuk tindakan cepat.
7. Klik **Simpan Permission**.

Hal yang perlu diketahui:

- Perubahan langsung memengaruhi otorisasi backend dan sidebar.
- Role **Superadmin** selalu memiliki seluruh permission. Halaman hanya menampilkan daftar untuk transparansi; checkbox dinonaktifkan.
- Menghapus permission dari role dapat membuat pengguna kehilangan akses ke halaman tertentu.
- Setiap perubahan dicatat pada audit log dengan action `role.permissions.updated`.

## 7. Menghapus Role

Hanya role kustom yang dapat dihapus.

Role tidak dapat dihapus apabila:

- termasuk salah satu dari tujuh role inti;
- masih dipakai oleh satu atau lebih pengguna.

Untuk role yang masih dipakai, pindahkan pengguna ke role lain terlebih dahulu melalui menu **Pengguna**.

## 8. Melihat Katalog Permission

Buka **Permission** pada sidebar atau `/permissions`.

Fitur:

- pencarian nama permission;
- filter per modul;
- keterangan singkat setiap permission;
- jumlah role yang memakai permission tersebut.

Permission inti tidak dapat dihapus dari antarmuka. Katalog bersumber dari `App\Support\Rbac\PermissionCatalog`.

## 9. Memberikan Role kepada Pengguna

1. Buka menu **Pengguna**.
2. Pilih pengguna, lalu **Edit Pengguna**.
3. Pilih role pada dropdown.
4. Lengkapi organisasi:
   - **Admin Mitra** wajib memiliki mitra.
   - **Admin TUK** wajib memiliki TUK.
   - TUK harus berada di bawah mitra yang dipilih.
5. Simpan.

Aturan keamanan:

- Hanya pengguna dengan `users.assign_role` yang dapat mengubah role.
- Hanya Superadmin yang dapat memberikan role Superadmin.
- Admin LSP tidak dapat mengubah atau menonaktifkan akun Superadmin.
- Pengguna tidak dapat menonaktifkan akun sendiri.
- Superadmin aktif terakhir tidak dapat diturunkan role atau dinonaktifkan tanpa pengganti yang aman.

## 10. Audit Log

Perubahan berikut tercatat pada tabel `audit_logs`:

- pembuatan role;
- perubahan nama role;
- perubahan permission role;
- penghapusan role;
- pembuatan/perubahan pengguna dan role pengguna;
- aktivasi/nonaktivasi akun.

Nilai sensitif seperti password dan token tidak pernah dicatat. Audit log bersifat append-only dan tidak dapat diubah atau dihapus melalui aplikasi.

## 11. Sidebar dan Hak Akses

Sidebar dibangun dari permission pengguna:

- **Pengguna** muncul dengan `users.view`.
- **Role** muncul dengan `roles.view`.
- **Permission** muncul dengan `permissions.view`.
- Menu operasional mengikuti permission modul masing-masing.
- Label dashboard berubah sesuai role (Dashboard Mitra, Dashboard TUK, Dashboard Asesor, Dashboard Asesi, Dashboard Eksekutif).

Menyembunyikan tombol bukan pengaman utama. Setiap route tetap memeriksa permission dan policy di backend.

## 12. Masalah Umum

### Tombol Role/Permission tidak terlihat

Akun Anda tidak memiliki `roles.view`/`permissions.view`. Hubungi Superadmin.

### Muncul 403 saat membuka halaman

Permission akun tidak mencukupi, atau Anda mencoba mengakses data organisasi lain. Ini adalah perilaku yang benar.

### Perubahan permission belum terasa

Muat ulang halaman. Sistem membersihkan cache permission setiap kali role disimpan. Jika masih bermasalah, keluar dan masuk kembali.

### Role tidak bisa dihapus

Role inti dilindungi, atau role masih dipakai pengguna. Pindahkan pengguna terlebih dahulu.

### Tidak bisa menyimpan Admin Mitra/Admin TUK

Pastikan mitra/TUK dipilih dan TUK berada di bawah mitra yang sama.

## 13. Ringkasan Alur Aman

1. Tentukan kebutuhan akses berdasarkan tugas.
2. Buat role kustom atau gunakan role inti.
3. Berikan permission minimum yang diperlukan.
4. Hubungkan pengguna dengan role dan organisasi yang valid.
5. Uji dengan akun tersebut: buka menu yang seharusnya tersedia dan pastikan data organisasi lain tidak terlihat.
6. Periksa audit log setelah perubahan penting.
