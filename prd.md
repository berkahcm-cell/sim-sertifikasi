# PRODUCT REQUIREMENTS DOCUMENT (PRD)

# SIM-SERTI KOMSINDO

**Sistem Informasi Manajemen Sertifikasi Kompetensi LSP Komsindo**

  Informasi                 Keterangan
  ------------------------- -----------------------------------------------------------
  Nama Produk               SIM-SERTI KOMSINDO
  Jenis Dokumen             Product Requirements Document (PRD)
  Versi                     1.0 -- Baseline
  Status                    Draft untuk validasi dan persetujuan pemangku kepentingan
  Platform                  Web Application
  Framework                 Laravel 12
  Bahasa Pemrograman        PHP 8.3
  Database                  PostgreSQL
  UI Dashboard              AdminLTE 4, Bootstrap 5, Blade
  Lingkungan Pengembangan   OpenCode + Docker
  Zona Waktu                Asia/Jakarta
  Bahasa Aplikasi           Bahasa Indonesia
  Mata Uang                 Rupiah (IDR)

------------------------------------------------------------------------

## 1. Ringkasan Eksekutif

SIM-SERTI KOMSINDO adalah aplikasi berbasis web untuk mengelola proses
sertifikasi kompetensi pada Lembaga Sertifikasi Profesi (LSP) Komsindo
secara terintegrasi. Sistem dirancang untuk mendukung seluruh siklus
sertifikasi, mulai dari pengelolaan mitra dan Tempat Uji Kompetensi
(TUK), pendaftaran asesi, pengisian APL-01 dan APL-02, verifikasi
persyaratan, penjadwalan, penugasan asesor, pelaksanaan asesmen,
pencatatan bukti, rekomendasi hasil, keputusan sertifikasi, penerbitan
sertifikat digital, hingga pelaporan dan verifikasi sertifikat.

Aplikasi mendukung LSP Komsindo yang bekerja sama dengan beberapa mitra.
Setiap mitra memiliki tepat satu TUK yang terhubung melalui relasi
satu-ke-satu. Sistem menerapkan pembatasan akses berbasis peran
(Role-Based Access Control/RBAC) dan pembatasan data berdasarkan mitra
(tenant/data scoping), sehingga pengguna mitra hanya dapat mengakses
data milik mitranya.

PRD ini menjadi acuan kebutuhan produk, desain teknis, pengembangan
bertahap, pengujian, dan penerapan. Ketentuan operasional yang berkaitan
dengan SOP LSP, skema sertifikasi, pedoman BNSP, dokumen resmi, dan
ruang lingkup lisensi harus divalidasi oleh pihak berwenang sebelum
digunakan pada operasional resmi.

## 2. Latar Belakang dan Permasalahan

Pengelolaan sertifikasi yang tersebar pada dokumen, spreadsheet, pesan,
dan aplikasi yang berbeda dapat menimbulkan: 1. Duplikasi dan
ketidakkonsistenan data asesi. 2. Kesulitan memantau status pendaftaran
dan kelengkapan dokumen. 3. Proses penjadwalan dan penugasan asesor yang
membutuhkan koordinasi manual. 4. Kesulitan menelusuri bukti asesmen,
rekomendasi, dan keputusan sertifikasi. 5. Risiko keterlambatan
penerbitan sertifikat dan pelaporan. 6. Terbatasnya transparansi status
proses bagi asesi dan mitra. 7. Risiko akses data pribadi oleh pihak
yang tidak berwenang. 8. Sulitnya melakukan audit atas perubahan data
dan aktivitas pengguna.

SIM-SERTI KOMSINDO dibangun untuk menyediakan satu sumber data terpusat,
alur kerja yang terukur, pembatasan akses yang jelas, serta rekam jejak
proses sertifikasi.

## 3. Tujuan Produk

### 3.1 Tujuan Utama

-   Mengintegrasikan administrasi sertifikasi kompetensi dari
    pendaftaran sampai penerbitan sertifikat.
-   Memudahkan LSP mengelola mitra, TUK, skema, asesor, asesi, jadwal,
    asesmen, dan sertifikat.
-   Memberikan akses sesuai kewenangan kepada tujuh kelompok pengguna.
-   Menyediakan pemantauan status proses secara transparan dan
    terdokumentasi.
-   Menyediakan laporan operasional dan audit trail.

### 3.2 Indikator Keberhasilan

-   Seluruh pendaftaran dan proses sertifikasi tercatat dalam sistem.
-   Setiap asesi dapat ditelusuri berdasarkan nomor registrasi unik.
-   Tidak terjadi akses lintas mitra oleh Admin Mitra.
-   Penugasan asesor dan jadwal dapat ditelusuri.
-   Keputusan sertifikasi dan penerbitan sertifikat memiliki otorisasi
    dan jejak audit.
-   Sertifikat digital dapat diverifikasi melalui QR Code.
-   Laporan dapat difilter berdasarkan periode, mitra, TUK, skema,
    asesor, dan status.

## 4. Ruang Lingkup Produk

### 4.1 Termasuk dalam Ruang Lingkup

1.  Autentikasi dan manajemen pengguna.
2.  Manajemen peran dan hak akses.
3.  Manajemen mitra.
4.  Manajemen TUK dengan aturan satu TUK untuk satu mitra.
5.  Manajemen asesor dan kompetensi/otorisasi skema asesor.
6.  Manajemen skema sertifikasi.
7.  Manajemen unit kompetensi, elemen, dan Kriteria Unjuk Kerja (KUK).
8.  Pendaftaran asesi oleh mitra atau pendaftaran mandiri sesuai
    kebijakan LSP.
9.  Pengisian formulir APL-01.
10. Unggah dan verifikasi dokumen persyaratan.
11. Pengisian APL-02 dan asesmen mandiri.
12. Penjadwalan asesmen dan penetapan TUK.
13. Penugasan asesor.
14. Administrasi asesmen, instrumen, bukti, dan catatan asesmen.
15. Rekomendasi hasil asesmen.
16. Keputusan sertifikasi oleh pejabat/pihak berwenang.
17. Penerbitan sertifikat digital PDF dan QR Code.
18. Halaman publik untuk verifikasi keaslian sertifikat.
19. Notifikasi dan riwayat pemberitahuan.
20. Pembayaran, jika diberlakukan oleh kebijakan LSP.
21. Laporan, ekspor data, dan audit log.
22. Pengaturan aplikasi dan template dokumen.

