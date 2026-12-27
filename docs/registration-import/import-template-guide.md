# Panduan Template Import

Template dapat diunduh dari halaman masing-masing import:

- Asesi: `/admin/asesi/impor/template` (`format=xlsx`, `variant=ringkas` untuk CSV ringkas).
- Asesor: `/assessors/import/template` (`format=csv` atau default XLSX).

Gunakan baris pertama sebagai header; jangan mengubah nama header bila ingin pemetaan otomatis.
Format tanggal yang disarankan: `YYYY-MM-DD` (mis. `1995-05-05`).

## 1. Template Import Asesi (11 kolom)

Urutan kolom CSV/XLSX ringkas:

| # | Label Header | Field | Wajib | Keterangan |
| --- | --- | --- | --- | --- |
| 1 | NIK | `nik` | Ya | 16 digit angka; spasi akan dibersihkan |
| 2 | Nama Lengkap | `name` | Ya | Maksimal 150 karakter |
| 3 | Tempat Lahir | `birth_place` | Tidak* | Teks; wajib bila kolom dipetakan sebagai data lahir |
| 4 | Tanggal Lahir | `birth_date` | Tidak* | `YYYY-MM-DD`, tidak boleh di masa depan |
| 5 | Jenis Kelamin | `gender` | Tidak | `L`/`P` (boleh `Laki-laki`/`Perempuan`) |
| 6 | Email | `email` | Ya | Format email valid, unik |
| 7 | Nomor HP | `phone` | Ya | 8–30 karakter angka/`+`/`-`/spasi/tanda kurung |
| 8 | Alamat | `address` | Tidak | Teks maksimal 1000 karakter |
| 9 | Pendidikan Terakhir | `education_level` | Tidak | Divalidasi terhadap daftar jenjang yang dikenal |
| 10 | Pekerjaan | `occupation` | Tidak | Teks |
| 11 | Instansi/Perusahaan | `institution_name` | Tidak | Teks |

\* Kolom identitas dasar yang tersedia tetapi opsional; baris tetap divalidasi bila diisi.

Template lama 29 kolom (`template-impor-asesi.csv`, `ApplicantImportService::HEADERS`) tetap didukung
untuk kompatibilitas: `nik`, `name`, `email`, `phone`, `whatsapp`, `gender`, `birth_place`,
`birth_date`, `citizenship`, `religion`, `marital_status`, `address`, `province`, `city`, `district`,
`village`, `postal_code`, `education_level`, `program_study`, `graduation_year`, `diploma_number`,
`occupation`, `employment_status`, `employment_field`, `institution_name`, `company_address`,
`position`, `work_experience`, `notes`.

## 2. Template Import Asesor (13 kolom)

| # | Label Header | Field | Wajib | Keterangan |
| --- | --- | --- | --- | --- |
| 1 | Nomor Identitas Asesor | `registration_number` | Ya | Unik di database dan di dalam berkas |
| 2 | Nama Lengkap | `name` | Ya | Maksimal 150 karakter |
| 3 | NIK | `national_id` | Tidak | Bila diisi harus 16 digit angka dan unik |
| 4 | Email | `email` | Ya | Format email valid; unik pada akun |
| 5 | Nomor HP | `phone` | Tidak | Format nomor HP valid |
| 6 | Alamat | `address` | Tidak | Teks |
| 7 | Nomor Registrasi/Sertifikat | `certificate_number` | Tidak | Hanya menyimpan nilai dari berkas; tidak mengarang nomor/tanggal sertifikat |
| 8 | Bidang Kompetensi | `competency_field` | Tidak | Teks |
| 9 | Skema Sertifikasi | `schemes` | Tidak | Kode atau nama skema yang ada di master, dipisahkan `;`, `\|`, atau baris baru |
| 10 | Tanggal Mulai Otorisasi | `authorization_start` | Tidak | `YYYY-MM-DD` |
| 11 | Tanggal Akhir Otorisasi | `authorization_end` | Tidak | `YYYY-MM-DD`, tidak boleh sebelum tanggal mulai |
| 12 | Status | `status` | Tidak | `active`/`aktif` atau `inactive`/`nonaktif`; Asesor baru tetap dibuat nonaktif |
| 13 | Keterangan | `notes` | Tidak | Teks catatan |

Contoh baris Asesor:

```csv
Nomor Identitas Asesor,Nama Lengkap,NIK,Email,Nomor HP,Alamat,Nomor Registrasi/Sertifikat,Bidang Kompetensi,Skema Sertifikasi,Tanggal Mulai Otorisasi,Tanggal Akhir Otorisasi,Status,Keterangan
ASR-001,Budi Asesor,3201010101010001,budi@example.test,081234567890,Jl. Contoh No. 1,SERT-001,Teknologi Informasi,SKM-01;Skema Dua,2026-01-01,2027-01-01,Aktif,Import awal
```

## 3. Tips Pengisian

- Hapus baris contoh sebelum mengunggah bila tidak ingin baris contoh ikut diimpor.
- Simpan CSV dengan encoding UTF-8 (BOM diperbolehkan).
- Jangan menggabungkan beberapa skema dalam satu sel dengan koma; gunakan titik koma (`;`).
- NIK yang diawali angka 0 dapat kehilangan nol di Excel; format kolom sebagai teks.
- Kolom kosong pada mode `update_limited` tidak menghapus nilai yang sudah tersimpan.
