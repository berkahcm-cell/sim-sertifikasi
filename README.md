# SIM-SERTI KOMSINDO

Sistem Informasi Manajemen Sertifikasi Kompetensi untuk LSP Komsindo. Aplikasi web berbasis Laravel 12 dan modular monolith yang mengelola proses sertifikasi kompetensi secara terintegrasi, mulai dari master data, pendaftaran Asesi, APL-01/APL-02, penjadwalan dan penugasan Asesor, pelaksanaan asesmen, hasil K/BK, keputusan sertifikasi, penerbitan sertifikat digital, pembayaran, pelaporan, portal publik, hingga Backup & Restore.

> **Status pengembangan saat ini: fitur inti aplikasi telah tersedia hingga Backup & Restore, Dashboard Modular, dan Navigasi Cepat.**
>
> Implementasi mencakup fondasi autentikasi dan RBAC, master data, seluruh alur sertifikasi, sertifikat digital dan verifikasi publik, pembayaran dan notifikasi, pendaftaran mandiri, Portal Informasi Publik, WhatsApp Click-to-Chat, laporan dan ekspor, administrasi asesmen, administrasi dan pelaporan fisik sertifikasi, Pengaturan Aplikasi, Backup & Restore, dashboard modular, dan navigasi cepat semua role.
>
> **Catatan kesiapan produksi:** verifikasi runtime Docker, restore ke server staging terpisah, queue async restore, dan object storage S3 belum diuji end-to-end pada lingkungan pengembangan lokal. Aplikasi belum boleh diklaim siap produksi penuh sebelum verifikasi tersebut dan pengujian regresi menyeluruh dilakukan. Lihat [Batasan dan Catatan Produksi](#batasan-dan-catatan-produksi).

## Daftar Isi

- [Tentang Aplikasi](#tentang-aplikasi)
- [Ringkasan Teknologi](#ringkasan-teknologi)
- [Role dan Hak Akses](#role-dan-hak-akses)
- [Fitur Lengkap](#fitur-lengkap)
- [Alur Utama Sertifikasi](#alur-utama-sertifikasi)
- [Persyaratan Sistem](#persyaratan-sistem)
- [Instalasi dan Menjalankan Aplikasi](#instalasi-dan-menjalankan-aplikasi)
- [Konfigurasi Environment](#konfigurasi-environment)
- [Scheduler dan Queue Worker](#scheduler-dan-queue-worker)
- [Seeder, Akun, dan RBAC](#seeder-akun-dan-rbac)
- [Route Utama](#route-utama)
- [Struktur Proyek](#struktur-proyek)
- [Testing](#testing)
- [Keamanan](#keamanan)
- [Batasan dan Catatan Produksi](#batasan-dan-catatan-produksi)
- [Troubleshooting](#troubleshooting)
- [Dokumentasi](#dokumentasi)
- [Lisensi](#lisensi)

## Tentang Aplikasi

SIM-SERTI KOMSINDO digunakan oleh LSP Komsindo untuk mengelola proses sertifikasi kompetensi secara terintegrasi. Aplikasi menerapkan:

- **Modular monolith** Laravel 12 dengan modul terpisah di `app/Modules`.
- **RBAC granular** berbasis Spatie Laravel Permission, Policy, dan `DataScope` per role/tenant.
- **Database PostgreSQL saja** untuk aplikasi dan pengujian (tanpa SQLite).
- **UI bahasa Indonesia** dengan AdminLTE 4, Bootstrap 5, Blade, dan Vite.
- **Zona waktu `Asia/Jakarta`**, locale `id`, dan mata uang `IDR`.
- **Penyimpanan dokumen privat** di luar `public`, dengan unduhan terotorisasi dan audit log.
- **Audit trail append-only** untuk aktivitas penting, tanpa menyimpan password/token rahasia.
- **Data nyata dari PostgreSQL** untuk dashboard, laporan, progress, dan rekap; bukan angka hardcoded.

Inventaris kode saat README ini disusun:

- **28 direktori modul** di `app/Modules`.
- **665+ route** terdaftar (`php artisan route:list`).
- **308 permission** katalog pada `PermissionCatalog` (termasuk 26 permission `physical-admin.*`).
- **7 role inti**: `superadmin`, `admin_lsp`, `direktur`, `admin_mitra`, `admin_tuk`, `asesor`, `asesi`.

## Ringkasan Teknologi

| Komponen | Implementasi |
| --- | --- |
| Backend | Laravel 12, PHP 8.2+ (`composer.json`), target Docker PHP 8.3 |
| Database | PostgreSQL 14+ (Docker: PostgreSQL 16 client/server stack), tanpa SQLite |
| UI | AdminLTE 4.10, Bootstrap 5.3, Bootstrap Icons, Chart.js, FullCalendar |
| Asset build | Vite 7, Node.js 22+, NPM 10+ |
| Web server | Nginx 1.27 + PHP-FPM |
| Container | Docker multi-stage + Docker Compose (`app`, `nginx`, `postgres`, `scheduler`, `queue`, `assets`) |
| Arsitektur | Modular Monolith |
| RBAC | Spatie Laravel Permission 6.25 |
| Dokumen & ekspor | Dompdf, PhpSpreadsheet, DOCX |
| Backup | `pg_dump`/`pg_restore`, ZIP, manifest SHA-256, AES-256-GCM opsional |
| Testing | PHPUnit 11, PostgreSQL test database `sim_serti_komsindo_test` |
| Zona waktu | `Asia/Jakarta` |
| Locale | `id` |
| Mata uang | `IDR` |

## Role dan Hak Akses

| Role | Cakupan utama |
| --- | --- |
| `superadmin` | Seluruh permission katalog, pengelolaan role/permission, Pengaturan Aplikasi, Backup & Restore, restore data, serta konfigurasi sistem. |
| `admin_lsp` | Operasional LSP sesuai permission: master data, pendaftaran, jadwal, asesmen, keputusan, sertifikat, pembayaran, laporan, portal publik, WhatsApp, dan monitoring backup. |
| `direktur` | Monitoring, laporan, dan sebagian akses baca sesuai permission; bukan pelaksana operasional harian. |
| `admin_mitra` | Data dibatasi `mitra_id` miliknya: mitra, TUK, asesor, pendaftaran/jadwal yang terkait, laporan sesuai cakupan, dan fitur yang diizinkan. |
| `admin_tuk` | Data dibatasi `tuk_id` miliknya: TUK, fasilitas, dokumen, jadwal, asesmen, dan laporan sesuai cakupan. |
| `asesor` | Penugasan, jadwal, pelaksanaan asesmen, instrumen, hasil K/BK, rekomendasi, dan WhatsApp untuk asesi yang ditugaskan. |
| `asesi` | Profil sendiri, pendaftaran mandiri, APL-01, APL-02, jadwal, pembayaran, notifikasi, dan sertifikat miliknya. |

Prinsip keamanan akses:

- Route dilindungi middleware `auth`, `role`, dan/atau `permission`.
- Record dilindungi Policy; query dibatasi `DataScope` sesuai role dan tenant.
- Akses lintas mitra/TUK/penugasan/akun ditolak dengan `403`, termasuk melalui manipulasi ID (IDOR).
- Superadmin selalu memegang seluruh permission; role inti tidak dapat diganti nama atau dihapus.
- Menu sidebar dan Navigasi Cepat mengikuti permission serta ketersediaan modul.

## Fitur Lengkap

### 1. Fondasi, Autentikasi, dan Manajemen Pengguna

- Login email/username, logout aman (POST), lupa/reset password, dan aktivasi akun.
- Manajemen pengguna: pencarian, filter, sorting, pagination, validasi relasi mitra/TUK, aktif/nonaktif akun, dan foto profil privat.
- Profil pengguna, ubah password, riwayat login, dan audit log pengguna.
- Login throttling 5 percobaan per identifier + IP.
- Seeder idempoten: `RoleSeeder`, `PermissionSeeder`, `RolePermissionSeeder`, dan agregator `RbacSeeder`.
- Command `app:bootstrap-superadmin` untuk membuat Superadmin pertama.
- Pengelolaan role dan permission: `/roles`, `/roles/{role}`, `/roles/{role}/permissions`, `/permissions`.
- Guard penugasan role: hanya pemegang `users.assign_role`; hanya Superadmin yang boleh memberikan role Superadmin.
- Audit log append-only dan immutable untuk pembuatan/perubahan/penghapusan role dan permission.

### 2. Dashboard Modular dan Navigasi Cepat

- Tujuh dashboard role: `superadmin`, `admin_lsp`, `direktur`, `admin_mitra`, `admin_tuk`, `asesor`, dan `asesi`.
- `/dashboard` memilih dashboard sesuai role; route `/dashboard/{role}` dilindungi middleware `role`.
- Registry `config/dashboard_modules.php` menjadi sumber kartu modul, sidebar berkelompok, dan pencarian modul dashboard.
- KPI, grafik Chart.js, dan tabel dihitung dari PostgreSQL dengan SQL agregasi.
- Filter tanggal: hari ini, 7 hari, 30 hari, bulan ini, tahun ini, dan rentang khusus tervalidasi (`Asia/Jakarta`).
- Cache dashboard per role + scope + rentang dengan invalidasi otomatis saat data sumber berubah.
- **Navigasi Cepat** mencakup seluruh role; hanya menautkan modul yang tersedia dan mendukung parameter route dengan fallback aman.
- Tautan Admin TUK ke fasilitas/dokumen dibatasi sesuai `tuk_id` pengguna.
- Empty state tanpa membuat tabel duplikat atau angka hardcoded.

### 3. Manajemen Mitra

- CRUD mitra dengan pencarian nama/kode/email/legalitas/PIC, filter status/jenis lembaga, sorting tervalidasi, pagination, badge status, dan empty state.
- Data kelembagaan, alamat lengkap, kontak/PIC, pimpinan, legalitas, periode kerja sama, dan catatan.
- Kode mitra unik dengan pembuatan otomatis bila dikosongkan.
- Status `draft`, `menunggu_verifikasi`, `aktif`, `ditangguhkan`, `nonaktif`, `ditolak` dengan transisi terkontrol dan alasan wajib untuk penangguhan/penolakan/penonaktifan.
- Dokumen legalitas/kerja sama pada penyimpanan privat dengan validasi MIME/ekstensi/ukuran, nama acak, unduhan terotorisasi, verifikasi, penghapusan, dan audit.
- Relasi satu mitra satu TUK ditegakkan unique constraint `tuks.mitra_id` dan service; `mitra_id` tidak dapat dipindahkan saat update TUK.
- Akun Admin Mitra dengan role RBAC, password acak ter-hash, tautan reset/aktivasi via email, serta aktivasi/nonaktivasi akun.
- Admin Mitra hanya melihat data, dokumen, dan riwayat miliknya; tidak dapat mengubah data/status/dokumen/akun.
- Riwayat aktivitas mitra berbasis `audit_logs`.

### 4. Manajemen TUK

- CRUD profil TUK: identitas, jenis, alamat lengkap, kontak, penanggung jawab, kapasitas, masa berlaku, dan catatan.
- Kode TUK unik dengan pembuatan otomatis bila dikosongkan.
- Status `draft`, `menunggu_verifikasi`, `aktif`, `perlu_perbaikan`, `ditangguhkan`, `nonaktif`, `ditolak` dengan transisi dan alasan wajib untuk perbaikan/penolakan/penangguhan/penonaktifan.
- Fasilitas terstruktur pada `tuk_facilities` (kategori, deskripsi, jumlah, kondisi, catatan) dengan relasi `facilityItems()`.
- Dokumen TUK di `storage/app/private/tuks/{id}/documents` dengan validasi, nama acak, unduhan terotorisasi, verifikasi, penghapusan, dan audit.
- Halaman detail memuat profil, mitra induk, alamat/kontak, penanggung jawab, status/verifikasi, fasilitas, dokumen, ringkasan jadwal, dan riwayat aktivitas.
- Admin TUK hanya mengakses TUK miliknya dan tidak dapat memverifikasi status sendiri; Admin Mitra hanya TUK mitranya; Asesor hanya TUK dengan penugasan sah; Asesi hanya TUK terkait pendaftarannya.
- Hapus fisik TUK dengan riwayat operasional ditolak; pengarsipan memakai soft delete.

### 5. Manajemen Asesor

- CRUD profil asesor: nama, gelar, NIK, nomor registrasi unik, nomor sertifikat, masa berlaku, kontak, alamat, relasi mitra/TUK, akun pengguna tertaut, dan catatan internal.
- Kualifikasi/kompetensi pada `assessor_qualifications` (jenis, nama, nomor dokumen, penerbit, tanggal terbit/kedaluwarsa, status aktif, catatan).
- Kewenangan skema pada pivot `assessor_schemes` dengan tanggal pemberian/berakhir dan status aktif; penonaktifan tidak menghapus riwayat.
- Dokumen privat asesor di `storage/app/private/assessors/{id}/documents` dengan validasi, verifikasi, penghapusan, dan audit.
- Status `active`, `suspended`, `inactive`, `expired`, `archived` dengan transisi terkontrol dan alasan wajib untuk penangguhan/penonaktifan/kedaluwarsa/pengarsipan.
- Import Asesor melalui `/assessors/import` (template, pratinjau, pemetaan, konfirmasi, laporan hasil CSV, antrean untuk berkas besar).
- DataScope: Admin LSP/Direktur melihat semua; Admin Mitra hanya asesor mitranya; Admin TUK hanya asesor TUK-nya; Asesor hanya profil miliknya.

### 6. Manajemen Skema Sertifikasi

- CRUD skema: kode unik, nama, jenis/kategori, deskripsi/tujuan, persyaratan, nomor dokumen/penetapan, versi, tanggal mulai/akhir berlaku, tanggal peninjauan, dan catatan internal.
- Status `draft`, `menunggu_verifikasi`, `aktif`, `perlu_perbaikan`, `ditangguhkan`, `nonaktif`, `kedaluwarsa` dengan transisi tervalidasi dan alasan wajib untuk perbaikan/penangguhan/penonaktifan/kedaluwarsa.
- Skema baru selalu draft; aktivasi hanya melalui aksi resmi dengan verifikasi dan audit.
- Riwayat versi pada `scheme_versions` sebagai snapshot imutabel; versi baru memerlukan verifikasi ulang.
- Skema dengan riwayat pendaftaran/jadwal/sertifikat tidak dapat diubah identitasnya; perubahan harus melalui versi baru.
- Dokumen privat pada `storage/app/private/schemes/{id}/documents` dengan validasi, unduhan terotorisasi, penggantian, penghapusan, dan audit.
- Relasi asesor–skema memakai pivot `assessor_schemes` tanpa duplikasi.
- DataScope: Superadmin/Admin LSP/Direktur melihat semua; Asesor hanya skema dengan kewenangan aktif; Asesi hanya skema aktif, terpublikasi, dan masih berlaku.
- Pengarsipan memakai soft delete hanya untuk Superadmin tanpa riwayat operasional dan tanpa dependensi unit/instrumen.

### 7. Manajemen Unit Kompetensi dan KUK

- CRUD unit kompetensi dengan hierarki skema → unit → elemen → Kriteria Unjuk Kerja (KUK).
- Status aktif/nonaktif, pengurutan, proteksi data historis, dan relasi ke skema/versi.
- Import CSV dengan pratinjau, validasi, pemetaan, riwayat, dan pembatalan.
- Export CSV hierarki dan daftar unit.
- Pembatasan akses berbasis role dan `DataScope`.
- Audit untuk pembuatan/perubahan/status/arsip elemen/KUK, import, dan export.

### 8. Master Asesi dan Pendaftaran Mandiri

- CRUD Master Asesi: data pribadi, pekerjaan, alamat, kontak, NIK unik, nomor unik, dokumen privat, verifikasi, revisi, perubahan identitas, dan aktivasi akun.
- Import massal data Asesi melalui `/admin/asesi/impor` dengan template, pratinjau, pemetaan kolom manual, mode import, laporan hasil CSV, dan pemrosesan antrean per potongan.
- Batch import tercatat pada `applicant_import_batches`, dengan undangan aktivasi akun dan pemisahan tegas dari data pendaftaran sertifikasi.
- Pendaftaran mandiri Asesi melalui `/register/asesi`: verifikasi akun, pemilihan skema aktif, data pribadi/pekerjaan, persyaratan, dan bukti pendaftaran.
- Satu sistem registrasi: pendaftaran mandiri dan pendaftaran dari portal Asesi memakai modul `Registration` yang sama.
- Portal Asesi: `/asesi/profil`, `/asesi/pendaftaran`, `/asesi/pendaftaran/baru`, bukti pendaftaran, serta pengelolaan APL-01/APL-02 milik sendiri.

### 9. Pendaftaran, APL-01, APL-02, dan Verifikasi Administrasi

- Pendaftaran sertifikasi dengan nomor otomatis, alur status, dashboard, bukti pendaftaran, dan integrasi master Asesi/skema/mitra/TUK.
- APL-01: formulir data pribadi/pekerjaan, persyaratan per skema, dokumen privat berversi, alur verifikasi, pratinjau, dan PDF.
- APL-02: formulir asesmen mandiri, jawaban K/BK, bukti privat, pratinjau, PDF, dan status.
- Verifikasi administrasi dokumen APL-01 dan pendaftaran oleh Admin LSP/role berwenang: verifikasi, permintaan revisi, penolakan, dan alasan.
- Hanya pendaftaran `verified` dengan APL-01 `verified` dan APL-02 `accepted` yang dapat dijadwalkan.
- Dokumen disimpan privat; unduhan melalui route ber-policy dengan header `no-store` dan `nosniff`.

### 10. Penjadwalan Asesmen

- Modul jadwal di `/admin/assessment-schedules` untuk membuat jadwal dari pendaftaran yang sudah terverifikasi administrasi.
- Jadwal menyimpan skema dan versi skema, Mitra, TUK, tanggal, waktu, batas pendaftaran, kapasitas, lokasi, ruang, dan snapshot data master.
- Manajemen peserta: tambah, bulk, konfirmasi, batal, transfer; publikasi jadwal; kalender (FullCalendar); export; reschedule; mulai/selesai/batal.
- Panel Asesi: `/asesi/jadwal-asesmen` untuk melihat jadwal terkait.
- Validasi benturan, kapasitas, dan status; audit dan notifikasi in-app.

### 11. Penugasan Asesor

- Modul di `/admin/assessor-assignments` dan panel Asesor `/asesor/penugasan-saya`.
- Penugasan asesor ke jadwal, pemeriksaan kelayakan, kewenangan skema, benturan, ketersediaan, dan kesiapan pelaksanaan.
- Aksi konfirmasi, terima/tolak oleh Asesor, penggantian (replacement), pembatalan, dan permintaan persyaratan.
- Ketersediaan asesor dan penugasan aktif dibatasi `DataScope`; Admin Mitra/TUK/Direktur bersifat baca sesuai cakupan, Asesor hanya penugasannya sendiri.

### 12. Pelaksanaan Asesmen dan Instrumen

- Modul pelaksanaan di `/admin/assessment-executions` dan `/asesor/pelaksanaan-asesmen`.
- `execution_number` unik, snapshot skema, prasyarat APL-01 `verified`, APL-02 `accepted`, pendaftaran `verified`, asesi aktif, dan penugasan asesor yang siap.
- Master instrumen per skema/versi dengan bagian, butir, tipe jawaban, opsi tervalidasi, status, masa berlaku, dan pengarsipan.
- Snapshot instrumen dibekukan saat dilampirkan sehingga perubahan master tidak mengubah dokumen berjalan.
- Rencana asesmen, pengisian instrumen, catatan KUK, bukti privat, observasi, dan catatan pelaksanaan.
- Alur penyerahan → penguncian → pengembalian untuk perbaikan → penyerahan ulang → penerimaan administratif, dengan `correction_count` dan alasan pengembalian.
- Pratinjau cetak internal berlabel **DRAFT**; keputusan K/BK final berada di modul keputusan sertifikasi.

### 13. Hasil Asesmen K/BK dan Rekomendasi Asesor

- Penilaian Kompeten/Belum Kompeten per KUK untuk seluruh unit, elemen, dan KUK dari pelaksanaan.
- Justifikasi minimal 10 karakter, metode asesmen, ringkasan bukti, catatan internal, identitas dan waktu asesor.
- Evaluasi dan penautan bukti `assessment_evidences` ke satu/beberapa KUK tanpa menggandakan berkas.
- Validasi kelengkapan: seluruh KUK wajib dinilai, justifikasi wajib, ringkasan/rekomendasi/justifikasi profesional wajib sebelum pengajuan, dan konsistensi rekomendasi terhadap hasil KUK.
- Rekomendasi asesor Kompeten/Belum Kompeten dengan ringkasan, justifikasi profesional, catatan khusus, konfirmasi pengajuan, dan penguncian setelah diajukan.
- Alur review administratif: terima, kembalikan dengan alasan, ajukan ulang sebagai versi revisi (`version_number` bertambah), tutup laporan; reviewer tidak dapat mengubah K/BK.
- Riwayat `assessment_result_histories`, audit `assessment_result.*`, pratinjau cetak, dan PDF server-side berlabel **DRAFT INTERNAL** dengan hash SHA-256.
- Route: `/admin/assessment-results`, `/asesor/hasil-asesmen`, dan `/assessment-results/{result}`.

### 14. Keputusan Sertifikasi

- Modul `/certification-decisions`; keputusan dibuat manual dari laporan hasil asesmen yang layak dan tidak pernah otomatis dari K/BK atau rekomendasi.
- 13 pemeriksaan kelayakan pada `DecisionEligibilityService` disimpan sebagai snapshot `metadata.eligibility`.
- Nomor `KEP-YYYYMMDD-####` dibuat dengan PostgreSQL advisory transaction lock; versi `max + 1`.
- Pemisahan tegas antara K/BK, rekomendasi asesor, keputusan sertifikasi, dan sertifikat; keputusan tidak menerbitkan sertifikat secara otomatis.
- Status resmi: `draft`, `pending_review`, `under_review`, `returned`, `deferred`, `competent`, `not_yet_competent`, `cancelled`; status `issued` ditolak.
- Penugasan pengambil keputusan, independensi terhadap pembuat/asesi/asesor, penolakan approval ganda, persetujuan kedua opsional, koreksi berversi, lampiran privat, PDF/cetak, riwayat, audit, permission `certification-decision.*`, policy, dan `DataScope`.

### 15. Sertifikat Digital, QR Code, dan Verifikasi Publik

- Penerbitan sertifikat hanya dari keputusan sertifikasi final `competent` yang berlaku dan terotorisasi melalui 12 pemeriksaan kelayakan.
- Nomor sertifikat unik dibuat dalam transaksi terkunci PostgreSQL dengan format dan kebijakan reset yang dapat diatur Superadmin.
- Snapshot data dibekukan saat penerbitan; PDF dikunci dengan SHA-256 (`pdf_hash`) dan tidak dibuat ulang diam-diam.
- QR Code SVG mengarah ke `/verify/{token}` dengan token acak 48 karakter hex; verifikasi publik juga tersedia melalui `/verify` (nomor sertifikat) dan `/cek-sertifikat` (Portal Publik).
- Halaman verifikasi publik tanpa login, dibatasi rate limiter per IP, hanya menampilkan ringkasan minimal tanpa PII/data internal, dan menyamarkan nama pemegang.
- Siklus hidup `not_issued`, `issued`, `active`, `suspended`, `revoked`, `expired`, `replaced`; penggantian, template berversi, pengaturan, penomoran, riwayat append-only, policy, dan `DataScope`.
- Command `certificates:expire` berjalan harian pukul 00:10 `Asia/Jakarta`.
- Route admin: `/certificates`; verifikasi publik: `/verify`, `/verify/{token}`, `/cek-sertifikat`, `/cek-sertifikat/{token}`.

### 16. Pembayaran, Invoice, dan Pusat Notifikasi

- Tarif sertifikasi per skema dan opsional per Mitra dengan periode berlaku; riwayat tarif tidak dapat diubah setelah dipakai invoice.
- Invoice dengan nomor unik, snapshot item/tarif, status, jatuh tempo, pembatalan, cetak, PDF, dan ekspor CSV.
- Pembayaran manual transfer/tunai/metode lain, bukti pembayaran privat dengan checksum, alur verifikasi `submitted → under_review → verified/rejected`, pembayaran sebagian opsional, pembatalan, dan pengembalian dana.
- Payment gateway opsional provider-agnostik dengan webhook bertanda tangan HMAC dan idempoten; default driver `null` agar tidak ada transaksi palsu.
- Portal Asesi: `/payments/my` untuk invoice, pembayaran, bukti, kuitansi, dan inisiasi gateway.
- Pusat notifikasi `/notifications` dan preferensi `/notifications/preferences`; email queued/database mengikuti pengaturan.
- Laporan keuangan `/admin/reports/keuangan` dan halaman `/admin/keuangan`; hanya pembayaran `verified` yang dihitung penerimaan dan invoice `cancelled` dikecualikan.
- Pengingat jatuh tempo `app:send-invoice-due-soon` harian pukul 07:00 `Asia/Jakarta`.
- Modul pembayaran tidak mengubah keputusan kompetensi atau menerbitkan sertifikat; hanya memengaruhi status tagihan.

### 17. Administrasi Asesmen dan Cetak Dokumen

- Area `/admin/administrasi-asesmen` dengan 12 controller, dokumen cetak/PDF/DOCX, berita acara dengan revisi/finalisasi, template, penomoran, registry, dan riwayat cetak.
- Daftar hadir asesi dan asesor, surat tugas asesor, dokumen persiapan, 11 formulir pelaksanaan, berita acara, hasil asesmen, rekomendasi asesor, keputusan sertifikasi, rekap dokumen, dan rekap hasil.
- Label internal **DOKUMEN INTERNAL LSP KOMSINDO** dan catatan bukan dokumen resmi BNSP.
- Scope TUK/asesor melalui `AssessmentAdminScopeService`, permission `assessment-admin.*`, audit, template berversi, dan dukungan penomoran terpusat.
- Ekspor DOCX dan PDF dengan penomoran halaman terjamin.

### Administrasi dan Pelaporan Fisik Sertifikasi

- Area `/admin/administrasi-pelaporan-fisik` dengan grup menu **ADMINISTRASI DAN PELAPORAN FISIK** berisi 20 submenu: Dashboard Administrasi, Daftar Kegiatan Sertifikasi, Dokumen Persiapan Sertifikasi, Daftar Hadir Asesi, Daftar Hadir Asesor, Daftar Hadir Penyelenggara, Surat Tugas Asesor, Surat Keterangan TUK, Berita Acara Pelaksanaan Asesmen, Berita Acara Verifikasi Hasil, Rekap Hasil Asesmen, Rekap Keputusan Sertifikasi, Daftar Sertifikat Terbit, Dokumentasi Kegiatan, Paket Laporan Fisik, Checklist Kelengkapan Laporan, Template Dokumen, Penomoran Dokumen, Riwayat Pencetakan, dan Arsip Dokumen.
- Mengakses data inti yang sudah ada (jadwal, peserta, kehadiran, asesor, hasil, keputusan, sertifikat) tanpa menduplikasi tabel domain; menambah 10 tabel workflow/template/penomoran/paket/checklist (`physical_*`).
- Akses hanya untuk `superadmin`, `admin_lsp`, dan `admin_tuk` (dibatasi `tuk_id`); `direktur`, `admin_mitra`, `asesor`, dan `asesi` ditolak di middleware, permission, scope, dan policy.
- 11 jenis dokumen inti dengan alur draft → pemeriksaan → persetujuan → final → cetak → arsip, koreksi berversi beralasan, imutabilitas dokumen final, penomoran unik transaksional yang terintegrasi dengan pengaturan penomoran aplikasi, serta audit log.
- Paket laporan fisik (administrasi kegiatan dan laporan hasil pelaksanaan) berupa PDF gabungan tunggal Dompdf yang disimpan privat, dengan pengecualian draft/belum final, peringatan dokumen wajib, dan snapshot stabil.
- Template resmi BNSP wajib referensi sumber dan terkunci; template internal dapat dikelola. Target dokumentasi: `docs/physical-certification-report/`.

### 18. Laporan dan Rekapitulasi

- Dashboard laporan di `/admin/reports` dan 12 halaman laporan: Asesi, Pendaftaran, APL-01, APL-02, Mitra, TUK, Kinerja Asesor, Pelaksanaan & Hasil Asesmen, Keputusan Sertifikasi, Sertifikat, serta Keuangan (tab Rekap/Invoice/Pembayaran).
- Filter global terpadu: periode, tahun/bulan, skema, Mitra, TUK, asesor, status, pencarian, pengurutan, dan paginasi; seluruh parameter divalidasi server-side dan tidak dapat memperluas `DataScope`.
- Ekspor privat PDF (Dompdf A4 landscape), XLSX (PhpSpreadsheet), dan CSV (UTF-8 BOM + proteksi formula) dengan header `private, no-store` dan penamaan berkas konsisten.
- Audit `report.open` dan `report.export` tanpa PII; riwayat ekspor di `/admin/reports/exports`.
- 15 permission laporan dan `ReportPolicy`; Asesi tidak memiliki akses laporan internal.
- Modul laporan tidak membuat tabel baru; seluruh data dibaca dari tabel domain yang sudah ada.

### 19. Portal Informasi Publik

- Portal publik tanpa login di `/`: profil LSP (`/profil-lsp`), skema sertifikasi (`/skema-sertifikasi`), jadwal uji (`/jadwal-uji`), uji berlangsung (`/uji-berlangsung`), panduan asesi (`/panduan-asesi`), pengumuman (`/pengumuman`), dan verifikasi sertifikat (`/cek-sertifikat`).
- Publikasi terkendali: skema tampil hanya jika aktif, terpublikasi, dan belum kedaluwarsa; jadwal tampil hanya jika `is_public = true`, sudah dipublikasikan, dan skemanya memenuhi syarat publik.
- Minimisasi data pribadi: halaman publik tidak menampilkan NIK, email, kontak, alamat asesi, hasil individual, atau dokumen internal.
- Pendaftaran publik diarahkan ke satu sistem registrasi yang sama (`/register/asesi`).
- Area pengelolaan konten dan publikasi di `/admin/portal-publik` untuk Admin LSP/Superadmin: panduan, FAQ, pengumuman, banner, publikasi skema/jadwal, pengaturan, audit, dan riwayat publikasi.
- Sanitasi HTML/XSS, CSRF, header keamanan, rate limit verifikasi publik, dan log verifikasi.

### 20. WhatsApp Click-to-Chat dan Progress Sertifikasi

- Notifikasi WhatsApp **Click-to-Chat** (`https://wa.me`) untuk Admin LSP/Superadmin dan Asesor yang ditugaskan; bukan WhatsApp Business API, gateway, atau broadcast otomatis.
- Status `confirmed_sent` adalah **konfirmasi manual pengirim**, bukan bukti pengiriman atau penerimaan dari WhatsApp.
- Pratinjau pesan, buka WhatsApp, konfirmasi manual, pembatalan, riwayat, dan ekspor CSV dengan scoping per role.
- 13 template default dengan 15 placeholder, pengelolaan template, normalisasi nomor E.164, validasi nomor, dan pengaturan nomor pengirim.
- Indikator Progress Sertifikasi dihitung dari 10 indikator data aktual modul terkait; batas penafsiran keputusan kompetensi tetap dijaga.
- Permission `whatsapp.*` granular dan pembersihan log terjadwal `whatsapp:prune-logs` pukul 03:45 `Asia/Jakarta`.
- Route: `/whatsapp`, `/whatsapp/kirim`, `/whatsapp/progress`, `/whatsapp/template`, `/whatsapp/riwayat`, `/whatsapp/pengaturan-nomor`.

### 21. Pengaturan Aplikasi

- Modul terpusat untuk Superadmin di `/admin/application-settings` dengan permission `settings.view` dan `settings.update`.
- Layar: ringkasan, identitas aplikasi & LSP (termasuk unggah/hapus logo), penomoran dokumen, template administrasi asesmen, sertifikat, notifikasi & email, serta pembayaran.
- Logo disimpan di disk privat `local` dan disajikan melalui route publik terkontrol `/app-logo`, tanpa memerlukan `storage:link`.
- Middleware `ApplyApplicationSettings` menerapkan identitas, organisasi, email pengirim, dan default dokumen pada runtime.
- Pengaturan penomoran memengaruhi generator nomor pendaftaran, invoice, pembayaran, dan dokumen administrasi asesmen.
- Semua perubahan dicatat ke audit log; kredensial SMTP dan gateway tetap berada di environment dan tidak disimpan/ditampilkan di layar.
- Modul memakai ulang tabel `system_settings` tanpa migration, seeder, atau permission baru.

### 22. Backup & Restore

- Menu **Administrasi Sistem → Backup & Restore**, URL utama `/admin/backup`, alias kompatibilitas `/admin/backup-restore`.
- Backup **Database** (`pg_dump --format=custom`), **File** (ZIP storage aplikasi), dan **Full** (database + file + manifest) dengan UUID, manifest, checksum SHA-256, status verifikasi, dan deteksi file `corrupted`.
- Enkripsi opsional **AES-256-GCM**; kunci disimpan terpisah di environment dan tidak pernah ditampilkan atau dicatat ke log.
- Penyimpanan privat `storage/app/backups` dengan pengelolaan lokasi penyimpanan (lokal, eksternal, atau object storage S3-compatible).
- Jadwal otomatis harian/mingguan/bulanan/akhir bulan dengan lock anti-overlap, notifikasi, kebijakan retensi, dan perlindungan backup terakhir yang valid.
- Retensi default: harian 7 hari, mingguan 28 hari, bulanan 365 hari, manual 0 (tidak dihapus otomatis); backup protected tidak dihapus.
- Restore database/file/full terstaging khusus **Superadmin**: autentikasi ulang, konfirmasi POST, safety backup, maintenance mode, validasi target environment/database, validasi keamanan arsip, verifikasi pasca-restore, dan audit log.
- Restore tidak pernah dieksekusi melalui `GET`.
- RBAC 16 permission `backup.*`; Superadmin memegang seluruh permission, Admin LSP dan Direktur hanya monitoring/riwayat.
- Perintah terjadwal: `backup:run-due` setiap menit dan `backup:prune` harian pukul 03:30 `Asia/Jakarta`.

### Fitur Pendukung Utama

- Tujuh role inti dengan guard `web`, 282 permission katalog pola `module.action`, Policy untuk record utama, middleware granular, dan DataScope backend.
- Sidebar dinamis berdasarkan permission dengan label dashboard per role.
- Login email/username, logout aman, lupa/reset password, profil, foto privat, riwayat login, dan audit log.
- Command `app:bootstrap-superadmin` dan `app:prune-login-logs` (harian 02:00).
- Pengingat jadwal `app:send-schedule-reminders` harian pukul 08:00 `Asia/Jakarta`.

## Alur Utama Sertifikasi

1. **Master data**: Admin LSP/Superadmin menyiapkan Mitra, TUK, Asesor (kualifikasi dan kewenangan skema), Skema beserta versi, dan Unit Kompetensi/KUK.
2. **Pendaftaran**: Asesi mendaftar mandiri di `/register/asesi` atau melalui portal Asesi; Admin LSP dapat membuat/mengimpor data Asesi.
3. **Dokumen**: Asesi mengisi APL-01 dan APL-02, mengunggah dokumen/bukti privat, lalu mengajukan.
4. **Verifikasi administrasi**: Admin memverifikasi pendaftaran, dokumen APL-01, dan menerima APL-02; pendaftaran berstatus `verified`.
5. **Penjadwalan**: Admin membuat jadwal di `/admin/assessment-schedules`, menambahkan peserta, dan mempublikasikan jadwal.
6. **Penugasan**: Admin menugaskan Asesor di `/admin/assessor-assignments`; Asesor menerima penugasan di `/asesor/penugasan-saya`.
7. **Pelaksanaan**: Asesor melaksanakan asesmen di `/asesor/pelaksanaan-asesmen`, mengisi instrumen, bukti, observasi, lalu menyerahkan.
8. **Hasil dan rekomendasi**: Asesor menilai K/BK per KUK dan mengajukan rekomendasi di `/asesor/hasil-asesmen`; Admin melakukan review administratif di `/admin/assessment-results`.
9. **Keputusan sertifikasi**: Pejabat berwenang membuat dan memproses keputusan berversi di `/certification-decisions` dengan pemeriksaan kelayakan dan independensi.
10. **Sertifikat**: Admin menerbitkan sertifikat digital PDF dan QR di `/certificates` hanya dari keputusan `competent` yang berlaku; publik memverifikasi di `/verify` atau `/cek-sertifikat`.
11. **Pembayaran dan notifikasi**: Tarif, invoice, dan pembayaran dikelola di `/admin/certification-fees`, `/admin/invoices`, `/admin/payments`; Asesi membayar di `/payments/my`.
12. **Pelaporan dan administrasi**: Laporan lintas modul di `/admin/reports`; dokumen administrasi asesmen dicetak di `/admin/administrasi-asesmen`.
13. **Operasional dan keamanan**: Pengaturan aplikasi di `/admin/application-settings`; backup dan restore di `/admin/backup`; audit log tercatat di seluruh modul.

## Persyaratan Sistem

### Docker (disarankan)

- Docker Desktop / Docker Engine 24+
- Docker Compose v2
- Git

### Tanpa Docker

- PHP 8.2+ (target produksi PHP 8.3) dengan ekstensi `pdo_pgsql`, `pgsql`, `mbstring`, `intl`, `zip`, `openssl`, `bcmath`, `fileinfo`, `gd`
- Composer 2
- PostgreSQL 14+
- Node.js 22+ dan NPM 10+
- Git

> Proyek ini **tidak mendukung SQLite** sebagai database aplikasi maupun database test.

## Instalasi dan Menjalankan Aplikasi

### 1. Quick Start dengan Docker

1. Salin environment:

   ```bash
   cp .env.example .env
   ```

   Windows PowerShell:

   ```powershell
   Copy-Item .env.example .env
   ```

2. Isi `DB_PASSWORD` dengan password lokal yang kuat. Jangan commit `.env`.
3. Generate application key:

   ```bash
   docker compose run --rm --no-deps -e RUN_MIGRATIONS=false app php artisan key:generate
   ```

4. Build dan jalankan seluruh service:

   ```bash
   docker compose up -d --build
   ```

5. Periksa status dan log:

   ```bash
   docker compose ps
   docker compose logs -f app
   ```

6. Buka aplikasi:

   - Landing / Portal Publik: <http://localhost:8080>
   - Login: <http://localhost:8080/login>
   - Dashboard: <http://localhost:8080/dashboard>
   - Verifikasi sertifikat: <http://localhost:8080/verify>
   - Health check: <http://localhost:8080/health>

7. Pastikan migrasi, RBAC, dan cache terbaru (aman untuk database berisi data):

   ```bash
   docker compose exec app php artisan migrate --force
   docker compose exec app php artisan db:seed --class=RbacSeeder --force
   docker compose exec app php artisan cache:clear
   ```

8. Buat Superadmin pertama:

   ```bash
   docker compose exec app php artisan app:bootstrap-superadmin
   ```

9. Jalankan test:

   ```bash
   docker compose exec app php artisan test
   ```

Database test `sim_serti_komsindo_test` dibuat otomatis oleh script inisialisasi PostgreSQL saat volume pertama kali dibuat. Service `scheduler` dan `queue` sudah termasuk dalam Docker Compose untuk backup terjadwal, pengingat, pembersihan log, dan antrean pekerjaan.

> Jangan menjalankan `docker compose down -v` pada data penting karena volume database dan backup akan terhapus.

Perintah Docker yang sering dipakai:

```bash
docker compose up -d
docker compose down
docker compose logs -f app nginx
docker compose exec app php artisan migrate --force
docker compose exec app php artisan test
docker compose exec app php artisan tinker
docker compose --profile dev up -d node
```

### 2. Setup Tanpa Docker

1. Buat role dan database PostgreSQL:

   ```sql
   CREATE ROLE sim_serti_user LOGIN PASSWORD 'ganti-password-lokal';
   CREATE DATABASE sim_serti_komsindo OWNER sim_serti_user;
   CREATE DATABASE sim_serti_komsindo_test OWNER sim_serti_user;
   ```

2. Salin environment dan sesuaikan:

   ```dotenv
   APP_URL=http://127.0.0.1:8000
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_PASSWORD=ganti-password-lokal
   ```

3. Install dan siapkan aplikasi:

   ```bash
   composer install
   php artisan key:generate
   npm install
   npm run build
   php artisan migrate --force
   php artisan db:seed --class=RbacSeeder --force
   php artisan cache:clear
   # Opsional untuk data pengembangan: php artisan db:seed --force
   ```

   **Jangan memakai `migrate:fresh` pada database yang berisi data penting.**

4. Buat Superadmin pertama:

   ```bash
   php artisan app:bootstrap-superadmin
   ```

5. Jalankan scheduler dan queue worker di terminal terpisah:

   ```bash
   php artisan schedule:work
   php artisan queue:work --sleep=3 --tries=1 --timeout=3600
   ```

   Untuk produksi, gunakan cron `php artisan schedule:run` setiap menit atau service scheduler, serta process manager untuk queue worker.

6. Jalankan server:

   ```bash
   php artisan serve
   ```

7. Buka aplikasi:

   - Landing / Portal Publik: <http://127.0.0.1:8000>
   - Login: <http://127.0.0.1:8000/login>
   - Dashboard: <http://127.0.0.1:8000/dashboard>
   - Verifikasi sertifikat: <http://127.0.0.1:8000/verify>
   - Health check: <http://127.0.0.1:8000/health>

### 3. Memperbarui Instalasi yang Sudah Ada

Setelah menarik perubahan baru, jalankan:

```bash
composer install
npm install
npm run build
php artisan migrate --force
php artisan db:seed --class=RbacSeeder --force
php artisan cache:clear
```

Jika menu atau permission baru tidak muncul, logout lalu login kembali setelah `cache:clear`. Jangan menggunakan `migrate:fresh` kecuali pada database pengembangan yang memang boleh dikosongkan.

## Konfigurasi Environment

| Variable | Default | Keterangan |
| --- | --- | --- |
| `APP_NAME` | `SIM-SERTI KOMSINDO` | Nama aplikasi |
| `APP_ENV` | `local` | Environment Laravel |
| `APP_DEBUG` | `true` | Harus `false` di production |
| `APP_VERSION` | lihat `.env.example` | Versi aplikasi (dapat disesuaikan) |
| `APP_URL` | `http://localhost:8080` | URL aplikasi |
| `APP_TIMEZONE` | `Asia/Jakarta` | Zona waktu aplikasi |
| `APP_LOCALE` | `id` | Locale aplikasi |
| `APP_ORGANIZATION` | `LSP Komsindo` | Nama organisasi default |
| `APP_CURRENCY` | `IDR` | Mata uang default |
| `DB_CONNECTION` | `pgsql` | Hanya PostgreSQL |
| `DB_HOST` | `postgres` | `127.0.0.1` untuk non-Docker |
| `DB_PORT` | `5432` | Port PostgreSQL |
| `DB_DATABASE` | `sim_serti_komsindo` | Nama database |
| `DB_USERNAME` | `sim_serti_user` | User database |
| `DB_PASSWORD` | *(wajib diisi)* | Jangan commit nilai asli |
| `SESSION_DRIVER` | `database` | Sesi disimpan di PostgreSQL |
| `CACHE_STORE` | `database` | Cache disimpan di PostgreSQL |
| `QUEUE_CONNECTION` | `database` | Antrean disimpan di PostgreSQL |
| `MAIL_MAILER` | `log` | Gunakan `smtp` di production |
| `LOGIN_LOG_RETENTION_DAYS` | `180` | Retensi riwayat login |
| `DASHBOARD_CACHE_TTL` | `300` | TTL cache dashboard (detik) |
| `BACKUP_DISK` | `backups` | Disk default backup (`backups`, `backup_external`, `backup_object`) |
| `BACKUP_LOCAL_ROOT` | `storage/app/backups` | Root penyimpanan lokal privat di luar `public` |
| `BACKUP_ENCRYPTION_KEY` | kosong | Kunci AES-256-GCM 32 byte; wajib untuk backup terenkripsi |
| `BACKUP_PG_BIN` | kosong | Direktori binary PostgreSQL (`pg_dump`, `pg_restore`, `pg_ctl`) |
| `BACKUP_RETENTION_DAILY_DAYS` | `7` | Retensi backup harian |
| `BACKUP_RETENTION_WEEKLY_DAYS` | `28` | Retensi backup mingguan |
| `BACKUP_RETENTION_MONTHLY_DAYS` | `365` | Retensi backup bulanan |
| `BACKUP_RETENTION_MANUAL_DAYS` | `0` | Retensi backup manual (`0` = tidak dihapus otomatis) |
| `BACKUP_RESTORE_ALLOWED_ENVIRONMENTS` | `production` | Environment target restore yang diizinkan (pisah koma) |
| `BACKUP_RESTORE_TARGET_DATABASE` | kosong | Pin nama database target restore (opsional) |
| `BACKUP_RESTORE_MAINTENANCE` | `true` | Aktifkan maintenance mode selama restore |
| `BACKUP_RESTORE_ASYNC` | `false` | Jalankan restore melalui queue worker |
| `PAYMENT_GATEWAY_DRIVER` | `null` | Driver gateway pembayaran; `null` menonaktifkan gateway |
| `PAYMENT_GATEWAY_WEBHOOK_SECRET` | kosong | Secret validasi webhook HMAC; jangan commit nilai asli |
| `WHATSAPP_LOG_RETENTION_DAYS` | `365` | Retensi log notifikasi WhatsApp |
| `WHATSAPP_MAX_BULK_RECIPIENTS` | `50` | Batas penerima pengiriman massal Click-to-Chat |
| `WHATSAPP_PER_PAGE` | `20` | Jumlah baris per halaman WhatsApp |

> Nilai rahasia (`APP_KEY`, `DB_PASSWORD`, `BACKUP_ENCRYPTION_KEY`, `PAYMENT_GATEWAY_WEBHOOK_SECRET`, kredensial SMTP/S3) wajib diisi di environment server dan tidak boleh ditulis di README, tiket, atau log.

### Konfigurasi SMTP Produksi

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_FROM_ADDRESS="no-reply@domain-resmi.go.id"
MAIL_FROM_NAME="${APP_NAME}"
```

Pada `MAIL_MAILER=log`, tautan reset password ditulis ke `storage/logs/laravel.log`; email tidak benar-benar dikirim. Jangan mengklaim pengiriman email berhasil sebelum SMTP diuji.

## Scheduler dan Queue Worker

Aplikasi membutuhkan scheduler dan queue worker untuk operasi terjadwal serta notifikasi antrean.

Jadwal pada `routes/console.php`:

| Waktu (`Asia/Jakarta`) | Command | Fungsi |
| --- | --- | --- |
| Setiap menit | `backup:run-due` | Menjalankan backup terjadwal yang sudah jatuh tempo |
| 00:10 harian | `certificates:expire` | Menandai sertifikat yang melewati masa berlaku sebagai kedaluwarsa |
| 02:00 harian | `app:prune-login-logs` | Membersihkan riwayat login lama |
| 03:30 harian | `backup:prune` | Menghapus backup sesuai kebijakan retensi |
| 03:45 harian | `whatsapp:prune-logs` | Membersihkan log WhatsApp lama |
| 07:00 harian | `app:send-invoice-due-soon` | Mengirim pengingat invoice jatuh tempo |
| 08:00 harian | `app:send-schedule-reminders` | Mengirim pengingat jadwal |

Menjalankan lokal:

```bash
php artisan schedule:work
php artisan queue:work --sleep=3 --tries=1 --timeout=3600
```

Produksi:

- Cron: `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`
- Queue worker dijalankan melalui Supervisor/systemd/Docker service `queue`.
- Di Docker, service `scheduler` dan `queue` sudah tersedia di `docker-compose.yml`; verifikasi dengan `docker compose ps`.

## Seeder, Akun, dan RBAC

Urutan seeding yang disarankan:

```bash
php artisan db:seed --class=RoleSeeder --force
php artisan db:seed --class=PermissionSeeder --force
php artisan db:seed --class=RolePermissionSeeder --force
php artisan db:seed --class=RbacSeeder --force
php artisan db:seed --class=SystemSettingSeeder --force
```

Untuk data pengembangan, `php artisan db:seed --force` dapat dijalankan pada database lokal. Jangan menjalankan seeder data pengembangan di production.

- Seeder tidak membuat akun default.
- Buat Superadmin pertama dengan `php artisan app:bootstrap-superadmin`.
- Setelah seeding RBAC, jalankan `php artisan cache:clear`.
- `RbacSeeder` bersifat idempoten dan memperbarui matriks role/permission, termasuk permission `backup.*`, `whatsapp.*`, `reports.*`, `assessment-admin.*`, dan permission modul lain.

## Route Utama

Daftar route lengkap dapat diperiksa dengan:

```bash
php artisan route:list --except-vendor
```

### Autentikasi, Profil, dan RBAC

| URI | Keterangan |
| --- | --- |
| `/login`, `/forgot-password`, `/reset-password/{token}` | Autentikasi dan reset password |
| `/dashboard` | Dashboard sesuai role (auth + `dashboard.view`) |
| `/dashboard/{superadmin,admin-lsp,direktur,admin-mitra,admin-tuk,asesor,asesi}` | Dashboard khusus role (middleware `role`) |
| `/profile`, `/profile/edit`, `/profile/password`, `/profile/photo` | Profil pengguna |
| `/users`, `/roles`, `/permissions` | Manajemen pengguna, role, dan permission |

### Master Data

| URI | Keterangan |
| --- | --- |
| `/mitras` | Manajemen Mitra dan dokumen |
| `/tuks` | Manajemen TUK, fasilitas, dan dokumen |
| `/assessors`, `/assessors/import` | Manajemen dan import Asesor |
| `/schemes` | Manajemen skema dan versi |
| `/competency-units` | Unit kompetensi, elemen, KUK, import/export |
| `/admin/asesi`, `/admin/asesi/impor` | Master Asesi dan import massal |

### Pendaftaran dan Asesmen

| URI | Keterangan |
| --- | --- |
| `/register/asesi` | Pendaftaran mandiri Asesi |
| `/asesi/pendaftaran`, `/asesi/profil` | Portal pendaftaran dan profil Asesi |
| `/pendaftaran`, `/apl01`, `/apl02` | Administrasi pendaftaran, APL-01, APL-02 |
| `/admin/assessment-schedules` | Penjadwalan asesmen |
| `/admin/assessor-assignments`, `/asesor/penugasan-saya` | Penugasan Asesor |
| `/admin/assessment-executions`, `/asesor/pelaksanaan-asesmen` | Pelaksanaan asesmen |
| `/admin/assessment-results`, `/asesor/hasil-asesmen` | Hasil K/BK dan rekomendasi |

### Keputusan, Sertifikat, dan Pembayaran

| URI | Keterangan |
| --- | --- |
| `/certification-decisions` | Keputusan sertifikasi berversi |
| `/certificates` | Sertifikat digital, template, pengaturan, penomoran |
| `/verify`, `/verify/{token}`, `/cek-sertifikat`, `/cek-sertifikat/{token}` | Verifikasi sertifikat publik |
| `/admin/certification-fees`, `/admin/invoices`, `/admin/payments`, `/admin/keuangan` | Tarif, invoice, pembayaran, laporan keuangan |
| `/payments/my` | Invoice dan pembayaran milik Asesi |
| `/notifications`, `/notifications/preferences` | Pusat notifikasi dan preferensi |

### Laporan, Portal, WhatsApp, dan Operasional

| URI | Keterangan |
| --- | --- |
| `/admin/reports`, `/admin/reports/{slug}`, `/admin/reports/{slug}/export` | Laporan, rekap, dan ekspor PDF/XLSX/CSV |
| `/admin/administrasi-asesmen` | Administrasi asesmen dan cetak dokumen PDF/DOCX |
| `/admin/administrasi-pelaporan-fisik` | Administrasi dan pelaporan fisik sertifikasi (20 submenu, dokumen, paket laporan, checklist, template, penomoran, arsip) |
| `/`, `/profil-lsp`, `/skema-sertifikasi`, `/jadwal-uji`, `/uji-berlangsung`, `/panduan-asesi`, `/pengumuman` | Portal Informasi Publik |
| `/admin/portal-publik` | Pengelolaan konten dan publikasi portal |
| `/whatsapp`, `/whatsapp/kirim`, `/whatsapp/progress`, `/whatsapp/template`, `/whatsapp/riwayat`, `/whatsapp/pengaturan-nomor` | WhatsApp Click-to-Chat dan Progress Sertifikasi |
| `/admin/application-settings` | Pengaturan Aplikasi (Superadmin) |
| `/app-logo` | Logo aplikasi dari penyimpanan privat terkontrol |
| `/admin/backup`, `/admin/backup-restore` | Backup & Restore (alias kompatibilitas) |
| `/health`, `/api/v1/health` | Health check aplikasi/database |
| `/api/payments/webhook/{provider?}` | Webhook payment gateway (HMAC, idempoten) |

`/health` sengaja berada di luar middleware `web` agar tetap dapat melaporkan `503` saat database bermasalah. Endpoint tidak menampilkan kredensial atau detail error internal.

## Struktur Proyek

```text
app/
  Console/Commands/             # bootstrap-superadmin, prune-login-logs, reminder, dll.
  Enums/                        # UserRole, LoginStatus, enum domain
  Http/Controllers/             # Home, Health, Dashboard dispatch
  Http/Controllers/Dashboard/   # Tujuh controller dashboard role
  Models/                       # User, AuditLog, SystemSetting, FileAttachment
  Policies/                     # Policy record utama
  Services/Dashboard/           # DateRange, DashboardCache, service role + quick navigation
  Support/Rbac/                 # PermissionCatalog, RolePermissionMatrix, DataScope, MenuBuilder
  Modules/                      # Modular monolith (27 modul)
    UserManagement/             # Auth, profil, pengguna, role, permission, audit log
    PartnerManagement/          # Mitra, dokumen, akun Admin Mitra
    TUKManagement/              # TUK, fasilitas, dokumen
    SchemeManagement/           # Skema, versi, dokumen
    ApplicantManagement/        # Master Asesi (legacy)
    Applicants/                 # Master Asesi, import massal, pendaftaran mandiri
    Registration/               # Pendaftaran, APL-01, APL-02, verifikasi administrasi
    Assessment/                 # Model/domain asesmen
    Scheduling/                 # Penjadwalan asesmen (legacy)
    AssessmentScheduling/       # Jadwal asesmen, peserta, kalender
    AssessorAssignment/         # Penugasan, ketersediaan, konfirmasi asesor
    AssessmentExecution/        # Pelaksanaan asesmen, instrumen, bukti, observasi
    AssessmentResults/          # Hasil K/BK per KUK, rekomendasi, review, PDF
    Certification/              # Domain legacy keputusan/sertifikat
    CertificationDecisions/     # Keputusan sertifikasi berversi, review, approval, koreksi
    Certificates/               # Sertifikat digital, QR, template, penomoran, verifikasi
    PaymentManagement/          # Model pembayaran warisan
    Payments/                   # Tarif, invoice, pembayaran, gateway, laporan keuangan
    Notification/               # Notifikasi legacy
    Notifications/              # Pusat notifikasi dan preferensi pengguna
    CertificationAdministration/ # Administrasi asesmen, formulir, berita acara, cetak PDF/DOCX
    PhysicalCertificationAdministration/ # Administrasi dan pelaporan fisik, paket laporan, checklist, template, penomoran
    Reports/                    # Laporan dan rekapitulasi, ekspor PDF/XLSX/CSV, audit
    PublicPortal/               # Portal Informasi Publik dan pengelolaan konten
    WhatsAppNotification/       # WhatsApp Click-to-Chat dan Progress Sertifikasi
    ApplicationSettings/        # Pengaturan Aplikasi terpusat dan logo
    BackupRestore/              # Backup database/file/full, jadwal, retensi, restore
  Providers/                    # AppServiceProvider, ModuleServiceProvider
config/
  dashboard_modules.php         # Registry modul dashboard, sidebar, dan navigasi cepat
  sim_serti.php                 # Konfigurasi domain (pembayaran, sertifikat, WhatsApp, backup)
database/
  migrations/                   # Migration aplikasi + modul + Spatie
  seeders/                      # Role, Permission, RolePermission, Rbac, SystemSetting, DevelopmentData
docs/
  backup-restore/               # Dokumentasi operasional Backup & Restore
  physical-certification-report/ # Audit, arsitektur, katalog dokumen, alur, template, paket, layout cetak, panduan, laporan uji modul administrasi & pelaporan fisik
  final-audit/                  # Audit kesiapan proyek
  application-settings/         # Dokumentasi Pengaturan Aplikasi
  reports/                      # Laporan dan ekspor
  public-portal/                # Portal Informasi Publik
  whatsapp-notification/        # WhatsApp Click-to-Chat
  registration-import/          # Pendaftaran mandiri dan import massal
  payments/, certificates/, certification-decisions/, assessment-results/
  dashboard/, security/, user-guide/, database/, mitras/, tuks/, dll.
resources/views/                # auth, profile, users, roles, dashboards, modul, components, layouts
routes/
  web.php, api.php, console.php, health.php
tests/Feature/                  # Suite per modul: Auth, Rbac, BackupRestore, Reports, dll.
```

`App\Providers\ModuleServiceProvider` memuat otomatis `routes/web.php`, `routes/api.php`, dan migration setiap modul. Lihat `app/Modules/README.md` untuk konvensi modul.

## Testing

Test memakai PostgreSQL (`sim_serti_komsindo_test`), bukan SQLite. `tests/TestCase.php` mematikan Vite agar test tidak bergantung pada build frontend.

```bash
php artisan test
```

atau di Docker:

```bash
docker compose exec app php artisan test
```

Contoh suite terarah:

```bash
php artisan test tests/Feature/BackupRestore
php artisan test tests/Feature/Dashboard tests/Feature/DashboardTest.php
php artisan test tests/Feature/ApplicationSettings
php artisan test tests/Feature/WhatsAppNotification
php artisan test tests/Feature/Reports
php artisan test tests/Feature/PublicPortal
```

### Hasil Verifikasi yang Tercatat

| Suite | Hasil | Catatan |
| --- | --- | --- |
| `tests/Feature/BackupRestore` | **37 passed, 722 assertions** | Termasuk simulasi restore PostgreSQL terisolasi dan verifikasi keamanan arsip |
| `tests/Feature/Dashboard` + `tests/Feature/DashboardTest.php` | **25 passed, 592 assertions** | Termasuk Navigasi Cepat semua role dan scoping Admin TUK |
| `tests/Feature/ApplicationSettings` | **10 passed, 111 assertions** | Bukti historis pengujian modul Pengaturan Aplikasi |
| `tests/Feature/Rbac` + `SeederTest` | **35 passed, 401 assertions** | Bukti historis pengujian RBAC dan seeder |

Verifikasi lokal Backup & Restore juga mencakup:

- `php artisan migrate --force`: migration Backup & Restore terbaru berhasil pada database lokal berisi data; tidak memakai `migrate:fresh`.
- `php artisan db:seed --class=RbacSeeder --force`: berhasil; Superadmin memiliki `backup.view` dan seluruh 16 permission `backup.*`.
- `php artisan cache:clear`: berhasil setelah seeding RBAC.
- Menu **Administrasi Sistem → Backup & Restore** tampil dan route `/admin/backup` serta `/admin/backup-restore` aktif.

> **Catatan verifikasi:** tidak semua suite aplikasi dijalankan ulang pada setiap perubahan. Gunakan hasil di atas sebagai bukti terarah, bukan klaim bahwa seluruh suite selalu lulus. Detail Backup & Restore ada di [laporan pengujian](docs/backup-restore/testing-report.md).

**Catatan lingkungan pengujian lokal:**

- Runtime lokal yang digunakan: PHP 8.2.29 (Laragon) + PostgreSQL lokal. Target Docker: PHP 8.3.
- Pastikan ekstensi `pdo_pgsql` aktif pada PHP yang menjalankan test. Jika `php artisan test` memakai binary PHP tanpa ekstensi tersebut, gunakan binary PHP yang memiliki `pdo_pgsql` (contoh di Windows: `C:\laragon\bin\php\php-8.2.29\php.exe artisan test`).
- Docker CLI tidak tersedia pada mesin pengembangan ini, sehingga `docker compose up`, service `scheduler`/`queue`, dan test di container belum diverifikasi runtime. Konfigurasi Docker diverifikasi secara statis.

## Keamanan

- CSRF aktif pada seluruh form; logout menggunakan POST.
- Session diregenerasi setelah login dan perubahan password; session diinvalidasi saat logout.
- Password di-hash dan tidak pernah disimpan atau dicatat dalam plaintext.
- Login throttling 5 percobaan per identifier + IP.
- Validasi server-side melalui Form Request; mass assignment dibatasi `$fillable`.
- Blade escaping untuk mencegah XSS; konten portal publik disanitasi.
- Upload foto/dokumen divalidasi MIME, ekstensi, dan ukuran; nama file acak; penyimpanan privat.
- Akun nonaktif tidak dapat login; respons lupa password generik agar keberadaan akun tidak terungkap.
- Audit log append-only dan immutable, tanpa password/token/secret.
- RBAC berbasis Spatie: route dijaga middleware `permission`, record dijaga Policy, query dibatasi `DataScope`.
- Dashboard memakai `DataScope` yang sama; filter tanggal tidak dapat memperluas cakupan data.
- Cache dashboard memakai key berisi role, scope tenant, rentang, dan versi data; perubahan sumber meminvalidasi cache.
- Akses lintas mitra/TUK/penugasan/akun ditolak `403`, termasuk melalui manipulasi ID (IDOR) dan URL dashboard role lain.
- Dokumen mitra, TUK, asesor, skema, pendaftaran, asesmen, sertifikat, dan bukti pembayaran disimpan di `storage/app/private`; unduhan hanya melalui route ber-policy dengan header `no-store`/`nosniff`; path file tidak pernah diambil dari request.
- Status mitra/TUK/asesor/skema hanya berubah melalui transisi tervalidasi; alasan wajib untuk transisi tertentu; perubahan status tidak menghapus riwayat operasional.
- Role inti tidak dapat diganti nama atau dihapus; Superadmin selalu memegang seluruh permission.
- Backup disimpan di disk privat di luar `public`; manifest/checksum SHA-256 memverifikasi integritas; enkripsi AES-256-GCM opsional memakai kunci environment terpisah.
- Restore hanya untuk Superadmin dengan autentikasi ulang, alasan, konfirmasi POST, token sekali pakai ber-TTL, safety backup, maintenance mode, validasi target environment/database, validasi keamanan arsip (batas jumlah/ukuran/rasio kompresi), verifikasi pasca-restore, dan audit log.
- Ekspor laporan dan dokumen privat memakai header `private, no-store`; audit laporan hanya mencatat metadata tanpa PII, NIK, nama, isi baris, atau istilah pencarian.
- Portal publik menerapkan minimisasi data (tanpa NIK/email/kontak/alamat/hasil individual/dokumen internal), sanitasi HTML/XSS, CSRF, header keamanan, rate limit verifikasi sertifikat, dan masking nama pemegang sertifikat.
- WhatsApp hanya Click-to-Chat (`https://wa.me`) tanpa API/gateway/broadcast otomatis; `confirmed_sent` adalah konfirmasi manual pengirim. Akses dibatasi permission `whatsapp.*`, role pengirim, policy, dan scoping.
- Logo aplikasi disimpan di disk privat dan disajikan melalui route terkontrol `/app-logo` dengan validasi MIME dari disk, bukan dari input pengguna.
- Webhook payment gateway divalidasi dengan HMAC dan idempoten; default driver `null` mencegah transaksi palsu. Kredensial gateway/SMTP/S3 tidak disimpan atau ditampilkan di layar pengaturan.
- Keputusan sertifikasi memisahkan tugas pembuat, peninjau, dan penyetuju; approval ganda dan pihak tidak independen ditolak; keputusan tidak menerbitkan sertifikat secara otomatis.
- `.env` diabaikan Git; `.env.example` hanya placeholder. Jangan pernah commit `.env`, file kunci, dump database, atau berkas kredensial.
- `SecurityHeaders` menambahkan `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, dan `Cross-Origin-Opener-Policy`; HSTS hanya saat production.

## Batasan dan Catatan Produksi

Status kesiapan produksi: **belum diverifikasi penuh / perlu verifikasi terarah**.

Batasan yang perlu diketahui:

- **Docker runtime belum teruji** di mesin pengembangan lokal karena Docker CLI tidak tersedia; image PHP 8.3, Nginx, PostgreSQL client, volume `backup_data`, service `scheduler`, dan `queue` baru diverifikasi secara statis.
- **Restore penuh ke server staging terpisah belum dilakukan**; yang tersedia adalah simulasi restore PostgreSQL terisolasi pada suite test.
- **Queue async restore, object storage S3-compatible, dan enkripsi backup di lingkungan produksi** belum diuji end-to-end.
- **Email nyata dan kredensial payment gateway produksi** belum diverifikasi end-to-end; default `MAIL_MAILER=log` dan `PAYMENT_GATEWAY_DRIVER=null`.
- **WhatsApp bukan bukti pengiriman** karena hanya Click-to-Chat; status `confirmed_sent` bergantung pada konfirmasi manual pengirim.
- **Halaman Audit Log belum tersedia sebagai layar UI**; pencatatan audit berjalan append-only di backend, tetapi belum ada route/controller/view daftar audit log.
- **Laporan belum menyediakan DOCX**; ekspor laporan hanya PDF/XLSX/CSV. Ekspor DOCX tersedia pada dokumen administrasi asesmen.
- **Tidak ada halaman laporan rekomendasi terpisah**; rekomendasi asesor tertanam pada laporan asesmen/asesor.
- **Beberapa permission katalog tidak menjadi middleware route langsung** dan perlu pengujian negatif/enforcement berkelanjutan.
- **Belum semua suite test dijalankan ulang** pada setiap perubahan; lihat bukti historis dan terarah pada bagian Testing.
- **Kebijakan retensi dan backup produksi** harus ditetapkan sesuai kebutuhan LSP, termasuk salinan off-server dan prosedur disaster recovery.
- **Kredensial produksi** wajib dirotasi dan disimpan di secret manager/environment server, bukan di repository.

Sebelum production, lakukan minimal:

1. Uji `docker compose up --build` dan seluruh service (`app`, `nginx`, `postgres`, `scheduler`, `queue`).
2. Uji backup database/file/full, enkripsi, verifikasi, restore di staging terpisah, dan safety backup.
3. Uji SMTP nyata dan reset password end-to-end.
4. Uji gateway pembayaran nyata (bila diaktifkan) termasuk webhook HMAC dan idempoten.
5. Jalankan seluruh suite test (`php artisan test`) pada database PostgreSQL test.
6. Lakukan penetration test/IDOR test dan review permission untuk seluruh role.
7. Terapkan HTTPS, HSTS, `APP_DEBUG=false`, backup off-server, monitoring, dan rotasi log.

## Troubleshooting

### `SQLSTATE[08006] connection refused`

Pastikan PostgreSQL berjalan dan `DB_HOST` benar. Di Docker gunakan `postgres`; di host gunakan `127.0.0.1`. Periksa `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`.

### `could not find driver` untuk PostgreSQL

Aktifkan ekstensi `pdo_pgsql` dan `pgsql`, lalu restart PHP. Di Windows/Laragon, jalankan Artisan dengan binary PHP yang memiliki ekstensi tersebut, misalnya:

```powershell
& 'C:\laragon\bin\php\php-8.2.29\php.exe' artisan test
```

### `Vite manifest not found`

```bash
npm install
npm run build
```

### Port 8080 atau 5433 sudah dipakai

Ubah `APP_PORT` atau `DB_PORT_HOST` pada `.env`, lalu jalankan ulang `docker compose up -d`.

### Tidak bisa login setelah seeding

Seeder tidak membuat akun default. Jalankan:

```bash
php artisan app:bootstrap-superadmin
```

### Lupa password tetapi email tidak masuk

Pada lokal, periksa `storage/logs/laravel.log` karena `MAIL_MAILER=log`. Untuk produksi, konfigurasikan SMTP dan uji pengiriman.

### Menu Backup & Restore atau Pengaturan Aplikasi tidak muncul

Jalankan:

```bash
php artisan migrate --force
php artisan db:seed --class=RbacSeeder --force
php artisan cache:clear
```

Pastikan akun memakai role yang tepat: Backup & Restore membutuhkan permission `backup.*` (Superadmin memiliki semuanya; Admin LSP/Direktur hanya monitoring), sedangkan Pengaturan Aplikasi khusus Superadmin dengan `settings.view`/`settings.update`. Setelah mengubah role/permission, logout lalu login kembali atau bersihkan cache.

### Backup gagal karena `pg_dump`/`pg_restore` tidak ditemukan

Pastikan binary PostgreSQL tersedia di `PATH` atau isi `BACKUP_PG_BIN` dengan direktori binary yang benar. Di Docker, image aplikasi sudah memasang PostgreSQL client; di host, gunakan versi client yang kompatibel dengan server PostgreSQL. Periksa juga izin tulis ke `storage/app/backups` dan konfigurasi `BACKUP_LOCAL_ROOT`.

### Backup terjadwal tidak berjalan

Pastikan scheduler dan queue worker aktif:

```bash
php artisan schedule:work
php artisan queue:work --sleep=3 --tries=1 --timeout=3600
```

Di Docker, pastikan service `scheduler` dan `queue` berjalan (`docker compose ps`). Untuk produksi gunakan cron `php artisan schedule:run` setiap menit. Jadwal backup diperiksa oleh `backup:run-due`, sedangkan pembersihan retensi oleh `backup:prune` pukul 03:30 `Asia/Jakarta`.

### Restore ditolak atau gagal

Restore hanya dapat dilakukan Superadmin melalui `POST` setelah autentikasi ulang dan konfirmasi. Periksa `BACKUP_RESTORE_ALLOWED_ENVIRONMENTS`, `BACKUP_RESTORE_TARGET_DATABASE`, integritas checksum, kecocokan versi aplikasi/PostgreSQL, serta ruang penyimpanan untuk safety backup. Jangan menonaktifkan validasi keamanan arsip atau maintenance mode di production.

### Perubahan kode/view tidak tampil

Jalankan:

```bash
php artisan optimize:clear
php artisan cache:clear
php artisan view:clear
npm run build
```

## Dokumentasi

### Panduan Penggunaan

- [Panduan Penggunaan Aplikasi](docs/user-guide/panduan-penggunaan-aplikasi.md)
- [Panduan Autentikasi dan Akun](docs/user-guide/authentication.md)
- [Panduan Pengelolaan Role dan Permission](docs/user-guide/role-permission-management.md)

### Backup & Restore

- [Modul Backup & Restore](docs/backup-restore/README.md)
- [Laporan Pengujian Backup & Restore](docs/backup-restore/testing-report.md)

### Laporan dan Administrasi Asesmen

- [Ringkasan Laporan](docs/reports/reports-overview.md)
- [Filter dan Periode Laporan](docs/reports/report-filters-and-periods.md)
- [Ekspor Laporan](docs/reports/report-exports.md)
- [Hak Akses Laporan](docs/reports/report-permissions.md)
- [Laporan Keuangan](docs/reports/financial-reports.md)
- [Audit dan Riwayat Laporan](docs/reports/report-audit-and-history.md)
- [Kamus Data Laporan](docs/reports/report-data-dictionary.md)
- [Batasan Laporan](docs/reports/report-limitations.md)

### Administrasi dan Pelaporan Fisik Sertifikasi

- [Audit Modul](docs/physical-certification-report/audit.md)
- [Arsitektur](docs/physical-certification-report/architecture.md)
- [Katalog Dokumen](docs/physical-certification-report/document-catalog.md)
- [Referensi Regulasi dan Batasan](docs/physical-certification-report/regulatory-reference.md)
- [Matriks Role dan Permission](docs/physical-certification-report/role-permission-matrix.md)
- [Alur Dokumen](docs/physical-certification-report/document-workflow.md)
- [Manajemen Template](docs/physical-certification-report/template-management.md)
- [Paket Laporan Fisik](docs/physical-certification-report/physical-report-package.md)
- [Layout Cetak](docs/physical-certification-report/print-layout.md)
- [Panduan Pengguna](docs/physical-certification-report/user-guide.md)
- [Laporan Pengujian](docs/physical-certification-report/testing-report.md)

### WhatsApp, Portal Publik, dan Pendaftaran Mandiri

- [WhatsApp Notification & Progress](docs/whatsapp-notification/README.md)
- [Arsitektur WhatsApp](docs/whatsapp-notification/architecture.md)
- [Manajemen Nomor WhatsApp](docs/whatsapp-notification/number-management.md)
- [Template Pesan WhatsApp](docs/whatsapp-notification/templates.md)
- [Alur Admin LSP](docs/whatsapp-notification/admin-flow.md)
- [Alur Asesor](docs/whatsapp-notification/assessor-flow.md)
- [Progress Sertifikasi](docs/whatsapp-notification/progress-integration.md)
- [Keamanan Click-to-Chat](docs/whatsapp-notification/security-click-to-chat.md)
- [Portal Informasi Publik](docs/public-portal/README.md)
- [Halaman Publik](docs/public-portal/public-pages.md)
- [Publikasi Skema dan Jadwal](docs/public-portal/scheme-and-schedule-publication.md)
- [Uji Berlangsung](docs/public-portal/ongoing-assessments.md)
- [Panduan dan FAQ](docs/public-portal/guides-and-faq.md)
- [Verifikasi Sertifikat](docs/public-portal/certificate-verification.md)
- [Pengelolaan Konten Admin](docs/public-portal/admin-content-management.md)
- [Permission dan Keamanan Portal](docs/public-portal/permissions-and-security.md)
- [Pendaftaran Mandiri](docs/registration-import/self-registration.md)
- [Import Data Asesi](docs/registration-import/applicant-import.md)
- [Import Data Asesor](docs/registration-import/assessor-import.md)
- [Panduan Template Import](docs/registration-import/import-template-guide.md)
- [Matriks Permission Import](docs/registration-import/permission-matrix.md)
- [Manajemen Pendaftaran](docs/registration/registration-management.md)

### Pembayaran, Notifikasi, Sertifikat, dan Keputusan

- [Pembayaran, Invoice, dan Tarif](docs/payments/README.md)
- [Pusat Notifikasi](docs/notifications/README.md)
- [Sertifikat Digital dan Verifikasi QR](docs/certificates/README.md)
- [Manajemen Keputusan Sertifikasi](docs/certification-decisions/certification-decision-management.md)
- [Alur Kerja Keputusan](docs/certification-decisions/certification-decision-workflow.md)
- [Aturan Kelayakan dan Independensi](docs/certification-decisions/eligibility-and-independence-rules.md)
- [Matriks Permission Keputusan](docs/certification-decisions/certification-decision-permission-matrix.md)
- [Panduan Koreksi Keputusan](docs/certification-decisions/certification-decision-correction-guide.md)

### Asesmen

- [Hasil Asesmen dan Rekomendasi](docs/assessment-results/assessment-result-management.md)
- [Aturan Penilaian Kompetensi](docs/assessment-results/competency-assessment-rules.md)
- [Panduan Rekomendasi Asesor](docs/assessment-results/assessor-recommendation-guide.md)
- [Pelaksanaan Asesmen](docs/assessment-execution/README.md)
- [Alur Kerja Pelaksanaan](docs/assessment-execution/workflow.md)
- [Instrumen dan Snapshot](docs/assessment-execution/instruments.md)
- [Penugasan Asesor](docs/assessor-assignment/README.md)
- [Alur Kerja Penugasan](docs/assessor-assignment/assignment-workflow.md)
- [Penjadwalan Asesmen](docs/assessment-scheduling/README.md)

### Master Data, RBAC, Dashboard, dan Database

- [Panduan Manajemen Skema](docs/schemes/scheme-management.md)
- [Kamus Data Skema](docs/schemes/scheme-data-dictionary.md)
- [Alur Status Skema](docs/schemes/scheme-status-workflow.md)
- [Versioning Skema](docs/schemes/scheme-versioning.md)
- [Panduan Manajemen Asesor](docs/assessors/assessor-management.md)
- [Kamus Data Asesor](docs/assessors/assessor-data-dictionary.md)
- [Alur Status Asesor](docs/assessors/assessor-status-workflow.md)
- [Kualifikasi, Skema, dan Dokumen Asesor](docs/assessors/assessor-qualification-scheme-document.md)
- [Panduan Manajemen TUK](docs/tuks/tuk-management.md)
- [Kamus Data TUK](docs/tuks/tuk-data-dictionary.md)
- [Alur Status TUK](docs/tuks/tuk-status-workflow.md)
- [Manajemen Fasilitas dan Dokumen TUK](docs/tuks/tuk-facility-and-document-management.md)
- [Panduan Manajemen Mitra](docs/mitras/mitra-management.md)
- [Kamus Data Mitra](docs/mitras/mitra-data-dictionary.md)
- [Alur Status Mitra](docs/mitras/mitra-status-workflow.md)
- [Arsitektur Dashboard](docs/dashboard/dashboard-architecture.md)
- [Spesifikasi Dashboard per Role](docs/dashboard/dashboard-role-specification.md)
- [Kamus Data Dashboard](docs/dashboard/dashboard-data-dictionary.md)
- [Arsitektur RBAC](docs/security/rbac-architecture.md)
- [Matriks Role & Permission](docs/security/role-permission-matrix.md)
- [Panduan Pengelolaan Role & Permission](docs/user-guide/role-permission-management.md)
- [Panduan Autentikasi](docs/user-guide/authentication.md)
- [ERD](docs/database/erd.md)
- [Database Dictionary](docs/database/database-dictionary.md)
- [Relasi & Integritas](docs/database/database-relationship.md)
- [Panduan Migration & Seeder](docs/database/database-migration-guide.md)

## Lisensi

Proprietary - LSP Komsindo. Seluruh hak dilindungi.
