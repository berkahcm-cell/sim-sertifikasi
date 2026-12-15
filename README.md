# SIM-SERTI KOMSINDO

Sistem Informasi Manajemen Sertifikasi Kompetensi LSP Komsindo. Aplikasi web berbasis Laravel 12 untuk mengelola proses sertifikasi kompetensi secara terintegrasi, mulai dari mitra dan TUK, pendaftaran asesi, asesmen, keputusan, hingga sertifikat digital.

> **Status saat ini: Sprint 17 - Pelaksanaan Asesmen dan Instrumen.**
> Sprint 01 menyiapkan fondasi aplikasi, Sprint 02 menambahkan skema PostgreSQL dan model domain, Sprint 03 menambahkan autentikasi aman, profil, riwayat login, serta manajemen pengguna, Sprint 04 menambahkan tujuh role inti, permission granular, policy, data scope, serta pengelolaan role/permission, Sprint 05 menambahkan tujuh dashboard role dengan statistik PostgreSQL, filter tanggal, grafik, aktivitas, progres sertifikasi, serta isolasi data per role, dan Sprint 06 menambahkan manajemen mitra, dokumen privat, alur status, relasi satu mitra satu TUK, akun Admin Mitra, serta audit aktivitas mitra. Sprint 07 menambahkan manajemen TUK lengkap, fasilitas terstruktur, dokumen privat, transisi status, serta scoping Admin TUK, Admin Mitra, Asesor, dan Asesi. Sprint 08 menambahkan manajemen asesor: profil dan akun pengguna tertaut, kualifikasi/kompetensi, kewenangan skema, dokumen privat, masa berlaku, transisi status, pengarsipan aman, serta audit aktivitas. Sprint 09 menambahkan manajemen skema sertifikasi: identitas dan masa berlaku, status tervalidasi, dokumen privat, riwayat versi, proteksi skema terpakai, serta integrasi kewenangan asesor tanpa relasi duplikat. Sprint 10 menambahkan manajemen unit kompetensi: hierarki skema → unit → elemen → KUK, status aktif/nonaktif, pengurutan, import CSV dengan pratinjau dan validasi, export CSV, proteksi data historis, serta pembatasan akses berbasis role dan DataScope. Sprint 11 menambahkan pendaftaran Asesi lengkap dengan profil, nomor pendaftaran otomatis, alur status, dashboard, dan bukti pendaftaran. Sprint 12 menambahkan formulir APL-01 dengan data pribadi/pekerjaan, persyaratan per skema, dokumen privat berversi, alur verifikasi, serta PDF.

## Fitur Sprint 17 - Pelaksanaan Asesmen dan Instrumen

- Modul pelaksanaan di `/admin/assessment-executions` (admin) dan `/asesor/pelaksanaan-asesmen` (asesor) untuk mencatat pelaksanaan asesmen dari jadwal dan pendaftaran terverifikasi.
- `execution_number` unik, snapshot skema, prasyarat APL-01 `verified`, APL-02 `accepted`, pendaftaran `verified`, asesi aktif, dan penugasan asesor yang siap.
- Master instrumen per skema/versi dengan bagian dan butir, tipe jawaban, opsi tervalidasi, status, masa berlaku, dan pengarsipan.
- Snapshot instrumen dibekukan saat dilampirkan sehingga perubahan master tidak mengubah dokumen berjalan.
- Rencana asesmen, pengisian instrumen, catatan KUK, bukti privat, observasi, dan catatan pelaksanaan.
- Alur penyerahan → penguncian → pengembalian untuk perbaikan → penyerahan ulang → penerimaan administratif, dengan `correction_count` dan alasan pengembalian.
- Bukti disimpan pada disk privat `local`; unduhan melalui route ber-policy dengan header `no-store` dan `nosniff`.
- Permission `assessment-execution.*`, `assessment-instrument.*`, `assessment-evidence.*`, `assessment-observation.*`, policy, dan `DataScope` per role.
- Riwayat pelaksanaan, audit log, dan notifikasi in-app dengan deduplikasi `event_key`.
- Pratinjau cetak internal berlabel **DRAFT**; keputusan K/BK dan rekomendasi final berada di Sprint 18.

Dokumentasi:

- [Laporan Sprint 17](docs/sprint-reports/sprint-17-report.md)
- [Pelaksanaan Asesmen](docs/assessment-execution/README.md)
- [Alur Kerja](docs/assessment-execution/workflow.md)
- [Instrumen dan Snapshot](docs/assessment-execution/instruments.md)
- [Bukti dan Observasi](docs/assessment-execution/evidence-and-observations.md)
- [Hak Akses](docs/assessment-execution/permissions.md)
- [Keamanan dan Scoping](docs/assessment-execution/security-and-scoping.md)
- [Pratinjau dan Cetak](docs/assessment-execution/printing-and-preview.md)
- [Kamus Data](docs/assessment-execution/data-dictionary.md)
- [Pengujian](docs/assessment-execution/testing.md)
- [Keterbatasan](docs/assessment-execution/limitations.md)

## Fitur Sprint 16 - Penugasan Asesor

- Modul penugasan di `/admin/assessor-assignments` untuk menawarkan, mengonfirmasi, mengganti, dan membatalkan penugasan asesor pada jadwal Sprint 15.
- Pemeriksaan kelayakan backend dengan hasil `eligible`, `ineligible`, atau `needs_review` beserta alasan: status asesor/akun, kewenangan skema, sertifikat, kualifikasi, benturan jadwal, duplikasi, dan asesor utama.
- Deteksi benturan memakai interval `start_a < end_b AND end_a > start_b`; penugasan `replaced`/`cancelled`/`rejected`/`completed` tidak dihitung aktif tetapi tetap tersimpan sebagai riwayat.
- Ketersediaan asesor (cuti, blokir, tidak tersedia) pada tabel `assessor_availability`.
- Peran `lead_assessor`, `member_assessor`, dan `observer`; satu asesor utama aktif per jadwal ditegakkan partial unique index dan validasi service.
- Alur penawaran → respons asesor → konfirmasi Admin LSP, dengan notifikasi in-app dan deduplikasi `event_key`.
- Asesor menerima/menolak melalui menu **Penugasan Saya** di `/asesor/penugasan-saya`; penolakan wajib alasan dan hanya berlaku untuk penugasan miliknya.
- Penggantian asesor dengan alasan dan tautan riwayat; pembatalan dengan alasan; seluruh aksi menulis `assessor_assignment_histories` dan audit log.
- Ketentuan minimum asesor per jadwal (`assignment_requirements`, default minimal 1 dan wajib asesor utama) serta penegakan kesiapan pada `AssessmentScheduleService::start()`.
- Dashboard Admin LSP berisi statistik, filter, daftar jadwal yang belum memiliki asesor utama atau belum memenuhi minimum, detail penugasan, dan form penugasan dengan indikator kelayakan.
- Permission `assessor-assignment.*`, `ScheduleAssessorPolicy`, dan `DataScope::scheduleAssignments()`; Admin Mitra/TUK/Direktur bersifat baca sesuai cakupan, asesor hanya penugasannya sendiri.
- Modul ini belum menjalankan asesmen atau instrumen; pelaksanaan asesmen menjadi ruang lingkup Sprint 17.

Dokumentasi:

