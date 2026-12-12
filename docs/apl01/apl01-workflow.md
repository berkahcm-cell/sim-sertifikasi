# Alur Kerja APL-01

## Status

| Status | Label | Dapat diedit Asesi | Transisi berikutnya |
| --- | --- | --- | --- |
| `draft` | Draf | Ya | `submitted` |
| `submitted` | Diajukan | Tidak | `under_review`, `revision`, `verified`, `rejected` |
| `under_review` | Dalam Peninjauan | Tidak | `revision`, `verified`, `rejected` |
| `revision` | Perlu Revisi | Ya | `submitted` |
| `verified` | Terverifikasi | Tidak | Final |
| `rejected` | Ditolak | Tidak | Final |

`approved` lama dipertahankan sebagai alias deprecated dan dianggap setara dengan `verified`.

## Alur Utama

1. **Buat formulir** — Asesi membuka APL-01 dari detail pendaftaran. Sistem membuat nomor formulir, prefill profil, snapshot awal, riwayat `draft`, dan audit.
2. **Isi draf** — Asesi melengkapi data pribadi, pekerjaan, tujuan, dan dokumen. Draf dapat disimpan berkali-kali.
3. **Ajukan** — Sistem memeriksa field wajib, dokumen wajib, dan pernyataan di dalam transaksi; bila tidak lengkap, pengajuan ditolak dan status tetap.
4. **Penguncian** — Setelah `submitted`, perubahan data/dokumen ditolak sampai revisi diminta.
5. **Pemeriksaan** — Admin LSP dapat memulai peninjauan, meminta revisi, memverifikasi, atau menolak. Revisi dan penolakan wajib memiliki catatan.
6. **Revisi** — Asesi memperbaiki data/dokumen lalu mengajukan ulang. Formulir dan nomor yang sama dipakai; riwayat tetap tersimpan.
7. **Verifikasi** — Status menjadi `verified`; seluruh dokumen aktif ditandai `valid` dan `DocumentVerification` dicatat. Status pendaftaran tidak diubah otomatis.
8. **Cetak** — Formulir terverifikasi dapat dipratinjau dan dicetak menjadi PDF.

## Aturan Penting

- Transisi status divalidasi di service; transisi tidak sah ditolak dengan error validasi.
- Catatan revisi/penolakan wajib diisi dan ditampilkan kepada Asesi.
- Setiap perubahan status mencatat `reviewed_at`, `reviewed_by`, `review_notes`, riwayat `apl01_verifications`, audit, dan notifikasi database.
- Formulir tidak dapat dibuat dua kali untuk pendaftaran yang sama.

## Notifikasi

Tipe notifikasi database: `apl01.submitted`, `apl01.under_review`, `apl01.revision`, `apl01.verified`, dan `apl01.rejected`. Email belum diaktifkan.
