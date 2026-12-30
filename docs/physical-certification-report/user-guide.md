# Panduan Pengguna Modul Administrasi dan Pelaporan Fisik

Panduan ini ditujukan untuk Superadmin, Admin LSP, dan Admin TUK. Role lain
(`direktur`, `admin_mitra`, `asesor`, `asesi`) tidak memiliki akses ke modul ini.

## 1. Membuka Modul

1. Login ke aplikasi SIM-SERTI KOMSINDO.
2. Pada sidebar, buka grup **ADMINISTRASI DAN PELAPORAN FISIK**.
3. Pilih **Dashboard Administrasi**.

Grup menu berisi 20 submenu:

1. Dashboard Administrasi
2. Daftar Kegiatan Sertifikasi
3. Dokumen Persiapan Sertifikasi
4. Daftar Hadir Asesi
5. Daftar Hadir Asesor
6. Daftar Hadir Penyelenggara
7. Surat Tugas Asesor
8. Surat Keterangan TUK
9. Berita Acara Pelaksanaan Asesmen
10. Berita Acara Verifikasi Hasil
11. Rekap Hasil Asesmen
12. Rekap Keputusan Sertifikasi
13. Daftar Sertifikat Terbit
14. Dokumentasi Kegiatan
15. Paket Laporan Fisik
16. Checklist Kelengkapan Laporan
17. Template Dokumen
18. Penomoran Dokumen
19. Riwayat Pencetakan
20. Arsip Dokumen

Admin TUK tidak melihat menu Template Dokumen dan Penomoran Dokumen karena
kedua menu tersebut hanya untuk Superadmin/Admin LSP.

## 2. Dashboard Administrasi

Dashboard menampilkan statistik nyata dari PostgreSQL:

- Jumlah kegiatan, kegiatan selesai, dokumen final, dokumen menunggu
  pemeriksaan, paket final, dan checklist selesai.
- Filter: tahun, bulan, skema, Mitra, TUK, periode asesmen (tanggal mulai dan
  akhir), serta status dokumen.
- Daftar kegiatan terbaru dan dokumen terbaru.

Admin TUK hanya melihat data dengan `tuk_id` miliknya. Parameter filter yang
mengarah ke TUK lain diabaikan/dibatasi oleh scope.

## 3. Daftar Kegiatan dan Pusat Dokumen

1. Buka **Daftar Kegiatan Sertifikasi**.
2. Klik **Detail** pada kegiatan. Halaman pusat dokumen memiliki 10 tab:
   Informasi Kegiatan, Peserta, Asesor, Dokumen Persiapan, Daftar Hadir,
   Berita Acara, Hasil dan Keputusan, Dokumentasi, Paket Laporan, dan Riwayat
   Dokumen.
3. Dari tab dokumen, buat draft dokumen sesuai jenis yang dibutuhkan.

Halaman detail kegiatan TUK lain tidak dapat dibuka oleh Admin TUK (`404`).

## 4. Membuat dan Mengelola Dokumen

1. Pada daftar jenis dokumen (mis. **Daftar Hadir Asesi**), pilih kegiatan yang
   valid lalu klik **Buat Draft**.
2. Sistem mengambil snapshot data terkini dari jadwal, peserta, asesor,
   kehadiran, hasil, keputusan, dan sertifikat. Draft dapat diubah pada bagian
   data manual/catatan, lalu disimpan.
3. Klik **Ajukan Pemeriksaan** untuk mengirim draft ke status Menunggu
   Pemeriksaan.
4. Superadmin/Admin LSP dapat **Setujui** atau **Minta Revisi** (dengan alasan).
5. Setelah disetujui, Superadmin/Admin LSP dapat **Finalisasi**. Validasi
   finalisasi membaca ulang data sumber terkini.
6. Dokumen final dapat dipratinjau (HTML), diunduh PDF, dicetak, diarsipkan,
   atau dikoreksi melalui **Koreksi Berversi** dengan alasan.

### Aturan penting

- **Berita Acara Pelaksanaan Asesmen** boleh dibuat sebagai draft sebelum
  kegiatan, tetapi hanya dapat difinalisasi setelah jadwal selesai dan data
  pelaksanaan terverifikasi. Draft sebelum kegiatan tidak menyatakan asesmen
  telah dilaksanakan.
- **Berita Acara Verifikasi Hasil** hanya verifikasi administratif; tidak
  mengubah rekomendasi K/BK atau keputusan.
- **Rekap Hasil Asesmen** memakai hasil yang sudah selesai dan tidak menghitung
  Kompeten/Belum Kompeten dari persentase.
- **Rekap Keputusan Sertifikasi** memisahkan rekomendasi asesor, keputusan
  final berlaku, dan sertifikat. Hanya keputusan final berlaku yang dihitung.
- **Surat Keterangan Penggunaan TUK** adalah dokumen internal LSP, bukan
  lisensi atau pengakuan resmi BNSP.
- Semua dokumen berlabel **DOKUMEN INTERNAL LSP KOMSINDO** dan memakai area
  tanda tangan manual.

### Status dokumen

Draft → Menunggu Pemeriksaan → (Perlu Revisi) / Disetujui → Final → Dicetak →
Diarsipkan. Dokumen non-final dapat Dibatalkan; nomor yang sudah terbit tetap
tersimpan dan tidak dipakai ulang.

### Koreksi dokumen final

