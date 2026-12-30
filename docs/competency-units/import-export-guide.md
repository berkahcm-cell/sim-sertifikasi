# Panduan Import dan Export Unit Kompetensi

## 1. Format yang Didukung

Saat ini aplikasi memakai **CSV** karena pustaka Excel/PDF belum terpasang. Penambahan pustaka harus mempertimbangkan kompatibilitas Laravel 12 dan PHP 8.3.

- Import: CSV (`.csv`, `.txt`) dengan header wajib.
- Export: CSV (UTF-8 dengan BOM agar terbaca di Excel).
- PDF belum tersedia karena infrastruktur PDF belum ada.

## 2. Header CSV Import

Satu baris mewakili **satu KUK**, atau satu elemen bila kolom KUK dikosongkan. Baris dengan kode unit/element yang sama akan dikelompokkan otomatis saat konfirmasi. Import dapat sekaligus membuat **skema baru** beserta unit, elemen, dan KUK-nya.

| Kolom | Wajib | Keterangan |
| --- | --- | --- |
| `scheme_code` | ya | Kode skema yang sudah terdaftar, atau kode skema baru. |
| `unit_code` | ya | Kode unit unik, belum ada di database. |
| `unit_title` | ya | Judul unit; harus konsisten untuk kode yang sama. |
| `unit_description` | tidak | Deskripsi unit. |
| `standard_reference` | tidak | Standar kompetensi. |
| `standard_version` | tidak | Versi/tahun standar. |
| `unit_status` | tidak | `aktif` (default) atau `nonaktif`. |
| `element_code` | ya | Kode/nomor elemen. |
| `element_title` | ya | Judul elemen; harus konsisten untuk kode yang sama. |
| `element_description` | tidak | Deskripsi elemen. |
| `criteria_code` | tidak | Kode/nomor KUK; kosongkan bila elemen belum memiliki KUK. |
| `criteria_description` | tidak | Deskripsi KUK; wajib bila `criteria_code` diisi. |
| `scheme_name` | kondisional | Wajib bila `scheme_code` belum terdaftar; nama skema baru. |
| `scheme_type` | tidak | `okupasi`, `klaster`, atau `lainnya` (sesuai konfigurasi). |
| `scheme_version` | tidak | Versi skema baru; default `1.0`. |
| `scheme_description` | tidak | Deskripsi skema baru. |
| `scheme_requirements` | tidak | Persyaratan skema baru. |
| `scheme_document_number` | tidak | Nomor dokumen/penetapan skema baru. |
| `scheme_effective_from` | tidak | Tanggal mulai berlaku skema (`YYYY-MM-DD`). |
| `scheme_effective_until` | tidak | Tanggal akhir berlaku skema (`YYYY-MM-DD`). |

Kolom `scheme_*` bersifat opsional untuk kompatibilitas dengan template lama. Bila `scheme_code` sudah terdaftar, kolom metadata skema diabaikan (import tidak mengubah skema yang ada). Bila `scheme_code` belum terdaftar dan `scheme_name` diisi, sistem membuat skema baru berstatus `draft`, `is_active = false`, lengkap dengan snapshot `scheme_versions` awal. Metadata skema cukup diisi pada baris pertama untuk kode skema tersebut; baris berikutnya boleh mengosongkannya dan akan mewarisi nilai baris pertama.

Template header dapat diunduh dari halaman Import atau route `competency-units.import.template`.

## 3. Alur Import

1. Buka **Unit Kompetensi → Import**.
2. Alternatif: klik tombol **Import Skema & Unit** di halaman Skema Sertifikasi (halaman import yang sama).
3. Unduh template CSV (opsional).
4. Unggah berkas CSV.
5. Sistem menampilkan **pratinjau** dengan status validasi per baris dan penanda skema baru (draft).
6. Bila ada baris bermasalah, perbaiki berkas dan unggah ulang. Tombol konfirmasi dinonaktifkan.
7. Bila semua valid, tekan **Konfirmasi Simpan**.
8. Sistem menyimpan dalam satu transaksi database dan mencatat audit `scheme.created` per skema baru serta `competency.imported` untuk keseluruhan import.
9. Riwayat import dapat dilihat pada halaman **Riwayat Import**.