### 4.2 Di Luar Ruang Lingkup Versi Awal

-   Integrasi otomatis dengan sistem eksternal BNSP, kecuali tersedia
    spesifikasi dan akses resmi.
-   Aplikasi mobile native Android/iOS.
-   Tanda tangan elektronik tersertifikasi, kecuali diputuskan dan
    diintegrasikan kemudian.
-   Pengelolaan keuangan/akuntansi penuh.
-   Pembelajaran daring/LMS.
-   Pengambilan keputusan kompetensi secara otomatis oleh AI.
-   Penggantian SOP atau kewenangan formal LSP dan BNSP.

## 5. Pemangku Kepentingan dan Pengguna

### 5.1 Daftar Peran

  -----------------------------------------------------------------------
  No.                     Peran                   Deskripsi
  ----------------------- ----------------------- -----------------------
  1                       Superadmin              Mengelola konfigurasi
                                                  teknis, akun tingkat
                                                  tertinggi, dan
                                                  pengaturan sistem.

  2                       Admin LSP               Mengelola operasional
                                                  sertifikasi lintas
                                                  mitra, skema, asesi,
                                                  jadwal, dan laporan
                                                  sesuai kewenangan.

  3                       Direktur                Melihat ringkasan,
                                                  melakukan pengawasan,
                                                  dan menjalankan
                                                  persetujuan/keputusan
                                                  sesuai kewenangan
                                                  formal.

  4                       Admin Mitra             Mengelola data asesi
                                                  dan proses administrasi
                                                  milik mitranya sendiri.

  5                       Admin TUK               Mengelola administrasi
                                                  pelaksanaan asesmen
                                                  pada TUK yang menjadi
                                                  tanggung jawabnya.

  6                       Asesor                  Melaksanakan asesmen
                                                  terhadap asesi yang
                                                  ditugaskan dan mengisi
                                                  hasil/rekomendasi
                                                  asesmen.

  7                       Asesi                   Mendaftar, melengkapi
                                                  data, mengisi APL,
                                                  mengunggah dokumen, dan
                                                  memantau proses
                                                  sertifikasi.
  -----------------------------------------------------------------------

### 5.2 Prinsip Hak Akses

-   Hak akses mengikuti prinsip least privilege.
-   Pengguna hanya memperoleh fungsi yang diperlukan untuk tugasnya.
-   Admin Mitra dibatasi pada satu mitra yang terhubung dengan akunnya.
-   Admin TUK dibatasi pada TUK yang ditetapkan.
-   Asesor hanya dapat melihat jadwal dan asesi yang ditugaskan
    kepadanya.
-   Asesi hanya dapat melihat dan mengubah data miliknya sesuai tahap
    proses.
-   Admin LSP memiliki akses operasional lintas mitra sesuai kebijakan.
-   Superadmin mengelola konfigurasi sistem; akses terhadap data
    sertifikasi tetap harus tercatat.
-   Direktur hanya dapat melakukan tindakan persetujuan/keputusan yang
    secara formal diberikan kepadanya.

## 6. Arsitektur dan Teknologi

### 6.1 Arsitektur

Sistem menggunakan pendekatan **Modular Monolith**. Aplikasi berada
dalam satu deployment Laravel, tetapi kode dan tanggung jawab bisnis
dipisahkan ke dalam modul yang terstruktur. Pendekatan ini memudahkan
pengembangan, pengujian, pemeliharaan, dan pengembangan layanan terpisah
apabila diperlukan di masa depan.

### 6.2 Stack Teknologi

  Komponen             Teknologi
  -------------------- ----------------------------------------------
  Backend              Laravel 12
  Runtime              PHP 8.3
  Database             PostgreSQL
  Frontend             Blade, AdminLTE 4, Bootstrap 5
  Interaksi UI         JavaScript, Alpine.js/jQuery bila diperlukan
  Asset build          Vite, Node.js
  Web server           Nginx
  Application server   PHP-FPM
  Container            Docker dan Docker Compose
  PDF                  Dompdf atau pustaka setara yang kompatibel
  QR Code              Endroid QR Code atau pustaka setara
  Role & Permission    Spatie Laravel Permission
  Pengujian            PHPUnit/Pest sesuai konfigurasi proyek
  Version control      Git

Versi paket dan kompatibilitas harus diverifikasi saat implementasi.
Jangan memasang paket yang tidak kompatibel dengan Laravel 12 atau PHP
8.3.

### 6.3 Prinsip Arsitektur

-   Modular monolith; tidak menggunakan microservices pada versi awal.
-   Pemisahan controller, service/action, model, policy, request
    validation, dan view.
-   Database PostgreSQL sebagai sumber data utama.
-   Semua konfigurasi sensitif disimpan pada environment variable.
-   File dokumen pribadi disimpan pada private storage, bukan direktori
    publik.
-   Proses penting menggunakan database transaction.
-   Perubahan status dan tindakan penting direkam pada audit log.
-   API dapat disiapkan untuk kebutuhan integrasi mendatang, tetapi
    bukan prasyarat versi awal.

### 6.4 Struktur Modul Awal

-   User Management
-   Partner Management
-   TUK Management
-   Assessor Management
-   Scheme Management
-   Applicant Management
-   Registration
-   APL Management
-   Document Verification
-   Scheduling
-   Assessment
-   Certification
-   Certificate
-   Payment
-   Notification
-   Reporting
-   Audit and Settings

## 7. Kebutuhan Fungsional

### FR-01. Autentikasi dan Akun

-   Pengguna dapat login dan logout.
-   Sistem menyediakan pengelolaan akun dan status aktif/nonaktif.
-   Sistem memvalidasi kredensial dan membatasi percobaan login sesuai
    konfigurasi keamanan.
-   Pengguna dapat memperbarui profil dan mengganti kata sandi.
-   Admin berwenang dapat mengundang, membuat, mengubah, dan
    menonaktifkan akun.
