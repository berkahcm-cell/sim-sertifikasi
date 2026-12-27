# Sprint 21A — Pendaftaran Akun Asesi dan Import Data Asesi & Asesor

Dokumentasi ini mencakup fitur pendaftaran akun Asesi mandiri (publik), aktivasi akun undangan,
import massal data Asesi, dan import massal data Asesor pada SIM-SERTI KOMSINDO.

## Daftar Dokumen

| Dokumen | Isi |
| --- | --- |
| [self-registration.md](self-registration.md) | Alur pendaftaran akun Asesi publik, verifikasi email, keamanan, dan aktivasi akun |
| [applicant-import.md](applicant-import.md) | Alur, mode, kolom, akun, dan laporan import Asesi |
| [assessor-import.md](assessor-import.md) | Alur, mode, kolom, relasi skema, riwayat otorisasi, dan akun import Asesor |
| [import-template-guide.md](import-template-guide.md) | Panduan pengisian template CSV/XLSX Asesi dan Asesor |
| [validation-rules.md](validation-rules.md) | Aturan validasi baris, berkas, duplikasi, dan batas ukuran |
| [permission-matrix.md](permission-matrix.md) | Matriks hak akses, policy, dan pembatasan lingkup data |
| [testing-report.md](testing-report.md) | Daftar pengujian otomatis dan hasil verifikasi |
| [sprint-21a-report.md](sprint-21a-report.md) | Ringkasan implementasi, keputusan desain, dan commit |

## Ringkasan Fitur

- **Pendaftaran akun Asesi publik** di `/register/asesi`: data diri, NIK, email, password, dan
  persetujuan syarat/privasi. Akun baru dibuat setelah email diverifikasi melalui tautan bertanda tangan.
- **Aktivasi akun undangan** di `/account/activation/{token}` untuk akun hasil import Asesi/Asesor
  (tanpa password default, token sekali pakai).
- **Import Asesi** di `/admin/asesi/impor`: unggah CSV/XLSX, pratinjau, pemetaan kolom,
  konfirmasi, antrean untuk berkas besar, riwayat batch, dan unduh laporan hasil.
- **Import Asesor** di `/assessors/import`: unggah CSV/XLSX, validasi skema terhadap master,
  relasi `assessor_schemes`, riwayat otorisasi, akun nonaktif role `asesor`, dan laporan hasil.
- **Audit trail** untuk pendaftaran, verifikasi, undangan, aktivasi, pratinjau import,
  konfirmasi import, perubahan data, dan unduhan laporan.

## Prasyarat

- PHP 8.2+ (target proyek PHP 8.3), Laravel 12, PostgreSQL.
- Ekstensi PHP `zip`, `xmlreader`, `pdo_pgsql` untuk import XLSX dan basis data.
- Mail terkonfigurasi untuk pengiriman tautan verifikasi dan undangan aktivasi.
- Antrean (`queue:work`) untuk pemrosesan batch besar di atas ambang `*_import_queue_threshold`.

## Konfigurasi

Kunci konfigurasi pada `config/sim_serti.php`:

| Kunci | Default | Keterangan |
| --- | --- | --- |
| `applicant_registration_verification_hours` | 24 | Masa berlaku tautan verifikasi email pendaftaran |
| `account_invitation_expiry_hours` | 72 | Masa berlaku token aktivasi akun undangan |
| `applicant_import_max_kb` | 5120 | Ukuran maksimal berkas import Asesi |
| `applicant_import_queue_threshold` | 100 | Jumlah baris yang memicu pemrosesan antrean Asesi |
| `applicant_import_chunk_size` | 100 | Ukuran potongan pemrosesan Asesi |
| `assessor_import_max_kb` | 5120 | Ukuran maksimal berkas import Asesor |
| `assessor_import_queue_threshold` | 100 | Jumlah baris yang memicu pemrosesan antrean Asesor |
| `assessor_import_chunk_size` | 100 | Ukuran potongan pemrosesan Asesor |
