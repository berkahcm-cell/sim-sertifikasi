# Arsitektur Modul Administrasi dan Pelaporan Fisik

## 1. Ikhtisar

Modul `App\Modules\PhysicalCertificationAdministration` adalah modular monolith
Laravel 12 di atas tabel inti yang sudah ada. Modul ini tidak membuat ulang data
jadwal, peserta, asesor, hasil, keputusan, sertifikat, atau dokumentasi.

```
app/Modules/PhysicalCertificationAdministration/
├── Config? (konfigurasi di config/sim_serti.php key physical_admin)
├── Database/Migrations/        10 migration tabel modul
├── Http/Controllers/           11 controller
├── Models/                     10 model Eloquent
├── Policies/                   4 policy
├── Routes/web.php              route admin/administrasi-pelaporan-fisik
├── Services/                   9 service
└── Support/                    6 enum (DocumentType, DocumentStatus, ...)
resources/views/physical-certification-administration/
config/dashboard_modules.php    grup menu ADMINISTRASI DAN PELAPORAN FISIK
config/sim_serti.php            physical_admin
```

## 2. Lapisan

### 2.1 Route dan Middleware

Semua route berada pada prefix `admin/administrasi-pelaporan-fisik`, nama
`admin.physical-admin.*`, dengan middleware `auth`, `role:superadmin|admin_lsp|admin_tuk`,
dan `permission:physical-admin.*` per aksi. Role lain (`direktur`,
`admin_mitra`, `asesor`, `asesi`) ditolak di middleware dan juga tidak memiliki
permission pada matriks RBAC.

### 2.2 Controller

| Controller | Tanggung jawab |
| --- | --- |
| `DashboardController` | Statistik dan daftar kegiatan/dokumen terbaru dengan filter. |
| `ActivityController` | Daftar kegiatan dan pusat dokumen 10 tab. |
| `DocumentController` | Daftar per jenis dokumen, detail, draft, alur status, koreksi, cetak HTML/PDF. |
| `PackageController` | Draft paket, susun ulang, pratinjau, finalisasi, arsip, unduh PDF. |
| `ChecklistController` | Checklist kelengkapan per kegiatan. |
| `TemplateController` | Template dokumen dan unduh berkas privat. |
| `NumberingController` | Konfigurasi penomoran per jenis/periode. |
| `PrintHistoryController` | Riwayat cetak ter-scope. |
| `ArchiveController` | Arsip dokumen dan paket final. |
| `CertificateController` | Daftar sertifikat terbit dari kegiatan ter-scope. |
| `DocumentationController` | Unggah/unduh/hapus dokumentasi kegiatan di storage privat. |

### 2.3 Service

| Service | Tanggung jawab |
| --- | --- |
| `PhysicalAdminScopeService` | Allowlist role, scope jadwal/dokumen/paket/checklist, validasi filter, opsi filter ter-scope. |
| `PhysicalSourceDataService` | Satu sumber data dari tabel inti; snapshot konten dokumen; verifikasi ringkas; tanpa perhitungan persentase. |
| `PhysicalDocumentWorkflowService` | Buat draft, ubah, segarkan, ajukan, setujui, minta revisi, finalisasi, batalkan, koreksi berversi, arsip, log cetak. |
| `PhysicalDocumentNumberService` | Nomor unik transaksional, konfigurasi format, validasi token, fallback pengaturan aplikasi. |
| `PhysicalPrintService` | Render HTML pratinjau dan PDF A4 (Dompdf) untuk dokumen dan paket gabungan. |
| `PhysicalReportPackageService` | Susun item paket, pengecualian draft, peringatan, finalisasi PDF gabungan, arsip, snapshot. |
| `PhysicalChecklistService` | Checklist idempoten, butir sebelum/saat/setelah, override per skema/tipe kegiatan, finalisasi. |
| `PhysicalTemplateService` | CRUD template internal, kunci template resmi BNSP, riwayat perubahan, file privat. |
| `PhysicalDashboardService` | Agregasi statistik dari PostgreSQL ter-scope dan terfilter. |

### 2.4 Policy

`PhysicalDocumentPolicy`, `PhysicalReportPackagePolicy`,
`PhysicalDocumentTemplatePolicy`, dan `PhysicalDocumentChecklistPolicy`
didaftarkan di `AppServiceProvider`. Policy memadukan permission granular,
allowlist role, scope TUK, dan aturan status (mis. dokumen final tidak dapat
diubah; template resmi terkunci).

## 3. Model Data

10 tabel modul (semua dengan FK ke tabel inti bila relevan):

1. `physical_document_number_sequences` — urutan per jenis/periode.
2. `physical_document_templates` — template, versi, riwayat perubahan JSONB, file privat.
3. `physical_document_records` — header dokumen dan snapshot konten JSONB.
4. `physical_document_versions` — versi final/koreksi terdahulu.
5. `physical_document_signatories` — identitas penandatangan manual.
6. `physical_document_print_logs` — riwayat cetak.
7. `physical_report_packages` — paket laporan fisik dan berkas gabungan privat.
8. `physical_report_package_items` — item paket, urutan, snapshot.
9. `physical_document_checklists` — checklist per jadwal.
10. `physical_document_checklist_items` — butir checklist.

Detail kolom dirinci pada `document-catalog.md` dan
`docs/physical-certification-report/testing-report.md`.

## 4. Keamanan dan Integritas

- CSRF aktif melalui stack `web`; seluruh input divalidasi server-side.
- IDOR dicegah dengan query ter-scope (`findOrFail`) dan policy.
- Berkas template, dokumentasi, dan PDF paket disimpan di disk privat `local`
  di bawah `physical-documents/` dan hanya dapat diunduh melalui route
  terproteksi.
- Dokumen final dicegah berubah melalui event model (`updating`/`deleting`)
  kecuali flag internal `allowVersionedCorrection` yang hanya diset service
  koreksi berversi.
- Nomor dokumen yang dibatalkan tetap tersimpan; unique index dan transaksi
  mencegah duplikasi.
- Audit log mencatat pembuatan, perubahan, pengajuan, persetujuan, revisi,
  finalisasi, koreksi, pembatalan, arsip, cetak, paket, checklist, template,
  penomoran, dan dokumentasi tanpa data pribadi sensitif.

## 5. Integrasi Backup

Karena seluruh berkas berada di `storage/app/private/physical-documents` (disk
`local`) dan metadata di PostgreSQL, backup database + direktori privat
(`source_roots` pada konfigurasi backup) mencakup dokumen, template, dokumentasi,
dan PDF paket. Tidak ada berkas yang hanya disimpan di direktori sementara.