-   Sistem menyediakan mekanisme pemulihan kata sandi yang aman.

### FR-02. Role dan Permission

-   Sistem menyediakan tujuh peran utama.
-   Hak akses diatur berdasarkan modul dan aksi: view, create, update,
    delete, verify, assign, recommend, decide, issue, export.
-   Setiap endpoint, halaman, dan proses backend wajib memeriksa
    otorisasi.
-   Pembatasan akses tidak boleh hanya mengandalkan penyembunyian menu.

### FR-03. Manajemen Mitra

-   Admin LSP dapat menambah, melihat, mengubah, mengaktifkan, dan
    menonaktifkan mitra.
-   Data mitra mencakup identitas, alamat, kontak, penanggung jawab, dan
    status kerja sama.
-   Sistem menyimpan dokumen kerja sama bila diperlukan.
-   Admin Mitra hanya dapat mengakses data mitra yang ditautkan pada
    akunnya.
-   Sistem mencatat riwayat perubahan data mitra.

### FR-04. Manajemen TUK

-   Setiap mitra memiliki tepat satu TUK.
-   Satu TUK hanya terhubung dengan satu mitra.
-   `tuks.mitra_id` wajib memiliki unique constraint pada database.
-   Data TUK meliputi nama, kode, alamat, kontak, penanggung jawab,
    fasilitas, dan status.
-   Admin LSP dapat menetapkan dan memperbarui data TUK.
-   Admin TUK hanya mengakses TUK yang ditautkan pada akunnya.
-   Sistem menolak pembuatan TUK kedua untuk mitra yang sama.

### FR-05. Manajemen Asesor

-   Admin LSP dapat mengelola profil asesor.
-   Data asesor meliputi identitas, kontak, nomor registrasi/sertifikat
    asesor, masa berlaku, status, dan dokumen pendukung.
-   Sistem dapat mencatat skema atau unit kompetensi yang menjadi
    kewenangan asesor.
-   Penugasan hanya dapat dilakukan kepada asesor yang aktif dan
    memiliki kewenangan sesuai aturan LSP.
-   Sistem dapat menampilkan riwayat penugasan dan jadwal asesor.

### FR-06. Manajemen Skema Sertifikasi

-   Admin LSP dapat membuat dan mengelola skema.
-   Data skema meliputi kode, nama, jenis, deskripsi, persyaratan,
    status, dan dokumen skema.
-   Skema dapat diaktifkan atau dinonaktifkan.
-   Skema yang sudah digunakan dalam transaksi historis tidak boleh
    dihapus secara fisik tanpa prosedur migrasi/arsip yang sah.
-   Sistem menyimpan versi atau riwayat perubahan skema bila diperlukan.

### FR-07. Unit Kompetensi, Elemen, dan KUK

-   Admin LSP dapat mengelola unit kompetensi pada setiap skema.
-   Unit dapat memiliki elemen kompetensi dan KUK.
-   Data memiliki kode, judul, deskripsi, dan urutan.
-   Sistem dapat mengaitkan instrumen asesmen dengan unit/elemen/KUK.
-   Perubahan data referensi tidak boleh merusak rekaman asesmen yang
    sudah selesai.

### FR-08. Pendaftaran Asesi

-   Asesi dapat didaftarkan oleh Admin Mitra atau mendaftar mandiri jika
    fitur tersebut diaktifkan LSP.
-   Pendaftaran mencakup identitas, kontak, skema pilihan, dan data
    pendukung.
-   Sistem menghasilkan nomor registrasi unik.
-   Sistem mencegah duplikasi berdasarkan identitas dan/atau aturan
    pencocokan yang ditetapkan.
-   Pendaftaran memiliki status dan riwayat perubahan.
-   Admin Mitra hanya dapat membuat dan melihat pendaftaran untuk
    mitranya sendiri.
-   Admin LSP dapat melihat pendaftaran lintas mitra.

### FR-09. APL-01

-   Asesi dapat mengisi data permohonan sertifikasi.
-   Formulir dapat disimpan sebagai draft dan dilanjutkan kemudian.
-   Asesi dapat mengunggah dokumen persyaratan.
-   Sistem memvalidasi field wajib, format file, dan ukuran file.
-   Asesi dapat mengirim APL-01 untuk diverifikasi.
-   Sistem mencatat waktu pengiriman dan riwayat revisi.
-   Admin LSP dapat menyetujui, menolak, atau meminta perbaikan disertai
    catatan.

### FR-10. Verifikasi Dokumen

-   Admin LSP dapat melihat daftar dokumen berdasarkan asesi dan skema.
-   Admin dapat memberi status valid, tidak valid, atau perlu perbaikan.
-   Catatan verifikasi wajib tersedia untuk dokumen yang perlu
    diperbaiki.
-   Asesi dapat mengunggah ulang dokumen.
-   Sistem menyimpan riwayat versi dokumen dan hasil verifikasi.
-   Dokumen hanya dapat diakses pengguna yang berwenang.

### FR-11. APL-02 dan Asesmen Mandiri

-   Asesi yang memenuhi tahapan administrasi dapat mengisi APL-02.
-   APL-02 menampilkan unit/elemen/KUK sesuai skema yang dipilih.
-   Asesi dapat memilih jawaban asesmen mandiri sesuai format yang
    disahkan LSP.
-   Sistem menyimpan draft dan waktu submit.
-   Perubahan setelah submit mengikuti mekanisme pembukaan ulang oleh
    pihak berwenang.
-   APL-02 menjadi bagian dari berkas asesmen dan dapat
    dicetak/diarsipkan.

### FR-12. Penjadwalan

-   Admin LSP dapat membuat jadwal asesmen.
-   Jadwal memuat skema, tanggal, waktu, TUK, peserta, dan informasi
    pelaksanaan.
-   Sistem memvalidasi benturan jadwal asesor.
-   Sistem memvalidasi benturan penggunaan TUK berdasarkan kapasitas dan
    aturan operasional yang ditetapkan.
-   Jadwal dapat diperbarui dengan alasan dan riwayat perubahan.
-   Asesi, asesor, dan Admin TUK dapat melihat jadwal sesuai hak akses.
-   Sistem dapat menghasilkan daftar peserta dan dokumen administrasi
    jadwal.

