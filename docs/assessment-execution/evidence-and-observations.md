# Bukti dan Observasi

## Bukti asesmen

Bukti disimpan pada tabel `assessment_evidences` (tabel lama yang diperluas,
bukan tabel duplikat). Setiap bukti wajib memiliki **berkas privat atau konten
teks**; constraint database `assessment_evidences_content_or_file_check`
menegakkan aturan ini.

Field penting:

- `evidence_number` (format `BKT-YYYYMMDD-####`)
- `title`, `description`, `evidence_type`, `source`, `notes`
- relasi opsional ke unit kompetensi, elemen, KUK, dan instrumen
- `file_path`, `original_name`, `mime_type`, `file_size`, `checksum`
- `verification_status`, `collected_at`, `collected_by`

Jenis bukti: observasi, wawancara lisan, tes tertulis, demonstrasi, portofolio,
produk/hasil kerja, laporan pihak ketiga, dan lainnya.

Status verifikasi: `pending`, `reviewed`, `needs_revision`, dan
`accepted_for_review` (administratif, bukan penilaian kompetensi).

### Penyimpanan privat

- Berkas disimpan pada disk `local` (`storage/app/private`).
- Nama file di-generate sistem; nama asli disimpan terpisah.
- Unduhan hanya melalui route ber-permission dan policy, dengan header
  `Cache-Control: private, no-store` dan `X-Content-Type-Options: nosniff`.
- Ukuran maksimum dan MIME diatur melalui `config/sim_serti.php`
  (`assessment_evidence_max_kb`, `assessment_evidence_mimes`).

### Verifikasi

Pemegang `assessment-evidence.verify` (Superadmin/Admin LSP) dapat mengubah
status verifikasi. Asesor hanya dapat menambah, memperbarui, dan mengunduh bukti
pada pelaksanaan yang ditugaskan kepadanya.

## Observasi

Catatan observasi disimpan pada `assessment_observations` dan mendukung:

- metode observasi, wawancara, demonstrasi, dan metode lain yang terdaftar,
- waktu observasi (`observed_at`),
- aktivitas yang diamati, kondisi pelaksanaan, catatan asesor, dan jawaban asesi,
- relasi opsional ke KUK dan bukti,
- nomor versi yang bertambah setiap pembaruan.

Setiap pembaruan menulis riwayat `observation_updated` dan audit log. Observasi
bukan keputusan kompetensi; ia hanya mendukung dokumentasi asesmen.

## Keterkaitan dengan KUK

Bukti dan observasi dapat ditautkan ke KUK. Tautan ini membantu asesor
menunjukkan ketercakupan bukti, tetapi status KUK tetap berstatus
pendokumentasian (`not_assessed`, `in_progress`, `documented`,
`needs_follow_up`) dan tidak menetapkan kompeten/belum kompeten.
