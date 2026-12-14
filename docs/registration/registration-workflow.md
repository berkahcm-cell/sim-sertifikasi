# Alur Pendaftaran Sertifikasi

Dokumen ini menjelaskan alur end-to-end pendaftaran Asesi dari pembuatan akun hingga verifikasi.

## 1. Ringkasan Alur

```text
Akun Asesi
   |
   v
Profil lengkap
   |
   v
Pilih skema terpublikasi
   |
   v
Pilih Mitra aktif -> TUK aktif milik Mitra
   |
   v
Simpan draf (tanpa nomor)
   |
   v
Konfirmasi pernyataan -> Kirim
   |
   v
Nomor dibuat + status submitted + audit + notifikasi + bukti
   |
   v
Admin: under_review -> revision -> submitted ulang -> verified
                              \-> rejected
Asesi dapat menarik pendaftaran -> withdrawn
```

## 2. Tahap 1 - Akun

1. Calon Asesi membuka `/daftar`.
2. Sistem memvalidasi email unik, NIK unik 16 digit, telepon, tanggal lahir, password kuat, dan persetujuan.
3. Sistem membuat `users` dan `applicants` dalam satu transaksi.
4. User otomatis mendapat role Asesi dan langsung login.
5. User diarahkan ke `/asesi/profil`.

Asesi lama cukup login dan menggunakan akun yang sudah ada. Sistem tidak membuat akun kedua untuk profil yang sudah tertaut.

## 3. Tahap 2 - Profil

1. Asesi melengkapi data pribadi, alamat, kontak, pendidikan, pekerjaan, instansi, dan jabatan.
2. Sistem menampilkan field yang belum lengkap.
3. Profil minimum harus lengkap sebelum pengiriman.
4. Setiap perubahan dicatat pada audit dengan NIK dimask.

## 4. Tahap 3 - Skema

1. Sistem hanya menampilkan skema dengan scope `published`.
2. Setiap kartu skema menampilkan kode, nama, deskripsi, persyaratan, jumlah unit, dan status ketersediaan.
3. Backend memvalidasi ulang bahwa `scheme_id` masih dipublikasikan saat draf disimpan dan saat dikirim.
4. Jika tersedia, ID versi skema aktif disimpan pada `scheme_version_id`.

Skema yang tidak dipublikasikan atau tidak tersedia akan ditolak, bukan hanya disembunyikan dari UI.

## 5. Tahap 4 - Mitra dan TUK

Aturan relasi:

- Satu pendaftaran terkait satu skema.
- Satu pendaftaran terkait satu Mitra.
- Satu Mitra hanya memiliki satu TUK (constraint Sprint 06-07).
- TUK yang dipilih harus milik Mitra yang dipilih.
- Mitra dan TUK harus berstatus aktif dan `is_active = true`.

Validasi dilakukan berlapis:

1. Form hanya menampilkan Mitra aktif yang memiliki TUK aktif.
2. Pilihan TUK difilter berdasarkan Mitra.
3. `RegistrationService::validateSelection()` memeriksa ulang skema, Mitra, kepemilikan TUK, dan status saat menyimpan serta mengirim.

## 6. Tahap 5 - Konfirmasi dan Draf

1. Asesi melihat ringkasan identitas, skema, Mitra, TUK, dan catatan.
2. **Simpan Draf** membuat record `registrations` dengan status `draft`, `registered_at`, `source`, `created_by`, dan `updated_by`.
3. Nomor pendaftaran belum dibuat pada tahap ini.
4. Riwayat status pertama mencatat transisi `null -> draft`.

## 7. Tahap 6 - Pengiriman

Pengiriman dilakukan dalam satu transaksi database:

1. Record dikunci dengan `lockForUpdate()`.
2. Status diperiksa: hanya `draft` atau `revision` yang dapat dikirim.
3. Profil Asesi diperiksa lengkap.
4. Skema, Mitra, dan TUK divalidasi ulang.
5. Nomor dibuat jika belum ada. Nomor lama dipertahankan saat pengiriman ulang setelah revisi.
6. Status diubah menjadi `submitted`, `submitted_at` diisi, dan `registered_at` dipastikan terisi.
7. Riwayat status, audit, dan notifikasi dibuat.
8. Asesi diarahkan ke bukti pendaftaran.

Jika terjadi konflik unique pada nomor, service mencoba ulang hingga batas `REGISTRATION_NUMBER_MAX_RETRIES` (default 5).

## 8. Tahap 7 - Verifikasi Admin

| Dari | Ke | Pelaku | Catatan |
| --- | --- | --- | --- |
| `submitted` | `under_review` | Admin LSP/Superadmin | Memulai peninjauan. |
| `submitted`/`under_review` | `revision` | Admin LSP/Superadmin | Catatan wajib. |
| `submitted`/`under_review` | `verified` | Admin LSP/Superadmin | Mengisi `verified_at` dan `verified_by`. |
| `submitted`/`under_review` | `rejected` | Admin LSP/Superadmin | Alasan wajib, status final. |
| `revision` | `submitted` | Asesi | Mengirim ulang setelah memperbaiki data. |
| `draft`/`submitted`/`under_review`/`revision` | `withdrawn` | Asesi | Alasan wajib, status final. |

Sistem tidak pernah otomatis memverifikasi pendaftaran hanya karena data lengkap.

Sejak Sprint 14, persetujuan `verified` melalui UI memakai panel **Verifikasi Administrasi** (`PATCH /pendaftaran/{registration}/administrasi`). Panel ini memeriksa identitas, APL-01, APL-02, dokumen wajib, serta kesesuaian skema/Mitra/TUK. Persetujuan hanya aktif bila seluruh checklist lengkap. Rincian ada pada [Verifikasi Administrasi Pendaftaran](administrative-verification.md).

## 9. Pemisahan Status

Status pendaftaran hanya menunjukkan siklus administrasi pendaftaran. Status ini tidak boleh dipakai untuk:

- jadwal asesmen;
- pelaksanaan asesmen;
- rekomendasi asesor;
- keputusan sertifikasi;
- penerbitan atau pencabutan sertifikat.

## 10. Isolasi Data

- Asesi: hanya pendaftaran yang applicant-nya tertaut ke user login.
- Admin Mitra: hanya `mitra_id` miliknya.
- Admin TUK: hanya `tuk_id` miliknya.
- Asesor: hanya pendaftaran yang terkait penugasan asesmen/jadwal.
- Admin LSP/Superadmin: LSP-wide.
- Direktur: LSP-wide, baca-saja.

Setiap akses detail memakai route model binding dan policy, sehingga ID yang ditebak tidak dapat membuka data di luar scope.
