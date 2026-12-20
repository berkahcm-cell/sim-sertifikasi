# Laporan Sprint 20 - Penerbitan Sertifikat Digital PDF dan QR Code

**Tanggal:** 19 Desember 2026
**Versi aplikasi:** `1.0.0-sprint21` (tidak dinaikkan pada Sprint 20; asersi versi Sprint 21 dipertahankan)
**Status:** Selesai; pengujian terarah lulus 27/27 skenario; hasil regresi penuh dicatat pada Bagian 7.

## 1. Kondisi Awal Proyek

- SIM-SERTI KOMSINDO memakai Laravel 12, PHP target 8.3 (runtime pengujian lokal PHP 8.2.29 dengan `pdo_pgsql`), PostgreSQL, Blade + Bootstrap 5, AdminLTE 4, Vite, Docker Compose, modular monolith, bahasa Indonesia, dan timezone `Asia/Jakarta`.
- HEAD Git sebelum Sprint 20 berada pada `a26a2b8` (Sprint 21 selesai, 466 tes lulus).
- Tabel warisan `certificates`, `certificate_templates`, dan `certificate_verifications` sudah ada sejak Sprint 02 dengan kolom dasar dan status warisan. Belum ada alur penerbitan digital, 12 pemeriksaan kelayakan, penomoran unik, snapshot, PDF/QR immutable, siklus hidup, penggantian, pengaturan, template berversi, atau halaman verifikasi publik.
- Katalog permission sebelum sprint berjumlah 200; paket `bacon/bacon-qr-code` belum terpasang sebagai dependensi langsung.

## 2. Audit dan Kesenjangan Sprint 20

| Area | Temuan aktual |
| --- | --- |
| Kelayakan | Belum ada pemeriksaan 12 syarat atau otorisasi pengambil keputusan final `competent`. |
| Penerbitan | Belum ada alur transaksi penerbitan dari pendaftaran/keputusan, snapshot, nomor unik, atau token verifikasi. |
| Penomoran | `certificates.certificate_number` unique tanpa generator berscope, kebijakan reset, atau audit urutan. |
| PDF/QR | Belum ada pembuatan PDF dari snapshot, QR Code ke halaman verifikasi, hash integritas, atau unduhan aman. |
| Siklus hidup | Belum ada transisi aktivasi/penangguhan/pencabutan/kedaluwarsa/penggantian maupun riwayat append-only. |
| Verifikasi publik | Belum ada endpoint `/verify` maupun `/verify/{token}` yang aman dan terbatas rate. |
| Pengaturan/template | Template belum berversi/default/berlabel; belum ada pengaturan organisasi, masa berlaku, atau penomoran. |
| RBAC | Belum ada permission sertifikat baru, policy, scoping `DataScope::certificates()`, atau menu terkait. |

## 3. Fitur yang Berhasil Diimplementasikan