- [Laporan Sprint 16](docs/sprint-reports/sprint-16-report.md)
- [Penugasan Asesor](docs/assessor-assignment/README.md)
- [Alur Kerja Penugasan](docs/assessor-assignment/assignment-workflow.md)
- [Kelayakan, Benturan, dan Ketersediaan](docs/assessor-assignment/eligibility-and-conflicts.md)
- [Kesiapan Pelaksanaan](docs/assessor-assignment/readiness.md)
- [Hak Akses Penugasan](docs/assessor-assignment/permissions.md)
- [Kamus Data Penugasan](docs/assessor-assignment/data-dictionary.md)

## Fitur Sprint 15 - Penjadwalan Asesmen

- Modul penjadwalan di `/admin/assessment-schedules` untuk membuat jadwal asesmen berdasarkan pendaftaran yang sudah terverifikasi administrasi.
- Jadwal menyimpan skema dan versi skema, Mitra, TUK, tanggal, waktu, batas pendaftaran, kapasitas, lokasi, ruang, dan snapshot data master.
- Hanya pendaftaran `verified` dengan APL-01 `verified` dan APL-02 `accepted` yang dapat dijadwalkan; skema harus sama, TUK harus milik Mitra dan aktif/operasional.
- Deteksi benturan TUK berbasis interval waktu, validasi waktu mulai/selesai, larangan tanggal masa lalu, dan pencegahan overbooking dengan transaksi serta penguncian PostgreSQL.
- Daftar jadwal dengan statistik, pencarian, filter status/skema/Mitra/TUK/rentang tanggal, pengurutan, paginasi, dan ekspor CSV.
- Detail jadwal memuat peserta, riwayat perubahan, aksi buka/konfirmasi/mulai/selesai, pembatalan dengan alasan, dan penjadwalan ulang yang mempertahankan riwayat.
- Pengelolaan peserta satuan maupun massal dengan hasil per peserta, konfirmasi, pembatalan, dan pemindahan antar jadwal.
- Kalender asesmen FullCalendar dengan endpoint rentang tanggal dan filter; halaman jadwal Asesi `/asesi/jadwal-asesmen` bersifat baca-saja dan hanya menampilkan jadwal miliknya.
- Notifikasi in-app untuk penambahan/konfirmasi/pembatalan peserta, perubahan jadwal, penjadwalan ulang, dan pengingat jadwal mendekati, dengan deduplikasi `event_key`.
- Permission `assessment-schedule.*`, policy, DataScope per role, serta kesiapan penugasan asesor untuk Sprint 16.

Dokumentasi:

- [Laporan Sprint 15](docs/sprint-reports/sprint-15-report.md)
- [Penjadwalan Asesmen](docs/assessment-scheduling/README.md)
- [Alur Kerja Penjadwalan](docs/assessment-scheduling/scheduling-workflow.md)
- [Kapasitas dan Deteksi Benturan](docs/assessment-scheduling/capacity-and-conflicts.md)
- [Kalender dan Tampilan Asesi](docs/assessment-scheduling/calendar-and-applicant-view.md)
- [Hak Akses Penjadwalan](docs/assessment-scheduling/permissions.md)
- [Kamus Data Penjadwalan](docs/assessment-scheduling/data-dictionary.md)

## Fitur Sprint 14 - Verifikasi Administrasi Dokumen APL-01

- Admin LSP dapat memverifikasi setiap dokumen APL-01 secara terpisah melalui `PATCH /apl01/{apl01Form}/dokumen/{document}/verifikasi`.
- Status dokumen `valid`, `invalid`, dan `needs_revision` dengan catatan wajib untuk dua status terakhir; `pending` hanya status awal unggahan.
- Setiap keputusan disimpan di `document_verifications`, dicatat sebagai audit `apl01.document_verified`, dan tidak menimpa riwayat sebelumnya.
- Dokumen `invalid`/`needs_revision` pada formulir `submitted`/`under_review` otomatis meminta revisi formulir, mencatat `apl01_verifications`, dan mengirim notifikasi kepada Asesi.
- Asesi melihat status dan catatan verifikasi terakhir per dokumen, lalu dapat mengunggah ulang setelah formulir `revision`; versi lama tetap tersimpan.
- Permission `apl01.verify`/`apl01.request_revision`, policy `verifyDocument`, serta DataScope Mitra/TUK tetap berlaku.
- Verifikasi dokumen bersifat administratif dan tidak menetapkan keputusan kompetensi final.
- Checklist verifikasi administrasi pendaftaran mencakup identitas, APL-01, APL-02, dokumen, serta kesesuaian skema/TUK.
- Keputusan **Setujui / Kembalikan untuk Perbaikan / Tolak** dengan alasan terdokumentasi; persetujuan hanya aktif saat seluruh checklist lengkap.
- Audit `registration.administrative_verification` menyimpan snapshot checklist dan keputusan.

Dokumentasi:

- [Laporan Sprint 14](docs/sprint-reports/sprint-14-report.md)
- [Panduan Verifikasi Dokumen APL-01](docs/apl01/apl01-document-verification.md)
- [Panduan Verifikasi Administrasi Pendaftaran](docs/registration/administrative-verification.md)
- [Dokumen APL-01](docs/apl01/apl01-documents.md)
- [Alur Kerja APL-01](docs/apl01/apl01-workflow.md)
- [Hak Akses APL-01](docs/apl01/apl01-permissions.md)

## Fitur Sprint 13 - Formulir APL-02 (Asesmen Mandiri)

- Formulir APL-02 di `/asesi/apl02` dan `/asesi/pendaftaran/{registration}/apl02`, selalu terhubung ke satu pendaftaran dan APL-01 terverifikasi.
- Hierarki Skema → Unit Kompetensi → Elemen → KUK dengan jawaban mandiri K/BK, deskripsi bukti, referensi pengalaman, catatan, dan dokumen pendukung.
- Nomor APL-02 unik dan aman terhadap request bersamaan (`APL02/{org}/{year}/{sequence}`), tidak berubah saat draf disimpan.
- Penyimpanan draf bertahap, validasi backend, pencegahan jawaban ganda, dan penguncian setelah pengajuan.
- Status khusus `draft`, `submitted`, `under_review`, `revision`, `resubmitted`, `accepted`, `rejected` dengan validasi transisi dan catatan revisi/penolakan.
- Bukti pendukung memakai `FileAttachment` privat (disk `local`, checksum SHA-256) dengan validasi format/ukuran, pratinjau/unduh terotorisasi, dan penggantian selama draf/revisi.
- Snapshot imutabel saat pengajuan, pratinjau, dan PDF Dompdf yang hanya tersedia setelah pengajuan; PDF menyatakan hasil adalah asesmen mandiri, bukan keputusan kompetensi final.
- Dashboard Asesi untuk progres/status dan monitoring Admin LSP dengan pencarian, filter, detail, bukti, dan keputusan administratif.
- Permission granular `apl02.view`, `apl02.create`, `apl02.update`, `apl02.submit`, `apl02.review`, `apl02.request_revision`, `apl02.accept`, `apl02.reject`, `apl02.download`, `apl02.print` dengan policy dan DataScope per Mitra/TUK/Asesor/Asesi.
- Modul ini tidak membuat keputusan kompetensi, hasil asesmen, atau sertifikat.

Dokumentasi:

