# Template Laporan Hasil Asesmen (Cetak dan PDF)

## Status Template

Template resmi LSP/BNSP, logo resmi, alamat lengkap, nomor lisensi, dan mekanisme tanda tangan belum tersedia pada proyek. Karena itu Sprint 18 menyediakan **template internal** dengan label **`DRAFT INTERNAL`** dan pernyataan **"Bukan formulir resmi BNSP"**.

Sistem tidak mengklaim format sebagai formulir resmi BNSP dan tidak mengarang tanda tangan digital, tanda tangan gambar, atau identitas pejabat.

## Isi Dokumen

Template `resources/views/assessment-results/print.blade.php` memuat:

1. Identitas LSP (`config('sim_serti.organization')`) dan nama aplikasi.
2. Label `DRAFT INTERNAL`, versi template internal, dan keterangan bukan formulir resmi BNSP.
3. Nomor laporan, nomor pelaksanaan, nomor pendaftaran, tanggal asesmen.
4. Nama asesi dan NIK termasking (4 karakter awal + `****` + 2 karakter akhir).
5. Skema sertifikasi dan versi skema.
6. TUK dan Mitra.
7. Asesor utama/penanggung jawab.
8. Versi laporan, status laporan, rekomendasi asesor, tanggal cetak, dan hash dokumen.
9. Tabel hasil per unit: nomor, kode KUK, kriteria, hasil K/BK, justifikasi, metode, ringkasan bukti, dan daftar bukti tertaut (nomor + judul).
10. Ringkasan hasil, justifikasi profesional, catatan khusus, dan rekomendasi.
11. Keterangan bahwa rekomendasi asesor bukan keputusan sertifikasi final.
12. Kolom tanda tangan asesor penanggung jawab dan pemeriksa administratif berupa garis kosong; nama asesor diambil dari data, kolom pemeriksa tidak diisi nama palsu.
13. Keterangan waktu pencetakan dalam WIB dan pernyataan bahwa tanda tangan tidak dipalsukan.

## Versi dan Metadata Dokumen

- Template internal: `sim_serti.assessment_result_pdf_template_version` (default `1.0`).
- Nomor laporan: `result_number`.
- Versi laporan: `version_number`.
- Saat PDF dibuat, sistem mencatat:
  - `document_hash` (SHA-256 dari HTML + nomor laporan + versi laporan);
  - `document_generated_at`;
  - histori `document_generated` dengan metadata hash, template, dan versi;
  - audit log `assessment_result.document_generated`.

## Pratinjau Cetak

- Route: `GET /assessment-results/{result}/print` (`assessment-results.print`).
- Otorisasi: policy `print`.
- Menampilkan halaman HTML siap cetak dengan label `DRAFT INTERNAL`.

## Ekspor PDF

- Route: `GET /assessment-results/{result}/pdf` (`assessment-results.pdf`).
- Otorisasi: policy `print`.
- Library: `dompdf/dompdf` (`Dompdf\Dompdf`).
- Kertas A4 portrait, font DejaVu Sans, `isRemoteEnabled = false` agar tidak mengambil resource eksternal.
- Header respons:
  - `Content-Type: application/pdf`
  - `Content-Disposition: inline; filename="hasil-asesmen-....pdf"`
  - `Cache-Control: private, no-store`
  - `X-Content-Type-Options: nosniff`
- Hash dokumen dan histori dicatat sebelum respons dikirim.

## Hak Akses Dokumen

Policy `print` mengizinkan pengguna yang memiliki `assessment-result.print` **atau** `assessment-result.view-all`, dan laporan harus berada dalam `DataScope` pengguna. Asesi tidak memiliki izin mencetak/mengunduh PDF.

## Pengembangan Template Resmi

Jika LSP memberikan template resmi di kemudian hari:

1. Ganti label dan struktur sesuai formulir resmi.
2. Tambahkan logo dan identitas LSP melalui konfigurasi/aset resmi.
3. Perbarui `assessment_result_pdf_template_version` dan dokumentasi.
4. Implementasikan mekanisme tanda tangan sesuai kebijakan LSP tanpa memalsukan tanda tangan.
5. Pertahankan pencatatan hash dan audit pembuatan dokumen.
