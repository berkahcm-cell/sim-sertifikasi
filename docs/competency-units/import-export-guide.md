# Panduan Import dan Export Unit Kompetensi

## 1. Format yang Didukung

Saat ini aplikasi memakai **CSV** karena pustaka Excel/PDF belum terpasang. Penambahan pustaka harus mempertimbangkan kompatibilitas Laravel 12 dan PHP 8.3.

- Import: CSV (`.csv`, `.txt`) dengan header wajib.
- Export: CSV (UTF-8 dengan BOM agar terbaca di Excel).
- PDF belum tersedia karena infrastruktur PDF belum ada.

## 2. Header CSV Import

Satu baris mewakili **satu KUK**. Baris dengan kode unit/element yang sama akan dikelompokkan otomatis saat konfirmasi.

| Kolom | Wajib | Keterangan |
| --- | --- | --- |
| `scheme_code` | ya | Kode skema yang sudah terdaftar. |
| `unit_code` | ya | Kode unit unik, belum ada di database. |
| `unit_title` | ya | Judul unit; harus konsisten untuk kode yang sama. |
| `unit_description` | tidak | Deskripsi unit. |
| `standard_reference` | tidak | Standar kompetensi. |
| `standard_version` | tidak | Versi/tahun standar. |
| `unit_status` | tidak | `aktif` (default) atau `nonaktif`. |
| `element_code` | ya | Kode/nomor elemen. |
| `element_title` | ya | Judul elemen; harus konsisten untuk kode yang sama. |
| `element_description` | tidak | Deskripsi elemen. |
| `criteria_code` | ya | Kode/nomor KUK. |
| `criteria_description` | ya | Deskripsi KUK. |

Template header dapat diunduh dari halaman Import atau route `competency-units.import.template`.

## 3. Alur Import

1. Buka **Unit Kompetensi → Import**.
2. Unduh template CSV (opsional).
3. Unggah berkas CSV.
4. Sistem menampilkan **pratinjau** dengan status validasi per baris.
5. Bila ada baris bermasalah, perbaiki berkas dan unggah ulang. Tombol konfirmasi dinonaktifkan.
6. Bila semua valid, tekan **Konfirmasi Simpan**.
7. Sistem menyimpan dalam satu transaksi database dan mencatat audit `competency.imported`.
8. Riwayat import dapat dilihat pada halaman **Riwayat Import**.

## 4. Aturan Validasi Import

- Header wajib lengkap; header tidak dikenal diabaikan.
- `scheme_code` harus ditemukan pada tabel `schemes`.
- `unit_code` hanya boleh huruf, angka, titik, garis bawah, atau tanda hubung.
- `unit_code` yang sudah ada di database **ditolak** (termasuk data yang sudah diarsipkan).
- `unit_title`, `element_title`, `criteria_code`, dan `criteria_description` wajib diisi.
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
| "Kode skema tidak ditemukan" | Skema belum dibuat atau kode salah | Buat skema terlebih dahulu atau perbaiki kode. |
| "Kode unit sudah digunakan" | Unit sudah ada/arsip | Gunakan kode baru atau perbarui data via UI. |
| "Header CSV tidak lengkap" | Nama kolom berbeda/hilang | Gunakan template resmi. |
| Import kedaluwarsa | Sesi pratinjau hilang | Unggah ulang berkas. |