- [Laporan Sprint 13](docs/sprint-reports/sprint-13-report.md)
- [Manajemen Formulir APL-02](docs/apl02/apl02-form-management.md)
- [Alur Kerja APL-02](docs/apl02/apl02-workflow.md)
- [Panduan Asesmen Mandiri](docs/apl02/apl02-self-assessment-guide.md)
- [Manajemen Bukti APL-02](docs/apl02/apl02-evidence-management.md)
- [Template PDF APL-02](docs/apl02/apl02-pdf-template.md)
- [Hak Akses APL-02](docs/apl02/apl02-permission-matrix.md)
- [Kamus Data APL-02](docs/apl02/apl02-data-dictionary.md)

## Fitur Sprint 12 - Formulir APL-01

- Formulir APL-01 di `/asesi/pendaftaran/{registration}/apl01` yang selalu terhubung ke tepat satu pendaftaran, dengan nomor `APL01/{nomor-pendaftaran}` dan satu formulir aktif per pendaftaran.
- Prefill otomatis data pribadi dan pekerjaan dari profil Asesi, dilengkapi bagian data pendaftaran (baca-saja), data pribadi, data pekerjaan, tujuan permohonan, pernyataan, serta persyaratan administrasi per skema.
- Penyimpanan draf bertahap, validasi data pribadi/pekerjaan/tujuan, pengajuan dengan pernyataan kebenaran data, serta penguncian formulir setelah diajukan.
- Dokumen APL-01 (PDF/JPG/JPEG/PNG) dengan batas ukuran dan format per persyaratan skema, validasi MIME/ekstensi, penyimpanan privat, checksum SHA-256, metadata, versi, dan riwayat penggantian.
- Status formulir terpisah dari pendaftaran: `draft`, `submitted`, `under_review`, `revision`, `verified`, `rejected`, dengan validasi transisi, riwayat pemeriksaan, audit log, dan notifikasi database.
- Pemeriksaan Admin LSP: mulai peninjauan, minta revisi, verifikasi, atau tolak dengan catatan wajib; verifikasi formulir menandai dokumen aktif valid tanpa mengubah status pendaftaran secara otomatis.
- Pratinjau formulir dan PDF APL-01 (Dompdf) untuk Asesi dan admin berwenang; PDF final memakai data formulir, bukan data profil yang dapat berubah.
- Permission granular `apl01.view`, `apl01.create`, `apl01.update`, `apl01.submit`, `apl01.verify`, `apl01.request_revision`, `apl01.reject`, `apl01.download`, `apl01.print`, dan `apl01.manage_requirements` dengan policy serta DataScope per Mitra/TUK.
- Pengelolaan persyaratan APL-01 per skema oleh Admin LSP/Superadmin, termasuk urutan, status wajib/opsional, format file, dan ukuran maksimum.

Dokumentasi:

- [Laporan Sprint 12](docs/sprint-reports/sprint-12-report.md)
- [Formulir APL-01](docs/apl01/apl01-form.md)
- [Alur Kerja APL-01](docs/apl01/apl01-workflow.md)
- [Dokumen APL-01](docs/apl01/apl01-documents.md)
- [Persyaratan APL-01](docs/apl01/apl01-requirements.md)
- [Hak Akses APL-01](docs/apl01/apl01-permissions.md)
- [PDF dan Cetak APL-01](docs/apl01/apl01-pdf.md)
- [Kamus Data APL-01](docs/apl01/apl01-data-dictionary.md)

## Fitur Sprint 11 - Pendaftaran Asesi

- Registrasi akun Asesi mandiri di `/daftar` dengan validasi email/NIK unik, password kuat, pernyataan kebenaran data, rate limiting, dan login otomatis setelah akun dibuat.
- Halaman profil Asesi di `/asesi/profil` untuk data pribadi, alamat berjenjang (provinsi/kabupaten/kecamatan/kelurahan), kontak, pendidikan, pekerjaan, instansi, dan jabatan.
- Masking NIK pada daftar dan audit; hanya Superadmin dan Admin LSP yang dapat melihat NIK penuh.
- Pendaftaran sertifikasi di `/asesi/pendaftaran` dengan pemilihan skema terpublikasi, Mitra aktif, dan TUK aktif milik Mitra tersebut; relasi divalidasi ulang di backend.
- Nomor pendaftaran dibuat otomatis saat pengiriman, unik, aman terhadap request bersamaan (advisory lock PostgreSQL + retry unique constraint), dan tidak berubah saat revisi.
- Alur status `draft`, `submitted`, `under_review`, `revision`, `verified`, `rejected`, `withdrawn` dengan riwayat status, audit log, dan notifikasi database.
- Dashboard Asesi menampilkan profil, jumlah pendaftaran, draf, proses, revisi, terverifikasi, riwayat, serta tindak lanjut.
- Dashboard admin pendaftaran dengan pencarian nomor/nama, filter skema/Mitra/TUK/status/rentang tanggal, detail, dan pengelolaan status sesuai kewenangan.
- `RegistrationPolicy` dan `DataScope` membatasi Asesi ke data sendiri, Admin Mitra ke Mitranya, Admin TUK ke TUK-nya; Asesor tidak dapat mengubah pendaftaran dan Direktur bersifat baca-saja.
- Halaman bukti pendaftaran siap cetak dan riwayat status lengkap.

Dokumentasi:

- [Laporan Sprint 11](docs/sprint-reports/sprint-11-report.md)
- [Panduan Manajemen Pendaftaran](docs/registration/registration-management.md)
- [Alur Pendaftaran](docs/registration/registration-workflow.md)
- [Kamus Data Pendaftaran](docs/registration/registration-data-dictionary.md)
- [Penomoran Pendaftaran](docs/registration/registration-numbering.md)
- [Status Pendaftaran](docs/registration/registration-status.md)
- [Profil Asesi](docs/registration/applicant-profile.md)

## Fitur Sprint 10 - Manajemen Unit Kompetensi

- CRUD unit kompetensi yang selalu terikat skema, dengan pencarian kode/judul/deskripsi/standar, filter skema dan status, serta pagination.
- Hierarki Skema → Unit → Elemen → KUK memakai relasi database, bukan JSON.
- Pengelolaan elemen dan KUK dengan urutan otomatis, validasi kepemilikan, serta proteksi IDOR.
- Status unit `aktif`/`nonaktif` diselaraskan dengan flag `is_active`; unit nonaktif tetap menyimpan elemen dan KUK.
- Soft delete untuk unit, elemen, dan KUK; arsip diblokir bila sudah dipakai asesmen/APL-02 atau memiliki instrumen.
- Skema dan kode unit terkunci setelah unit dipakai; field deskriptif dan status tetap dapat diperbarui.
- Import CSV dengan header wajib, pratinjau per baris, pesan kesalahan, deteksi duplikat, konfirmasi, transaksi aman, dan riwayat import.
- Export CSV daftar unit dan hierarki lengkap sesuai DataScope pengguna.
- 8 permission baru dan perluasan `CompetencyUnitPolicy`; Direktur dapat melihat/export, Admin Mitra/TUK tidak memiliki akses master unit, Asesor/Asesi dibatasi per skema.
- Audit untuk pembuatan/perubahan/status/arsip elemen/KUK, import, dan export.
- Detail skema menampilkan jumlah unit dan tab Unit Kompetensi; detail unit memakai accordion elemen/KUK.