## 4. Aturan Validasi Import

- Header wajib (`scheme_code` s.d. `criteria_description`) harus lengkap; kolom `scheme_*` opsional dan header tidak dikenal diabaikan.
- `scheme_code` yang sudah terdaftar dipakai apa adanya; skema berstatus arsip (soft delete) ditolak. Kode skema baru wajib memiliki `scheme_name` dan metadata harus konsisten antar baris.
- `scheme_type` harus sesuai konfigurasi jenis skema; tanggal skema wajib berformat `YYYY-MM-DD` dan `scheme_effective_until` tidak boleh sebelum `scheme_effective_from`.
- Skema baru selalu dibuat berstatus `draft` dan tidak aktif otomatis.
- `unit_code` hanya boleh huruf, angka, titik, garis bawah, atau tanda hubung.
- `unit_code` yang sudah ada di database **ditolak** (termasuk data yang sudah diarsipkan).
- `unit_title`, `element_code`, dan `element_title` wajib diisi.
- `criteria_code` dan `criteria_description` boleh dikosongkan bersama; bila salah satu diisi, keduanya wajib diisi.
- Judul unit/element untuk kode yang sama harus konsisten di seluruh berkas.
- Kode KUK duplikat dalam elemen yang sama **ditolak**.
- `unit_status` hanya `aktif` atau `nonaktif`.
- Konfirmasi ditolak bila pratinjau tidak valid atau sesi pratinjau kedaluwarsa.
- Import bersifat **create-only**; tidak memperbarui data yang sudah ada.

## 5. Batas Ukuran dan Keamanan

- Ukuran maksimum mengikuti `config('sim_serti.competency_import_max_kb')` (default 5120 KB).
- Hanya file CSV/TXT yang diterima.
- Seluruh endpoint import/export dilindungi permission dan policy.
- Data pratinjau disimpan di sesi pengguna dan dihapus setelah konfirmasi/batal.
- Tidak ada data sensitif (kata sandi/token) yang dicatat pada audit.

## 6. Export

Tersedia dua jenis export:

| Export | Route | Isi |
| --- | --- | --- |
| Daftar Unit | `competency-units.export.units` | Satu baris per unit: skema, kode/judul unit, standar, status, urutan, jumlah elemen. |
| Hierarki Lengkap | `competency-units.export.hierarchy` | Satu baris per KUK: skema → unit → elemen → KUK. Unit/element tanpa KUK tetap muncul dengan kolom KUK kosong. |

Filter yang didukung: `scheme_id`, `status`, dan `search` (khusus export daftar unit). Export mengikuti DataScope pengguna, sehingga Asesor/Asesi hanya mengekspor data yang boleh mereka lihat. Setiap export dicatat pada audit `competency_units.exported`.

## 7. Pemecahan Masalah

| Gejala | Penyebab umum | Tindakan |
| --- | --- | --- |
| Tombol konfirmasi nonaktif | Ada baris error | Perbaiki baris merah pada pratinjau, unggah ulang. |
| "Kode skema ... tidak ditemukan" | Skema belum ada dan `scheme_name` kosong | Isi kolom `scheme_name` untuk membuat skema baru, atau perbaiki `scheme_code`. |
| "Data skema ... berbeda antar baris" | Metadata skema baru tidak konsisten | Samakan metadata pada semua baris kode skema tersebut atau isi hanya di baris pertama. |
| "Kode unit sudah digunakan" | Unit sudah ada/arsip | Gunakan kode baru atau perbarui data via UI. |
| "Header CSV tidak lengkap" | Nama kolom berbeda/hilang | Gunakan template resmi. |
| Import kedaluwarsa | Sesi pratinjau hilang | Unggah ulang berkas. |
