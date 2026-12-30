# Paket Laporan Fisik

## 1. Jenis Paket

| `package_type` | Nama | Dokumen wajib | Dokumen opsional |
| --- | --- | --- | --- |
| `administrasi_kegiatan` | Paket Administrasi Kegiatan | Keputusan Pelaksanaan, Daftar Hadir Asesi, Daftar Hadir Asesor, Surat Tugas Asesor, Berita Acara Pelaksanaan, Daftar Kelengkapan Administrasi | Daftar Hadir Penyelenggara, Surat Keterangan TUK |
| `laporan_hasil_pelaksanaan_sertifikasi` | Paket Laporan Hasil Pelaksanaan Sertifikasi | Berita Acara Pelaksanaan, Rekap Hasil Asesmen, Rekap Keputusan Sertifikasi, Daftar Kelengkapan Administrasi | Keputusan Pelaksanaan, Berita Acara Verifikasi |

## 2. Alur

1. Pilih kegiatan (ter-scope) dan jenis paket → `createDraft()`.
2. `rebuildItems()` menyusun item dari registri dokumen per jenis: memilih
   dokumen final terbaru bila ada, atau dokumen terbaru sebagai item peringatan.
3. Draft/belum disetujui **tidak pernah** dimasukkan ke paket final:
   `include = false`, `snapshot = null`, dan `warning` diisi. Dokumen wajib yang
   belum ada/belum final menghasilkan peringatan paket.
4. Pengguna dapat mengubah pilihan, judul, dan urutan item (`updateItems()`),
   atau menyusun ulang (`rebuildItems()`). Bila item yang diminta `include`
   ternyata belum final, service memaksa `include = false` dan memberi peringatan.
5. Pratinjau HTML/PDF tersedia sebelum final; `regeneratePreviewPdf()`
   menyimpan pratinjau PDF privat.
6. `finalize()` menolak bila ada dokumen wajib belum final, item final belum
   disertakan, atau paket kosong. Saat final, snapshot item disegarkan dari
   dokumen final, PDF gabungan dibuat, nomor paket diterbitkan, dan berkas
   disimpan privat.
7. `archive()` mengubah status final → arsip.

## 3. Penyimpanan dan Isi Paket

- PDF gabungan dibuat dari **satu HTML** (`print.package`) yang dirender
  Dompdf dengan pemisah halaman per dokumen (tanpa FPDI/penggabungan file).
- Isi: sampul, identitas LSP (Application Settings), identitas kegiatan, daftar
  isi, ringkasan status, dokumen final sesuai urutan beserta snapshot dan
  penandatangan, serta daftar peringatan bila ada.
- Disimpan di disk privat `local`: `physical-documents/packages/{schedule_id}/`.
- Metadata: `package_number`, `file_path`, `original_name`, `mime_type`,
  `file_size`, `checksum` SHA-256, `generated_at`, `finalized_at`,
  `finalized_by`, `snapshot` JSONB, `warnings` JSONB.

## 4. Keamanan

- Paket ter-scope `tuk_id`; Admin TUK hanya TUK sendiri (IDOR → 404).
- Paket final tidak dapat diubah/difinalisasi ulang (policy + service).
- Admin TUK dapat membuat/mengubah draft paket dan mengunduh paket TUK sendiri,
  tetapi finalisasi/arsip hanya Superadmin/Admin LSP.
- Unduhan melalui route terproteksi dengan header privat `no-store`.
- Audit: `physical_admin.package_created`, `package_updated`,
  `package_pdf_generated`, `package_finalized`, `package_archived`.

## 5. Integritas Snapshot

`snapshot` item menyimpan konten dokumen, penandatangan, nomor, versi, status,
hash snapshot, dan waktu pengambilan. Perubahan master data setelah final tidak
mengubah snapshot paket final maupun dokumen final.
