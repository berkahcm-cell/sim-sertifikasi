# Manajemen Pendaftaran Asesi

Dokumen ini menjelaskan pengelolaan pendaftaran sertifikasi pada Sprint 11, termasuk akses per role, alur halaman, pencarian, filter, dan batas kewenangan.

## 1. Ruang Lingkup

Sprint 11 mencakup:

- registrasi akun Asesi;
- pengisian dan pembaruan profil Asesi;
- pembuatan draf pendaftaran;
- pemilihan skema, Mitra, dan TUK;
- pengiriman pendaftaran dan pembuatan nomor;
- pengelolaan status oleh admin yang berwenang;
- riwayat status, bukti pendaftaran, dan dashboard.

Sprint 11 tidak mencakup formulir APL-01/APL-02, penjadwalan, asesmen, keputusan sertifikasi, atau sertifikat.

## 2. Akses per Role

| Role | Lihat | Buat/ubah pendaftaran | Verifikasi/ubah status | Catatan |
| --- | --- | --- | --- | --- |
| Superadmin | Semua | Ya | Ya | Akses penuh sesuai kebijakan. |
| Admin LSP | Semua | Ya | Ya | Mengelola dan memverifikasi pendaftaran LSP-wide. |
| Direktur | Semua | Tidak | Tidak | Baca-saja untuk informasi dan laporan. |
| Admin Mitra | Mitra sendiri | Tidak pada Sprint 11 | Tidak | Daftar dan detail dibatasi `mitra_id`. |
| Admin TUK | TUK sendiri | Tidak | Tidak | Daftar dan detail dibatasi `tuk_id`. |
| Asesor | Pendaftaran yang terkait penugasan | Tidak | Tidak | Tidak boleh mengubah data pendaftaran. |
| Asesi | Milik sendiri | Ya (draf/revisi) | Tidak | Hanya pendaftaran milik akun sendiri. |

Pembatasan diterapkan di backend melalui `RegistrationPolicy` dan `DataScope`, bukan hanya dengan menyembunyikan menu.

## 3. Halaman Asesi

### 3.1 Registrasi akun

- URL: `/daftar`
- Field: nama lengkap, username opsional, email, telepon/WhatsApp, NIK, tempat/tanggal lahir, jenis kelamin, password, dan persetujuan pernyataan data benar.
- Email dan NIK harus unik.
- Setelah berhasil, akun langsung login dan diarahkan ke halaman profil.
- Route dilindungi rate limiting 6 permintaan per menit per IP.

### 3.2 Profil Asesi

- URL: `/asesi/profil`
- Menampilkan peringatan field yang belum lengkap.
- NIK ditampilkan penuh hanya kepada pemilik akun pada form; daftar dan audit memakai masking.
- Data profil minimum harus lengkap sebelum pendaftaran dapat dikirim.

### 3.3 Pendaftaran saya

- URL: `/asesi/pendaftaran`
- Menampilkan nomor (atau "Belum bernomor"), skema, Mitra/TUK, tanggal, status, dan aksi.
- Aksi tersedia: detail, ubah (status draf/revisi), cetak bukti (setelah bernomor), dan pendaftaran baru.
- Pagination 10 data per halaman.

### 3.4 Form pendaftaran

- URL: `/asesi/pendaftaran/baru` dan `/asesi/pendaftaran/{id}/edit`
- Memilih skema yang dipublikasikan, lalu Mitra aktif yang memiliki TUK aktif.
- Pilihan TUK mengikuti Mitra yang dipilih; satu Mitra hanya memiliki satu TUK.
- Tombol **Simpan Draf** menyimpan tanpa nomor pendaftaran.

### 3.5 Detail, pengiriman, dan penarikan

- Detail menampilkan ringkasan, unit kompetensi skema, riwayat status, dan tindak lanjut.
- Pengiriman memerlukan pernyataan kebenaran data, membuat nomor, mengisi `submitted_at`, mengubah status menjadi `submitted`, mencatat audit dan notifikasi.
- Penarikan memerlukan alasan dan menghasilkan status `withdrawn`.
- Setelah dikirim, data terkunci kecuali admin meminta revisi.

### 3.6 Bukti pendaftaran

- URL: `/asesi/pendaftaran/{id}/bukti`
- Hanya tersedia setelah nomor pendaftaran dibuat.
- Menampilkan identitas (NIK dimask), skema, Mitra, TUK, status, sumber, dan waktu pengiriman.
- Dapat dicetak melalui browser.

## 4. Halaman Admin

### 4.1 Daftar pendaftaran

- URL: `/pendaftaran`
- Pencarian: nomor pendaftaran atau nama asesi.
- Filter: status, skema, Mitra, TUK, tanggal mulai, dan tanggal akhir.
- Pagination 15 data per halaman dan mempertahankan query filter.
- Query selalu dimulai dari `DataScope::registrations()` sehingga Admin Mitra/TUK tidak dapat melihat data di luar kewenangannya.

### 4.2 Detail dan pengelolaan status

- URL: `/pendaftaran/{id}`
- Menampilkan data asesi, skema/versi, Mitra/TUK, sumber, tanggal, verifikator, catatan revisi/penolakan, dan riwayat status.
- Form transisi status hanya muncul untuk pengguna dengan izin `registrations.verify` dan lolos `RegistrationPolicy::verify`.
- Transisi yang tersedia mengikuti `RegistrationStatus::allowedTransitions()`.
- Catatan wajib untuk revisi, penolakan, dan penarikan.
- Status final tidak memiliki transisi lanjutan.

## 5. Pencarian dan Filter

| Filter | Perilaku |
| --- | --- |
| `search` | Mencari nomor pendaftaran atau nama asesi (case-insensitive PostgreSQL). |
| `status` | Nilai enum status pendaftaran. |
| `scheme_id` | Skema yang sesuai. |
| `mitra_id` | Mitra dalam scope pengguna. |
| `tuk_id` | TUK dalam scope pengguna. |
| `date_from` | Tanggal daftar minimal. |
| `date_to` | Tanggal daftar maksimal, tidak boleh sebelum `date_from`. |

Seluruh parameter divalidasi; ID di luar scope tidak memperluas hasil karena scope diterapkan lebih dahulu.

## 6. Notifikasi Internal

Notifikasi disimpan pada tabel `notifications` dengan channel `database`:

- `registration.submitted`
- `registration.under_review`
- `registration.revision`
- `registration.verified`
- `registration.rejected`
- `registration.withdrawn`

Notifikasi tidak memuat NIK atau data pribadi lengkap. Email tidak diklaim terkirim karena konfigurasi mail belum diaktifkan.

## 7. Audit

Audit dicatat untuk:

- pembuatan akun Asesi;
- pembaruan profil;
- pembuatan dan pembaruan draf;
- pengiriman pendaftaran;
- perubahan status;
- penarikan pendaftaran.

NIK pada audit selalu dimask. Perubahan status juga dicatat pada `registration_status_histories` agar riwayat dapat ditampilkan tanpa bergantung pada audit global.