### FR-13. Penugasan Asesor

-   Admin LSP dapat menetapkan satu atau lebih asesor pada jadwal sesuai
    kebutuhan.
-   Sistem memvalidasi status aktif, kewenangan skema, dan konflik
    jadwal.
-   Penugasan dan perubahan penugasan dicatat dalam audit log.
-   Asesor hanya melihat peserta dan berkas yang menjadi penugasannya.

### FR-14. Pelaksanaan Asesmen

-   Asesor dapat membuka daftar asesi yang ditugaskan.
-   Asesor dapat melihat APL-01, APL-02, dan dokumen yang diizinkan.
-   Asesor dapat mengisi instrumen asesmen sesuai skema.
-   Asesor dapat mencatat metode asesmen, bukti, observasi, catatan, dan
    hasil per unit/KUK.
-   Sistem mendukung penyimpanan bertahap/draft.
-   Sistem mencatat waktu dan pengguna yang mengisi hasil.
-   Hasil yang telah dikirim tidak dapat diubah tanpa mekanisme koreksi
    yang sah dan tercatat.

### FR-15. Bukti dan Hasil Asesmen

-   Sistem menyimpan bukti asesmen yang relevan dengan asesi dan unit
    kompetensi.
-   Bukti dapat berupa catatan, dokumen, gambar, atau format lain yang
    diizinkan.
-   Sistem membatasi jenis dan ukuran berkas.
-   Asesor dapat memberikan hasil per unit sesuai instrumen dan pedoman
    yang berlaku.
-   Sistem menghasilkan ringkasan hasil asesmen.
-   Sistem tidak membuat keputusan sertifikasi final secara otomatis.

### FR-16. Rekomendasi Asesor

-   Asesor dapat mengirim rekomendasi hasil asesmen sesuai mekanisme
    LSP.
-   Rekomendasi dapat berupa Kompeten (K) atau Belum Kompeten (BK), atau
    kategori resmi lain yang ditetapkan LSP.
-   Rekomendasi wajib disertai catatan/justifikasi sesuai kebutuhan.
-   Rekomendasi asesor dibedakan dari keputusan sertifikasi formal.
-   Sistem menyimpan identitas asesor, waktu, dan versi rekomendasi.

### FR-17. Keputusan Sertifikasi

-   Pihak yang diberi kewenangan oleh LSP dapat melakukan keputusan
    sertifikasi.
-   Keputusan mengacu pada rekomendasi dan dokumen asesmen.
-   Keputusan final harus memiliki identitas pengambil keputusan,
    tanggal, status, dan catatan.
-   Sistem mencegah penerbitan sertifikat sebelum keputusan kompeten
    yang sah tercatat.
-   Perubahan atau pembatalan keputusan harus melalui prosedur khusus
    dan tercatat.
-   Sistem mendukung status keputusan sesuai kebijakan resmi LSP.

### FR-18. Sertifikat Digital

-   Sistem dapat membuat sertifikat dalam format PDF berdasarkan
    template yang disetujui.
-   Setiap sertifikat memiliki nomor unik.
-   Sertifikat memuat identitas asesi, skema, tanggal, masa berlaku jika
    relevan, dan informasi penerbit sesuai ketentuan.
-   QR Code mengarah ke halaman verifikasi sertifikat.
-   Sertifikat hanya diterbitkan setelah keputusan kompeten yang sah.
-   Sistem menyimpan tanggal penerbitan, versi template, file, dan
    status sertifikat.
-   Sistem mendukung pembatalan atau penarikan sertifikat sesuai
    kewenangan dan prosedur.

### FR-19. Verifikasi Sertifikat Publik

-   Pengunjung dapat memeriksa sertifikat melalui QR Code atau nomor
    sertifikat.
-   Halaman verifikasi menampilkan informasi minimum untuk memastikan
    keaslian sertifikat.
-   Data pribadi yang tidak diperlukan tidak ditampilkan.
-   Sistem menampilkan status valid, tidak valid, dibatalkan, atau
    status lain yang ditetapkan.
-   Endpoint publik tidak boleh membuka dokumen pribadi atau data
    internal asesi.

### FR-20. Pembayaran

-   Jika biaya sertifikasi dikelola melalui sistem, Admin LSP dapat
    mengatur tarif sesuai skema/mitra.
-   Sistem dapat mencatat tagihan, nominal, metode, status, waktu, dan
    bukti pembayaran.
-   Status pembayaran: menunggu, dibayar, gagal, dibatalkan, atau
    dikembalikan sesuai kebutuhan.
-   Integrasi payment gateway merupakan fitur opsional dan memerlukan
    kredensial resmi.
-   Pembayaran tidak boleh mengubah keputusan kompetensi.

### FR-21. Notifikasi

-   Sistem menyediakan notifikasi internal untuk perubahan status
    penting.
-   Notifikasi dapat dikirim melalui email atau kanal lain setelah
    konfigurasi tersedia.
-   Jenis notifikasi meliputi pendaftaran diterima, revisi dokumen,
    verifikasi, jadwal, penugasan, hasil, keputusan, dan sertifikat.
-   Sistem mencatat status pengiriman bila menggunakan layanan
    eksternal.
-   Kegagalan notifikasi tidak boleh menghilangkan data transaksi utama.

### FR-22. Dashboard

-   Dashboard menampilkan ringkasan sesuai peran pengguna.
-   Admin LSP dapat melihat statistik lintas mitra.
-   Admin Mitra melihat statistik mitranya sendiri.
-   Admin TUK melihat aktivitas TUK terkait.
-   Asesor melihat jadwal dan tugas asesmen.
-   Asesi melihat progres sertifikasinya.
-   Direktur melihat ringkasan manajerial dan informasi keputusan sesuai
    kewenangan.
-   Superadmin melihat status sistem dan informasi administrasi teknis.

### FR-23. Laporan dan Ekspor