## Fitur Sprint 09 — Manajemen Skema Sertifikasi

- CRUD skema sertifikasi dengan pencarian kode/nama/nomor dokumen/deskripsi, filter status/jenis, sorting tervalidasi, pagination, badge status, dan empty state.
- Identitas skema: kode unik, nama, jenis/kategori, deskripsi/tujuan, persyaratan, nomor dokumen/penetapan, versi, tanggal mulai/akhir berlaku, tanggal peninjauan, dan catatan internal.
- Status `draft`, `menunggu_verifikasi`, `aktif`, `perlu_perbaikan`, `ditangguhkan`, `nonaktif`, `kedaluwarsa` dengan transisi tervalidasi; alasan wajib untuk perbaikan, penangguhan, penonaktifan, dan kedaluwarsa.
- Skema baru selalu draft; aktivasi hanya melalui aksi resmi dengan verifikasi dan audit, tidak pernah otomatis.
- Riwayat versi pada `scheme_versions` sebagai snapshot imutabel; versi lama tidak ditimpa dan versi baru memerlukan verifikasi ulang.
- Skema dengan riwayat pendaftaran/jadwal/sertifikat tidak dapat diubah identitasnya; perubahan harus melalui versi baru.
- Dokumen privat pada `storage/app/private/schemes/{id}/documents` dengan validasi MIME/ukuran, unduhan terotorisasi, penggantian, penghapusan, dan audit.
- Relasi asesor–skema memakai pivot `assessor_schemes` Sprint 08 tanpa duplikasi; detail skema menampilkan asesor terotorisasi.
- DataScope: Superadmin/Admin LSP/Direktur melihat semua; Asesor hanya skema dengan kewenangan aktif; Asesi hanya skema aktif, terpublikasi, dan masih berlaku; Admin Mitra/Admin TUK tidak memiliki akses global.
- 68 permission (65 Sprint 08 + `schemes.change_status`, `schemes.manage_documents`, `schemes.manage_versions`) dan `SchemePolicy` untuk view/create/update/delete/status/dokumen/versi.
- Audit log untuk pembuatan/perubahan skema, transisi status, versi, dokumen, dan pengarsipan.
- Pengarsipan memakai soft delete, hanya Superadmin, tanpa riwayat operasional dan tanpa dependensi unit kompetensi/instrumen.

## Ringkasan Teknologi

| Komponen | Implementasi |
| --- | --- |
| Backend | Laravel 12, PHP 8.3 (Docker), PHP 8.2+ kompatibel |
| Database | PostgreSQL, tanpa SQLite |
| UI | AdminLTE 4.10, Bootstrap 5.3, Bootstrap Icons |
| Asset build | Vite 7, Node.js 22 |
| Web server | Nginx 1.27 + PHP-FPM |
| Container | Docker multi-stage + Docker Compose |
| Arsitektur | Modular Monolith |
| Role | Spatie Laravel Permission 6.25 |
| Zona waktu | `Asia/Jakarta` |
| Locale | `id` |
| Mata uang | `IDR` |

## Fitur Sprint 08 — Manajemen Asesor

- CRUD profil asesor dengan pencarian nama/gelar/nomor registrasi/sertifikat/NIK/email/telepon, filter status/mitra/TUK, sorting tervalidasi, pagination, badge status, dan empty state.
- Identitas lengkap (nama, gelar, NIK, nomor registrasi unik, nomor sertifikat, masa berlaku), kontak, alamat, relasi mitra/TUK, akun pengguna tertaut, dan catatan internal.
- Kualifikasi/kompetensi pada tabel `assessor_qualifications` (jenis, nama, nomor dokumen, penerbit, tanggal terbit/kedaluwarsa, status aktif, catatan).
- Kewenangan skema pada pivot `assessor_schemes` dengan tanggal pemberian/berakhir dan status aktif; penonaktifan tidak menghapus riwayat.
- Dokumen privat asesor (`storage/app/private/assessors/{id}/documents`) dengan validasi MIME/ukuran, unduhan terotorisasi, verifikasi, penghapusan, dan audit.
- Status `active`, `suspended`, `inactive`, `expired`, `archived` dengan transisi terkontrol; alasan wajib untuk penangguhan, penonaktifan, kedaluwarsa, dan pengarsipan.
- Status hanya berubah melalui aksi transisi resmi; form edit tidak dapat mengubah status.
- Pengarsipan memakai soft delete dan hanya untuk Superadmin tanpa riwayat operasional (jadwal/asesmen/rekomendasi).
- DataScope: Admin LSP/Direktur melihat semua; Admin Mitra hanya asesor mitranya; Admin TUK hanya asesor TUK-nya; Asesor hanya profil miliknya.
- 65 permission (61 Sprint 07 + 4 asesor) dan `AssessorPolicy` untuk view/create/update/delete/status/kualifikasi/skema/dokumen.
- Audit log untuk pembuatan/perubahan asesor, transisi status, kualifikasi, kewenangan skema, dokumen, dan pengarsipan.

## Fitur Sprint 07 - Manajemen TUK

- CRUD profil TUK dengan pencarian nama/kode/email/PIC/mitra, filter status/jenis/mitra, sorting tervalidasi, pagination, badge status, dan empty state.
- Data identitas, jenis TUK, alamat lengkap (provinsi, kabupaten/kota, kecamatan, kelurahan/desa, kode pos), kontak, penanggung jawab, kapasitas, masa berlaku, dan catatan.
- Kode TUK unik dengan pembuatan otomatis bila dikosongkan.
- Status `draft`, `menunggu_verifikasi`, `aktif`, `perlu_perbaikan`, `ditangguhkan`, `nonaktif`, `ditolak` dengan transisi terkontrol; alasan wajib untuk perbaikan, penolakan, penangguhan, dan penonaktifan.
- Relasi satu mitra satu TUK ditegakkan unique constraint `tuks.mitra_id` dan pemeriksaan service (termasuk baris soft-deleted). `mitra_id` tidak dapat diubah setelah TUK dibuat.
- Fasilitas terstruktur pada tabel `tuk_facilities` (kategori, deskripsi, jumlah, kondisi, catatan) dengan relasi `facilityItems()`; kolom jsonb lama dipertahankan untuk kompatibilitas.
- Dokumen TUK pada penyimpanan privat (`storage/app/private/tuks/{id}/documents`) dengan validasi MIME/ekstensi/ukuran, path acak, unduhan terotorisasi, verifikasi, penghapusan, dan audit.
- Halaman detail memuat profil, mitra induk, alamat/kontak, penanggung jawab, status/verifikasi, fasilitas, dokumen, ringkasan jadwal, dan riwayat aktivitas.
- Admin TUK hanya mengakses TUK miliknya, tidak dapat memindahkan mitra, dan tidak dapat memverifikasi status sendiri.
- Admin Mitra hanya melihat TUK milik mitranya; Asesor hanya TUK dengan penugasan sah; Asesi hanya TUK terkait pendaftaran miliknya.
- 65 permission (51 Sprint 04 + 5 mitra + 5 TUK + 4 asesor) dan `TukPolicy` yang memeriksa permission, role LSP, DataScope, transisi status, fasilitas, dokumen, serta larangan hapus fisik TUK dengan riwayat operasional.
- Audit log untuk pembuatan/perubahan TUK, perubahan status, fasilitas, dan dokumen.

