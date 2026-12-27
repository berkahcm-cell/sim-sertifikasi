# Import Data Asesor

Menu: **Manajemen Asesor → Import Asesor** (`/assessors/import`, permission `assessors.create` + Policy
`AssessorPolicy::import` yang membatasi hanya administrator LSP/Superadmin).

## 1. Alur Import

1. **Unduh template** — XLSX (default) atau CSV (`format=csv`) dengan 13 kolom.
   Endpoint: `GET /assessors/import/template`.
2. **Unggah berkas** (`POST /assessors/import/preview`): validasi ekstensi (CSV/TXT/XLSX), MIME,
   ukuran maksimal (`assessor_import_max_kb`), integritas XLSX, dan baris header.
3. **Pemetaan otomatis** berdasarkan alias label Indonesia/nama field; bila kolom wajib
   (`registration_number`, `name`, `email`) belum terpetakan, batch berstatus `mapping` dan pengguna
   melengkapi pemetaan di halaman pemetaan (`POST /assessors/import/mapping`).
4. **Pratinjau**: validasi baris, pengecekan duplikat database/berkas, resolusi skema terhadap master
   `schemes` (berdasarkan kode atau nama), dan ringkasan. Batch berstatus `preview`.
5. **Konfirmasi** (`POST /assessors/import/confirm`): diproses per baris dengan transaksi database
   masing-masing, atau diantrekan lewat `ProcessAssessorImportJob` bila melebihi
   `assessor_import_queue_threshold`, diproses per potongan `assessor_import_chunk_size`.
6. **Laporan hasil** (`GET /assessors/import/{token}/laporan`, CSV). Token batch Asesi tidak dapat
   dipakai pada endpoint laporan Asesor (`404`).

## 2. Mode Import

| Mode | Perilaku |
| --- | --- |
| `add_only` (default) | Hanya menambah Asesor baru. Duplikat nomor identitas/NIK/email akun ditolak, data lama tidak ditimpa. |
| `update_limited` | Memperbarui profil Asesor yang ada berdasarkan `registration_number` hanya pada `email`, `phone`, `address`, `competency_field`, dan `notes`. Nama, nomor identitas, dan NIK tidak ditimpa. Kolom kosong pada berkas tidak menghapus data lama. Status Asesor lama tidak diubah. |

## 3. Data Asesor dan Status

- Kolom wajib: Nomor Identitas Asesor, Nama Lengkap, Email. NIK divalidasi 16 digit bila diisi.
- **Tidak mengarang data sertifikat/otorisasi**: `certified_at` dan `certificate_expires_at` tidak
  diisi oleh sistem. `certificate_number` hanya menyimpan nilai yang diberikan pada berkas (kosong
  tetap kosong).
- **Asesor baru selalu dibuat nonaktif**: `status = Inactive`, `is_active = false`, meskipun berkas
  meminta status aktif. Status yang diminta hanya dicatat pada riwayat otorisasi.
- Status yang dikenali pada berkas: `active`/`aktif`, `inactive`/`nonaktif` (variasi kapitalisasi).
- **Skema sertifikasi**: daftar dipisahkan `;`, `|`, atau baris baru, dicocokkan dengan kode atau nama
  skema di tabel `schemes`. Skema tidak dikenal menghasilkan error baris dan tidak dibuat data skema
  baru.
- **Relasi asesor–skema**: baris valid membuat/memperbarui relasi `assessor_schemes` (`assigned_at` =
  tanggal mulai otorisasi, `expires_at` = tanggal akhir otorisasi, `is_active = true`).
- **Riwayat otorisasi/kompetensi**: perubahan/penetapan dicatat ke `assessor_authorization_histories`
  (`imported`, `import_updated`, `import_authorization`) berisi status diminta, status diterapkan,
  skema, tanggal mulai/akhir, batch, aktor, dan keterangan. Tanggal akhir tidak boleh sebelum tanggal
  mulai.

## 4. Akun dan Undangan

- Bila `create_account` aktif (default) dan email belum digunakan:
  - `User` dibuat **nonaktif** dengan role tunggal `asesor` (tidak pernah role lain).
  - Undangan aktivasi diterbitkan dengan konteks `assessor_import`; tidak ada password default.
- Email yang sudah digunakan akun dengan role lain ditolak pada validasi baris
  (`Email sudah digunakan akun dengan role lain`).
- Opsi `create_account = 0` menonaktifkan pembuatan akun.

## 5. Metadata Batch dan Audit

Batch memakai tabel bersama `applicant_import_batches` dengan `import_type = assessor`; model
`AssessorImportBatch` memiliki global scope `import_type = assessor` sehingga batch Asesi dan Asesor
terpisah di UI maupun laporan.

| Action | Keterangan |
| --- | --- |
| `assessor.import_mapping_required` | Berkas memerlukan pemetaan manual |
| `assessor.import_previewed` | Pratinjau dibuat |
| `assessor.import_mapping_applied` | Pemetaan manual diterapkan |
| `assessor.import_confirmed` | Batch dikonfirmasi/diantrekan |
| `assessor.imported` | Asesor baru dibuat nonaktif (`source=csv_import`, `batch_token`) |
| `assessor.import_updated` | Profil Asesor diperbarui (mode terbatas) |
| `assessor.import_report_downloaded` | Laporan hasil diunduh |

## 6. Route

| Method | URI | Name |
| --- | --- | --- |
| GET | `/assessors/import` | `assessors.import.index` |
| GET | `/assessors/import/template` | `assessors.import.template` |
| POST | `/assessors/import/preview` | `assessors.import.preview` |
| POST | `/assessors/import/mapping` | `assessors.import.mapping` |
| POST | `/assessors/import/confirm` | `assessors.import.confirm` |
| GET | `/assessors/import/{token}/laporan` | `assessors.import.report` |

Catatan: route import didaftarkan sebelum `/assessors/{assessor}` agar tidak tertangkap sebagai
parameter ID Asesor.
