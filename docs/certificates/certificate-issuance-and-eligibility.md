# Kelayakan dan Penerbitan Sertifikat Digital

## 1. Dua belas pemeriksaan kelayakan

`CertificateEligibilityService::evaluate()` selalu menjalankan 12 pemeriksaan
berurutan dan mengembalikan `CertificateEligibilityResult` (eligible, passed,
total, checks, reasons). Penerbitan ditolak bila satu saja gagal.

| # | Kunci | Pemeriksaan | Status gagal |
| ---: | --- | --- | --- |
| 1 | `final_competent_current_decision` | Keputusan final `competent` dan aktif (`is_current`, bukan `cancelled`) tersedia untuk pendaftaran. | `invalid` |
| 2 | `decision_authorized` | Pengambil keputusan aktif, memiliki role pada `sim_serti.certification_decision_decider_roles` (default `direktur`), memiliki permission `certification-decision.decide`, `assigned_decider_id === decided_by`, `decided_at` terisi, dan disetujui bila `certification_decision_require_second_approval` aktif. | `invalid` |
| 3 | `registration_verified` | Pendaftaran berstatus `verified` dan `verified_at` terisi. | `incomplete` |
| 4 | `applicant_profile_complete` | Profil asesi memiliki nama, NIK, email, telepon, alamat, tempat lahir, tanggal lahir, dan jenis kelamin. | `incomplete` |
| 5 | `scheme_data_complete` | Skema memiliki nama/kode dan versi skema terkait adalah versi aktif (`is_current`) milik skema tersebut. | `incomplete` |
| 6 | `decision_registration_consistent` | Keputusan cocok dengan pendaftaran (asesi, skema, versi skema), berstatus `competent`, dan hanya ada satu keputusan current. | `invalid` |
| 7 | `no_active_certificate` | Belum ada sertifikat berstatus `issued/active/suspended/expired` untuk keputusan yang sama. | `invalid` |
| 8 | `active_template_available` | Template yang diminta/default/template aktif tersedia. | `incomplete` |
| 9 | `validity_configuration` | `default_validity_years` antara 1–50. | `invalid` |
| 10 | `numbering_configuration` | Format nomor valid (memuat `{sequence}` dan hanya token yang diizinkan), panjang urutan 3–12, kebijakan reset valid, kode organisasi terisi dan aman. | `invalid` |
| 11 | `organization_identity` | Nama organisasi dan label template terisi. | `invalid` |
| 12 | `pdf_qr_runtime` | Kelas Dompdf, BaconQrCode Writer, dan `SvgImageBackEnd` tersedia. | `invalid` |

Layanan ini tidak membuat atau mengubah keputusan sertifikasi dan tidak
menafsirkan ulang hasil K/BK.

## 2. Alur penerbitan

Endpoint: `GET /certificates/eligibility` (pratinjau), `GET /certificates/issue`
(form), `POST /certificates/issue` (penerbitan). Ketiganya hanya untuk
Superadmin/Admin LSP yang memiliki permission terkait (lihat matriks).

`CertificateIssuanceService::issue()`:

1. Membuka transaksi dan mengunci baris pendaftaran (`lockForUpdate`).
2. Mengevaluasi ulang 12 pemeriksaan di dalam transaksi.
3. Memuat keputusan final `competent` aktif.
4. Menyelesaikan template aktif dan masa berlaku (`valid_from` default hari ini,
   `valid_until` default `valid_from + default_validity_years`, WIB).
5. Menghasilkan nomor unik lewat `CertificateNumberGenerator`.
6. Membuat token verifikasi acak 24 byte (`bin2hex` = 48 karakter) dan URL
   `/verify/{token}`.
7. Membuat baris `certificates` berstatus `issued` beserta metadata sumber dan
   penomoran.
8. Membekukan `snapshot` melalui `CertificateSnapshotService`.
9. Menyimpan QR SVG dan menulis riwayat `issued` serta audit
   `certificate.issued`.
10. Membentuk PDF immutable melalui `CertificatePdfService`; kegagalan PDF
    membatalkan seluruh transaksi.

Nomor keputusan dan sertifikat ditulis ke audit/riwayat tanpa token mentah.

## 3. Snapshot

Snapshot disimpan sebagai JSONB pada `certificates.snapshot` dan memuat versi
`1.0`, identitas organisasi, nomor sertifikat, tanggal terbit/berlaku, URL
verifikasi, data pemegang, skema dan versi, nomor pendaftaran, keputusan,
mitra, TUK, metadata template (termasuk label, ukuran kertas, orientasi), serta
informasi penerbitan/penggantian.

Setelah tersimpan, kolom `snapshot` dilindungi model `Certificate` (setiap
upaya mengubah snapshot yang sudah terisi melempar `LogicException`). PDF dan
halaman cetak selalu dirender dari snapshot ini; perubahan data master setelah
penerbitan tidak mengubah dokumen.

## 4. PDF dan QR immutable

- PDF dibuat dengan Dompdf dari view `resources/views/certificates/pdf.blade.php`
  tanpa akses remote (`isRemoteEnabled = false`).
- QR adalah SVG yang dirender BaconQrCode (`SvgImageBackEnd`) sehingga tidak
  memerlukan GD/Imagick; disimpan di disk privat `local` pada
  `certificates/qr/`.
- PDF disimpan pada `certificates/pdf/{id}-{12 karakter awal hash}.pdf` di disk
  `local`, dengan `pdf_hash` = SHA-256 isi PDF dan `pdf_generated_at`.
- Pengunduhan memeriksa existence berkas, lalu membandingkan SHA-256 dengan
  `hash_equals`; ketidakcocokan mengembalikan **409**, berkas hilang **404**.
- Jika `pdf_hash` sudah terisi, PDF tidak pernah dibuat ulang; bila `file_path`
  sudah ada tetapi hash belum tercatat, sistem mengembalikan **409** agar
  operator memeriksa integritas.
- Sertifikat lama tanpa snapshot dapat dibekukan sekali melalui
  `ensureSnapshot()` saat pratinjau cetak, tercatat di riwayat
  `snapshot_created` dan audit.
