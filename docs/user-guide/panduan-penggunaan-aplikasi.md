# Panduan Penggunaan Aplikasi SIM-SERTI KOMSINDO

Panduan ini menjelaskan cara menggunakan aplikasi SIM-SERTI KOMSINDO untuk mengelola proses sertifikasi kompetensi, mulai dari persiapan master data, pendaftaran Asesi, pelaksanaan asesmen, keputusan sertifikasi, penerbitan sertifikat, pembayaran, laporan, hingga Backup & Restore.

Panduan ditujukan untuk seluruh pengguna aplikasi:

- Superadmin
- Admin LSP
- Direktur
- Admin Mitra
- Admin TUK
- Asesor
- Asesi

> Catatan: tampilan menu dan tombol dapat berbeda sesuai role dan permission akun. Jika menu tidak terlihat, akun tersebut tidak memiliki hak akses atau data berada di luar cakupannya.

---

## Daftar Isi

1. [Memulai Aplikasi](#1-memulai-aplikasi)
2. [Mengenal Tampilan Utama](#2-mengenal-tampilan-utama)
3. [Role dan Tugas Utama](#3-role-dan-tugas-utama)
4. [Alur Utama Sertifikasi](#4-alur-utama-sertifikasi)
5. [Panduan Fitur per Modul](#5-panduan-fitur-per-modul)
6. [Panduan Berdasarkan Role](#6-panduan-berdasarkan-role)
7. [Notifikasi dan Profil](#7-notifikasi-dan-profil)
8. [Keamanan Akun dan Data](#8-keamanan-akun-dan-data)
9. [Pertanyaan yang Sering Diajukan](#9-pertanyaan-yang-sering-diajukan)
10. [Bantuan dan Troubleshooting](#10-bantuan-dan-troubleshooting)

---

## 1. Memulai Aplikasi

### 1.1 Membuka Aplikasi

1. Buka alamat aplikasi pada browser, misalnya `http://localhost:8080` untuk Docker atau `http://127.0.0.1:8000` untuk instalasi lokal.
2. Halaman utama menampilkan **Portal Informasi Publik** LSP Komsindo.
3. Untuk masuk ke area internal, klik tombol **Masuk** atau buka `/login`.

### 1.2 Login

1. Isi **Email atau Username**.
2. Isi **Password**.
3. Gunakan ikon mata untuk menampilkan atau menyembunyikan password.
4. Centang **Ingat saya** bila ingin sesi dipertahankan pada perangkat pribadi.
5. Klik **Masuk**.

Setelah berhasil login, Anda diarahkan ke `/dashboard` sesuai role akun.

Jika akun dinonaktifkan, sistem akan menolak login. Demi keamanan, pesan kesalahan tidak membedakan antara email salah dan password salah.

### 1.3 Lupa Password

1. Klik **Lupa password?** pada halaman login.
2. Masukkan email akun.
3. Periksa email untuk tautan reset password.
4. Buka tautan tersebut, isi password baru, lalu simpan.

Jika email tidak masuk pada lingkungan lokal, periksa `storage/logs/laravel.log` karena pengiriman email lokal dapat memakai `MAIL_MAILER=log`.

### 1.4 Logout

1. Klik nama pengguna di kanan atas.
2. Pilih **Keluar**.

Selalu logout setelah menggunakan komputer bersama.

### 1.5 Aktivasi Akun

Akun yang dibuat melalui undangan atau import dapat menerima tautan aktivasi. Buka tautan aktivasi, tentukan password, lalu login seperti biasa.

---

## 2. Mengenal Tampilan Utama

### 2.1 Dashboard

Dashboard menampilkan ringkasan sesuai role:

- Kartu statistik (KPI)
- Grafik tren dan distribusi
- Tabel aktivitas terbaru
- Jadwal terdekat atau data penting lain sesuai role
- **Navigasi Cepat** ke modul yang tersedia

Gunakan filter tanggal untuk mengubah rentang data: hari ini, 7 hari, 30 hari, bulan ini, tahun ini, atau rentang khusus.

### 2.2 Sidebar dan Menu Modul

Sidebar berisi menu yang dikelompokkan berdasarkan fungsi, misalnya:

- Dashboard
- Master Data
- Pendaftaran dan Asesmen
- Keputusan dan Sertifikat
- Pembayaran
- Laporan dan Rekapitulasi
- Portal Publik
- WhatsApp dan Progress
- Administrasi Sistem
- Pengaturan Aplikasi

Menu yang tidak sesuai permission tidak ditampilkan.

### 2.3 Navigasi Cepat

Bagian **Navigasi Cepat** pada dashboard berisi tautan langsung ke modul yang tersedia untuk role Anda. Tautan hanya muncul jika modul tersedia dan akun memiliki akses.

### 2.4 Pencarian Modul Dashboard

Gunakan pencarian modul pada dashboard untuk menemukan halaman atau modul dengan cepat. Hasil pencarian tetap mengikuti permission akun.

### 2.5 Notifikasi

Ikon notifikasi di navbar menampilkan pemberitahuan terkait aktivitas, jadwal, pembayaran, atau proses sertifikasi. Klik notifikasi untuk membuka detailnya.

---

## 3. Role dan Tugas Utama

| Role | Tugas utama |
| --- | --- |
| **Superadmin** | Mengelola seluruh sistem: pengguna, role/permission, pengaturan aplikasi, Backup & Restore, serta seluruh data operasional. |
| **Admin LSP** | Menjalankan operasional LSP: master data, pendaftaran, verifikasi, jadwal, penugasan, asesmen, keputusan, sertifikat, pembayaran, laporan, portal publik, dan WhatsApp. |
| **Direktur** | Memantau data, laporan, dan ringkasan sesuai permission; akses bersifat monitoring/baca. |
| **Admin Mitra** | Mengelola data Mitra dan TUK dalam cakupan mitranya, serta memantau pendaftaran/jadwal sesuai cakupan. |
| **Admin TUK** | Mengelola TUK, fasilitas, dokumen, dan memantau jadwal/asesmen dalam cakupan TUK-nya. |
| **Asesor** | Menerima penugasan, melaksanakan asesmen, mengisi instrumen, menilai K/BK, dan mengirim rekomendasi untuk asesi yang ditugaskan. |
| **Asesi** | Mendaftar, melengkapi profil, mengisi APL-01/APL-02, melihat jadwal, membayar invoice, dan melihat sertifikat miliknya. |

Data antar role dibatasi sesuai cakupan. Admin Mitra hanya melihat data mitranya, Admin TUK hanya data TUK-nya, Asesor hanya penugasannya, dan Asesi hanya data miliknya sendiri.

---

## 4. Alur Utama Sertifikasi

Berikut urutan proses sertifikasi dari awal sampai sertifikat terbit.

### 4.1 Menyiapkan Master Data

Dilakukan oleh Admin LSP/Superadmin:

1. Buat data **Mitra** di `/mitras`.
2. Buat data **TUK** di `/tuks` dan hubungkan dengan Mitra.
3. Buat data **Asesor** di `/assessors`, lengkapi kualifikasi, dokumen, dan kewenangan skema.
4. Buat **Skema Sertifikasi** di `/schemes`, lengkapi persyaratan dan dokumen.
5. Buat **Unit Kompetensi**, elemen, dan KUK di `/competency-units`.
6. Pastikan status data master sudah aktif dan valid.

### 4.2 Pendaftaran Asesi

Asesi dapat mendaftar melalui:

- Pendaftaran mandiri di `/register/asesi`, atau
- Portal Asesi di `/asesi/pendaftaran`.

Admin LSP juga dapat mengelola data Asesi di `/admin/asesi` dan mengimpor data Asesi melalui `/admin/asesi/impor`.

### 4.2.1 Pendaftaran Asesor

Asesor dapat mendaftar akun melalui halaman publik `/register/asesor` dengan mengisi nama, NIK, email, nomor HP, alamat, password, dan persetujuan syarat. Pendaftaran belum merupakan penetapan asesor atau penugasan asesmen. Akun role `asesor` dan profil asesor baru dibuat setelah email diverifikasi melalui tautan bertanda tangan atau diverifikasi manual oleh admin.

### 4.3 Pengisian APL-01 dan APL-02

1. Asesi melengkapi **APL-01** dan mengunggah dokumen persyaratan.
2. Asesi mengajukan APL-01.
3. Admin memverifikasi dokumen APL-01.
4. Asesi mengisi **APL-02** (asesmen mandiri) dan mengunggah bukti.
5. Asesi mengajukan APL-02.
6. Admin memverifikasi administrasi pendaftaran hingga status pendaftaran `verified`.

### 4.4 Penjadwalan Asesmen

Admin LSP membuat jadwal di `/admin/assessment-schedules`:

1. Pilih pendaftaran yang sudah terverifikasi.
2. Tentukan skema, Mitra, TUK, tanggal, waktu, kapasitas, lokasi, dan ruang.
3. Tambahkan peserta.
4. Publikasikan jadwal bila diperlukan.
5. Gunakan kalender untuk melihat benturan jadwal.

### 4.5 Penugasan Asesor

1. Admin membuka `/admin/assessor-assignments`.
2. Pilih jadwal dan Asesor yang memenuhi kewenangan skema.
3. Periksa kelayakan, benturan, dan ketersediaan.
4. Kirim penugasan.
5. Asesor menerima atau menolak penugasan di `/asesor/penugasan-saya`.

### 4.6 Pelaksanaan Asesmen

1. Asesor membuka `/asesor/pelaksanaan-asesmen`.
2. Lengkapi rencana asesmen.
3. Isi instrumen, observasi, catatan, dan unggah bukti.
4. Simpan dan ajukan pelaksanaan.
5. Admin dapat menerima atau mengembalikan untuk perbaikan.

### 4.7 Hasil Asesmen dan Rekomendasi

1. Asesor membuka `/asesor/hasil-asesmen`.
2. Nilai setiap KUK dengan **Kompeten (K)** atau **Belum Kompeten (BK)**.
3. Isi justifikasi, ringkasan bukti, dan rekomendasi.
4. Ajukan laporan hasil.
5. Admin melakukan review administratif di `/admin/assessment-results`.

### 4.8 Keputusan Sertifikasi

1. Pejabat berwenang membuka `/certification-decisions`.
2. Buat draf keputusan dari laporan hasil yang layak.
3. Lakukan review dan approval sesuai kewenangan.
4. Tetapkan keputusan final, misalnya `competent` atau `not_yet_competent`.
5. Keputusan bersifat berversi dan tercatat pada riwayat/audit.

### 4.9 Penerbitan Sertifikat

1. Admin membuka `/certificates`.
2. Periksa kelayakan penerbitan.
3. Terbitkan sertifikat dari keputusan final `competent` yang berlaku.
4. Sertifikat digital dibuat dalam format PDF dengan QR Code dan nomor unik.
5. Publik dapat memverifikasi sertifikat melalui `/verify` atau `/cek-sertifikat`.

### 4.10 Pembayaran

1. Admin mengatur tarif di `/admin/certification-fees`.
2. Admin membuat invoice di `/admin/invoices`.
3. Asesi melihat dan membayar invoice di `/payments/my`, termasuk mengunggah bukti pembayaran.
4. Admin memverifikasi pembayaran di `/admin/payments`.
5. Pembayaran `verified` tercatat pada laporan keuangan.

### 4.11 Pelaporan dan Administrasi

- Laporan lintas modul tersedia di `/admin/reports`.
- Dokumen administrasi asesmen tersedia di `/admin/administrasi-asesmen`.
- Administrasi dan pelaporan fisik sertifikasi (dokumen, paket laporan, checklist, template, penomoran, arsip) tersedia di `/admin/administrasi-pelaporan-fisik` untuk Superadmin, Admin LSP, dan Admin TUK sesuai cakupan TUK.
- Pengaturan aplikasi tersedia di `/admin/application-settings` untuk Superadmin.
- Backup dan restore tersedia di `/admin/backup` untuk role berwenang.

---

## 5. Panduan Fitur per Modul

### 5.1 Manajemen Mitra

Menu: `/mitras`

Langkah umum:

1. Klik **Tambah Mitra**.
2. Isi identitas lembaga, alamat, kontak/PIC, pimpinan, legalitas, dan periode kerja sama.
3. Simpan sebagai draft.
4. Unggah dokumen legalitas/kerja sama.
5. Verifikasi dokumen.
6. Ubah status Mitra sesuai alur yang tersedia.

Catatan:

- Kode Mitra dapat dibuat otomatis bila dikosongkan.
- Status hanya berubah melalui aksi transisi resmi, bukan dari form edit.
- Alasan wajib diisi untuk penangguhan, penolakan, atau penonaktifan.
- Satu Mitra hanya dapat memiliki satu TUK.

### 5.2 Manajemen TUK

Menu: `/tuks`

Langkah umum:

1. Buat TUK dan pilih Mitra induk.
2. Lengkapi alamat, kontak, penanggung jawab, kapasitas, dan masa berlaku.
3. Tambahkan fasilitas pada tab fasilitas.
4. Unggah dokumen TUK.
5. Verifikasi dokumen dan ubah status TUK sesuai alur.

Catatan:

- Mitra induk tidak dapat dipindahkan setelah TUK dibuat.
- Admin TUK hanya melihat dan mengelola TUK miliknya.
- TUK dengan riwayat operasional tidak dapat dihapus permanen.

### 5.3 Manajemen Asesor

Menu: `/assessors`

Langkah umum:

1. Buat profil Asesor dan hubungkan akun pengguna bila diperlukan.
2. Isi identitas, kontak, alamat, dan masa berlaku.
3. Tambahkan kualifikasi/kompetensi.
4. Atur kewenangan skema.
5. Unggah dokumen pendukung.
6. Verifikasi dokumen dan kelola status Asesor.

Import Asesor:

1. Buka `/assessors/import`.
2. Unduh template.
3. Unggah berkas dan pratinjau.
4. Lengkapi pemetaan kolom bila diminta.
5. Konfirmasi import dan unduh laporan hasil.

### 5.4 Manajemen Skema Sertifikasi

Menu: `/schemes`

Langkah umum:

1. Buat skema baru (status awal draft).
2. Isi identitas, persyaratan, masa berlaku, dan dokumen.
3. Verifikasi dan aktifkan melalui aksi resmi. Superadmin dapat mengubah skema `draft` langsung menjadi `aktif`; Admin LSP tetap melalui `menunggu_verifikasi`.
4. Buat versi baru bila skema sudah memiliki riwayat operasional.
5. Kelola dokumen skema secara privat.
6. Import skema beserta unit, elemen, dan KUK melalui CSV di menu Unit Kompetensi -> Import atau tombol **Import Skema & Unit** di halaman Skema. Skema baru otomatis berstatus draft; kolom KUK boleh dikosongkan bila hanya mengimpor elemen.

Catatan:

- Skema aktif yang sudah dipakai tidak dapat diubah identitasnya secara langsung.
- Perubahan harus melalui versi baru.

### 5.5 Unit Kompetensi dan KUK

Menu: `/competency-units`

Langkah umum:

1. Buat unit kompetensi dan hubungkan ke skema.
2. Tambahkan elemen.
3. Tambahkan KUK pada setiap elemen.
4. Atur urutan dan status aktif/nonaktif.
5. Gunakan import/export CSV bila diperlukan.

### 5.6 Master Asesi dan Import

Menu: `/admin/asesi`

Fitur:

- Tambah, ubah, lihat detail, verifikasi, dan revisi data Asesi.
- Kelola dokumen privat Asesi.
- Proses perubahan identitas.
- Aktifkan/nonaktifkan akun Asesi.
- Export data Asesi.
- Import massal melalui `/admin/asesi/impor`.

Alur import:

1. Unduh template.
2. Unggah berkas.
3. Periksa pratinjau dan petakan kolom.
4. Pilih mode import.
5. Konfirmasi.
6. Unduh laporan hasil.

Import Asesi tidak membuat data pendaftaran sertifikasi secara otomatis.

### 5.7 Pendaftaran Mandiri Asesi

Menu publik: `/register/asesi`

Langkah umum:

1. Isi data akun dan verifikasi.
2. Pilih skema sertifikasi yang tersedia.
3. Lengkapi data pribadi dan pekerjaan.
4. Simpan dan ajukan pendaftaran.
5. Pantau status pendaftaran.

### 5.8 Portal Asesi dan APL

Menu:

- `/asesi/profil`
- `/asesi/pendaftaran`
- `/asesi/pendaftaran/baru`
- `/asesi/jadwal-asesmen`
- `/payments/my`
- `/notifications`

Langkah APL-01:

1. Buka pendaftaran, lalu pilih APL-01.
2. Lengkapi data dan unggah dokumen persyaratan.
3. Simpan, pratinjau, lalu ajukan.

Langkah APL-02:

1. Buka APL-02 pada pendaftaran.
2. Isi jawaban asesmen mandiri.
3. Unggah bukti pendukung.
4. Simpan, pratinjau, lalu ajukan.

### 5.9 Verifikasi Administrasi

Menu admin:

- `/pendaftaran`
- `/apl01`
- `/apl02`

Langkah umum:

1. Buka data pendaftaran/dokumen.
2. Periksa kelengkapan dan kesesuaian dokumen.
3. Verifikasi, minta revisi, atau tolak dengan alasan.
4. Pastikan status pendaftaran, APL-01, dan APL-02 memenuhi syarat sebelum penjadwalan.

### 5.10 Penjadwalan Asesmen

Menu: `/admin/assessment-schedules`

Langkah umum:

1. Buat jadwal baru.
2. Pilih pendaftaran yang sudah terverifikasi.
3. Lengkapi detail jadwal.
4. Tambahkan peserta.
5. Konfirmasi peserta, atur publikasi, atau reschedule bila perlu.
6. Mulai, selesaikan, atau batalkan jadwal sesuai kondisi.

### 5.11 Penugasan Asesor

Menu:

- Admin: `/admin/assessor-assignments`
- Asesor: `/asesor/penugasan-saya`

Langkah Admin:

1. Pilih jadwal.
2. Tambahkan penugasan Asesor.
3. Periksa kelayakan, benturan, dan ketersediaan.
4. Atur persyaratan bila diperlukan.
5. Kirim penugasan.

Langkah Asesor:

1. Buka penugasan.
2. Periksa detail jadwal dan persyaratan.
3. Terima atau tolak penugasan dengan alasan bila menolak.

### 5.12 Pelaksanaan Asesmen

Menu:

- Admin: `/admin/assessment-executions`
- Asesor: `/asesor/pelaksanaan-asesmen`

Langkah Asesor:

1. Buka pelaksanaan yang ditugaskan.
2. Simpan rencana asesmen.
3. Isi instrumen dan catatan KUK.
4. Tambahkan observasi dan unggah bukti.
5. Ajukan pelaksanaan.
6. Perbaiki bila dikembalikan oleh Admin.

### 5.13 Hasil Asesmen K/BK

Menu:

- Admin: `/admin/assessment-results`
- Asesor: `/asesor/hasil-asesmen`

Langkah Asesor:

1. Buka laporan hasil.
2. Nilai seluruh KUK dengan K atau BK.
3. Isi justifikasi, ringkasan bukti, dan catatan.
4. Tautkan bukti yang relevan.
5. Isi rekomendasi dan justifikasi profesional.
6. Ajukan laporan.

Langkah Admin:

1. Buka laporan yang diajukan.
2. Review kelengkapan.
3. Terima, kembalikan untuk revisi, atau tutup laporan sesuai kewenangan.

Reviewer tidak dapat mengubah nilai K/BK.

### 5.14 Keputusan Sertifikasi

Menu: `/certification-decisions`

Langkah umum:

1. Buka daftar keputusan dan pilih **Buat Keputusan**.
2. Pilih laporan hasil yang memenuhi kelayakan.
3. Periksa 13 pemeriksaan kelayakan.
4. Tugaskan pengambil keputusan/penyetuju yang independen.
5. Lakukan review dan approval.
6. Tetapkan keputusan final.
7. Gunakan koreksi berversi bila ada perubahan setelah keputusan.

Keputusan tidak dibuat otomatis dan tidak langsung menerbitkan sertifikat.

### 5.15 Sertifikat Digital

Menu admin: `/certificates`

Langkah umum:

1. Buka menu sertifikat.
2. Periksa kelayakan penerbitan.
3. Terbitkan sertifikat dari keputusan final `competent`.
4. Kelola status sertifikat: aktifkan, tangguhkan, aktifkan kembali, cabut, atau ganti.
5. Kelola template, pengaturan, dan penomoran sertifikat.

Verifikasi publik:

- `/verify` untuk verifikasi berdasarkan nomor sertifikat.
- `/verify/{token}` untuk verifikasi melalui QR Code.
- `/cek-sertifikat` dan `/cek-sertifikat/{token}` untuk verifikasi melalui Portal Publik.

Halaman verifikasi hanya menampilkan ringkasan status dan nama pemegang yang disamarkan.

### 5.16 Pembayaran dan Invoice

Menu:

- Tarif: `/admin/certification-fees`
- Invoice: `/admin/invoices`
- Pembayaran: `/admin/payments`
- Laporan keuangan: `/admin/keuangan`
- Pengaturan pembayaran: `/admin/payment-settings`
- Portal Asesi: `/payments/my`

Langkah Admin:

1. Atur tarif sertifikasi.
2. Buat invoice untuk pendaftaran.
3. Terbitkan invoice.
4. Verifikasi pembayaran yang dikirim Asesi.
5. Proses pembatalan atau pengembalian dana bila diperlukan.

Langkah Asesi:

1. Buka `/payments/my`.
2. Pilih invoice.
3. Lakukan pembayaran sesuai instruksi.
4. Unggah bukti pembayaran.
5. Pantau status verifikasi.

Hanya pembayaran berstatus `verified` yang dihitung sebagai penerimaan.

### 5.17 Pusat Notifikasi

Menu: `/notifications`

Fitur:

- Melihat daftar notifikasi.
- Membuka detail notifikasi.
- Menandai notifikasi sebagai dibaca.
- Menandai semua sebagai dibaca.
- Mengatur preferensi notifikasi.

### 5.18 Laporan dan Rekapitulasi

Menu: `/admin/reports`

Langkah umum:

1. Buka dashboard laporan.
2. Pilih laporan yang diinginkan.
3. Atur filter periode, skema, Mitra, TUK, asesor, status, atau pencarian.
4. Lihat hasil laporan.
5. Ekspor ke PDF, XLSX, atau CSV bila memiliki permission.
6. Lihat riwayat ekspor di `/admin/reports/exports`.

Laporan yang tersedia mencakup Asesi, Pendaftaran, APL-01, APL-02, Mitra, TUK, Kinerja Asesor, Pelaksanaan & Hasil Asesmen, Keputusan Sertifikasi, Sertifikat, serta Keuangan.

### 5.19 Administrasi Asesmen dan Cetak Dokumen

Menu: `/admin/administrasi-asesmen`

Fitur:

- Daftar hadir Asesi dan Asesor.
- Surat tugas Asesor.
- Dokumen persiapan.
- Formulir pelaksanaan.
- Berita acara.
- Hasil asesmen dan rekap.
- Rekomendasi Asesor.
- Keputusan sertifikasi.
- Rekap dokumen.
- Template dan penomoran.
- Riwayat cetak.

Dokumen dapat dicetak, diunduh PDF, atau DOCX sesuai ketersediaan. Seluruh dokumen internal diberi label sebagai dokumen internal LSP, bukan dokumen resmi BNSP.

### 5.20 Portal Informasi Publik

Halaman publik:

- `/` - beranda
- `/profil-lsp` - profil LSP
- `/skema-sertifikasi` - daftar skema publik
- `/jadwal-uji` - jadwal uji publik
- `/uji-berlangsung` - uji berlangsung
- `/panduan-asesi` - panduan Asesi
- `/pengumuman` - pengumuman
- `/cek-sertifikat` - verifikasi sertifikat

Area pengelolaan: `/admin/portal-publik`

Admin LSP/Superadmin dapat mengelola:

- Panduan
- FAQ
- Pengumuman
- Banner
- Publikasi skema dan jadwal
- Pengaturan portal

Hanya konten yang dipublikasikan yang tampil di halaman publik. Halaman publik tidak menampilkan data pribadi sensitif.

### 5.21 WhatsApp Click-to-Chat dan Progress Sertifikasi

Menu: `/whatsapp`

Fitur:

- Dashboard WhatsApp
- Kirim notifikasi
- Progress Sertifikasi
- Template pesan
- Riwayat notifikasi
- Pengaturan nomor pengirim

Langkah Admin LSP/Superadmin:

1. Buka `/whatsapp/kirim`.
2. Pilih Asesi/pendaftaran.
3. Pilih template atau tulis pesan.
4. Pratinjau pesan.
5. Buka tautan WhatsApp (`https://wa.me`).
6. Kirim pesan secara manual dari WhatsApp.
7. Konfirmasi manual pengiriman di aplikasi bila sudah dikirim.

Langkah Asesor:

1. Buka menu WhatsApp untuk Asesi yang ditugaskan.
2. Pilih Asesi.
3. Pratinjau dan buka tautan WhatsApp.
4. Konfirmasi manual pengiriman.

Catatan penting:

- Aplikasi tidak memakai WhatsApp Business API, gateway, atau broadcast otomatis.
- Status `confirmed_sent` adalah konfirmasi manual pengirim, bukan bukti pengiriman atau penerimaan dari WhatsApp.

Progress Sertifikasi menampilkan indikator dari data aktual modul terkait.

### 5.22 Pengaturan Aplikasi

Menu: `/admin/application-settings` (khusus Superadmin)

Layar pengaturan:

- Ringkasan
- Identitas Aplikasi & LSP
- Penomoran Dokumen
- Template Administrasi Asesmen
- Sertifikat
- Notifikasi & Email
- Pembayaran

Langkah umum:

1. Buka layar pengaturan yang diinginkan.
2. Ubah nilai yang diperlukan.
3. Simpan.
4. Periksa hasil pada tampilan aplikasi/dokumen baru.

Catatan:

- Perubahan penomoran hanya berlaku untuk nomor baru; nomor yang sudah terbit tidak berubah.
- Logo aplikasi diunggah ke penyimpanan privat dan disajikan melalui `/app-logo`.
- Transport email/SMTP (mailer, host, port, enkripsi, username, password terenkripsi) dapat diatur dari layar **Notifikasi & Email** dan diterapkan saat aplikasi berjalan. Password SMTP tidak pernah ditampilkan kembali.
- Kredensial gateway pembayaran dan penyimpanan tetap diatur di environment server.
- Email verifikasi pendaftaran akun memakai subjek, pembuka, footer, dan masa berlaku tautan dari layar yang sama.

### 5.22.1 Verifikasi Pendaftaran Akun Asesi

Menu: `/admin/verifikasi-pendaftaran-akun` (Superadmin, Admin LSP, Admin TUK)

Fitur:

- Melihat daftar permintaan pendaftaran akun beserta ringkasan status.
- Mencari berdasarkan nama, email, NIK, atau nomor registrasi dan memfilter status.
- Membuka detail pemohon dan jejak verifikasi.
- Memverifikasi manual dan mengaktifkan akun Asesi tanpa menunggu klik tautan email.
- Mengirim ulang email verifikasi dan memperpanjang batas waktu tautan.
- Menolak permintaan dengan alasan wajib.

Catatan:

- Pendaftaran yang sudah terverifikasi atau ditolak tidak dapat diproses ulang.
- Permintaan yang melewati batas waktu harus dikirimi ulang email verifikasi sebelum dapat diverifikasi manual.
- Seluruh aksi verifikasi, kirim ulang, dan penolakan tercatat pada audit log.

### 5.22.1.1 Verifikasi Pendaftaran Akun Asesor

Menu: `/admin/verifikasi-pendaftaran-asesor` (Superadmin, Admin LSP, Admin TUK)

Fitur:

- Melihat daftar permintaan pendaftaran akun Asesor beserta ringkasan status.
- Mencari berdasarkan nama, email, NIK, atau nomor registrasi dan memfilter status.
- Membuka detail pemohon, bidang kompetensi, nomor sertifikat asesor, dan jejak verifikasi.
- Memverifikasi manual dan mengaktifkan akun Asesor beserta profil asesor dengan nomor registrasi unik `ASR-YYYYMMDD-XXXXXX`.
- Mengirim ulang email verifikasi dan memperpanjang batas waktu tautan.
- Menolak permintaan dengan alasan wajib.

Catatan:

- Pendaftaran yang sudah terverifikasi atau ditolak tidak dapat diproses ulang.
- Permintaan yang melewati batas waktu harus dikirimi ulang email verifikasi sebelum dapat diverifikasi manual.
- Penetapan kewenangan skema dan penugasan tetap dilakukan melalui proses LSP, bukan otomatis dari pendaftaran akun.
- Seluruh aksi verifikasi, kirim ulang, dan penolakan tercatat pada audit log.

### 5.23 Backup & Restore

Menu: **Administrasi Sistem -> Backup & Restore**

URL utama: `/admin/backup`  
Alias kompatibilitas: `/admin/backup-restore`

Fitur:

- Dashboard Backup
- Buat backup database, file, atau full
- Riwayat backup dan restore
- Verifikasi integritas backup
- Jadwal backup otomatis
- Pengaturan retensi
- Pengelolaan penyimpanan backup
- Restore data terstaging

Hak akses:

- **Superadmin**: seluruh fungsi, termasuk restore.
- **Admin LSP/Direktur**: monitoring dan riwayat sesuai permission.
- Role lain: tidak memiliki akses.

Langkah membuat backup:

1. Buka **Administrasi Sistem -> Backup & Restore**.
2. Pilih **Buat Backup**.
3. Pilih jenis backup: Database, File, atau Full.
4. Konfirmasi proses backup.
5. Pantau status hingga selesai/terverifikasi.
6. Periksa manifest, checksum, dan status verifikasi.

Langkah restore (Superadmin):

1. Buka menu restore dan pilih backup yang akan dipulihkan.
2. Baca ringkasan dan hasil preflight.
3. Lakukan autentikasi ulang.
4. Isi alasan restore minimal 10 karakter.
5. Centang konfirmasi.
6. Authorize restore untuk mendapatkan token sekali pakai.
7. Konfirmasi eksekusi restore.
8. Tunggu proses selesai; aplikasi dapat berada dalam maintenance mode.
9. Periksa hasil verifikasi pasca-restore dan riwayat restore.

> **Peringatan:** restore menimpa data. Jangan menjalankan restore di produksi tanpa safety backup, prosedur perubahan resmi, dan verifikasi target environment/database. Restore tidak pernah dijalankan melalui `GET`.

Jadwal dan retensi:

- `backup:run-due` dijalankan scheduler setiap menit.
- `backup:prune` dijalankan harian pukul 03:30 `Asia/Jakarta`.
- Pastikan scheduler dan queue worker aktif.

### 5.24 Administrasi dan Pelaporan Fisik Sertifikasi

Menu: **ADMINISTRASI DAN PELAPORAN FISIK**
URL: `/admin/administrasi-pelaporan-fisik`

Grup menu berisi 20 submenu:

1. Dashboard Administrasi
2. Daftar Kegiatan Sertifikasi
3. Dokumen Persiapan Sertifikasi
4. Daftar Hadir Asesi
5. Daftar Hadir Asesor
6. Daftar Hadir Penyelenggara
7. Surat Tugas Asesor
8. Surat Keterangan TUK (Surat Keterangan Penggunaan Tempat Uji Kompetensi untuk Kegiatan Sertifikasi; dokumen internal LSP, bukan lisensi BNSP)
9. Berita Acara Pelaksanaan Asesmen
10. Berita Acara Verifikasi Hasil
11. Rekap Hasil Asesmen
12. Rekap Keputusan Sertifikasi
13. Daftar Sertifikat Terbit
14. Dokumentasi Kegiatan
15. Paket Laporan Fisik
16. Checklist Kelengkapan Laporan
17. Template Dokumen
18. Penomoran Dokumen
19. Riwayat Pencetakan
20. Arsip Dokumen

Fitur utama:

- Dashboard statistik nyata dari PostgreSQL dengan filter tahun, bulan, skema, Mitra, TUK, periode asesmen, dan status dokumen.
- Pusat dokumen per kegiatan dengan 10 tab: Informasi Kegiatan, Peserta, Asesor, Dokumen Persiapan, Daftar Hadir, Berita Acara, Hasil dan Keputusan, Dokumentasi, Paket Laporan, dan Riwayat Dokumen.
- 11 jenis dokumen inti dengan alur Draft → Menunggu Pemeriksaan → (Perlu Revisi) / Disetujui → Final → Dicetak → Diarsipkan; dokumen non-final dapat Dibatalkan.
- Dokumen final bersifat immutable; perubahan hanya melalui **Koreksi Berversi** dengan alasan, nomor dokumen tetap, versi lama tersimpan.
- Penomoran dokumen terkonfigurasi, transaksional, unik, dan tidak memakai ulang nomor batal; format default mengikuti pengaturan penomoran aplikasi.
- Paket Laporan Fisik (Paket Administrasi Kegiatan dan Paket Laporan Hasil Pelaksanaan Sertifikasi) berupa PDF gabungan tunggal yang disimpan privat; draft/belum final tidak pernah dimasukkan dan dokumen wajib yang belum final memunculkan peringatan.
- Checklist kelengkapan sebelum/saat/setelah kegiatan yang dapat disesuaikan per tipe kegiatan/skema.
- Template dokumen internal LSP dan template resmi BNSP (wajib referensi sumber dan terkunci).
- Cetak A4 potret/lanskap dengan kop LSP dari Pengaturan Aplikasi, nomor dokumen, nomor halaman, label **DOKUMEN INTERNAL LSP KOMSINDO**, dan area tanda tangan manual.

Hak akses:

- **Superadmin dan Admin LSP**: seluruh fungsi modul.
- **Admin TUK**: hanya data `tuk_id` miliknya; dapat membuat/mengubah draft, mengajukan, mencetak dokumen TUK sendiri, mengelola draft paket, checklist, dan dokumentasi; tidak dapat menyetujui/memfinalisasi/membatalkan/mengoreksi/mengarsipkan dokumen, memfinalisasi paket, atau mengelola template dan penomoran.
- **Direktur, Admin Mitra, Asesor, Asesi**: tidak memiliki akses.

Panduan lengkap: [Panduan Pengguna Modul Administrasi dan Pelaporan Fisik](../physical-certification-report/user-guide.md). Batasan resmi dijelaskan pada [Referensi Regulasi dan Batasan](../physical-certification-report/regulatory-reference.md).

---

## 6. Panduan Berdasarkan Role

### 6.1 Superadmin

Tugas utama:

1. Membuat akun dan mengelola pengguna di `/users`.
2. Mengatur role dan permission di `/roles` dan `/permissions`.
3. Mengatur identitas dan konfigurasi aplikasi di `/admin/application-settings`.
4. Memantau dan menjalankan Backup & Restore di `/admin/backup`.
5. Melakukan monitoring seluruh modul operasional.

Langkah awal:

1. Login sebagai Superadmin.
2. Periksa menu **Administrasi Sistem -> Backup & Restore** dan **Pengaturan Aplikasi**.
3. Pastikan role/permission sudah terbaru.
4. Periksa konfigurasi aplikasi, penomoran, notifikasi, dan pembayaran.
5. Atur jadwal backup dan retensi.
6. Buat akun Admin LSP/role lain sesuai kebutuhan.

### 6.2 Admin LSP

Tugas utama:

1. Menyiapkan master data Mitra, TUK, Asesor, Skema, dan Unit Kompetensi.
2. Memverifikasi pendaftaran, APL-01, dan APL-02.
3. Membuat jadwal asesmen dan menugaskan Asesor.
4. Memantau pelaksanaan dan mereview hasil asesmen.
5. Memproses keputusan dan menerbitkan sertifikat.
6. Mengelola tarif, invoice, dan verifikasi pembayaran.
7. Mengelola konten Portal Publik.
8. Mengirim notifikasi WhatsApp Click-to-Chat.
9. Membuat dan mengekspor laporan.
10. Mengelola administrasi asesmen dan cetak dokumen.

### 6.3 Direktur

Tugas utama:

1. Memantau dashboard dan statistik.
2. Membuka laporan dan rekapitulasi.
3. Memantau data sesuai permission.
4. Memantau riwayat backup bila memiliki akses.

Direktur tidak mengubah data operasional harian kecuali memiliki permission khusus.

### 6.4 Admin Mitra

Tugas utama:

1. Melihat dan mengelola data Mitra dalam cakupannya.
2. Mengelola TUK milik mitranya.
3. Memantau dokumen, fasilitas, dan aktivitas.
4. Memantau pendaftaran/jadwal sesuai cakupan.
5. Membuka laporan yang tersedia untuk Mitra.

Data Mitra lain tidak dapat diakses.

### 6.5 Admin TUK

Tugas utama:

1. Mengelola profil TUK miliknya.
2. Mengelola fasilitas dan dokumen TUK.
3. Memantau jadwal dan asesmen di TUK-nya.
4. Mengakses laporan sesuai cakupan TUK.
5. Mengelola draft dokumen, draft paket laporan, checklist, dan dokumentasi pada modul **Administrasi dan Pelaporan Fisik** untuk TUK-nya, tanpa kewenangan menyetujui/memfinalisasi/mengoreksi/mengarsipkan.

Data TUK lain tidak dapat diakses.

### 6.6 Asesor

Langkah kerja:

1. Login dan buka dashboard Asesor.
2. Buka `/asesor/penugasan-saya`.
3. Terima penugasan yang sesuai.
4. Buka `/asesor/pelaksanaan-asesmen` untuk melaksanakan asesmen.
5. Isi rencana, instrumen, observasi, catatan, dan bukti.
6. Ajukan pelaksanaan.
7. Buka `/asesor/hasil-asesmen` untuk menilai K/BK per KUK.
8. Isi rekomendasi dan ajukan laporan hasil.
9. Gunakan menu WhatsApp untuk menghubungi Asesi yang ditugaskan bila diperlukan.

Asesor hanya dapat mengakses penugasan, pelaksanaan, hasil, dan Asesi yang ditugaskan kepadanya.

### 6.7 Asesi

Langkah kerja:

1. Login atau daftar melalui `/register/asesi`.
2. Lengkapi profil di `/asesi/profil`.
3. Buat pendaftaran di `/asesi/pendaftaran`.
4. Lengkapi APL-01, unggah dokumen, lalu ajukan.
5. Lengkapi APL-02, unggah bukti, lalu ajukan.
6. Pantau status pendaftaran dan jadwal di `/asesi/jadwal-asesmen`.
7. Periksa invoice dan lakukan pembayaran di `/payments/my`.
8. Pantau notifikasi di `/notifications`.
9. Lihat sertifikat yang tersedia setelah terbit.

Asesi hanya dapat melihat dan mengubah data miliknya sendiri.

---

## 7. Notifikasi dan Profil

### 7.1 Mengelola Profil

Menu: `/profile`

Anda dapat:

- Melihat dan mengubah data profil.
- Mengubah password.
- Mengunggah atau mengganti foto profil.
- Melihat riwayat login.

### 7.2 Mengubah Password

1. Buka `/profile`.
2. Pilih menu ubah password.
3. Masukkan password lama dan password baru.
4. Simpan.

Gunakan password yang kuat dan tidak dipakai ulang di layanan lain.

### 7.3 Preferensi Notifikasi

1. Buka `/notifications/preferences`.
2. Pilih jenis notifikasi yang ingin diterima.
3. Simpan preferensi.

---

## 8. Keamanan Akun dan Data

- Jangan berbagi password atau akun kepada orang lain.
- Selalu logout setelah menggunakan komputer bersama.
- Jangan mengunggah dokumen yang tidak relevan atau berisi data rahasia yang tidak diperlukan.
- Periksa kembali data sebelum mengirim form, menyetujui keputusan, atau menjalankan restore.
- Jangan membagikan tautan privat dokumen/backup di luar sistem.
- Laporkan segera kepada Superadmin bila akun atau data mencurigakan.
- Ingat bahwa akses lintas data tetap ditolak sistem meskipun Anda mengetik URL secara langsung.

---

## 9. Pertanyaan yang Sering Diajukan

### Mengapa menu tertentu tidak muncul?

Menu mengikuti role dan permission akun. Hubungi Superadmin/Admin LSP untuk memeriksa permission. Setelah perubahan permission, logout lalu login kembali atau minta `cache:clear`.

### Mengapa saya tidak bisa membuka data mitra/TUK/asesi tertentu?

Data dibatasi cakupan akun. Admin Mitra hanya melihat mitranya, Admin TUK hanya TUK-nya, Asesor hanya penugasannya, dan Asesi hanya miliknya.

### Mengapa tombol verifikasi/ubah tidak muncul?

Akun tidak memiliki permission aksi tersebut atau status data tidak memungkinkan transisi. Backend tetap menolak akses langsung dengan `403`.

### Mengapa pendaftaran belum bisa dijadwalkan?

Pastikan pendaftaran `verified`, APL-01 `verified`, dan APL-02 `accepted`, serta Asesi aktif.

### Mengapa Asesor tidak bisa ditugaskan?

Periksa status Asesor, kewenangan skema, benturan jadwal, ketersediaan, dan kelayakan penugasan.

### Mengapa sertifikat tidak bisa diterbitkan?

Sertifikat hanya dapat diterbitkan dari keputusan final `competent` yang berlaku dan lolos pemeriksaan kelayakan.

### Mengapa verifikasi sertifikat hanya menampilkan nama yang disamarkan?

Halaman publik menerapkan minimisasi data pribadi. Data lengkap hanya tersedia bagi pihak berwenang di area internal.

### Mengapa status WhatsApp tidak otomatis menjadi terkirim?

Aplikasi hanya menyediakan Click-to-Chat. Status `confirmed_sent` diisi manual oleh pengirim dan bukan konfirmasi dari WhatsApp.

### Mengapa backup terjadwal tidak berjalan?

Pastikan scheduler dan queue worker aktif, serta jadwal backup berstatus aktif.

### Di mana melihat riwayat aktivitas?

Audit log tercatat di backend, tetapi layar daftar Audit Log belum tersedia. Riwayat yang tersedia di UI antara lain riwayat login, riwayat aktivitas Mitra/TUK/Asesor/Skema, riwayat backup, riwayat restore, riwayat ekspor laporan, dan riwayat cetak dokumen.

---

## 10. Bantuan dan Troubleshooting

### Tidak bisa login setelah seeding

Seeder tidak membuat akun default. Minta Superadmin menjalankan:

```bash
php artisan app:bootstrap-superadmin
```

### Lupa password tetapi email tidak masuk

Pada lingkungan lokal, periksa `storage/logs/laravel.log`. Pada produksi, pastikan konfigurasi SMTP benar dan pengiriman email sudah diuji.

### Halaman error 419 saat menyimpan

Muat ulang halaman lalu simpan kembali. Pastikan sesi masih aktif dan browser mengizinkan cookie.

### Data tidak terbaru setelah perubahan konfigurasi

Minta administrator menjalankan:

```bash
php artisan cache:clear
php artisan optimize:clear
```

Lalu logout dan login kembali.

### Menu Backup & Restore atau Pengaturan Aplikasi tidak muncul

Minta administrator menjalankan migrasi, seeding RBAC, dan pembersihan cache:

```bash
php artisan migrate --force
php artisan db:seed --class=RbacSeeder --force
php artisan cache:clear
```

Pastikan akun memiliki role dan permission yang sesuai.

### Backup gagal karena `pg_dump`/`pg_restore` tidak ditemukan

Pastikan binary PostgreSQL tersedia di `PATH` atau konfigurasi `BACKUP_PG_BIN` benar.

### Restore ditolak

Pastikan Anda Superadmin, telah autentikasi ulang, mengisi alasan, mencentang konfirmasi, dan target environment/database diizinkan. Periksa juga checksum dan integritas arsip backup.

### Menghubungi Dukungan

Saat melaporkan masalah, sertakan:

- Role akun
- Halaman/URL yang bermasalah
- Langkah yang dilakukan
- Pesan error yang tampil
- Waktu kejadian

Jangan pernah menyertakan password, token, kunci enkripsi, atau isi file rahasia dalam laporan.