## Fitur Sprint 06 — Manajemen Mitra

- CRUD mitra dengan pencarian nama/kode/email/legalitas/PIC, filter status dan jenis lembaga, sorting tervalidasi, pagination, badge status, dan empty state.
- Data kelembagaan, alamat lengkap, kontak/PIC, pimpinan, legalitas, dan periode kerja sama.
- Kode mitra unik dengan pembuatan otomatis bila dikosongkan.
- Status `draft`, `menunggu_verifikasi`, `aktif`, `ditangguhkan`, `nonaktif`, `ditolak` dengan transisi terkontrol; alasan wajib untuk penangguhan, penolakan, dan penonaktifan.
- Dokumen legalitas/kerja sama pada penyimpanan privat (`storage/app/private`) dengan validasi MIME/ekstensi/ukuran, path acak, unduhan terotorisasi, verifikasi, dan audit.
- Relasi satu mitra satu TUK ditegakkan service dan unique constraint `tuks.mitra_id`; mitra boleh belum memiliki TUK.
- Akun Admin Mitra dengan role RBAC, password acak, tautan reset/aktivasi via email, serta aktivasi/nonaktivasi akun.
- Admin Mitra hanya dapat melihat mitra, dokumen, dan riwayat miliknya; tidak dapat mengubah data, status, dokumen, atau akun.
- Riwayat aktivitas mitra berbasis `audit_logs` append-only.
- 65 permission (51 Sprint 04 + 5 mitra + 5 TUK + 4 asesor) dan Policy `MitraPolicy` yang memeriksa permission, role LSP, serta DataScope.

### Fitur Sprint 05 yang Dipertahankan

- Tujuh dashboard role: `superadmin`, `admin_lsp`, `direktur`, `admin_mitra`, `admin_tuk`, `asesor`, dan `asesi`.
- `/dashboard` menjadi pintu masuk tunggal yang memilih dashboard sesuai role; route `/dashboard/{role}` dilindungi middleware `role`.
- KPI, grafik, dan tabel dihitung dari PostgreSQL dengan SQL agregasi; tanpa angka hardcoded.
- Filter tanggal: hari ini, 7 hari, 30 hari, bulan ini, tahun ini, dan rentang khusus tervalidasi (`Asia/Jakarta`).
- Grafik Chart.js: tren pendaftaran/asesmen/sertifikat, distribusi status, hasil K/BK, produktivitas mitra/TUK, dan rekomendasi asesor.
- Tabel aktivitas terbaru, jadwal terdekat, peserta, asesor, keputusan, sertifikat, dan progres sertifikasi asesi.
- Navigasi cepat berbasis permission; item tanpa route tampil nonaktif “Modul berikutnya”.
- Isolasi data: Admin Mitra (`mitra_id`), Admin TUK (`tuk_id`), Asesor (penugasan), dan Asesi (akun pribadi).
- Cache dashboard per role + scope + rentang dengan invalidasi otomatis saat data sumber berubah.
- Empty state “Data belum tersedia” tanpa membuat tabel duplikat.

### Fitur Sprint 04 yang Dipertahankan

- Tujuh role inti dengan guard `web`: `superadmin`, `admin_lsp`, `direktur`, `admin_mitra`, `admin_tuk`, `asesor`, dan `asesi`.
- 65 permission dengan pola `module.action`, dikelola melalui `PermissionCatalog`.
- Halaman pengelolaan role dan permission:
  - `/roles` — daftar role, jumlah permission, dan jumlah pengguna;
  - `/roles/{role}` — detail role dan daftar pengguna;
  - `/roles/{role}/permissions` — checkbox permission per modul;
  - `/permissions` — katalog permission dengan pencarian dan filter modul.
- Middleware granular `permission` pada dashboard, pengguna, role, dan permission.
- Policy untuk User, Mitra, TUK, Registration, Assessment, AssessmentSchedule, Certificate, dan Applicant.
- Data scope backend:
  - Admin Mitra hanya data `mitra_id` miliknya;
  - Admin TUK hanya data `tuk_id` miliknya;
  - Asesor hanya asesmen/jadwal yang ditugaskan;
  - Asesi hanya data pribadi miliknya.
- Sidebar dinamis berdasarkan permission dengan label dashboard per role.
- Proteksi role inti: tidak dapat diganti nama atau dihapus; Superadmin selalu memegang seluruh permission.
- Guard penugasan role: hanya pemegang `users.assign_role`; hanya Superadmin yang boleh memberikan role Superadmin.
- Audit log untuk pembuatan/perubahan/penghapusan role dan perubahan permission.
- Seeder idempoten: `RoleSeeder`, `PermissionSeeder`, `RolePermissionSeeder`, dan agregator `RbacSeeder`.

### Fitur Sprint 03 yang Dipertahankan

- Login email/username, logout aman, lupa/reset password.
- Manajemen pengguna dengan pencarian, filter, sorting, pagination, dan validasi mitra/TUK.
- Profil pengguna dan foto privat.
- Riwayat login dan audit log pengguna.
- Command `app:bootstrap-superadmin`.

Dokumentasi:

- [Laporan Sprint 09](docs/sprint-reports/sprint-09-report.md)
- [Panduan Manajemen Skema](docs/schemes/scheme-management.md)
- [Kamus Data Skema](docs/schemes/scheme-data-dictionary.md)
- [Alur Status Skema](docs/schemes/scheme-status-workflow.md)
- [Versioning Skema](docs/schemes/scheme-versioning.md)
- [Laporan Sprint 08](docs/sprint-reports/sprint-08-report.md)
- [Panduan Manajemen Asesor](docs/assessors/assessor-management.md)
- [Kamus Data Asesor](docs/assessors/assessor-data-dictionary.md)
- [Alur Status Asesor](docs/assessors/assessor-status-workflow.md)
- [Kualifikasi, Skema, dan Dokumen Asesor](docs/assessors/assessor-qualification-scheme-document.md)
- [Laporan Sprint 07](docs/sprint-reports/sprint-07-report.md)
- [Panduan Manajemen TUK](docs/tuks/tuk-management.md)
- [Kamus Data TUK](docs/tuks/tuk-data-dictionary.md)
- [Alur Status TUK](docs/tuks/tuk-status-workflow.md)
- [Manajemen Fasilitas dan Dokumen TUK](docs/tuks/tuk-facility-and-document-management.md)
- [Laporan Sprint 06](docs/sprint-reports/sprint-06-report.md)
- [Panduan Manajemen Mitra](docs/mitras/mitra-management.md)
- [Kamus Data Mitra](docs/mitras/mitra-data-dictionary.md)
- [Alur Status Mitra](docs/mitras/mitra-status-workflow.md)
- [Laporan Sprint 05](docs/sprint-reports/sprint-05-report.md)
- [Arsitektur Dashboard](docs/dashboard/dashboard-architecture.md)
- [Spesifikasi Dashboard per Role](docs/dashboard/dashboard-role-specification.md)
- [Kamus Data Dashboard](docs/dashboard/dashboard-data-dictionary.md)
- [Laporan Sprint 04](docs/sprint-reports/sprint-04-report.md)
- [Arsitektur RBAC](docs/security/rbac-architecture.md)
- [Matriks Role & Permission](docs/security/role-permission-matrix.md)
- [Panduan Pengelolaan Role & Permission](docs/user-guide/role-permission-management.md)
- [Laporan Sprint 03](docs/sprint-reports/sprint-03-report.md)
- [Panduan Autentikasi](docs/user-guide/authentication.md)
- [Laporan Sprint 02](docs/sprint-reports/sprint-02-report.md)
- [ERD](docs/database/erd.md)
- [Database Dictionary](docs/database/database-dictionary.md)
- [Relasi & Integritas](docs/database/database-relationship.md)
- [Panduan Migration & Seeder](docs/database/database-migration-guide.md)