1. Buka dokumen berstatus Final/Dicetak.
2. Klik **Koreksi Berversi**, isi alasan.
3. Sistem menyimpan versi lama ke riwayat versi, menaikkan versi pada record
   yang sama, mempertahankan nomor dokumen, dan mengembalikan status ke Draft.
4. Ajukan, setujui, lalu finalisasi ulang. Nomor tetap sama.

## 5. Dokumentasi Kegiatan

Menu **Dokumentasi Kegiatan** menampilkan dokumentasi per kegiatan. Pengguna
dapat mengunggah foto/berkas pendukung (disimpan privat di
`physical-documents/documentation/`), melihat, mengunduh (ter-scope), dan
menghapus dokumentasi sesuai hak akses.

## 6. Paket Laporan Fisik

1. Buka **Paket Laporan Fisik** lalu pilih **Buat Paket**.
2. Pilih kegiatan dan jenis paket:
   - **Paket Administrasi Kegiatan**
   - **Paket Laporan Hasil Pelaksanaan Sertifikasi**
3. Sistem menyusun item dari dokumen yang ada. Dokumen draft/belum final tidak
   pernah disertakan dan diberi peringatan.
4. Periksa peringatan dokumen wajib yang belum final. Lengkapi dan finalisasi
   dokumen wajib terlebih dahulu.
5. Susun ulang/atur urutan item bila perlu, lalu **Pratinjau** HTML atau PDF.
6. Superadmin/Admin LSP melakukan **Finalisasi Paket**: nomor paket terbit, PDF
   gabungan tunggal (Dompdf) dibuat dan disimpan privat, status menjadi Final.
7. Paket final dapat diunduh dan diarsipkan. Paket final tidak dapat diubah.

## 7. Checklist Kelengkapan Laporan

1. Buka **Checklist Kelengkapan Laporan**, pilih kegiatan.
2. Klik **Siapkan/Segarkan Checklist** untuk membuat butir sebelum, saat, dan
   setelah kegiatan. Butir wajib dapat berbeda per tipe kegiatan/skema melalui
   konfigurasi.
3. Tandai butir selesai, isi catatan, tambah butir manual, lalu simpan.
4. **Finalisasi Checklist** hanya berhasil bila seluruh butir wajib selesai.
   Checklist final tidak dapat diubah.

## 8. Template Dokumen (Superadmin/Admin LSP)

1. Buka **Template Dokumen**.
2. Template bawaan adalah template internal LSP KOMSINDO.
3. Untuk template resmi BNSP, pilih kategori/jenis `official_bnsp` dan isi
   **Referensi Sumber** (wajib). Template resmi otomatis terkunci dan tidak
   dapat diubah/ditinjau/dihapus.
4. Template internal dapat dibuat, diubah dengan catatan perubahan, ditinjau,
   dan diunduh berkasnya. Berkas disimpan privat di
   `physical-documents/templates/`.

## 9. Penomoran Dokumen (Superadmin/Admin LSP)

1. Buka **Penomoran Dokumen**.
2. Atur prefix, format, kode organisasi, panjang urutan, dan nomor berikutnya
   per jenis dokumen dan periode (tahun).
3. Format wajib memuat token `{sequence}`; token lain: `{prefix}`, `{org}`,
   `{year}`, `{period}`.
4. Nomor yang sudah terbit tidak berubah saat konfigurasi diubah dan tidak
   dipakai ulang.

## 10. Riwayat Pencetakan dan Arsip

- **Riwayat Pencetakan** mencatat pengguna, role, TUK, jadwal, jenis dokumen,
  nomor, versi, format, tujuan (pratinjau/cetak/PDF), dan waktu. Hanya aksi
  cetak yang menaikkan jumlah cetak dan mengubah status Final menjadi Dicetak.
- **Arsip Dokumen** menampilkan dokumen dan paket berstatus final/dicetak/
  diarsipkan sesuai scope.

## 11. Batas Kewenangan Admin TUK

Admin TUK dapat:

- Melihat dashboard, kegiatan, dokumen, paket, checklist, riwayat cetak,
  sertifikat, dokumentasi, dan arsip untuk TUK-nya sendiri.
- Membuat/mengubah draft dokumen, mengajukan pemeriksaan, mencetak/mengunduh
  dokumen TUK sendiri.
- Mengelola draft paket, checklist, dan dokumentasi.

Admin TUK tidak dapat:

- Menyetujui/minta revisi, memfinalisasi, membatalkan, mengoreksi, atau
  mengarsipkan dokumen.
- Memfinalisasi/mengarsipkan paket.
- Mengelola template dan penomoran.
- Mengubah hasil asesmen, rekomendasi, atau keputusan sertifikasi.

## 12. Pertanyaan Umum

**Mengapa tombol Finalisasi tidak muncul?**
Role Anda (mis. Admin TUK) tidak memiliki permission `physical-admin.documents.finalize`
atau dokumen belum berstatus Disetujui.

**Mengapa finalisasi Berita Acara Pelaksanaan gagal?**
Jadwal belum berstatus `completed` atau data pelaksanaan belum terverifikasi
(hasil selesai/keputusan final belum tersedia).

**Mengapa dokumen tidak masuk paket?**
Dokumen belum final. Finalkan dokumen terlebih dahulu lalu susun ulang paket.

**Di mana berkas PDF/template/dokumentasi disimpan?**
Di penyimpanan privat `storage/app/private/physical-documents/` dan hanya dapat
diakses melalui route terproteksi.
