# Layout Cetak dan PDF

## 1. Spesifikasi Umum

- Kertas A4, orientasi potret atau lanskap sesuai jenis dokumen
  (`DocumentType::orientation()`): lanskap untuk Keputusan Pelaksanaan, Berita
  Acara Pelaksanaan, Rekap Hasil Asesmen, Rekap Keputusan Sertifikasi, dan
  Daftar Kelengkapan Administrasi; lainnya potret. Paket laporan potret.
- Margin cetak longgar, font formal DejaVu Sans, tabel rapi dengan header
  berulang, dan pemisah halaman.
- Kop dokumen: identitas LSP (nama, alamat, kontak) dan logo dari Application
  Settings (bila tersedia di disk privat). Logo diakses melalui route aplikasi;
  Dompdf `isRemoteEnabled = false`.
- Setiap halaman mencetak footer nomor halaman `Halaman X dari Y` melalui
  `page_text` Dompdf.
- Label **DOKUMEN INTERNAL LSP KOMSINDO** selalu tampil. Dokumen berstatus
  draft menampilkan label **DRAFT**.
- Nomor dokumen, versi, status, dan tanggal cetak ditampilkan pada kepala
  dokumen.
- Area tanda tangan manual memuat label peran, jabatan, nama (dapat kosong),
  organisasi, catatan kewenangan, dan waktu persetujuan; tersedia ruang tanda
  tangan basah.

## 2. Konten per Jenis Dokumen

Template cetak `resources/views/physical-certification-administration/print/document.blade.php`
menampilkan bagian sesuai jenis: informasi kegiatan, daftar peserta/asesor,
tabel kehadiran, rincian penugasan, pernyataan, data hasil (tanpa persentase),
pemisahan rekomendasi/keputusan/sertifikat, peringatan verifikasi administrasi,
baris manual, dokumentasi, dan blok tanda tangan.

## 3. PDF Dokumen

- Route `admin.physical-admin.documents.pdf` mengembalikan `application/pdf`,
  `Content-Disposition: attachment`, header `private, no-store, no-cache,
  must-revalidate`, `X-Content-Type-Options: nosniff`.
- Setiap pratinjau/cetak/PDF tercatat pada `physical_document_print_logs`
  (user, role, TUK, jadwal, jenis, nomor, versi, format, tujuan, waktu, hash IP).
  Hanya tujuan `print` yang menaikkan `print_count` dan mengubah status final
  menjadi `printed`; pratinjau tidak mengubah status.

## 4. Paket Laporan

- `print/package.blade.php` merender sampul, identitas LSP, identitas kegiatan,
  daftar isi, ringkasan, peringatan, dokumen final per halaman
  (`page-break-before: always`), dan penutup.
- Dipakai untuk pratinjau HTML dan PDF gabungan final yang disimpan privat.

## 5. Batasan

- Tanda tangan adalah area manual, bukan tanda tangan elektronik tersertifikasi.
- Tidak ada logo atau nomor formulir BNSP tanpa referensi resmi.
- DOCX tidak dihasilkan modul ini; template DOCX dapat diunggah/diunduh sebagai
  berkas privat.
