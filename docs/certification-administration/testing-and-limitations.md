# Pengujian dan Batasan

## Pengujian Integrasi PostgreSQL

Seluruh addendum diuji dengan PHPUnit terhadap PostgreSQL (`sim_serti_komsindo_test` pada `phpunit.xml`, `RefreshDatabase`, session `array`, `withoutVite()`). Total **24 skenario** dalam 4 berkas (2.350 asersi):

### `tests/Feature/CertificationAdministration/AssessmentAdministrationRbacTest.php` (4 tes)

1. Katalog permission 262 (setelah Sprint 23A menambah 10 permission `backup.*`; snapshot addendum sebelumnya 252), baseline role, dan menu sidebar 14/9/11 item.
2. Seluruh 72 route `assessment-admin.*` per role (izin, 403, scope).
3. Proteksi lintas TUK dan IDOR.
4. Validasi filter (tanggal, rentang terbalik, ID di luar scope).

### `tests/Feature/CertificationAdministration/AssessmentAdministrationDocumentsTest.php` (10 tes)

1. Dashboard 10 metrik PostgreSQL nyata dan filter tervalidasi.
2. Daftar hadir asesi: status Hadir/Terlambat/Tidak Hadir/Izin/Belum dikonfirmasi, pratinjau, cetak, PDF privat, hash PII log.
3. Daftar hadir asesor hanya penugasan valid dan scope.
4. Surat tugas hanya penugasan valid dan asesor pemilik.
5. Dokumen persiapan blok A-I dan scope.
6. 11 jenis formulir dan snapshot jawaban.
7. Hasil asesmen individu dan rekap tanpa mencampur APL-02.
8. Rekomendasi hanya hasil submitted dan scope.
9. Keputusan sertifikasi hanya final/diratifikasi berlaku dan scope.
10. Registry, rekapitulasi dokumen, riwayat cetak, dan audit.

### `tests/Feature/CertificationAdministration/AssessmentAdministrationMinutesTemplatesTest.php` (6 tes)

1. Alur draf berita acara, pratinjau, cetak/PDF tetap draf, pembatasan izin.
2. Review, finalisasi bernomor, imutabilitas final, cetak ulang, dan arsip.
3. Revisi beralasan, riwayat, supersede versi lama, dan revisi baru final.
4. CRUD template, pratinjau, aktivasi/nonaktivasi, versi otomatis, dan akses.
5. Unggah/ganti/validasi logo dan tata letak lanskap pada pratinjau, cetak, dan PDF.
6. Validasi dan atomisitas penomoran, nomor tabrakan dilewati, urutan terpisah, akses.

### `tests/Feature/CertificationAdministration/AssessmentAdministrationDocxOptionalTest.php` (4 tes)

1. Ekspor DOCX seluruh dokumen printable: header privat, OOXML/ZIP valid, teks, label internal, template/logo/kop/footer/penandatangan/orientasi lanskap, dan log format DOCX.
2. Tombol DOCX tampil pada halaman daftar/detail yang relevan.
3. Izin, scope, dan state guard DOCX (403, 404 lintas scope, 422 untuk dokumen tidak printable).
4. Nomor halaman PDF terjamin (`Halaman N dari M`) pada setiap halaman dokumen satu halaman dan multi halaman.

## Regresi Terarah

Selain 24 skenario baru, regresi terarah lulus **130 tes, 2.802 asersi** pada `tests/Feature/Reports`, `tests/Feature/Rbac/{RbacSeederTest,SidebarTest,DataScopeTest}.php`, `tests/Feature/CertificationDecisions/CertificationDecisionTest.php`, `tests/Feature/Certificates/CertificateTest.php`, dan `tests/Feature/Payments/PaymentModuleTest.php`.

Seluruh pengujian addendum dan regresi dijalankan pada PostgreSQL setelah `php artisan migrate --force` untuk 5 migration aditif dan setelah perapian gaya Pint pada berkas baru.

## Verifikasi Tambahan

- `composer validate`
- `php artisan route:list --name=assessment-admin` (72 route)
- `php artisan view:cache` (kompilasi Blade)
- `npm run build` (aset Vite)
- `php artisan migrate --pretend` / migration aditif aman

## Batasan dan Pekerjaan Belum Selesai

- **Docker Compose**: CLI Docker tidak tersedia di lingkungan pengembangan lokal, sehingga verifikasi kontainer **BLOCKED**. Konfigurasi Backup & Restore (Sprint 23A) menambahkan `postgresql16-client`, volume `backup_data`, service `scheduler` dan `queue`, tetapi belum diverifikasi runtime; lihat [Dokumentasi Docker Backup](../backup-restore/docker-postgresql-backup.md).
- **Restore staging (Sprint 23A)**: restore full terverifikasi melalui simulasi PostgreSQL sementara terisolasi; restore ke server staging terpisah **BELUM dijalankan** karena server staging tidak tersedia. Lihat [Laporan Pengujian Restore](../backup-restore/restore-testing-report.md).
- **Template resmi**: template, logo, nomor lisensi, dan penandatangan resmi LSP/BNSP tidak tersedia; digunakan template/label internal `DOKUMEN INTERNAL LSP KOMSINDO`.
- **DOCX (modul laporan)**: ekspor DOCX untuk modul Reports tidak termasuk addendum ini; yang tersedia di modul Reports adalah PDF/XLSX/CSV. Pada modul Administrasi Asesmen, seluruh dokumen printable menyediakan ekspor DOCX native.
- **Tanda tangan elektronik**: belum ada tanda tangan elektronik tersertifikasi karena sertifikat/penyedia/kredensial eksternal tidak tersedia; nama penandatangan dapat diisi manual dan tidak dipalsukan.
- **Penomoran halaman PDF**: addendum Administrasi Asesmen menggambar `Halaman {PAGE_NUM} dari {PAGE_COUNT}` pada setiap halaman PDF setelah render Dompdf; modul laporan terpisah tidak tercakup penomoran ini.
- **Pengujian konkurensi multi-proses**: atomisitas memakai transaksi + `pg_advisory_xact_lock` + `lockForUpdate` + unique index; pengujian otomatis berjalan dalam transaksi PHPUnit, bukan uji beban multi-koneksi simultan.
