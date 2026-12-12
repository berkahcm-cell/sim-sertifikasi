# Formulir APL-01

## Tujuan

APL-01 adalah formulir permohonan sertifikasi kompetensi yang diisi Asesi setelah pendaftaran memiliki nomor. Formulir selalu terhubung ke tepat satu pendaftaran dan tidak dapat berdiri sendiri.

## Struktur Formulir

1. **Informasi pendaftaran (baca-saja)** — nomor pendaftaran, tanggal, skema, Mitra, TUK, dan status pendaftaran.
2. **Data pribadi** — nama, NIK, tempat/tanggal lahir, jenis kelamin, alamat berjenjang, kontak, pendidikan, dan institusi pendidikan.
3. **Data pekerjaan** — status pekerjaan; bila bekerja/wirausaha/lainnya, wajib mengisi perusahaan, jabatan, alamat, telepon, email, bidang usaha, dan lama bekerja.
4. **Tujuan permohonan** — sertifikasi awal, ulang, pengakuan kompetensi, atau tujuan lain (wajib menyebutkan).
5. **Persyaratan administrasi** — dokumen per skema yang wajib/opsional.
6. **Pernyataan dan pengajuan** — persetujuan kebenaran data beserta versi pernyataan.

## Pembuatan Formulir

- Hanya untuk pendaftaran yang sudah memiliki `registration_number`.
- Pendaftaran berstatus `draft`, `withdrawn`, atau `rejected` tidak dapat membuat APL-01.
- Satu pendaftaran hanya memiliki satu formulir aktif (unique `registration_id`).
- Nomor formulir: `APL01/{registration_number}`; prefix dapat diubah melalui `APL01_FORM_NUMBER_PREFIX`.
- Data pribadi dan pekerjaan di-prefill dari profil Asesi saat formulir dibuat.

## Status dan Penguncian

Formulir dapat diedit hanya pada status `draft` dan `revision`. Setelah diajukan (`submitted`), formulir terkunci sampai Admin LSP meminta revisi. Perubahan status dan alasan tercatat di `apl01_verifications` dan `audit_logs`.

## Konfigurasi

`config/sim_serti.php`:

- `apl01_form_version` — versi formulir, default `1.0`;
- `apl01_form_number_prefix` — default `APL01`;
- `apl01_statement_version` — versi pernyataan, default `1.0`;
- `apl01_statement` — teks pernyataan;
- `apl01_purposes` — daftar tujuan;
- `apl01_employment_statuses` — daftar status pekerjaan;
- `apl01_document_max_kb` dan `apl01_document_mimes` — batas default dokumen.

## Catatan Resmi LSP

Template resmi APL-01, logo, alamat, nomor lisensi, daftar tujuan, status pekerjaan, dan teks pernyataan resmi LSP KOMSINDO belum tersedia di repositori. Nilai saat ini adalah placeholder yang dapat dikonfigurasi dan **harus dikonfirmasi ke LSP sebelum produksi**.
