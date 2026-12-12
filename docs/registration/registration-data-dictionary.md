# Kamus Data Pendaftaran

Dokumen ini mendokumentasikan tabel dan kolom yang dipakai Sprint 11. Kolom yang sudah ada sejak sprint sebelumnya tetap dipertahankan; Sprint 11 hanya menambah kolom aditif.

## 1. Tabel `applicants`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | bigint | Tidak | auto | Primary key. |
| `user_id` | bigint FK `users` | Ya | - | Akun login terkait, unik. |
| `nik` | varchar(16) | Ya | - | NIK, unik. |
| `name` | varchar | Tidak | - | Nama lengkap. |
| `email` | varchar(150) | Ya | - | Email profil. |
| `phone` | varchar(30) | Ya | - | Telepon/WhatsApp. |
| `gender` | char(1) | Ya | - | `L` atau `P`. |
| `birth_place` | varchar(100) | Ya | - | Tempat lahir. |
| `birth_date` | date | Ya | - | Tanggal lahir. |
| `address` | text | Ya | - | Alamat. |
| `province` | varchar(100) | Ya | - | Provinsi. |
| `city` | varchar(100) | Ya | - | Kabupaten/Kota. |
| `district` | varchar(100) | Ya | - | Kecamatan (Sprint 11). |
| `village` | varchar(100) | Ya | - | Kelurahan/Desa (Sprint 11). |
| `postal_code` | varchar(10) | Ya | - | Kode pos. |
| `education_level` | varchar(50) | Ya | - | Kode pendidikan terakhir. |
| `occupation` | varchar(100) | Ya | - | Pekerjaan. |
| `institution_name` | varchar(150) | Ya | - | Instansi/perusahaan (Sprint 11). |
| `position` | varchar(100) | Ya | - | Jabatan (Sprint 11). |
| `photo_path` | varchar | Ya | - | Foto profil privat, bila ada. |
| `status` | varchar(30) | Tidak | `active` | Status entitas. |
| `is_active` | boolean | Tidak | `true` | Penanda aktif. |
| `notes` | text | Ya | - | Catatan. |
| `created_at`, `updated_at` | timestamp | Ya | - | Timestamps. |
| `deleted_at` | timestamp | Ya | - | Soft delete. |

## 2. Tabel `registrations`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | bigint | Tidak | auto | Primary key. |
| `registration_number` | varchar(50) | Ya | - | Unik; dibuat saat submit, `NULL` untuk draf. |
| `applicant_id` | bigint FK `applicants` | Tidak | - | Pemilik pendaftaran. |
| `scheme_id` | bigint FK `schemes` | Tidak | - | Skema sertifikasi. |
| `scheme_version_id` | bigint FK `scheme_versions` | Ya | - | Versi skema aktif saat pendaftaran (Sprint 11). |
| `mitra_id` | bigint FK `mitras` | Ya | - | Mitra penyelenggara. |
| `tuk_id` | bigint FK `tuks` | Ya | - | TUK milik Mitra. |
| `status` | varchar(30) | Tidak | `draft` | Status pendaftaran. |
| `source` | varchar(30) | Tidak | `self` | `self`, `admin_mitra`, atau `admin_lsp`. |
| `created_by` | bigint FK `users` | Ya | - | Pembuat record. |
| `updated_by` | bigint FK `users` | Ya | - | Pengubah terakhir. |
| `registered_at` | timestamp | Ya | - | Tanggal pendaftaran. |
| `submitted_at` | timestamp | Ya | - | Waktu pengiriman. |
| `verified_at` | timestamp | Ya | - | Waktu verifikasi. |
| `verified_by` | bigint FK `users` | Ya | - | Verifikator. |
| `revision_notes` | text | Ya | - | Catatan revisi terakhir. |
| `rejection_reason` | text | Ya | - | Alasan penolakan. |
| `withdrawn_at` | timestamp | Ya | - | Waktu penarikan. |
| `withdrawal_reason` | text | Ya | - | Alasan penarikan. |
| `notes` | text | Ya | - | Catatan Asesi. |
| `created_at`, `updated_at` | timestamp | Ya | - | Timestamps. |

Index: `registration_number` unik, serta index pada `applicant_id`, `scheme_id`, `scheme_version_id`, `mitra_id`, `tuk_id`, `status`, `source`, `created_by`, `updated_by`, `registered_at`, dan `verified_by`.

## 3. Tabel `registration_status_histories`

| Kolom | Tipe | Null | Keterangan |
| --- | --- | --- | --- |
| `id` | bigint | Tidak | Primary key. |
| `registration_id` | bigint FK `registrations` | Tidak | Cascade delete. |
| `from_status` | varchar(30) | Ya | `NULL` untuk status awal. |
| `to_status` | varchar(30) | Tidak | Status tujuan. |
| `notes` | text | Ya | Catatan perubahan. |
| `changed_by` | bigint FK `users` | Ya | Pelaku perubahan. |
| `created_at`, `updated_at` | timestamp | Ya | Timestamps. |

Index: `registration_id`, `to_status`, `changed_by`, dan `created_at`.

## 4. Relasi

```text
users 1---0..1 applicants
applicants 1---* registrations
schemes 1---* registrations
scheme_versions 1---* registrations
mitras 1---* registrations
mitras 1---1 tuks
tuks 1---* registrations
registrations 1---* registration_status_histories
```

Constraint penting:

- `applicants.user_id` unik: satu akun hanya memiliki satu profil.
- `applicants.nik` unik: mencegah identitas ganda.
- `tuks.mitra_id` unik: satu Mitra satu TUK.
- `registrations.registration_number` unik: mencegah nomor ganda.
- FK `restrictOnDelete` pada applicant/skema mencegah penghapusan data yang sudah dipakai.

## 5. Nilai Enum

### `registrations.status`

`draft`, `submitted`, `under_review`, `revision`, `verified`, `rejected`, `withdrawn`.

### `registrations.source`

| Nilai | Label |
| --- | --- |
| `self` | Pendaftaran Mandiri |
| `admin_mitra` | Didaftarkan Admin Mitra |
| `admin_lsp` | Didaftarkan Admin LSP |

### `applicants.gender`

`L` (Laki-laki), `P` (Perempuan).

### `applicants.education_level`

`SD`, `SMP`, `SMA`, `D1`, `D2`, `D3`, `D4`, `S1`, `S2`, `S3`.

## 6. Aturan Data Sensitif

- NIK disimpan penuh untuk kebutuhan administrasi, tetapi selalu dimask pada daftar, bukti, dan audit.
- Hanya Superadmin dan Admin LSP yang dapat melihat NIK penuh.
- Log aplikasi dan notifikasi tidak boleh memuat NIK penuh.
- Email dan nomor telepon hanya ditampilkan kepada pengguna yang berhak melihat detail pendaftaran.
