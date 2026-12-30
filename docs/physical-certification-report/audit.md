# Audit Modul Administrasi dan Pelaporan Fisik Sertifikasi

Dokumen ini merangkum hasil audit sebelum implementasi modul
`app/Modules/PhysicalCertificationAdministration/`. Audit dilakukan terhadap
kode dan skema yang sudah ada pada repositori SIM-SERTI KOMSINDO (Laravel 12,
PostgreSQL, AdminLTE 4/Bootstrap 5, Blade/Vite, locale `id`, zona waktu
`Asia/Jakarta`).

## 1. Sistem yang Diaudit

| Area | Lokasi utama | Temuan |
| --- | --- | --- |
| Administrasi asesmen yang sudah ada | `app/Modules/CertificationAdministration/` | Modul lengkap dengan 6 tabel `assessment_admin_*`, 23 permission `assessment-admin.*`, 72 route, template, penomoran, berita acara, riwayat cetak. Dipertahankan utuh dan tidak diduplikasi. |
| Penjadwalan | `app/Modules/Scheduling/`, `app/Modules/AssessmentScheduling/` | Tabel inti `assessment_schedules`, `schedule_applicants`, `schedule_assessors`, `attendance_records`. Modul baru membaca langsung tanpa menyalin data. |
| Pelaksanaan dan hasil asesmen | `app/Modules/Assessment/`, `AssessmentExecution/`, `AssessmentResults/` | `assessment_results` menyimpan status hasil, rekomendasi asesor K/BK, dan hasil per KUK. Rekap hasil mengambil data ini tanpa menghitung K/BK dari persentase. |
| Keputusan sertifikasi | `app/Modules/CertificationDecisions/`, model `CertificationDecision` | Keputusan berversi dengan `is_current`, `version_number`, status final `competent`/`not_yet_competent`. Hanya keputusan final berlaku yang dihitung. |
| Sertifikat | `app/Modules/Certificates/`, model `Certificate` | Relasi keputusan memakai `Certificate::decision()` (bukan `certificationDecision`). Modul baru membaca daftar sertifikat terbit. |
| Asesi dan pendaftaran | `app/Modules/ApplicantManagement/`, `Applicants/`, `Registration/` | Relasi `ScheduleApplicant -> registration -> applicant` dan `applicant` langsung. NIK dimasking melalui `maskedNik()`. |
| Asesor dan penugasan | `app/Modules/UserManagement/Models/Assessor`, `AssessorAssignment/` | Penugasan sah berstatus `accepted`, `confirmed`, `completed`; penugasan `cancelled` tidak masuk surat tugas. |
| Skema, TUK, Mitra | `SchemeManagement/`, `TUKManagement/`, `PartnerManagement/` | Tabel inti `schemes`, `tuk`, `mitras`; snapshot nama pada jadwal dipakai lebih dulu. |
| Pengaturan aplikasi | `app/Modules/ApplicationSettings/` | Identitas LSP, logo privat, dan pengaturan penomoran (`assessment_admin_*`) dipakai untuk kop, label internal, serta fallback format penomoran. |
| Laporan dan ekspor | `app/Modules/Reports/` | Pola ekspor privat PDF/XLSX/CSV, filter tervalidasi, audit `report.open`/`report.export`, dan scope data. |
| Backup & Restore | `app/Modules/BackupRestore/` | Mencakup `storage/app/private` (termasuk berkas modul baru) dan database PostgreSQL. Berkas modul baru berada di disk privat `local` di bawah `physical-documents/`. |
| RBAC dan menu | `app/Support/Rbac/PermissionCatalog.php`, `RolePermissionMatrix.php`, `config/dashboard_modules.php` | Katalog permission dan matriks role terpusat; menu sidebar memakai registry dengan named route tanpa parameter. |
| Cetak/PDF | Modul `CertificationAdministration`, `Reports` | Dompdf tersedia; tidak memakai FPDI. Pola label internal `DOKUMEN INTERNAL LSP KOMSINDO`, area tanda tangan manual, dan nomor halaman diadopsi. |
| Log audit dan storage | `AuditLogService`, `FileAttachment`, `Storage` disk `local` | Audit log generik tersedia; berkas privat memakai disk `local`. |
| Data lokal pengembang | Database `sim_serti_komsindo` | Tidak berisi jadwal/hasil/keputusan/sertifikat; seluruh pengujian memakai database uji terpisah `sim_serti_komsindo_test` dengan data fixture. |

## 2. Keputusan Arsitektur Berdasarkan Audit

1. **Tidak menduplikasi domain inti.** Jadwal, peserta, kehadiran, penugasan
   asesor, hasil, keputusan, sertifikat, dokumentasi, dan master data dibaca
   langsung dari tabel yang sudah ada.
2. **Modul `CertificationAdministration` tidak diubah.** Tabel
   `assessment_admin_*` dan route `/admin/administrasi-asesmen` tetap berfungsi;
   modul baru berdiri di `/admin/administrasi-pelaporan-fisik`.
3. **Hanya menambah 10 tabel milik modul baru** untuk template, dokumen
   berversi, penandatangan, log cetak, paket laporan, item paket, checklist,
   item checklist, dan urutan penomoran.
4. **Scope terpusat** melalui `PhysicalAdminScopeService`: hanya `superadmin`,
   `admin_lsp`, dan `admin_tuk`; Admin TUK dibatasi `tuk_id` miliknya.
5. **Nomor dokumen** memakai tabel urutan sendiri dengan transaksi,
   `pg_advisory_xact_lock`, `lockForUpdate`, dan unique constraint; format
   default mengikuti pengaturan penomoran aplikasi.
6. **Paket laporan PDF gabungan** dihasilkan dari satu HTML (Dompdf) dengan
   pemisah halaman, bukan penggabungan file PDF (tanpa FPDI).
7. **Tanda tangan manual.** Aplikasi hanya menyediakan area tanda tangan dan
   identitas penandatangan; tidak mengklaim tanda tangan elektronik tersertifikasi.
8. **Tidak mengarang data resmi BNSP.** Template bawaan adalah template internal
   LSP berlabel `DOKUMEN INTERNAL LSP KOMSINDO`; template resmi BNSP wajib
   mencantumkan referensi sumber dan terkunci.

## 3. Kesenjangan yang Sengaja Ditandai

- Repositori tidak menyediakan template resmi BNSP maupun nomor regulasi resmi;
  semua format dokumen adalah template internal LSP yang belum diverifikasi BNSP.
- Tampilan cetak memakai kop dan logo dari Application Settings; logo BNSP tidak
  dipakai tanpa dasar legal.
- Data produksi tidak digunakan untuk pengujian atau tangkapan layar.
- Pemeriksaan runtime Docker tidak dijalankan karena CLI Docker tidak tersedia
  di lingkungan pengembangan; verifikasi dilakukan dengan PHP lokal dan
  PostgreSQL uji.