-   Laporan pendaftaran asesi.
-   Laporan status dokumen/APL.
-   Laporan jadwal dan pelaksanaan asesmen.
-   Laporan penugasan asesor.
-   Laporan hasil/rekomendasi dan keputusan sertifikasi.
-   Laporan penerbitan dan status sertifikat.
-   Laporan per mitra, TUK, skema, asesor, dan periode.
-   Ekspor PDF dan/atau Excel sesuai kebutuhan.
-   Semua ekspor mengikuti pembatasan akses dan data scoping.

### FR-24. Audit Log

-   Sistem merekam login penting, perubahan data, perubahan status,
    verifikasi, penugasan, rekomendasi, keputusan, penerbitan, dan
    pembatalan sertifikat.
-   Audit log memuat aktor, waktu, aksi, entitas, dan ringkasan
    perubahan.
-   Audit log tidak dapat diubah melalui antarmuka pengguna biasa.
-   Akses audit log dibatasi untuk pihak berwenang.

### FR-25. Pengaturan Sistem

-   Admin berwenang dapat mengatur identitas LSP, logo, informasi
    kontak, format nomor, template dokumen, dan parameter aplikasi.
-   Perubahan konfigurasi penting dicatat.
-   Nilai konfigurasi sensitif tidak ditampilkan kepada pengguna yang
    tidak berwenang.

## 8. Alur Bisnis Utama

### 8.1 Alur Sertifikasi

1.  Mitra atau asesi membuat pendaftaran dan memilih skema.
2.  Sistem membuat nomor registrasi.
3.  Asesi mengisi APL-01 dan mengunggah dokumen.
4.  Admin LSP memeriksa pendaftaran dan dokumen.
5.  Jika belum sesuai, sistem mengembalikan berkas untuk revisi.
6.  Jika memenuhi persyaratan, proses administrasi dilanjutkan.
7.  Asesi mengisi APL-02/asesmen mandiri sesuai prosedur.
8.  Admin LSP menetapkan jadwal, TUK, dan asesor.
9.  Asesor melaksanakan asesmen dan mencatat bukti.
10. Asesor mengirim hasil dan rekomendasi.
11. Pihak berwenang melakukan keputusan sertifikasi.
12. Jika keputusan kompeten, sistem mengizinkan penerbitan sertifikat.
13. Sistem menerbitkan sertifikat digital dan QR Code.
14. Asesi dan pihak berwenang dapat mengakses sertifikat sesuai hak
    akses.
15. Publik dapat memverifikasi keaslian sertifikat melalui halaman
    verifikasi.

### 8.2 Alur Revisi Dokumen

1.  Admin LSP memberi status perlu perbaikan.
2.  Admin mengisi alasan/catatan revisi.
3.  Asesi menerima notifikasi.
4.  Asesi memperbaiki dan mengunggah dokumen baru.
5.  Sistem menyimpan versi sebelumnya.
6.  Admin LSP melakukan verifikasi ulang.
7.  Status diperbarui dan tercatat pada riwayat.

### 8.3 Alur Keputusan dan Sertifikat

1.  Asesor menyelesaikan asesmen dan mengirim rekomendasi.
2.  Sistem mengunci rekomendasi yang telah dikirim, kecuali dibuka
    kembali melalui prosedur resmi.
3.  Pejabat/pihak berwenang meninjau hasil.
4.  Keputusan formal dicatat terpisah dari rekomendasi asesor.
5.  Jika kompeten, status sertifikasi dapat dilanjutkan ke penerbitan
    sertifikat.
6.  Jika belum kompeten, sistem mencatat keputusan dan tindak lanjut
    sesuai kebijakan LSP.
7.  Penerbitan, perubahan, atau pembatalan sertifikat tercatat dalam
    audit log.

## 9. Status dan Transisi

Status berikut merupakan baseline desain dan wajib disesuaikan dengan
SOP resmi LSP.

### 9.1 Status Pendaftaran

-   Draft
-   Submitted
-   Under Review
-   Revision
-   Verified
-   Rejected
-   Withdrawn

### 9.2 Status Penjadwalan

-   Unscheduled
-   Scheduled
-   Rescheduled
-   Completed
-   Cancelled

### 9.3 Status Asesmen

-   Not Started
-   In Progress
-   Submitted
-   Reviewed
-   Closed

### 9.4 Rekomendasi Asesor

-   Pending
-   Competent (K)
-   Not Yet Competent (BK)
-   Returned for Correction

### 9.5 Keputusan Sertifikasi

-   Pending Decision
-   Competent
-   Not Yet Competent
-   Deferred
-   Cancelled/Revoked (jika sesuai prosedur)

### 9.6 Status Sertifikat

-   Not Issued
-   Issued
-   Active
-   Expired (jika memiliki masa berlaku)
-   Suspended
-   Revoked/Cancelled

Status pendaftaran, asesmen, rekomendasi, keputusan, pembayaran, dan
sertifikat harus disimpan sebagai domain/status yang terpisah. Jangan
menggunakan satu kolom status untuk mewakili seluruh siklus.

## 10. Business Rules

1.  Setiap mitra hanya memiliki satu TUK aktif/terdaftar dalam model
    relasi versi ini.
2.  Satu TUK hanya terhubung ke satu mitra.
3.  `tuks.mitra_id` wajib unik dan memiliki foreign key.
4.  Setiap pendaftaran memiliki nomor registrasi unik.
5.  Setiap sertifikat memiliki nomor sertifikat unik.
6.  Admin Mitra hanya dapat mengakses data dengan `mitra_id` miliknya.
7.  Admin TUK hanya dapat mengakses data TUK yang ditetapkan.
8.  Asesor hanya dapat mengakses penugasan dan asesi yang terkait
    dengannya.
9.  Asesi hanya dapat mengakses data miliknya.
10. Penugasan asesor harus memeriksa status aktif, kewenangan skema, dan
    konflik jadwal.
11. Jadwal harus memeriksa ketersediaan asesor dan TUK berdasarkan
    aturan operasional.
12. Dokumen yang telah diverifikasi tetap memiliki riwayat versi.
13. Rekomendasi asesor bukan keputusan sertifikasi final.
14. Keputusan sertifikasi hanya dapat dilakukan oleh pihak yang diberi
    kewenangan.
15. Sertifikat hanya dapat diterbitkan jika keputusan kompeten yang sah
    telah dicatat.
