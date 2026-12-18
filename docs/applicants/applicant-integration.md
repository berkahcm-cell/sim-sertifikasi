# Integrasi Master Asesi

## Prinsip

Master asesi adalah sumber data profil. Modul transaksi (pendaftaran, APL, penjadwalan, asesmen, keputusan, sertifikat) menyimpan data/snapshot sendiri sesuai kebutuhannya. Sprint 11A tidak menyalin data transaksi ke tabel asesi dan tidak mengubah snapshot transaksi ketika profil berubah.

## Integrasi dengan Modul Lain

| Modul | Relasi | Perilaku Sprint 11A |
| --- | --- | --- |
| User Management | `applicants.user_id` → `users.id` (unik) | Membuat akun Asesi baru, menautkan akun yang ada, atau profil tanpa akun; nama disinkronkan saat approval identitas; telepon disinkronkan saat Asesi mengubah teleponnya |
| Registration | `registrations.applicant_id` | Scope Admin Mitra/TUK/Asesor dan filter daftar memakai pendaftaran; pendaftaran tidak diubah saat profil berubah |
| APL-01/APL-02 | melalui `registrations` | Persyaratan dokumen skema tetap di APL-01; master dokumen asesi bersifat pendukung |
| Scheduling | `schedule_applicants.applicant_id` | Riwayat menampilkan jadwal; nomor asesi tidak dapat diubah bila sudah dipakai penjadwalan |
| Assessment & Results | melalui `registrations`/asesmen | Riwayat live menampilkan status pelaksanaan, hasil, dan rekomendasi |
| Certification Decisions | melalui `registrations` | Riwayat menampilkan nomor/status keputusan; keputusan tidak diubah oleh perubahan profil |
| Certification/Certificates | `certificates.applicant_id` | Status sertifikat efektif dihitung; snapshot sertifikat tidak diubah |
| Payment | melalui `registrations` | Status/invoice pembayaran ditampilkan pada riwayat |
| Dashboard | `AdminLspDashboardService` | Statistik asesi dihitung langsung dari PostgreSQL |
| Audit | `audit_logs` | Seluruh aksi penting dicatat tanpa password/token/isi dokumen |
| File Attachments | morph `Applicant` | Dokumen privat dan versi lama dipertahankan |

## Riwayat Sertifikasi Live

`ApplicantHistoryService::for()` memuat pendaftaran beserta skema, Mitra, TUK, APL-01, APL-02, jadwal, pembayaran, keputusan terbaru, sertifikat, asesmen, hasil, dan rekomendasi. Data disusun menjadi:

- `registrations`: ringkasan per pendaftaran.
- `timeline`: linimasa gabungan (pendaftaran, pengiriman, verifikasi, APL, jadwal, asesmen, hasil, rekomendasi, keputusan, pembayaran, sertifikat), diurutkan menurun.
- `certificates`: daftar sertifikat dengan nomor, status, status efektif, tanggal terbit/berakhir/pencabutan, serta nomor pendaftaran/skema.

Status sertifikat efektif (`effectiveCertificate`):

| Kondisi | Status efektif | Label |
| --- | --- | --- |
| `revoked_at` terisi atau status `revoked` | `revoked` | Dicabut |
| status `suspended` | `suspended` | Ditangguhkan |
| metadata menandai superseded/replaced | `replaced` | Digantikan |
| status `expired` atau `valid_until` sudah lewat | `expired` | Kedaluwarsa |
| status `not_issued` | `not_issued` | Belum Diterbitkan |
| status `issued` | `issued` | Diterbitkan |
| selain kondisi di atas | `active` | Aktif |

Dengan demikian sertifikat yang dicabut/ditangguhkan/digantikan/kedaluwarsa tidak pernah dilaporkan sebagai `Aktif`.

## Dashboard Admin LSP

`AdminLspDashboardService::data()` menambahkan data asesi:

