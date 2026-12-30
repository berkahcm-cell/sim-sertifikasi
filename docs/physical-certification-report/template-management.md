# Manajemen Template Dokumen

## 1. Kategori dan Jenis

Kategori (`TemplateCategory`): `official_bnsp`, `internal_lsp`, `letter`,
`attendance`, `minutes`, `recap`, `report`.

Jenis (`TemplateKind`): `official_bnsp` (Resmi BNSP, sumber wajib jelas) dan
`internal_lsp` (Internal LSP KOMSINDO).

## 2. Data yang Disimpan

Tabel `physical_document_templates` menyimpan: kategori, nama, kode unik,
jenis dokumen (opsional), versi, tanggal berlaku, status aktif, referensi
sumber, jenis (resmi/internal), berkas privat (`file_path`, `original_name`,
`mime_type`, `file_size`, `checksum`), riwayat perubahan JSONB, pembuat,
peninjau, waktu persetujuan, dan `is_locked`.

Template bawaan (11 jenis dokumen inti) di-seed oleh migration sebagai template
`internal_lsp`, aktif, belum terkunci, dan belum ditinjau.

## 3. Aturan Resmi BNSP

- Kategori/jenis `official_bnsp` **wajib** memiliki `source_reference`.
- Template resmi otomatis `is_locked = true`.
- Policy dan service menolak ubah, tinjau, dan hapus template resmi. Operator
  harus membuat entri/versi baru dengan referensi sumber yang sah.
- Aplikasi tidak pernah menandai template resmi sebagai "terverifikasi" tanpa
  sumber resmi.

## 4. Template Internal LSP

- Dapat dibuat, diubah (riwayat perubahan bertambah), ditinjau (mengisi
  `reviewed_by` dan `approved_at`), dan dinonaktifkan.
- Penghapusan permanen tidak disediakan melalui service (`delete()` selalu
  menolak dengan pesan untuk menonaktifkan); riwayat tetap terjaga.
- Berkas yang diunggah (PDF, DOC/DOCX, gambar) divalidasi tipe dan ukuran
  (`template_mimes`, `template_max_kb`) serta disimpan di disk privat `local`
  pada `physical-documents/templates/`.
- Unduhan hanya untuk Superadmin/Admin LSP (`isLspWide`), melalui route
  terproteksi; Admin TUK mendapat 403.

## 5. Format Berkas

- Template dapat berupa PDF, DOC, DOCX, JPG/JPEG, atau PNG.
- Pratinjau layout PDF aplikasi menggunakan template cetak internal dan tidak
  mengubah berkas DOCX/DOC unggahan. Bila LSP memerlukan tata letak resmi
  tertentu, berkas sumber resmi dapat diunduh dari menu template dan dicetak
  sesuai ketentuan LSP.
- Template aktif berjenis `internal_lsp` yang cocok dengan jenis dokumen dipakai
  sebagai rujukan default saat draft dibuat (orientasi halaman mengikuti jenis
  dokumen).

## 6. Audit

Aksi `physical_admin.template_created`, `template_updated`, dan
`template_reviewed` dicatat dengan kode, nama, kategori, jenis, versi, referensi
sumber, dan path berkas (tanpa isi berkas).