16. Pembatalan atau pencabutan sertifikat harus mencatat alasan, aktor,
    dan waktu.
17. Data historis transaksi sertifikasi tidak dihapus secara fisik
    melalui operasi normal.
18. Semua perubahan status penting harus memiliki audit trail.
19. Pembayaran, jika digunakan, tidak boleh menjadi dasar penetapan
    kompetensi.
20. Akses dokumen pribadi harus melalui pemeriksaan otorisasi dan
    penyimpanan privat.
21. Proses kritis seperti keputusan dan penerbitan sertifikat harus
    menggunakan transaksi database dan validasi server-side.
22. Penghapusan data referensi yang telah digunakan harus menggunakan
    mekanisme nonaktif/arsip atau prosedur migrasi yang aman.

## 11. Rancangan Entitas dan Database Awal

Daftar berikut adalah baseline konseptual. Jumlah tabel final dapat
berubah setelah ERD dan desain teknis terperinci.

### 11.1 Pengguna dan Organisasi

-   `users`
-   `roles` dan `permissions` (atau tabel bawaan Spatie Permission)
-   `mitras`
-   `tuks`
-   `assessors`
-   `assessor_schemes` atau tabel penghubung kewenangan asesor

### 11.2 Skema dan Kompetensi

-   `schemes`
-   `competency_units`
-   `competency_elements`
-   `performance_criteria`
-   `assessment_instruments`

### 11.3 Asesi dan Pendaftaran

-   `applicants`
-   `registrations`
-   `registration_schemes` bila diperlukan
-   `apl01_forms`
-   `apl01_documents`
-   `document_verifications`
-   `apl02_forms`
-   `apl02_answers`

### 11.4 Jadwal dan Asesmen

-   `assessment_schedules`
-   `schedule_applicants`
-   `schedule_assessors`
-   `attendance_records`
-   `assessments`
-   `assessment_items`
-   `assessment_evidences`
-   `assessment_results`
-   `assessor_recommendations`

### 11.5 Keputusan dan Sertifikat

-   `certification_decisions`
-   `certificates`
-   `certificate_templates`
-   `certificate_verifications` atau log verifikasi bila dibutuhkan

### 11.6 Pembayaran, Notifikasi, dan Sistem

-   `payments`
-   `payment_transactions`
-   `notifications`
-   `audit_logs`
-   `system_settings`
-   `file_attachments` bila digunakan sebagai pengelola berkas terpusat

### 11.7 Relasi Utama

-   Mitra `hasOne` TUK; TUK `belongsTo` Mitra.
-   Mitra `hasMany` pengguna mitra dan pendaftaran.
-   TUK `hasMany` jadwal asesmen.
-   Skema `hasMany` unit kompetensi.
-   Unit kompetensi `hasMany` elemen; elemen `hasMany` KUK.
-   Asesi `hasMany` pendaftaran.
-   Pendaftaran `belongsTo` asesi, mitra (nullable untuk pendaftaran
    mandiri), dan skema.
-   Pendaftaran dapat memiliki APL-01, dokumen, APL-02, dan asesmen.
-   Jadwal `belongsTo` TUK dan memiliki banyak asesi serta asesor
    melalui tabel penghubung.
-   Asesmen memiliki bukti, hasil, dan rekomendasi.
-   Keputusan sertifikasi terhubung dengan pendaftaran/asesmen.
-   Sertifikat terhubung dengan keputusan kompeten yang sah.

### 11.8 Ketentuan Teknis Database

-   Gunakan primary key dan foreign key secara konsisten.
-   Gunakan unique index untuk nomor registrasi, nomor sertifikat, kode
    skema, serta `tuks.mitra_id`.
-   Tambahkan index pada kolom pencarian/filter yang sering digunakan,
    seperti status, tanggal, `mitra_id`, `tuk_id`, dan `scheme_id`.
-   Gunakan timestamp dan soft delete secara selektif.
-   Simpan waktu menggunakan konfigurasi konsisten; tampilan mengikuti
    Asia/Jakarta.
-   Gunakan transaksi database pada proses multi-tabel yang kritis.
-   Hindari menyimpan data sensitif yang tidak diperlukan.

## 12. Kebutuhan Nonfungsional

### 12.1 Keamanan

-   Autentikasi aman dan password hashing bawaan Laravel.
-   RBAC dan policy/gate untuk semua aksi penting.
-   Tenant scoping untuk data mitra dan TUK.
-   Validasi server-side pada semua input.
-   Proteksi CSRF, XSS, SQL injection, dan mass assignment.
-   Rate limiting pada login dan endpoint sensitif.
-   File upload dibatasi berdasarkan MIME type, ukuran, dan ekstensi
    yang diizinkan.
-   Dokumen pribadi disimpan pada private storage.
-   Unduhan dokumen melalui controller yang memeriksa izin.
-   Rahasia aplikasi dan kredensial tidak disimpan di repository.
-   Audit log untuk aktivitas kritis.
-   Backup database dan uji pemulihan berkala.
-   Terapkan prinsip pelindungan data pribadi sesuai peraturan yang
    berlaku, termasuk UU Nomor 27 Tahun 2022 tentang Pelindungan Data
    Pribadi.

### 12.2 Kinerja

-   Halaman daftar menggunakan pagination.
-   Query menggunakan eager loading untuk mengurangi N+1.
-   Index database dibuat berdasarkan pola akses.
-   Proses berat seperti pembuatan PDF massal dapat dijalankan melalui
    queue.
-   Target waktu respons awal: mayoritas halaman operasional di bawah 3
    detik pada lingkungan dan beban uji yang disepakati. Target final
    ditentukan melalui pengujian.

### 12.3 Ketersediaan dan Keandalan

-   Aplikasi berjalan melalui Docker Compose pada lingkungan
    pengembangan/staging.
-   Database menggunakan persistent volume.
-   Health check tersedia untuk layanan penting.
-   Prosedur backup dan restore didokumentasikan.
-   Kegagalan layanan notifikasi tidak boleh merusak transaksi
    sertifikasi.

### 12.4 Kemudahan Penggunaan