1. **Kelayakan 12 titik** (`CertificateEligibilityService`): keputusan final `competent` aktif, otorisasi/ independensi pengambil keputusan (role, permission `certification-decision.decide`, `assigned_decider_id === decided_by`, approval kedua bila dikonfigurasi), pendaftaran terverifikasi, profil asesi lengkap, versi skema aktif, konsistensi keputusan, tidak ada sertifikat aktif ganda, template aktif, masa berlaku, konfigurasi penomoran, identitas organisasi/label, dan runtime PDF/QR.
2. **Penerbitan transaksional** (`CertificateIssuanceService`): kunci baris pendaftaran, evaluasi ulang, nomor unik, token acak 48 hex, QR SVG, snapshot beku, riwayat, audit, dan PDF; kegagalan membatalkan seluruh transaksi.
3. **Penomoran unik** (`CertificateNumberGenerator`): advisory transaction lock PostgreSQL per scope `organisasi|skema|periode`, `lockForUpdate`, token `{org}/{scheme}/{year}/{month}/{sequence}`, kebijakan reset `yearly/monthly/never`, validasi format, pengecekan tabrakan, audit pembentukan dan reset.
4. **Pengaturan dan template**: singleton `certificate_settings` (identitas organisasi, masa berlaku, format penomoran, pemberitahuan verifikasi, template default), template berversi dengan kenaikan versi minor, label/ukuran/orientasi, unggah latar tervalidasi, aturan template default aktif, dan audit.
5. **Snapshot dan PDF immutable** (`CertificateSnapshotService`, `CertificatePdfService`, `CertificateQrService`): snapshot JSONB dibekukan; PDF Dompdf dari snapshot ditambah QR SVG BaconQrCode (`SvgImageBackEnd`), dikunci `pdf_hash` SHA-256; unduhan memeriksa `hash_equals` (409 bila berubah, 404 bila hilang); tidak pernah membuat ulang PDF setelah hash tercatat.
6. **Siklus hidup** (`CertificateStatusService`): aktivasi, penangguhan beralasan, pengaktifan kembali, pencabutan terminal beralasan, kedaluwarsa otomatis; setiap transisi terkunci, menulis riwayat append-only dan audit.
7. **Penggantian** (`CertificateReplacementService`): permintaan pending unik per sertifikat, penolakan beralasan, persetujuan menandai lama `replaced` dan menerbitkan sertifikat baru melalui alur penerbitan normal dalam satu transaksi, riwayat dan audit lengkap.
8. **Verifikasi publik** (`PublicCertificateVerificationController`, `CertificateVerificationService`): `/verify` berdasarkan nomor dan `/verify/{token}` dari QR; rate limiter per IP; hanya ringkasan minimal dengan nama tersamar; log hanya hash kode/IP/User-Agent; validitas efektif memperhitungkan kedaluwarsa.
9. **Pengelolaan** (`CertificateController`): dashboard daftar dengan statistik status, pencarian nomor/asesi/NIK/skema/registrasi, filter status/skema/tanggal, ekspor CSV aman formula injection, pratinjau cetak, dan riwayat.
10. **Kedaluwarsa terjadwal**: command `certificates:expire` dijadwalkan harian 00:10.
11. **RBAC dan scoping**: 14 permission baru (katalog total 214; grup `certificates.*` 17), policy `CertificatePolicy` dan `CertificateTemplatePolicy`, `DataScope::certificates()`, menu sidebar dan dashboard terkait, route permission.
12. **Audit dan notifikasi**: audit konsisten untuk seluruh aksi penting; `CertificateObserver` tetap memancarkan notifikasi sertifikat.

## 4. Migration dan Tabel

Migration aditif di `app/Modules/Certificates/Database/Migrations/`, diterapkan ke database pengembangan tanpa `migrate:fresh`:

| Migration | Perubahan |
| --- | --- |
| `2026_12_20_000101_extend_certificates_table_for_sprint20` | Kolom token, versi template, hash PDF, penangguhan/pencabutan/aktivasi/kedaluwarsa/penggantian, snapshot JSONB; backfill token verifikasi; ganti unique `certification_decision_id` dengan partial unique `certificates_active_decision_unique`. |
| `2026_12_20_000102_create_certificate_histories_table` | Tabel riwayat siklus hidup append-only. |
| `2026_12_20_000103_create_certificate_replacements_table` | Tabel penggantian dan partial unique permintaan pending. |
| `2026_12_20_000104_extend_certificate_templates_table_for_sprint20` | Kolom default/ukuran/orientasi/label/updated_by, backfill template `DEFAULT`, partial unique default. |
| `2026_12_20_000105_create_certificate_number_sequences_table` | Tabel urutan per scope penomoran. |
| `2026_12_20_000106_create_certificate_settings_table` | Tabel pengaturan tunggal beserta baris awal dari konfigurasi. |

Tabel warisan `certificates`, `certificate_templates`, `certificate_verifications`, dan `audit_logs` tidak diduplikasi. Tidak ada operasi destruktif data.

## 5. Route dan Halaman Baru

31 route terdaftar di `app/Modules/Certificates/routes/web.php`:

| Area | Route utama |
| --- | --- |
| Verifikasi publik | `GET /verify`, `GET /verify/{token}` (throttle `certificate-verification`). |
| Pengelolaan | `GET /certificates`, `/certificates/export`, `/certificates/eligibility`, `/certificates/issue` (GET/POST). |
| Template | `/certificates/templates` (index, create, store, edit, update, activate, deactivate, set-default). |
| Pengaturan & penomoran | `GET/PUT /certificates/settings`, `GET/PUT /certificates/numbering`, `POST /certificates/numbering/reset`. |
| Detail & dokumen | `GET /certificates/{certificate}`, `/print`, `/download`, `/history`. |
| Siklus hidup | `POST /certificates/{certificate}/activate`, `/suspend`, `/reactivate`, `/revoke`. |
| Penggantian | `POST /certificates/{certificate}/replacement`, `/replacement/{replacement}/approve`, `/reject`. |

