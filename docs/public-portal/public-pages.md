# Halaman Publik Portal

Semua halaman di bawah ini dapat diakses tanpa login. Data diambil langsung dari database aplikasi dan hanya bagian yang layak publik yang ditampilkan.

## 1. Beranda (`/`)

- Menampilkan identitas aplikasi/LSP dan logo (bila diatur).
- Statistik aktual:
  - `active_schemes`: jumlah skema dengan scope `published()`.
  - `published_schedules`: jumlah jadwal publik mendatang yang tidak dibatalkan.
  - `ongoing_assessments`: jumlah jadwal publik yang sedang berlangsung menurut `ongoingStatus()`.
- Menampilkan banner aktif, skema unggulan, jadwal uji mendatang, pengumuman aktif, dan panduan populer.
- Banner, pengumuman, dan panduan mengikuti aturan publikasi/waktu tayang masing-masing.
- Pengguna yang sudah login diarahkan ke dashboard.

## 2. Profil LSP (`/profil-lsp`)

- Menampilkan identitas LSP (nama, alamat, kontak, email, situs) dari pengaturan yang tersedia.
- Menampilkan ringkasan statistik aktual skema, jadwal, panduan, dan FAQ.
- Tidak menampilkan skema draft atau data internal.

## 3. Skema Sertifikasi (`/skema-sertifikasi`)

### Daftar skema
- Hanya skema yang lolos `Scheme::published()`: status Active, `is_active = true`, `published_at` terisi, dan belum melewati `effective_until`.
- Pencarian berdasarkan nama/kode (`search`), filter jenis/kategori (`type`), dan pagination 9 item per halaman.
- Pilihan filter kategori dibentuk dari jenis skema publik yang tersedia.

### Detail skema (`/skema-sertifikasi/{id}`)
- Menampilkan kode, nama, deskripsi, persyaratan umum, serta unit kompetensi aktif.
- Elemen kompetensi dan Kriteria Unjuk Kerja (KUK) tampil untuk unit aktif.
- Persyaratan dokumen APL01 hanya yang aktif.
- Biaya sertifikasi hanya yang memenuhi: `is_public = true`, status aktif, dan berlaku pada tanggal hari ini.
- Mitra hanya ditampilkan dari jadwal publik yang mengaktifkan `show_mitra_public`; TUK dari jadwal publik.
- Tautan pendaftaran mengarah ke `/register/asesi` hanya bila `public_portal_registration_enabled` aktif.
- Skema non-publik/draft/kedaluwarsa mengembalikan 404.

## 4. Jadwal Uji (`/jadwal-uji`)

- Menampilkan kalender bulanan dan daftar jadwal.
- Filter: `month` (format `YYYY-MM`), `scheme_id`, `tuk_id`, dan `date` (format `YYYY-MM-DD`).
- Hanya jadwal yang `publiclyVisible()` dan skemanya lolos scope publik.
- Status pendaftaran publik yang ditampilkan:
  - **Akan dibuka**: jadwal Draft/Unscheduled yang telah disetujui tampil publik.
  - **Pendaftaran dibuka**: status Open/Scheduled dan batas pendaftaran belum lewat.
  - **Kuota penuh**: status Full atau jumlah peserta mencapai kapasitas.
  - **Pendaftaran ditutup**: status Completed atau batas pendaftaran sudah lewat.
  - **Dijadwalkan**: Confirmed/InProgress/Rescheduled.
  - **Dibatalkan**: status Cancelled.
- Detail jadwal (`/jadwal-uji/{id}`) hanya untuk jadwal publik; menampilkan skema, TUK, mitra/nomor jadwal/asesor sesuai flag tampilan, waktu, kuota, dan batas pendaftaran.
- Tautan pendaftaran hanya muncul bila pendaftaran dibuka dan pengaturan pendaftaran portal aktif.

## 5. Uji Berlangsung (`/uji-berlangsung`)

- Menampilkan jadwal publik beserta status kegiatan: **Belum dimulai**, **Sedang berlangsung**, **Selesai**, **Ditunda**, **Dibatalkan**.
- Status diturunkan dari status jadwal dan tanggal/jam aktual `Asia/Jakarta`.
- Nama asesor hanya tampil bila `show_assessor_public = true` pada jadwal.
- Tidak menampilkan nama, NIK, kontak, atau hasil individual asesi.
- Dapat dinonaktifkan melalui pengaturan `public_portal_ongoing_publication`; bila nonaktif halaman menampilkan pemberitahuan bahwa informasi sedang tidak ditampilkan.

## 6. Panduan Asesi (`/panduan-asesi`)

- Daftar panduan publik dengan pencarian judul/ringkasan/isi dan filter kategori.
- Detail panduan menampilkan ringkasan, daftar isi otomatis dari heading, konten tersanitasi, video (bila ada), dan tautan unduh PDF (bila ada).
- FAQ publik tampil di halaman panduan dan dapat dicari.
- Konten draft/terjadwal/belum terbit mengembalikan 404, termasuk unduhan PDF.

## 7. Pengumuman (`/pengumuman`)

- Daftar pengumuman yang sudah terbit dan belum kedaluwarsa, diurutkan berdasarkan unggulan lalu tanggal terbit.
- Detail pengumuman memakai slug; pengumuman draft/terjadwal/kedaluwarsa tidak dapat diakses (404).

## 8. Cek Sertifikat (`/cek-sertifikat`)

- Form verifikasi nomor sertifikat dan halaman hasil ringkas.
- Mendukung pemindaian QR melalui kamera perangkat pada halaman `/cek-sertifikat` (header `Permissions-Policy: camera=(self)` hanya pada path ini).
- Token QR diarahkan ke `/cek-sertifikat/{token}` dan memakai layanan verifikasi yang sama dengan `/verify`.
- Detail status dan keamanan ada di [certificate-verification.md](certificate-verification.md).

## 9. Registrasi Asesi (`/register/asesi`)

- Tetap dimiliki modul Sprint 21A. Portal tidak membuat akun atau pendaftaran sertifikasi baru; seluruh tombol pendaftaran hanya menautkan ke route `register.asesi.form`.
