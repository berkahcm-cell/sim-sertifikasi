# Profil Asesi

Dokumen ini menjelaskan data profil Asesi, kelengkapan minimum, pembaruan, dan perlindungan data pribadi.

## 1. Tujuan

Profil Asesi menjadi sumber identitas dan kontak yang digunakan pada pendaftaran sertifikasi. Profil tertaut satu-ke-satu dengan akun pengguna.

## 2. Struktur Data

Profil disimpan pada tabel `applicants`:

| Kelompok | Field |
| --- | --- |
| Identitas | `name`, `nik`, `gender`, `birth_place`, `birth_date` |
| Alamat | `address`, `province`, `city`, `district`, `village`, `postal_code` |
| Kontak | `phone`, `email` |
| Pendidikan/pekerjaan | `education_level`, `occupation`, `institution_name`, `position` |
| Tambahan | `photo_path`, `notes` |
| Akun | `user_id` (unik) |
| Status | `status`, `is_active` |

## 3. Akun dan Profil

Saat registrasi akun:

1. `users` dan `applicants` dibuat dalam satu transaksi.
2. `applicants.user_id` diisi dengan user baru.
3. Nama, email, dan telepon disalin ke profil.
4. User mendapat role Asesi.
5. Profil tidak dapat tertaut ke akun lain karena `user_id` unik.

Jika Asesi sudah memiliki akun dan profil, sistem tidak membuat akun baru. Halaman profil memakai `firstOrCreate` berdasarkan `user_id` untuk akun lama yang belum memiliki profil.

## 4. Field Wajib untuk Mengirim Pendaftaran

`Applicant::requiredProfileFields()`:

- nama lengkap;
- NIK;
- tempat lahir;
- tanggal lahir;
- jenis kelamin;
- alamat;
- provinsi;
- kabupaten/kota;
- kecamatan;
- kelurahan/desa;
- telepon/WhatsApp;
- email;
- pendidikan terakhir.

Kode pos, pekerjaan, instansi, jabatan, foto, dan catatan bersifat opsional.

`missingProfileFields()` mengembalikan label field yang kosong. Halaman profil dan form pendaftaran menampilkan daftar tersebut. `isProfileComplete()` dipakai sebelum pengiriman; jika belum lengkap, pengiriman ditolak dengan pesan yang menyebut field kurang.

## 5. Validasi

| Field | Aturan |
| --- | --- |
| `name` | Wajib, maksimal 150 karakter. |
| `nik` | Wajib, tepat 16 digit, unik pada `applicants`. |
| `birth_place` | Wajib, maksimal 100 karakter. |
| `birth_date` | Wajib, tanggal valid, sebelum hari ini. |
| `gender` | Wajib, `L` atau `P`. |
| `address` | Wajib, maksimal 500 karakter. |
| `province`, `city`, `district`, `village` | Wajib, maksimal 100 karakter. |
| `postal_code` | Opsional, 5 digit. |
| `phone` | Wajib, 8-30 karakter angka/spasi/tanda hubung/tanda plus. |
| `email` | Wajib, format email, maksimal 150 karakter, unik pada `applicants`. |
| `education_level` | Wajib, salah satu kode pada konfigurasi. |
| `occupation`, `institution_name`, `position` | Opsional dengan batas panjang. |
| `notes` | Opsional, maksimal 2.000 karakter. |

## 6. Pembaruan Profil

- Asesi hanya dapat memperbarui profilnya sendiri.
- Route `/asesi/profil` memakai middleware `role:asesi` dan `ApplicantPolicy::update`.
- Perubahan disimpan dalam transaksi dan dicatat pada audit.
- Nama dan telepon pada akun login ikut diselaraskan bila yang mengubah adalah pemilik akun.
- Email login tidak berubah otomatis ketika email profil diubah; perubahan email login memerlukan prosedur admin.

## 7. Perlindungan NIK dan Data Pribadi

- NIK dimask dengan pola `************0001` (hanya empat digit terakhir terlihat).
- Daftar pendaftaran, bukti, dan audit memakai NIK mask.
- Hanya Superadmin dan Admin LSP yang dapat melihat NIK penuh melalui `nikFor(User)`.
- Log audit tidak menyimpan NIK penuh.
- Notifikasi tidak memuat NIK atau data pribadi lengkap.
- Foto profil, bila ditambahkan pada sprint berikutnya, harus disimpan pada storage privat.

## 8. Relasi ke Pendaftaran

- Satu Asesi dapat memiliki banyak pendaftaran.
- Setiap pendaftaran merujuk satu `applicant_id`.
- Perubahan profil tidak mengubah nomor pendaftaran atau data historis pendaftaran yang sudah dikirim.
- Data identitas pada bukti pendaftaran dibaca dari profil saat ini; karena itu perubahan besar setelah verifikasi harus mengikuti SOP LSP.

## 9. Pengujian

Test profil mencakup:

- registrasi akun dan login otomatis;
- penolakan email/NIK duplikat;
- password policy dan pernyataan data benar;
- login dengan kredensial baru;
- pembaruan profil sendiri;
- masking NIK pada audit;
- penolakan role non-Asesi membuka halaman profil.