View baru berada di `resources/views/certificates/` (index, show, eligibility, issue, history, print, settings, numbering, pdf, templates, public).

## 6. Service, Model, Policy, Controller, dan Pendukung

- **Service:** `CertificateEligibilityService`, `CertificateIssuanceService`, `CertificateNumberGenerator`, `CertificateSnapshotService`, `CertificateQrService`, `CertificatePdfService`, `CertificateStatusService`, `CertificateReplacementService`, `CertificateSettingService`, `CertificateTemplateService`, `CertificateVerificationService`.
- **Model baru:** `CertificateHistory`, `CertificateReplacement`, `CertificateSetting`, `CertificateNumberSequence`; `Certificate` dan `CertificateTemplate` diperluas.
- **Enum:** `CertificateEligibilityStatus`, `CertificateNumberResetPolicy`, `CertificateReplacementStatus`; `CertificateStatus` diperluas.
- **Policy:** `CertificatePolicy`, `CertificateTemplatePolicy` terdaftar di `AppServiceProvider`.
- **Controller:** `CertificateController`, `CertificateDocumentController`, `CertificateReplacementController`, `CertificateSettingController`, `CertificateTemplateController`, `PublicCertificateVerificationController`.
- **Request:** 11 FormRequest untuk penerbitan, siklus hidup, penggantian, template, pengaturan, dan penomoran.
- **Dependensi:** `bacon/bacon-qr-code ^3.1` (`composer.json`/`composer.lock`); Dompdf sudah tersedia.
- **Konfigurasi:** `config/sim_serti.php` dan `.env.example` memuat placeholder identitas organisasi, masa berlaku, format/panjang/kebijakan penomoran, label/ukuran/orientasi PDF, rate limit, dan pemberitahuan verifikasi.
- **Integrasi:** `routes/console.php` (`certificates:expire` harian 00:10), observer notifikasi, dashboard Admin LSP/Direktur, `MenuBuilder`, `ApplicantHistoryService`, dan `CertificateFactory`.
- **Perbaikan selama pengujian:** command `certificates:expire` diperbaiki memakai resolusi service dari container (bukan pemanggilan statis); riwayat verifikasi dimuat kondisional sesuai permission; format `{month}` pada penomoran mengikuti dua digit bulan; perapian format kode dengan Pint.

## 7. Hasil Automated Tests

Berkas baru: `tests/Feature/Certificates/CertificateTest.php` — **27 skenario** (melebihi minimum 25 skenario Sprint 20).

Hasil suite terarah:

```text
phpunit --no-coverage tests/Feature/Certificates/CertificateTest.php
OK (27 tests, 502 assertions)
Time: 01:55.178, Memory: 94.00 MB
```

Cakupan skenario:

1. 12 pemeriksaan kelayakan lulus untuk keputusan final `competent` terotorisasi.
2. Kelayakan gagal tanpa keputusan final `competent` aktif (termasuk draft/pending).
3. Otorisasi pengambil keputusan: decider nonaktif, role salah, approval kedua.
4. Pendaftaran wajib terverifikasi dan profil asesi lengkap.
5. Versi skema aktif, konsistensi keputusan, dan keputusan current tunggal.
6. Sertifikat aktif kedua untuk keputusan sama diblokir.
7. Template aktif wajib tersedia.
8. Konfigurasi masa berlaku, penomoran, identitas organisasi, dan label invalid ditolak.
9. Penerbitan Admin LSP menghasilkan nomor, token, snapshot, QR, PDF SHA-256, riwayat, audit, dan halaman detail.
10. Penerbitan ditolak bila kelayakan gagal.
11. Penomoran unik meningkat serta reset tahunan/bulanan per periode dan audit.
12. Hanya Superadmin mengatur/menambah/menolak format/reset penomoran; Admin LSP 403.
13. Snapshot/PDF immutable terhadap perubahan data master dan upaya update langsung.
14. PDF hilang (404) atau ditamper (409) tidak pernah dibuat ulang diam-diam.
15. Verifikasi publik hanya menampilkan data minimal tersamar; nomor tidak dikenal ditangani; log hanya hash.
16. Rate limiter verifikasi publik per IP mengembalikan 429.
17. Aktivasi, penangguhan beralasan, pengaktifan kembali, dan transisi tidak valid ditolak.
18. Pencabutan terminal beralasan dan tampil tidak valid di verifikasi publik.
19. Kedaluwarsa otomatis oleh service dan command `certificates:expire` beserta riwayat/audit.
20. Validasi, penolakan, dan pengajuan ulang permintaan penggantian.
21. Persetujuan penggantian menandai lama `replaced`, menerbitkan sertifikat baru, riwayat/audit, dan status publik.
22. RBAC dan scoping: Asesi, Admin Mitra, Admin TUK, Direktur, Asesor, tamu.
23. Proteksi IDOR lintas sertifikat pada penggantian dan endpoint pengaturan/template/kelayakan.
24. Dashboard pengelolaan: pencarian, filter status/skema/tanggal, statistik, dan ekspor CSV ter-scope.
25. Template berversi: buat, unggah latar, update menaikkan versi minor, set default, aktivasi/nonaktivasi, kode duplikat.
26. Superadmin mengubah pengaturan organisasi/masa berlaku/template default dan berlaku pada penerbitan baru.
27. Imutabilitas riwayat, guard pembuatan sertifikat legacy dari keputusan non-kompeten, dan halaman riwayat.

