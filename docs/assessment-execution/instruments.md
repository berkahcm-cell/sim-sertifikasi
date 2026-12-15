# Instrumen dan Snapshot

## Master instrumen

Master instrumen disimpan pada `assessment_instruments` dan dikelola melalui
`/assessment-instruments` oleh pemegang `assessment-instrument.manage`
(Superadmin dan Admin LSP).

Field utama:

- `code`, `title`, `version`, `instrument_type`, `status`
- `scheme_id`, `scheme_version_id` (opsional, `null` berarti semua versi)
- `effective_date`, `expired_date`
- `description`, `method`, `instructions`
- `is_active` dipertahankan untuk kompatibilitas data lama.

Jenis instrumen: MAPA 01, MAPA 02, Observasi, Wawancara, Demonstrasi, Tes
Tertulis, Portofolio, Pemeriksaan Produk, dan Lainnya.

Status instrumen: `draft`, `active`, `inactive`, `archived`. Hanya instrumen
`active` (dan masih dalam masa berlaku) yang dilampirkan ke pelaksanaan baru.

## Struktur instrumen

- `assessment_instrument_sections`: bagian/kelompok pertanyaan, dengan
  `sequence`, `is_required`, judul, dan deskripsi.
- `assessment_instrument_items`: butir pertanyaan, dengan `item_code`,
  `response_type`, `options`, `is_required`, dan relasi opsional ke unit,
  elemen, serta KUK.

Tipe jawaban yang didukung: teks pendek, teks panjang, ya/tidak, pilihan
tunggal, pilihan ganda, tanggal, angka, berkas, skala penilaian, dan catatan
observasi.

Opsi jawaban divalidasi; string yang mengandung `<script`, `javascript:`, atau
atribut event HTML ditolak untuk mencegah XSS.

## Snapshot instrumen

Saat instrumen dilampirkan ke pelaksanaan, `InstrumentSnapshotService` menyimpan
salinan struktur ke `assessment_execution_instruments.instrument_snapshot`
(JSONB) beserta `instrument_version`.

Konsekuensi:

- Perubahan master setelah snapshot **tidak** mengubah dokumen pelaksanaan.
- Butir jawaban menyimpan `item_snapshot` sendiri, sehingga riwayat tetap utuh
  meskipun master berubah.
- Kelengkapan instrumen dihitung dari butir wajib di dalam snapshot, bukan dari
  master terkini.

## Pemilihan instrumen

Instrumen yang dilampirkan harus:

1. berasal dari skema pendaftaran,
2. cocok dengan versi skema (atau berlaku untuk semua versi),
3. berstatus aktif dan berada dalam rentang tanggal efektif pada tanggal
   asesmen.

Setiap pasangan pelaksanaan–instrumen unik melalui
`assessment_execution_instrument_unique`.

## Pengisian

Asesor yang ditugaskan mengisi jawaban melalui tab **Instrumen** pada halaman
pelaksanaan. Jawaban disimpan sebagai draf (`status = filled`) dan dapat
diperbarui selama dokumentasi belum dikunci. Setiap penyimpanan menulis riwayat
`instrument_filled` dan audit log.