-   Antarmuka responsif untuk desktop, tablet, dan ponsel.
-   Bahasa antarmuka menggunakan Bahasa Indonesia.
-   Form memiliki label, validasi, pesan kesalahan, dan petunjuk yang
    jelas.
-   Dashboard dan menu disesuaikan dengan peran.
-   Status proses menggunakan istilah yang konsisten.

### 12.5 Pemeliharaan

-   Kode mengikuti standar Laravel dan PSR yang relevan.
-   Modul memiliki tanggung jawab yang jelas.
-   Migrasi dan seeder tersedia.
-   Pengujian otomatis dibuat untuk alur bisnis kritis.
-   README memuat instalasi, konfigurasi, pengujian, dan deployment.

## 13. Privasi dan Tata Kelola Data

-   Sistem hanya mengumpulkan data yang diperlukan untuk proses
    sertifikasi.
-   Tujuan pemrosesan dan akses data harus jelas.
-   Data pribadi hanya dapat diakses oleh pengguna yang berwenang.
-   Dokumen identitas dan bukti asesmen tidak boleh tersedia melalui URL
    publik langsung.
-   Halaman verifikasi sertifikat hanya menampilkan data minimum.
-   Kebijakan retensi, pengarsipan, koreksi, dan penghapusan data harus
    ditetapkan oleh LSP.
-   Akses dan perubahan data penting direkam.
-   Pengelolaan insiden keamanan dan kebocoran data mengikuti prosedur
    organisasi dan ketentuan hukum yang berlaku.

## 14. Acceptance Criteria Tingkat Produk

Produk dianggap memenuhi baseline PRD apabila: 1. Tujuh peran dapat
login dan memperoleh hak akses sesuai matriks kewenangan. 2. Mitra dapat
dibuat dan dihubungkan dengan tepat satu TUK. 3. Database menolak relasi
lebih dari satu TUK untuk mitra yang sama. 4. Admin Mitra tidak dapat
melihat atau mengubah data mitra lain, termasuk melalui manipulasi
URL/API. 5. Admin TUK hanya dapat mengakses data TUK yang ditetapkan. 6.
Asesi dapat didaftarkan dan memiliki nomor registrasi unik. 7. APL-01
dan dokumen dapat dikirim, diverifikasi, direvisi, dan memiliki riwayat.
8. APL-02 dapat diisi sesuai skema. 9. Admin LSP dapat membuat jadwal
dan menetapkan asesor yang memenuhi syarat. 10. Sistem mendeteksi
konflik jadwal asesor. 11. Asesor dapat mengisi instrumen, bukti, hasil,
dan rekomendasi. 12. Rekomendasi asesor dan keputusan sertifikasi
disimpan terpisah. 13. Sertifikat tidak dapat diterbitkan tanpa
keputusan kompeten yang sah. 14. Sertifikat memiliki nomor unik dan QR
Code yang mengarah ke verifikasi. 15. Halaman verifikasi tidak
membocorkan data pribadi yang tidak diperlukan. 16. Laporan dapat
difilter sesuai hak akses. 17. Aktivitas penting tercatat dalam audit
log. 18. Pengujian otomatis mencakup alur utama dan pembatasan akses.
19. Aplikasi dapat dijalankan melalui Docker Compose sesuai dokumentasi.
20. Backup dan prosedur restore terdokumentasi dan telah diuji pada
lingkungan nonproduksi.

## 15. Rencana Pengembangan -- 24 Sprint

  -----------------------------------------------------------------------
  Sprint                  Fokus                   Hasil Utama
  ----------------------- ----------------------- -----------------------
  01                      Foundation proyek       Laravel 12, Docker,
                                                  PostgreSQL, AdminLTE,
                                                  struktur modular,
                                                  health check

  02                      Database dan migrasi    ERD awal, migrations,
                                                  foreign key, index,
                                                  seeder dasar

  03                      Autentikasi             Login, logout, profil,
                                                  reset password

  04                      Role dan permission     Tujuh role, permission,
                                                  policy, tenant scoping

  05                      Dashboard               Dashboard berbeda
                                                  sesuai peran

  06                      Manajemen mitra         CRUD mitra dan status
                                                  kerja sama

  07                      Manajemen TUK           CRUD TUK dan relasi
                                                  satu TUK per mitra

  08                      Manajemen asesor        Profil, status,
                                                  dokumen, kewenangan
                                                  skema

  09                      Manajemen skema         CRUD skema dan
                                                  persyaratan

  10                      Unit kompetensi         Unit, elemen, KUK,
                                                  instrumen dasar

  11                      Pendaftaran asesi       Registrasi oleh mitra
                                                  dan/atau mandiri

  12                      APL-01                  Formulir, draft,
                                                  submit, unggah dokumen

  13                      APL-02                  Form asesmen mandiri
                                                  berdasarkan skema

  14                      Verifikasi administrasi Verifikasi dokumen dan
                                                  mekanisme revisi

  15                      Penjadwalan             Jadwal, TUK, peserta,
                                                  validasi konflik

  16                      Penugasan asesor        Penetapan asesor dan
                                                  validasi kewenangan

  17                      Administrasi asesmen    Instrumen, pelaksanaan,
                                                  bukti, catatan

  18                      Hasil dan rekomendasi   Hasil per unit/KUK dan
                                                  rekomendasi K/BK

  19                      Keputusan sertifikasi   Proses keputusan formal
                                                  dan otorisasi

  20                      Sertifikat digital      PDF, nomor sertifikat,
                                                  QR, verifikasi

  21                      Pembayaran dan          Pencatatan pembayaran
                          notifikasi              dan pemberitahuan

  22                      Laporan                 Dashboard analitik,
                                                  laporan, ekspor

  23                      Pengujian dan keamanan  UAT, regression,
                                                  security review,
                                                  perbaikan

  24                      Deployment              Konfigurasi produksi,
                                                  backup, monitoring,
                                                  dokumentasi
  -----------------------------------------------------------------------

Setiap sprint wajib memiliki: tujuan, ruang lingkup, daftar tugas,
perubahan database, perubahan UI/API, pengujian, acceptance criteria,
dokumentasi, dan ringkasan hasil. Sprint berikutnya tidak boleh
menghapus atau merusak fungsi sprint sebelumnya.