Hasil regresi penuh:

```text
PHPUnit 11.5.58 — OK (493 tests, 4086 assertions), waktu 41:49.892, memori 132.00 MB.
```

## 8. Hasil Pemeriksaan Keamanan

- **IDOR/objek:** seluruh endpoint pengelolaan memakai permission route, policy, dan `DataScope::certificates()`; pengujian membuktikan penolakan lintas mitra, TUK, asesi, dan sertifikat penggantian.
- **RBAC/pemisahan tugas:** siklus hidup hanya Superadmin/Admin LSP; pengaturan/penomoran hanya Superadmin; template Superadmin/Admin LSP; Direktur baca-saja; Asesor 403; Asesi hanya milik sendiri.
- **Integritas dokumen:** snapshot dan hash PDF dikunci model; riwayat append-only; unduhan memeriksa SHA-256 (`409` bila berubah, `404` bila hilang) dan header `private, no-store`/`nosniff`.
- **Privasi publik:** hanya ringkasan minimal + nama tersamar; NIK/alamat/kontak/nomor keputusan/pendaftaran/token mentah tidak tampil maupun tercatat; log verifikasi hanya hash; rate limiter per IP.
- **Konkurensi:** kunci baris, advisory lock PostgreSQL per scope penomoran, partial unique index keputusan aktif dan permintaan penggantian pending.
- **Transaksi:** kegagalan PDF/penggantian membatalkan seluruh transaksi; validasi domain ganda di request dan service.
- **Input/berkas:** validasi tipe/ukuran latar template, validasi format nomor, normalisasi kode, escaping Blade, formulasi aman CSV.
- **Rahasia:** `.env` dan `pass.txt` tidak dilacak/dikomit; hanya placeholder di `.env.example` dan konfigurasi yang ditambahkan.

## 9. Dokumentasi yang Dibuat

- `docs/sprint-reports/sprint-20-report.md`
- `docs/certificates/README.md`
- `docs/certificates/certificate-issuance-and-eligibility.md`
- `docs/certificates/certificate-numbering-and-settings.md`
- `docs/certificates/certificate-lifecycle-and-replacement.md`
- `docs/certificates/certificate-verification-public.md`
- `docs/certificates/certificate-permission-matrix.md`
- `docs/certificates/certificate-security-and-immutability.md`
- `docs/certificates/certificate-data-dictionary.md`
- Pembaruan `docs/security/role-permission-matrix.md` (bagian Sprint 20, katalog 214, ringkasan jumlah permission per role).

## 10. Batasan Lingkungan dan Pekerjaan Lanjutan

- Verifikasi runtime Docker tidak dapat dilakukan karena Docker CLI tidak tersedia di lingkungan lokal (`docker: command not recognized`); pengujian dijalankan terhadap PostgreSQL lokal.
- Data resmi LSP (kop/logo/latar, identitas organisasi, penandatangan, nomor rekening, kredensial gateway) belum disuplai; sistem memakai placeholder yang dapat diubah melalui pengaturan/template.
- Proses PHP dev server lokal yang sudah berjalan sebelumnya tidak dihentikan.

## 11. Commit Git

Commit dibuat dengan pesan `feat(certificate): implement sprint 20 digital certificate and qr verification` setelah hanya berkas Sprint 20 yang di-stage (tanpa `.env`, `pass.txt`, atau artefak lain).