## Persyaratan

### Docker (disarankan)

- Docker Desktop / Docker Engine 24+
- Docker Compose v2
- Git

### Tanpa Docker

- PHP 8.3 dengan ekstensi `pdo_pgsql`, `pgsql`, `mbstring`, `intl`, `zip`, `openssl`, `bcmath`, `fileinfo`, `gd`
- Composer 2
- PostgreSQL 14+
- Node.js 22+ dan NPM 10+
- Git

> Proyek ini **tidak mendukung SQLite** sebagai database aplikasi maupun database test.

## Quick Start dengan Docker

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

4. Build dan jalankan:

   ```bash
   docker compose up -d --build
   ```

5. Periksa status dan log:

   ```bash
   docker compose ps
   docker compose logs -f app
   ```

6. Buka aplikasi:

   - Landing page: <http://localhost:8080>
   - Login: <http://localhost:8080/login>
   - Dashboard: <http://localhost:8080/dashboard>
   - Health check: <http://localhost:8080/health>

7. Buat Superadmin pertama:

   ```bash
   docker compose exec app php artisan app:bootstrap-superadmin
   ```

8. Jalankan test:

   ```bash
   docker compose exec app php artisan test
   ```

Database test `sim_serti_komsindo_test` dibuat otomatis oleh script inisialisasi PostgreSQL saat volume pertama kali dibuat.

### Perintah Docker yang sering dipakai

```bash
docker compose up -d
docker compose down
docker compose down -v               # hapus volume (data hilang!)
docker compose logs -f app nginx
docker compose exec app php artisan migrate
docker compose exec app php artisan test
docker compose exec app php artisan tinker
docker compose --profile dev up -d node
```

Jangan memakai `migrate:fresh` pada database yang berisi data penting.

## Setup Tanpa Docker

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
   php artisan migrate
   php artisan db:seed          # opsional: role + data pengembangan
   ```

4. Buat Superadmin pertama:

   ```bash
   php artisan app:bootstrap-superadmin
   ```

5. Jalankan server:

   ```bash
   php artisan serve
   ```

## Konfigurasi Environment

| Variable | Default | Keterangan |
| --- | --- | --- |
| `APP_NAME` | `SIM-SERTI KOMSINDO` | Nama aplikasi |
| `APP_ENV` | `local` | Environment Laravel |
| `APP_DEBUG` | `true` | Harus `false` di production |
| `APP_VERSION` | `1.0.0-sprint17` | Versi aplikasi |
| `APP_URL` | `http://localhost:8080` | URL aplikasi |
| `APP_TIMEZONE` | `Asia/Jakarta` | Zona waktu aplikasi |
| `APP_LOCALE` | `id` | Locale aplikasi |
| `DB_CONNECTION` | `pgsql` | Hanya PostgreSQL |
| `DB_HOST` | `postgres` | `127.0.0.1` untuk non-Docker |
| `DB_DATABASE` | `sim_serti_komsindo` | Nama database |
| `DB_USERNAME` | `sim_serti_user` | User database |
| `DB_PASSWORD` | *(wajib diisi)* | Jangan commit nilai asli |
| `SESSION_DRIVER` | `database` | Sesi disimpan di PostgreSQL |
| `CACHE_STORE` | `database` | Cache disimpan di PostgreSQL |
| `QUEUE_CONNECTION` | `database` | Antrean disimpan di PostgreSQL |
| `MAIL_MAILER` | `log` | Gunakan `smtp` di production |
| `LOGIN_LOG_RETENTION_DAYS` | `180` | Retensi riwayat login |
| `DASHBOARD_CACHE_TTL` | `300` | TTL cache dashboard (detik) |

### Konfigurasi SMTP produksi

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

> Pada `MAIL_MAILER=log`, tautan reset password ditulis ke `storage/logs/laravel.log`; email tidak benar-benar dikirim. Jangan klaim pengiriman email berhasil sebelum SMTP diuji.

## Routes

