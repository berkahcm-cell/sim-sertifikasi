# Katalog Dokumen Fisik

Seluruh dokumen memakai label **DOKUMEN INTERNAL LSP KOMSINDO** dan merupakan
template internal LSP, bukan format resmi BNSP. Area tanda tangan adalah tanda
tangan basah manual, bukan tanda tangan elektronik tersertifikasi.

## 1. Jenis Dokumen Inti (11)

| Kode (`document_type`) | Nama dokumen | Orientasi | Sumber data utama | Aturan finalisasi |
| --- | --- | --- | --- | --- |
| `keputusan_pelaksanaan` | Keputusan Pelaksanaan Uji Kompetensi | Lanskap | Jadwal, skema, TUK, Mitra, peserta | Jadwal tidak dibatalkan |
| `daftar_hadir_asesi` | Daftar Hadir Asesi | Potret | `schedule_applicants`, registrasi, asesi, data kehadiran | Jadwal tidak dibatalkan |
| `daftar_hadir_asesor` | Daftar Hadir Asesor | Potret | `schedule_assessors` sah, data asesor | Jadwal tidak dibatalkan |
| `daftar_hadir_penyelenggara` | Daftar Hadir Penyelenggara | Potret | Pembuat jadwal, identitas LSP, baris manual | Jadwal tidak dibatalkan |
| `surat_tugas_asesor` | Surat Tugas Asesor | Potret | Penugasan asesor sah (`accepted`/`confirmed`/`completed`) | Minimal satu asesor sah |
| `surat_keterangan_tuk` | Surat Keterangan Penggunaan Tempat Uji Kompetensi untuk Kegiatan Sertifikasi | Potret | TUK pada jadwal, identitas LSP | Jadwal memiliki `tuk_id`; bukan lisensi BNSP |
| `berita_acara_pelaksanaan` | Berita Acara Pelaksanaan Asesmen | Lanskap | Jadwal, kehadiran, hasil selesai/keputusan final | Hanya setelah jadwal `completed` dan data pelaksanaan terverifikasi |
| `berita_acara_verifikasi` | Berita Acara Verifikasi Hasil | Potret | Kelengkapan administrasi dan data hasil | Verifikasi administratif; tidak mengubah K/BK/keputusan |
| `rekap_hasil_asesmen` | Rekap Hasil Asesmen | Lanskap | `assessment_results` berstatus selesai (`reviewed`/`closed`) | Ada hasil asesmen selesai |
| `rekap_keputusan_sertifikasi` | Rekap Keputusan Sertifikasi | Lanskap | `certification_decisions` + `certificates` | Ada keputusan final berlaku (`is_current` + `competent`/`not_yet_competent`) |
| `daftar_kelengkapan_administrasi` | Daftar Kelengkapan Administrasi | Lanskap | `physical_document_checklists` | Jadwal tidak dibatalkan |

Jadwal berstatus `cancelled` memblokir finalisasi seluruh jenis dokumen.

## 2. Isi Snapshot (`content` JSONB)

Setiap dokumen draft menyimpan snapshot:

- `schema_version`, `generated_at`, `document_type`, `document_title`,
  `internal_label`, `statement`, `manual_rows`, `correction_note`.
- `activity`: nomor jadwal, judul, status, tanggal, waktu, lokasi, ruang, mode,
  skema (termasuk snapshot nama/versi), TUK (snapshot nama), Mitra, penyelenggara.
- `participants`: peserta terjadwal, nomor registrasi, nama, NIK termasking,
  kontak, status.
- `assessors`: hanya penugasan sah.
- `attendance`: data kehadiran per registrasi.
- `results`, `completed_results`: hasil asesmen beserta status, rekomendasi K/BK
  asesor, nama asesor; **tidak ada persentase** dan tidak ada perhitungan K/BK.
- `decisions`, `final_decisions`: seluruh versi keputusan dan subset final berlaku,
  termasuk penanda `is_counted_final` serta data sertifikat terkait.
- `certificates`, `documentation`, `summary`, `verification`
  (`schedule_completed`, `has_completed_results`, `has_final_decisions`,
  `execution_data_verified`, `administrative_verification_only`).

Setelah final, snapshot tidak berubah meskipun master data berubah. Koreksi
dilakukan dengan versi baru dan alasan; versi final sebelumnya disimpan pada
`physical_document_versions`.

## 3. Status Dokumen

`draft` → `under_review` → `need_revision` (kembali ke draft) atau `approved`
→ `final` → `printed` → `archived`; `cancelled` tersedia sebelum final.
Label Indonesia: Draft, Menunggu Pemeriksaan, Perlu Revisi, Disetujui, Final,
Dicetak, Diarsipkan, Dibatalkan.

## 4. Kode Menu Dokumen

Setiap jenis dokumen memiliki route index bernama sendiri:
`keputusan-pelaksanaan`, `daftar-hadir-asesi`, `daftar-hadir-asesor`,
`daftar-hadir-penyelenggara`, `surat-tugas-asesor`, `surat-keterangan-tuk`,
`berita-acara-pelaksanaan`, `berita-acara-verifikasi`, `rekap-hasil-asesmen`,
`rekap-keputusan-sertifikasi`, `daftar-kelengkapan-administrasi`.