## 16. Strategi Pengujian

### 16.1 Jenis Pengujian

-   Unit test untuk service, policy, dan aturan bisnis.
-   Feature test untuk endpoint, form, dan alur pengguna.
-   Integration test untuk database, file storage, PDF, QR, dan
    notifikasi.
-   Authorization test untuk setiap role dan batas data mitra/TUK.
-   Validation test untuk formulir dan unggahan dokumen.
-   Regression test pada setiap sprint.
-   User Acceptance Test (UAT) bersama perwakilan LSP, mitra, TUK,
    asesor, dan asesi.
-   Security review sebelum produksi.

### 16.2 Skenario Uji Kritis

-   Admin Mitra A mencoba mengakses data Mitra B.
-   Admin TUK mencoba mengakses TUK lain.
-   Asesor mencoba membuka asesmen yang tidak ditugaskan.
-   Asesi mencoba membuka pendaftaran milik asesi lain.
-   Mitra mencoba membuat TUK kedua.
-   Jadwal dibuat dengan asesor yang sudah memiliki jadwal bentrok.
-   Sertifikat dicoba diterbitkan sebelum keputusan kompeten.
-   QR Code sertifikat tidak valid atau sertifikat dibatalkan.
-   Dokumen privat dicoba diakses tanpa autentikasi/otorisasi.

## 17. Risiko dan Mitigasi

  -----------------------------------------------------------------------
  Risiko                  Dampak                  Mitigasi
  ----------------------- ----------------------- -----------------------
  SOP dan format dokumen  Alur sistem tidak       Validasi alur dan
  belum final             sesuai praktik resmi    template bersama LSP
                                                  sebelum sprint terkait

  Perubahan               Perubahan struktur data Gunakan data referensi
  skema/ketentuan         dan proses              berversi dan
                                                  konfigurasi

  Kesalahan pembatasan    Kebocoran data          Policy, global scope
  data mitra                                      yang teruji, dan test
                                                  lintas tenant

  Konflik jadwal          Gangguan pelaksanaan    Validasi konflik dan
  asesor/TUK                                      mekanisme perubahan
                                                  jadwal

  Dokumen pribadi         Risiko privasi          Private storage,
  terekspos                                       signed/authorized
                                                  download, audit log

  Keputusan sertifikasi   Risiko operasional dan  Pemisahan rekomendasi
  tidak sah               kepatuhan               dan keputusan serta
                                                  kontrol otorisasi

  Kegagalan layanan       Notifikasi/pembayaran   Queue, retry,
  eksternal               terganggu               pencatatan status, dan
                                                  proses manual cadangan

  Kehilangan data         Gangguan operasional    Backup berkala dan uji
                                                  restore

  Ketidakcocokan          Kegagalan build/deploy  Verifikasi
  dependensi                                      kompatibilitas paket
                                                  dan penguncian versi
  -----------------------------------------------------------------------

## 18. Asumsi dan Hal yang Harus Dikonfirmasi

Asumsi baseline: - LSP Komsindo mengelola beberapa mitra. - Setiap mitra
memiliki tepat satu TUK. - Terdapat tujuh peran utama seperti yang
didefinisikan pada PRD. - Sistem menggunakan Laravel 12, PHP 8.3,
PostgreSQL, AdminLTE 4, dan Docker. - Pendaftaran mandiri dapat
diaktifkan atau dinonaktifkan oleh Admin LSP. - Pembayaran dan
notifikasi eksternal dapat diimplementasikan setelah mekanisme dan
penyedia diputuskan.

Hal yang harus dikonfirmasi sebelum produksi: 1. SOP resmi pendaftaran,
asesmen, keputusan, dan penerbitan sertifikat. 2. Format dan versi resmi
APL-01, APL-02, instrumen, berita acara, dan dokumen lain. 3. Daftar
skema, unit kompetensi, elemen, dan KUK yang akan dimasukkan. 4.
Kewenangan final untuk keputusan sertifikasi dan penandatangan
sertifikat. 5. Aturan masa berlaku, perpanjangan, pembatalan, dan
pencabutan sertifikat. 6. Aturan kapasitas TUK dan pengelolaan jadwal.
7. Apakah satu jadwal dapat melibatkan beberapa asesor dan bagaimana
pembagian tugasnya. 8. Metode pembayaran, tarif, dan bukti pembayaran
jika fitur pembayaran digunakan. 9. Kanal notifikasi dan akun layanan
yang akan digunakan. 10. Kebijakan retensi data dan dokumen. 11.
Kebutuhan integrasi eksternal dan ketersediaan API resmi. 12. Identitas
visual, template sertifikat, nomor registrasi, dan format penomoran
resmi.

## 19. Definisi Istilah

  Istilah          Definisi
  ---------------- --------------------------------------------------------
  LSP              Lembaga Sertifikasi Profesi
  TUK              Tempat Uji Kompetensi
  Asesi            Peserta yang mengikuti proses asesmen/sertifikasi
  Asesor           Personel yang melaksanakan asesmen kompetensi
  APL-01           Formulir permohonan sertifikasi kompetensi
  APL-02           Formulir asesmen mandiri sesuai skema
  K                Kompeten
  BK               Belum Kompeten
  KUK              Kriteria Unjuk Kerja
  RBAC             Role-Based Access Control
  Tenant Scoping   Pembatasan akses data berdasarkan organisasi/mitra
  Audit Log        Rekaman aktivitas dan perubahan penting dalam sistem
  QR Code          Kode dua dimensi untuk mengakses verifikasi sertifikat

## 20. Persetujuan Dokumen

Dokumen ini merupakan baseline kebutuhan produk dan perlu ditinjau serta
disetujui oleh pemangku kepentingan sebelum dijadikan acuan final
pengembangan.

  Peran                                Nama   Tanggal   Tanda Tangan
  ------------------------------------ ------ --------- --------------
  Direktur LSP Komsindo                                 
  Penanggung Jawab Sistem                               
  Perwakilan Operasional Sertifikasi                    
  Perwakilan Mitra                                      

------------------------------------------------------------------------

**Akhir Dokumen PRD SIM-SERTI KOMSINDO -- Versi 1.0**
