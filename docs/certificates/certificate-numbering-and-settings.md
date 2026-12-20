# Penomoran, Template, dan Pengaturan Sertifikat

## 1. Pengaturan sertifikat

Pengaturan disimpan pada tabel singleton `certificate_settings` dan dibuat dari
default `config/sim_serti.php` bila belum ada. Halaman `GET/PUT /certificates/settings`
hanya untuk Superadmin (policy `manageSettings` mensyaratkan permission
`certificates.manage-settings` dan role `superadmin`).

Field yang dapat diubah:

| Field | Keterangan |
| --- | --- |
| `organization_name` | Nama organisasi pada sertifikat/verifikasi. |
| `organization_address`, `organization_contact`, `organization_website` | Identitas organisasi. |
| `default_validity_years` | Masa berlaku default (1–50 tahun) untuk penerbitan berikutnya. |
| `verification_notice` | Pemberitahuan pada halaman verifikasi publik. |
| `default_template_id` | Template default, wajib template aktif; otomatis menyinkronkan flag `is_default`. |

Perubahan tidak mengubah snapshot/PDF sertifikat yang sudah terbit. Semua
perubahan tercatat di audit `certificate.settings.updated`.

## 2. Template berversi

Tabel `certificate_templates` diperluas secara aditif dengan `is_default`,
`paper_size`, `orientation`, `label`, dan `updated_by`. Migration membuat
template `DEFAULT` bila belum ada dan memasang partial unique index
`certificate_templates_default_unique` untuk satu default.

Endpoint `/certificates/templates` (index, create, store, edit, update,
activate, deactivate, set-default) mensyaratkan permission
`certificates.manage-templates` dan role Superadmin/Admin LSP.

- Membuat template: kode dinormalisasi huruf besar dan unik, `is_default = false`,
  versi awal valid (default `1.0`), unggah latar opsional (jpg/jpeg/png/webp,
  maks 2 MB) disimpan di `certificates/templates`.
- Mengubah konten (kode, nama, deskripsi, latar, layout, ukuran, orientasi,
  label) menaikkan versi minor (`1.0 -> 1.1`; format patch juga didukung).
- Template default tidak dapat dinonaktifkan; minimal satu template aktif harus
  tersedia. `set-default` hanya menerima template aktif dan menyinkronkan
  `certificate_settings.default_template_id`.
- Layout dapat berupa array atau string JSON objek yang valid.
- Audit tersedia untuk created/updated/activated/deactivated/default_set.

## 3. Penomoran unik

`CertificateNumberGenerator` menggunakan transaksi PostgreSQL dengan
`pg_advisory_xact_lock(hashtext('certificate_numbering'), hashtext(scope_key))`
dan `lockForUpdate` pada `certificate_number_sequences`. Kunci cakupan adalah
`{organization_code}|{scheme_code}|{period}`.

Format default: `KOMSINDO/{scheme}/{year}/{sequence}` (contoh
`KOMSINDO/SKM-OKUPASI/2026/000001`).

Token format yang diizinkan:

| Token | Nilai |
| --- | --- |
| `{org}` | `organization_code` (huruf besar, karakter `A-Z0-9._-`). |
| `{scheme}` | Kode skema dari pendaftaran/keputusan. |
| `{year}` | Tahun 4 digit WIB. |
| `{month}` | Bulan 2 digit WIB. |
| `{sequence}` | Nomor urut berurutan dengan panjang `number_sequence_length` (3–12 digit). Wajib ada. |

Token lain atau kurung kurawal liar ditolak. Kandidat nomor diperiksa ulang
terhadap tabel `certificates` untuk mencegah duplikasi. Setiap pembentukan nomor
dicatat di audit `certificate.number_generated` (format, scope, periode, urutan).

Kebijakan reset (`number_reset_policy`):

- `yearly` (default): periode `YYYY`.
- `monthly`: periode `YYYY-MM`.
- `never`: periode `all`.

## 4. Konfigurasi penomoran (khusus Superadmin)

Endpoint `GET/PUT /certificates/numbering` dan `POST /certificates/numbering/reset`
hanya untuk Superadmin. Field: `organization_code`, `number_format`,
`number_sequence_length`, `number_reset_policy`. Validasi ganda dilakukan pada
request dan service; perubahan tercatat di audit
`certificate.numbering.updated`.

Reset menghapus seluruh baris `certificate_number_sequences` sehingga urutan
berikutnya kembali ke `1`, dengan riwayat audit `certificate.numbering.reset`.
Nomor sertifikat yang sudah terbit tidak berubah; generator tetap memeriksa
tabrakan nomor terhadap tabel `certificates`.

## 5. Konfigurasi environment

Kunci di `config/sim_serti.php` / `.env.example`:
`CERTIFICATE_ORGANIZATION_NAME`, `CERTIFICATE_ORGANIZATION_ADDRESS`,
`CERTIFICATE_ORGANIZATION_CONTACT`, `CERTIFICATE_ORGANIZATION_WEBSITE`,
`CERTIFICATE_ORGANIZATION_CODE`, `CERTIFICATE_DEFAULT_VALIDITY_YEARS`,
`CERTIFICATE_NUMBER_FORMAT`, `CERTIFICATE_NUMBER_SEQUENCE_LENGTH`,
`CERTIFICATE_NUMBER_RESET_POLICY`, `CERTIFICATE_PDF_LABEL`,
`CERTIFICATE_PDF_PAPER_SIZE`, `CERTIFICATE_PDF_ORIENTATION`,
`CERTIFICATE_VERIFICATION_RATE_LIMIT`, `CERTIFICATE_VERIFICATION_NOTICE`.

Nilai-nilai ini adalah placeholder konfigurasi; nilai resmi LSP diisi kemudian.
