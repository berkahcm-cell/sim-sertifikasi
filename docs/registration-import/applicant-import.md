# Import Data Asesi

Menu: **Manajemen Asesi → Import Asesi** (`/admin/asesi/impor`, permission `applicants.import`).

## 1. Alur Import

1. **Unduh template** — CSV/XLSX ringkas 11 kolom atau CSV template lengkap domain (29 kolom, kompatibel
   dengan impor lama). Endpoint: `GET /admin/asesi/impor/template`
   (`format=xlsx`, `variant=ringkas`).
2. **Unggah berkas** (`POST /admin/asesi/impor/pratinjau`): validasi ekstensi (CSV/TXT/XLSX), MIME,
   ukuran maksimal (`applicant_import_max_kb`), arsip XLSX, dan keberadaan baris header.
3. **Pemetaan otomatis**: header dicocokkan dengan alias kolom (label Indonesia atau nama field).
   Bila kolom wajib (`nik`, `name`, `email`, `phone`) tidak terpetakan otomatis, batch disimpan
   berstatus `mapping` dan pengguna diarahkan ke halaman pemetaan kolom
   (`POST /admin/asesi/impor/pemetaan`).
4. **Pratinjau**: setiap baris divalidasi, duplikat dideteksi (di database dan di dalam berkas),
   lalu ditampilkan ringkasan jumlah valid/invalid dan status aksi (buat/perbarui/gagal) untuk 100
   baris pertama. Batch berstatus `preview` menyimpan berkas di disk privat `local`.
5. **Konfirmasi** (`POST /admin/asesi/impor/konfirmasi`): baris diproses per baris dalam transaksi
   database masing-masing. Baris gagal tidak membatalkan baris valid dan dicatat alasannya.
   Batch di atas `applicant_import_queue_threshold` diantrekan melalui `ProcessApplicantImportJob`
   dengan pemrosesan per potongan (`applicant_import_chunk_size`).
6. **Laporan hasil** (`GET /admin/asesi/impor/{token}/laporan`): berkas CSV berisi status, aksi,
   baris, pesan, dan data (NIK/email dimask). Setiap unduhan dicatat pada audit log.

## 2. Mode Import

| Mode | Perilaku |
| --- | --- |
| `add_only` (default) | Hanya menambah baris baru. NIK atau email yang sudah ada ditandai error duplikat; data lama tidak pernah ditimpa. |
| `update_limited` | Memperbarui data yang sudah ada berdasarkan NIK (dalam lingkup akses) hanya pada kolom terbatas: `phone`, `address`, `education_level`, `occupation`, `institution_name`. Nama, NIK, email identitas, dan identitas lain tidak ditimpa. Kolom kosong pada berkas tidak menghapus data lama. Baris baru tetap dapat ditambahkan bila diizinkan (khusus Admin LSP/Superadmin). |

**Admin Mitra**: import hanya diizinkan jika permission `applicants.import` diberikan eksplisit,
mode selalu dipaksa `update_limited`, baris baru ditolak
(`Admin Mitra tidak dapat menambah asesi baru melalui impor.`), dan NIK di luar lingkup mitra
ditolak. Daftar riwayat batch hanya menampilkan batch milik pengguna tersebut, dan laporan batch
milik pengguna lain mengembalikan `404`.

## 3. Akun dan Undangan

- Jika opsi `create_account` aktif (default) dan baris valid memiliki email:
  - Email yang sudah terhubung ke Asesi tanpa akun dapat ditautkan/diundang sesuai logika layanan.
  - Email baru dibuat sebagai `User` **nonaktif**, tanpa `email_verified_at`, dengan role tunggal
    `asesi`, lalu diterbitkan undangan aktivasi (`account_invitations`, konteks `applicant_import`)
    melalui `AccountInvitationService`. Tidak ada password default bersama.
  - Email yang sudah digunakan role lain (non-Asesi) tidak diambil alih.
- Opsi `create_account = 0` menonaktifkan pembuatan akun/undangan.
- Import Asesi **tidak** membuat data pendaftaran sertifikasi (`registrations`).

## 4. Struktur Batch

Batch disimpan di tabel `applicant_import_batches` dengan `import_type = applicant`:

- Metadata: `token`, `user_id`, nama berkas asli, ekstensi, MIME, ukuran, disk/path, laporan path.
- Status: `mapping`, `preview`, `queued`, `processing`, `completed`, `failed`.
- Mode, mapping kolom (JSON), opsi, ringkasan, total/imported/updated/skipped/error rows,
  daftar error per baris, waktu selesai.
- Nomor batch, nama berkas, importir, waktu, total/berhasil/gagal/dilewati, dan status tampil di
  halaman riwayat.

## 5. Audit Trail

| Action | Keterangan |
| --- | --- |
| `applicant.import_mapping_required` | Berkas memerlukan pemetaan manual |
| `applicant.import_previewed` | Pratinjau dibuat |
| `applicant.import_mapping_applied` | Pemetaan manual diterapkan |
| `applicant.import_confirmed` | Batch dikonfirmasi/diantrekan |
| `applicant.imported` | Baris Asesi baru dibuat (`source=csv_import`, `batch_token`) |
| `applicant.import_updated` | Baris Asesi diperbarui (mode terbatas) |
| `applicant.import_report_downloaded` | Laporan hasil diunduh |

## 6. Route

| Method | URI | Name |
| --- | --- | --- |
| GET | `/admin/asesi/impor` | `applicants.import.index` |
| GET | `/admin/asesi/impor/template` | `applicants.import.template` |
| POST | `/admin/asesi/impor/pratinjau` | `applicants.import.preview` |
| POST | `/admin/asesi/impor/pemetaan` | `applicants.import.mapping` |
| POST | `/admin/asesi/impor/konfirmasi` | `applicants.import.confirm` |
| GET | `/admin/asesi/impor/{token}/laporan` | `applicants.import.report` |