- `total`, `new_in_range` (rentang tanggal dashboard), `complete_profiles` (`complete` + `verified`), `incomplete_profiles`, `awaiting_verification` (`complete`), `needs_revision`, `active`.
- `by_scheme` dan `by_mitra`: jumlah asesi unik dari pendaftaran, maksimal 8 label.
- `monthly`: seri pendaftaran asesi per bulan mengikuti rentang dashboard.
- Tabel **Asesi Terbaru** dengan nomor, nama, NIK tersamar, badge status profil, dan status aktif.
- Tujuh KPI dan tiga grafik asesi pada halaman dashboard Admin LSP; aksi cepat menuju Master Asesi.
- Rute `dashboard.admin-lsp` dilindungi `role:admin_lsp` + `permission:dashboard.view`.

NIK pada dashboard dan tabel selalu tersamar (`maskedNik()`), bukan NIK lengkap.

## Impor CSV

Alur:

1. `GET /admin/asesi/impor/template` mengunduh template CSV dengan header lengkap.
2. `POST /admin/asesi/impor/pratinjau` mengunggah CSV (maksimum `applicant_import_max_kb`, default 5120 KB), memvalidasi header, dan menampilkan pratinjau per baris.
3. Validasi mencakup NIK 16 digit dan unik (database + dalam berkas), email valid dan unik, telepon/WhatsApp, tanggal lahir sebelum hari ini, gender `L/P`, pendidikan, tahun lulus 1950–tahun berjalan, dan status pekerjaan.
4. Baris invalid/duplikat tidak dibuat; error disimpan pada batch (`applicant_import_batches`) dan ditampilkan di pratinjau.
5. `POST /admin/asesi/impor/konfirmasi` memproses token milik operator (cek `user_id`, token orang lain → 404). Bila `total_rows` melebihi `applicant_import_queue_threshold` (default 100), pemrosesan diantrekan melalui `ProcessApplicantImportJob`; selain itu diproses langsung.
6. Tidak ada overwrite data yang sudah ada. Baris dengan NIK/email yang sudah terdaftar dilewati.
7. Audit: `applicant.import_previewed`, `applicant.imported` (dengan `source=csv_import`, `batch_token`, `file_name`), `applicant.import_confirmed`.

Header CSV mencakup data identitas, kontak/alamat, pendidikan, pekerjaan, dan catatan sesuai `ApplicantImportService::HEADERS`.

## Ekspor CSV

- `GET /admin/asesi/ekspor` menghasilkan CSV UTF-8 (BOM) dengan filter yang sama seperti daftar: pencarian, status profil, status entitas, status aktif, skema, Mitra, pendidikan, status pekerjaan, rentang tanggal pendaftaran.
- Query memakai scope pengguna; Admin Mitra/TUK/Asesor hanya menerima data yang boleh dilihat.
- NIK selalu disamarkan (`NIK (Disamarkan)`).
- Sel yang diawali `=`, `+`, `-`, atau `@` diberi prefiks apostrof untuk mencegah formula injection.
- Audit `applicant.exported` selalu dicatat, termasuk saat hasil kosong, dengan filter, jumlah baris, dan `nik_masked = true`.
- Batas 5.000 baris (melalui query yang sama dan chunk 500); bukan Excel.

## Integrasi Nomor

Nomor asesi (`applicants.applicant_number`) terpisah dari `registrations.registration_number`, nomor APL, nomor jadwal, nomor keputusan, dan nomor sertifikat. Nomor asesi menjadi identitas master, bukan pengganti nomor transaksi.

## Pengujian Integrasi

- `ApplicantIntegrationDashboardTest::test_certification_history_is_aggregated_live_and_certificate_statuses_are_effective`
- `test_admin_lsp_dashboard_includes_applicant_kpis_charts_table_and_masked_nik`
- `test_applicant_permissions_exist_in_catalog_and_role_matrix_is_least_privilege`
- `ApplicantImportExportTest` (5 skenario impor/ekspor)
