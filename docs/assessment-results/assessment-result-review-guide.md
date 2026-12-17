# Panduan Review Laporan Hasil Asesmen

## Peran Reviewer

Review administratif dilakukan oleh pengguna yang memiliki permission:

- `assessment-result-review.review` — menerima laporan secara administratif.
- `assessment-result-review.return` — mengembalikan laporan untuk perbaikan.
- `assessment-result-review.close` — menutup laporan yang telah direview.
- `assessment-result.view` dan `assessment-result.view-history` untuk melihat laporan dan riwayatnya.

Pada baseline role, permission tersebut dimiliki **Admin LSP** dan **Superadmin**.

## Kewenangan dan Batasan

Reviewer **hanya** memeriksa kelengkapan dan kepatuhan administrasi dokumentasi. Reviewer:

- **Tidak dapat** mengubah nilai K/BK.
- **Tidak dapat** mengubah justifikasi, bukti, ringkasan, atau rekomendasi asesor.
- **Tidak** membuat atau menghapus penilaian KUK.
- Tidak dapat menutup laporan sebelum berstatus `reviewed`.

Tidak ada route atau form reviewer untuk menyimpan `assessment_result_details`; endpoint simpan detail dan bukti hanya mengizinkan asesor yang ditugaskan (policy `update`, `linkEvidence`), dan reviewer non-asesor mendapat 403.

## Langkah Review

1. Buka daftar **Hasil Asesmen** (`/admin/assessment-results`).
2. Gunakan filter status **Telah Diajukan** / **Diajukan Kembali** untuk melihat antrean review.
3. Buka detail laporan dan periksa tab Ringkasan, Hasil Penilaian KUK, Bukti Asesmen, Justifikasi, Rekomendasi, dan Riwayat Perubahan.
4. Pilih salah satu tindakan pada tab Rekomendasi:
   - **Terima Administratif** — isi catatan review opsional; status menjadi `reviewed`.
   - **Kembalikan untuk Perbaikan** — isi alasan minimal 10 karakter; status menjadi `returned`.
5. Setelah status `reviewed`, laporan dapat **Ditutup**; status menjadi `closed`.

## Status Review

| Status laporan | Arti |
| --- | --- |
| `submitted` | Diajukan asesor, menunggu review. |
| `resubmitted` | Diajukan ulang setelah revisi, menunggu review. |
| `under_review` | Status tersedia; saat ini tidak dipakai sebagai transisi terpisah. |
| `returned` | Dikembalikan ke asesor untuk diperbaiki. |
| `reviewed` | Diterima secara administratif; bukan keputusan sertifikasi final. |
| `closed` | Laporan ditutup. |

## Catatan pada Tabel Review

`assessment_result_reviews` menyimpan setiap tindakan reviewer:

- `review_status`: `accepted`, `returned`, atau `closed`.
- `reviewer_id`: pengguna yang melakukan review.
- `review_notes`: catatan review atau alasan pengembalian.
- `reviewed_at`: waktu tindakan.

Setiap tindakan juga dicatat di `assessment_result_histories` dan audit log.

## Transaksi dan Concurrency

- Aksi review, return, dan close berjalan dalam transaksi.
- Baris laporan dikunci dengan `lockForUpdate()` lalu status diperiksa ulang.
- Jika laporan sudah berubah status (misalnya sudah dikembalikan oleh reviewer lain), aksi ditolak dengan pesan validasi status.

## Setelah Review

- Status `reviewed` atau `closed` tidak otomatis membuat keputusan sertifikasi final atau sertifikat.
- Proses tersebut menjadi kewenangan modul Sprint 19 dengan pemeriksaan terpisah.
