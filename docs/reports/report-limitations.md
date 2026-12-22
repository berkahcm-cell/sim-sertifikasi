# Keterbatasan dan Pekerjaan Lanjutan Laporan

Dokumen ini mencatat batasan jujur implementasi Sprint 22 agar tidak ada klaim yang berlebihan.

## Tidak Diverifikasi

| Item | Status | Catatan |
| --- | --- | --- |
| Docker Compose config/build/runtime | **BLOCKED** | CLI `docker` tidak tersedia di lingkungan lokal. Tidak ada klaim verifikasi Docker. |
| Template resmi LSP/BNSP | Tidak tersedia | Semua dokumen berlabel `DOKUMEN INTERNAL LSP KOMSINDO`; tidak mengklaim format resmi. |
| Logo resmi LSP | Tidak tersedia | Logo hanya dimuat bila `reports.logo_path` diisi dengan berkas lokal. |
| Nomor lisensi LSP | Tidak tersedia | Header menampilkan placeholder/kosong bila belum dikonfigurasi. |
| Tanda tangan resmi/pejabat | Tidak tersedia | Tidak ada tanda tangan yang dipalsukan; kolom tanda tangan manual. |
| Ekspor DOCX | Tidak diimplementasikan | Hanya PDF, XLSX, CSV. |
| Ekspor terjadwal/queue | Tidak diimplementasikan | Ekspor sinkron dengan batas baris. |
| Read replica | Tidak dikonfigurasi | Semua kueri ke database utama. |
| Nomor halaman PDF | Terbatas | Bergantung pada dukungan Dompdf; footer teks tersedia, penomoran halaman lanjutan belum dijamin. |

## Batasan Fungsional

- Laporan bersifat baca-saja; tidak ada koreksi data dari halaman laporan.
- Laporan tidak menggabungkan APL-02 (mandiri) dengan hasil asesmen resmi.
- Laporan tidak menghitung skor kinerja asesor otomatis.
- Laporan tidak mengubah status invoice/pembayaran/keputusan/sertifikat.
- Filter tanggal memakai `Asia/Jakarta`; data yang disimpan dalam timezone lain dikonversi sesuai konfigurasi aplikasi.
- Ekspor besar di atas batas akan dipotong, bukan dijalankan di latar belakang.
- Riwayat ekspor hanya tersedia untuk Superadmin/Admin LSP/Direktur.

## Batasan Data

- Kualitas laporan bergantung pada kelengkapan data modul sumber.
- NIK selalu disamarkan pada tampilan dan ekspor default.
- Data historis dengan status warisan (mis. `FormStatus::approved`, `DecisionStatus`) ditangani secara eksplisit; nilai yang tidak dikenal ditampilkan apa adanya.
- Data lintas Mitra/TUK tidak terlihat oleh peran terkait, sehingga total pada laporan mereka adalah total lingkupnya, bukan total LSP.

## Rekomendasi Lanjutan

1. Sediakan aset template dan logo resmi LSP sebelum produksi.
2. Verifikasi Docker Compose di lingkungan yang memiliki CLI Docker.
3. Tambahkan ekspor DOCX bila pustaka dan kebutuhan bisnis tersedia.
4. Pertimbangkan ekspor asinkron untuk volume besar.
5. Tinjau indeks setelah data produksi tersedia.
6. Tambahkan penomoran halaman PDF yang terverifikasi bila diperlukan.
7. Lengkapi konfigurasi organisasi (alamat, kontak, nomor lisensi) melalui environment.

## Pelaporan yang Bertanggung Jawab

Jangan menyatakan laporan ini resmi BNSP, terakreditasi, atau memiliki format yang ditetapkan BNSP tanpa bukti dan otorisasi. Gunakan label internal dan catatan bahwa dokumen bukan dokumen resmi BNSP.
