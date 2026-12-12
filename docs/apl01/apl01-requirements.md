# Persyaratan APL-01

## Konsep

Persyaratan APL-01 adalah daftar dokumen administrasi yang dikonfigurasi per skema sertifikasi. Persyaratan inilah yang menentukan dokumen mana yang harus diunggah Asesi dan apa yang diperiksa saat pengajuan.

## Field

| Field | Keterangan |
| --- | --- |
| `scheme_id` | Skema pemilik persyaratan |
| `code` | Kode unik per skema, huruf kecil/angka/_- |
| `name` | Nama yang ditampilkan |
| `description` | Petunjuk tambahan |
| `is_required` | Wajib atau opsional |
| `allowed_file_types` | Daftar ekstensi, contoh `pdf,jpg,jpeg,png` |
| `max_file_size` | Ukuran maksimum dalam KB |
| `is_active` | Hanya persyaratan aktif yang ditampilkan |
| `sequence_number` | Urutan tampilan |

Unique constraint: `(scheme_id, code)`.

## Pengelolaan

- Hanya role dengan `apl01.manage_requirements` (Admin LSP dan Superadmin) yang dapat membuka `/apl01/persyaratan`.
- CRUD mencatat audit `apl01.requirement_created`, `apl01.requirement_updated`, dan `apl01.requirement_deleted`.
- Menghapus persyaratan tidak menghapus dokumen historis; relasi dokumen memakai `nullOnDelete` untuk `apl01_requirement_id`.

## Penggunaan oleh Asesi

Saat membuka formulir, sistem mengambil persyaratan `active` untuk skema pendaftaran, diurutkan berdasarkan `sequence_number` lalu `id`. Persyaratan nonaktif atau milik skema lain tidak ditampilkan.

## Catatan

Daftar persyaratan resmi LSP KOMSINDO belum tersedia. Admin LSP perlu mengisi persyaratan sesuai SOP sebelum formulir digunakan secara produksi.