| Method | URI | Name | Keterangan |
| --- | --- | --- | --- |
| GET | `/` | `home` | Landing page / redirect ke dashboard jika login |
| GET | `/login` | `login` | Form login |
| POST | `/login` | `login.store` | Proses login |
| POST | `/logout` | `logout` | Logout (auth) |
| GET | `/forgot-password` | `password.request` | Form lupa password |
| POST | `/forgot-password` | `password.email` | Kirim tautan reset |
| GET | `/reset-password/{token}` | `password.reset` | Form reset password |
| POST | `/reset-password` | `password.store` | Simpan password baru |
| GET | `/dashboard` | `dashboard` | Dashboard sesuai role (auth + `dashboard.view`) |
| GET | `/dashboard/superadmin` | `dashboard.superadmin` | Dashboard Superadmin (`role:superadmin`) |
| GET | `/dashboard/admin-lsp` | `dashboard.admin-lsp` | Dashboard Admin LSP (`role:admin_lsp`) |
| GET | `/dashboard/direktur` | `dashboard.direktur` | Dashboard Direktur (`role:direktur`) |
| GET | `/dashboard/admin-mitra` | `dashboard.admin-mitra` | Dashboard Admin Mitra (`role:admin_mitra`) |
| GET | `/dashboard/admin-tuk` | `dashboard.admin-tuk` | Dashboard Admin TUK (`role:admin_tuk`) |
| GET | `/dashboard/asesor` | `dashboard.asesor` | Dashboard Asesor (`role:asesor`) |
| GET | `/dashboard/asesi` | `dashboard.asesi` | Dashboard Asesi (`role:asesi`) |
| GET | `/profile` | `profile.show` | Profil pengguna (auth) |
| GET | `/profile/edit` | `profile.edit` | Form ubah profil (auth) |
| PUT | `/profile` | `profile.update` | Simpan profil (auth) |
| PUT | `/profile/password` | `profile.password.update` | Ubah password (auth) |
| GET | `/profile/photo` | `profile.photo` | Foto profil privat (auth) |
| GET | `/users` | `users.index` | Daftar pengguna (`users.view`) |
| GET | `/users/create` | `users.create` | Form tambah pengguna (`users.create`) |
| POST | `/users` | `users.store` | Simpan pengguna (`users.create`) |
| GET | `/users/{user}` | `users.show` | Detail pengguna (`users.view` + policy) |
| GET | `/users/{user}/edit` | `users.edit` | Form edit pengguna (`users.update` + policy) |
| GET | `/users/{user}/photo` | `users.photo` | Foto pengguna (`users.view` + policy) |
| PUT | `/users/{user}` | `users.update` | Perbarui pengguna (`users.update` + `users.assign_role` bila role berubah) |
| PATCH | `/users/{user}/status` | `users.status` | Aktif/nonaktif akun (`users.update` + policy) |
| GET | `/roles` | `roles.index` | Daftar role (`roles.view`) |
| GET | `/roles/create` | `roles.create` | Form tambah role (`roles.create`) |
| POST | `/roles` | `roles.store` | Simpan role (`roles.create`) |
| GET | `/roles/{role}` | `roles.show` | Detail role (`roles.view`) |
| GET | `/roles/{role}/edit` | `roles.edit` | Edit role (`roles.update`) |
| PUT | `/roles/{role}` | `roles.update` | Perbarui role (`roles.update`) |
| GET | `/roles/{role}/permissions` | `roles.permissions.edit` | Atur permission role (`roles.update`) |
| PUT | `/roles/{role}/permissions` | `roles.permissions.update` | Simpan permission role (`roles.update`) |
| DELETE | `/roles/{role}` | `roles.destroy` | Hapus role kustom (`roles.delete`) |
| GET | `/permissions` | `permissions.index` | Katalog permission (`permissions.view`) |
| GET | `/mitras` | `mitras.index` | Daftar mitra (`mitras.view` + DataScope) |
| GET | `/mitras/create` | `mitras.create` | Form tambah mitra (`mitras.create`) |
| POST | `/mitras` | `mitras.store` | Simpan mitra sebagai draft (`mitras.create`) |
| GET | `/mitras/{mitra}` | `mitras.show` | Detail mitra (`mitras.view` + policy) |
| GET | `/mitras/{mitra}/edit` | `mitras.edit` | Form edit mitra (`mitras.update` + policy) |
| PUT | `/mitras/{mitra}` | `mitras.update` | Perbarui mitra (`mitras.update` + policy) |
| PATCH | `/mitras/{mitra}/status` | `mitras.status` | Ubah status dengan transisi tervalidasi |
| GET | `/mitras/{mitra}/activity` | `mitras.activity` | Riwayat aktivitas mitra (`mitras.view`) |
| GET | `/mitras/{mitra}/documents` | `mitras.documents.index` | Daftar dokumen mitra (`mitras.view`) |
| POST | `/mitras/{mitra}/documents` | `mitras.documents.store` | Unggah dokumen privat (`mitras.manage_documents`) |
| GET | `/mitras/{mitra}/documents/{document}/download` | `mitras.documents.download` | Unduh dokumen terotorisasi |
| PATCH | `/mitras/{mitra}/documents/{document}/verify` | `mitras.documents.verify` | Verifikasi dokumen (`mitras.manage_documents`) |
| DELETE | `/mitras/{mitra}/documents/{document}` | `mitras.documents.destroy` | Hapus dokumen + audit (`mitras.manage_documents`) |
| GET | `/mitras/{mitra}/admin-users` | `mitras.admin-users.index` | Daftar akun Admin Mitra |
| POST | `/mitras/{mitra}/admin-users` | `mitras.admin-users.store` | Buat akun Admin Mitra |
| POST | `/mitras/{mitra}/admin-users/{user}/reset-password` | `mitras.admin-users.reset-password` | Kirim tautan reset password |
| PATCH | `/mitras/{mitra}/admin-users/{user}/status` | `mitras.admin-users.status` | Aktif/nonaktif akun Admin Mitra |
| POST | `/mitras/{mitra}/tuk` | `mitras.tuk.store` | Buat dan hubungkan TUK pertama (`tuks.create`) |
| GET | `/tuks` | `tuks.index` | Daftar TUK (`tuks.view` + DataScope) |
| GET | `/tuks/create` | `tuks.create` | Form tambah TUK (`tuks.create`) |
| POST | `/tuks` | `tuks.store` | Simpan TUK sebagai draft (`tuks.create`) |
| GET | `/tuks/{tuk}` | `tuks.show` | Detail TUK (`tuks.view` + policy) |
| GET | `/tuks/{tuk}/edit` | `tuks.edit` | Form edit TUK (`tuks.update` + policy) |
| PUT | `/tuks/{tuk}` | `tuks.update` | Perbarui profil TUK (`tuks.update` + policy) |
| PATCH | `/tuks/{tuk}/status` | `tuks.status` | Transisi status tervalidasi (`tuks.verify` + policy) |
| GET | `/tuks/{tuk}/activity` | `tuks.activity` | Riwayat aktivitas TUK (`tuks.view`) |
| GET | `/tuks/{tuk}/facilities` | `tuks.facilities.index` | Daftar fasilitas (`tuks.view`) |
| POST | `/tuks/{tuk}/facilities` | `tuks.facilities.store` | Tambah fasilitas (`tuks.manage_facilities`) |
| PUT | `/tuks/{tuk}/facilities/{facility}` | `tuks.facilities.update` | Perbarui fasilitas (`tuks.manage_facilities`) |
| DELETE | `/tuks/{tuk}/facilities/{facility}` | `tuks.facilities.destroy` | Hapus fasilitas + audit (`tuks.manage_facilities`) |
| GET | `/tuks/{tuk}/documents` | `tuks.documents.index` | Daftar dokumen TUK (`tuks.view`) |
| POST | `/tuks/{tuk}/documents` | `tuks.documents.store` | Unggah dokumen privat (`tuks.manage_documents`) |
| GET | `/tuks/{tuk}/documents/{document}/download` | `tuks.documents.download` | Unduh dokumen terotorisasi |
| PATCH | `/tuks/{tuk}/documents/{document}/verify` | `tuks.documents.verify` | Verifikasi dokumen (`tuks.manage_documents`) |
| DELETE | `/tuks/{tuk}/documents/{document}` | `tuks.documents.destroy` | Hapus dokumen + audit (`tuks.manage_documents`) |
| GET | `/health` | `health` | Health check aplikasi + database |
| GET | `/api/v1/health` | `api.v1.health` | Health check API |

`/health` sengaja berada di luar middleware `web` agar tetap dapat melaporkan `503` saat database bermasalah. Endpoint tidak menampilkan kredensial atau detail error internal.

## Struktur Singkat

```text
app/
  Console/Commands/          # bootstrap-superadmin, prune-login-logs
  Enums/                     # UserRole, LoginStatus, enum domain
  Http/Controllers/          # Home, Health, Dashboard dispatch
  Http/Controllers/Dashboard/ # Tujuh controller dashboard role
  Models/                    # User, AuditLog, SystemSetting, FileAttachment
  Policies/                  # User, Mitra, TUK, Registration, Assessment, dll.
  Services/Dashboard/        # DateRange, DashboardCache, tujuh service role
  Support/Rbac/              # PermissionCatalog, RolePermissionMatrix, DataScope, MenuBuilder
  Modules/UserManagement/
    Http/Controllers/        # Auth, Profile, User, Role, Permission
    Http/Requests/           # Validasi form dan role/permission
    Services/                # LoginHistory, UserManagement, RoleManagement, AuditLog
    Database/Migrations/     # Kolom auth + user_login_logs
    Models/                  # UserLoginLog, Assessor, AssessorScheme
    routes/web.php           # Route auth, profil, pengguna, role, permission
  Modules/PartnerManagement/
    Http/Controllers/        # Mitra, dokumen, akun Admin Mitra, TUK
    Http/Requests/           # Validasi mitra, status, dokumen, akun, TUK
    Services/                # MitraManagement, MitraDocument
    Database/Migrations/     # Kolom manajemen mitra (Sprint 06)
    Models/                  # Mitra
    routes/web.php           # Route manajemen mitra
  Modules/TUKManagement/
    Http/Controllers/        # TUK, fasilitas, dokumen
    Http/Requests/           # Validasi TUK, status, fasilitas, dokumen
    Services/                # TukManagement, TukDocument
    Database/Migrations/     # Kolom profil/verifikasi TUK + tuk_facilities
    Models/                  # Tuk, TukFacility
    routes/web.php           # Route manajemen TUK
  Providers/                 # AppServiceProvider, ModuleServiceProvider
database/
  migrations/                # Migration bawaan + Spatie
  seeders/                   # Role, Permission, RolePermission, Rbac, SystemSetting, DevelopmentData
docs/
  sprint-reports/
  dashboard/
  security/
  user-guide/
  database/
  mitras/
  tuks/
resources/views/             # auth, profile, users, roles, permissions, dashboards, mitras, tuks, components
tests/Feature/               # Auth, Database, Dashboard, Health, Home, Mitra, Rbac, Tuk
```

`App\Providers\ModuleServiceProvider` memuat otomatis `routes/web.php`, `routes/api.php`, dan migration setiap modul. Lihat `app/Modules/README.md` untuk konvensi.

## Testing

```bash
php artisan test
```

atau di Docker:

```bash
docker compose exec app php artisan test
```

Test memakai PostgreSQL (`sim_serti_komsindo_test`), bukan SQLite. `tests/TestCase.php` mematikan Vite agar test tidak bergantung pada build frontend.

**Hasil verifikasi Sprint 07 (lokal):**

- `php artisan test`: **165 passed, 786 assertions**.
- Test modul TUK: **19 passed, 122 assertions**.
- `vendor/bin/pint` pada file Sprint 07: berhasil.
- `php artisan db:seed --class=RbacSeeder --force`: berhasil; 7 role, 65 permission, tanpa duplikasi.
- `php artisan migrate --force`: berhasil; hanya dua migration baru Sprint 07 (`add_management_fields_to_tuks_table`, `create_tuk_facilities_table`).
- `php artisan route:list --path=tuks`: 17 route `tuks.*` terdaftar.
- Tidak memakai `migrate:fresh`.

> **Catatan verifikasi Docker Sprint 07:** Docker CLI tidak tersedia pada mesin pengembangan ini, sehingga `docker compose exec app ...` belum dijalankan. Verifikasi fungsional dilakukan langsung dengan PHP 8.2.29 (Laragon) dan PostgreSQL 14.5.

**Hasil verifikasi Sprint 06 (lokal):**

- `php artisan test`: **146 passed, 661 assertions**.
- Test modul Mitra: **18 passed, 116 assertions**.
- `vendor/bin/pint` pada file Sprint 06: berhasil.
- `php artisan db:seed --class=RbacSeeder --force`: berhasil; 7 role, 56 permission, tanpa duplikasi.
- `php artisan migrate --force`: berhasil; hanya migration baru `2026_12_08_000001_add_management_fields_to_mitras_table`.
- `php artisan route:list --except-vendor --json`: 18 route `mitras.*` terdaftar.
- Tidak memakai `migrate:fresh`.

> **Catatan verifikasi Docker:** Docker CLI tidak tersedia pada mesin pengembangan Sprint 06, sehingga `docker compose up`, `ps`, dan eksekusi test di container belum dapat dijalankan. Konfigurasi Docker dipertahankan dari Sprint 01–05 dan harus diverifikasi pada mesin dengan Docker. Verifikasi fungsional dilakukan langsung dengan PHP 8.2.29 (Laragon) dan PostgreSQL 14.5.

## Keamanan

- CSRF aktif; logout menggunakan POST.
- Session diregenerasi setelah login dan perubahan password; session diinvalidasi saat logout.
- Password di-hash; tidak pernah disimpan atau dicatat dalam plaintext.
- Login throttling 5 percobaan per identifier + IP.
- Validasi server-side melalui Form Request; mass assignment dibatasi `$fillable`.
- Blade escaping untuk mencegah XSS.
- Upload foto divalidasi MIME, ekstensi, dan ukuran; nama file acak; penyimpanan privat.
- Akun nonaktif tidak dapat login.
- Respons lupa password bersifat generik agar keberadaan akun tidak terungkap.
- Audit log append-only dan tidak menyimpan password/token.
- RBAC berbasis Spatie: route dijaga middleware `permission`, record dijaga policy, dan query dibatasi `DataScope`.
- Dashboard memakai `DataScope` yang sama; filter tanggal tidak dapat memperluas cakupan data.
- Cache dashboard memakai key berisi role, scope tenant, rentang, dan versi data; perubahan sumber meminvalidasi cache.
- Akses lintas mitra/TUK/penugasan/akun ditolak dengan 403, termasuk melalui manipulasi ID (IDOR) dan URL dashboard role lain.
- Dokumen mitra disimpan privat di `storage/app/private`; unduhan hanya melalui route yang memeriksa permission, Policy, dan kepemilikan mitra. Path file tidak pernah diambil dari request dan URL storage privat tidak ditampilkan.
- Upload dokumen memvalidasi MIME/ekstensi/ukuran, memakai nama file acak, dan mencatat unggah/verifikasi/penghapusan ke audit log.
- Status mitra hanya berubah melalui transisi tervalidasi; alasan wajib untuk penangguhan, penolakan, dan penonaktifan. Perubahan status tidak menghapus riwayat pendaftaran, asesmen, atau sertifikat.
- TUK terhubung tepat satu mitra melalui unique constraint dan FK; `mitra_id` tidak dapat dipindahkan saat update. Hapus fisik TUK dibatasi Superadmin dan ditolak bila ada riwayat operasional.
- Admin TUK hanya melihat/mengelola TUK miliknya, Admin Mitra hanya TUK mitranya, Asesor hanya TUK dengan penugasan sah, dan Asesi hanya TUK terkait pendaftarannya.
- Dokumen TUK disimpan privat di `storage/app/private/tuks/{id}/documents`; unggahan divalidasi, nama file acak, unduhan melalui route yang memeriksa Policy dan kepemilikan, serta setiap unggah/verifikasi/hapus dicatat pada audit log.
- Transisi status TUK dipetakan ke permission `tuks.verify/activate/suspend` dan wajib alasan untuk perbaikan, penolakan, penangguhan, dan penonaktifan; perubahan status tidak menghapus fasilitas, dokumen, atau riwayat.
- Akun Admin Mitra dibuat dengan password acak ter-hash; password tidak pernah ditampilkan, role diberikan melalui RBAC, dan `mitra_id` berasal dari route yang diperiksa Policy.
- Role inti tidak dapat diganti nama atau dihapus; Superadmin selalu memegang seluruh permission.
- `.env` diabaikan Git; `.env.example` hanya placeholder.
- `SecurityHeaders` menambahkan `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, dan `Cross-Origin-Opener-Policy`. HSTS hanya saat production.

## Troubleshooting

### `SQLSTATE[08006] connection refused`

Pastikan PostgreSQL berjalan dan `DB_HOST` benar. Di Docker gunakan `postgres`; di host gunakan `127.0.0.1`.

### `could not find driver` untuk PostgreSQL

Aktifkan `pdo_pgsql` dan `pgsql`, lalu restart PHP.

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

## Lisensi

Proprietary — LSP Komsindo. Seluruh hak dilindungi.
