# Panduan Review dan Penetapan Keputusan

Panduan ini ditujukan bagi Admin LSP, Direktur, Superadmin, dan pengguna berwenang lain dalam menjalankan alur review hingga penetapan keputusan sertifikasi.

## Persiapan

1. Pastikan laporan hasil asesmen Sprint 18 telah diajukan dan lengkap.
2. Pastikan 13 pemeriksaan kelayakan lulus pada halaman **Buat Draf Keputusan**.
3. Pahami pemisahan peran:
   - **Admin LSP** membuat draf, menugaskan pengambil keputusan, mengembalikan, menunda, membatalkan, mengoreksi, mencetak, mengekspor, dan mengelola lampiran. Admin LSP **tidak** memiliki permission `certification-decision.review` atau `certification-decision.decide` secara default.
   - **Direktur** melakukan review, persetujuan, penetapan final, pengembalian, penundaan, cetak, ekspor, dan melihat riwayat/catatan internal.
   - **Superadmin** memiliki seluruh permission, termasuk review, persetujuan, dan penetapan.

## Langkah 1 — Membuat Draf

1. Buka **Keputusan Sertifikasi → Buat Draf** (`/certification-decisions/create`).
2. Pilih laporan hasil asesmen yang layak lalu klik **Periksa**.
3. Pastikan tampil `13/13 pemeriksaan valid`.
4. Isi catatan keputusan internal dan catatan administratif bila perlu, lalu simpan.
5. Sistem membuat nomor `KEP-YYYYMMDD-####`, versi pertama, status `draft`, riwayat `created`, dan audit `certification_decision.created`.

## Langkah 2 — Menugaskan Pengambil Keputusan

1. Buka detail keputusan.
2. Pilih pengambil keputusan yang aktif dan memenuhi role/independensi.
3. Simpan penugasan. Status berubah menjadi `pending_review`.
4. Jika pengguna yang dipilih tidak valid (tidak aktif, role salah, pembuat draf, asesi, atau asesor), sistem menolak dengan pesan validasi.

## Langkah 3 — Memulai Review

1. Login sebagai pengambil keputusan yang ditugaskan.
2. Buka detail keputusan, isi catatan review, lalu klik **Mulai Review**.
3. Status berubah menjadi `under_review`; baris `certification_decision_reviews` dan riwayat `review_started` tercatat.

## Langkah 4 — Persetujuan Independen (Opsional/Wajib sesuai konfigurasi)

1. Login sebagai reviewer independen (default: Direktur atau Superadmin selain pengambil keputusan yang ditugaskan).
2. Klik **Setujui** dan isi catatan.
3. Sistem menolak bila penyetuju tidak independen atau sudah ada approval.
4. Approval tercatat pada `certification_decision_approvals`, `approved_by/approved_at` diperbarui, dan audit `certification_decision.approved` dibuat.

## Langkah 5 — Menetapkan Keputusan Final

1. Login sebagai pengambil keputusan yang ditugaskan pada status `under_review`.
2. Pilih status final `competent` atau `not_yet_competent`. Status `issued` tidak tersedia dan ditolak validasi.
3. Isi alasan keputusan minimal 10 karakter (dan tanggal efektif/kedaluwarsa bila relevan).
4. Simpan. Keputusan menjadi final dan tidak dapat diubah isinya atau dihapus.

> **Penting:** menetapkan `competent` tidak membuat sertifikat. Penerbitan tetap dilakukan modul Sprint 20 melalui query keputusan final aktif.

## Mengembalikan, Menunda, dan Membatalkan

- **Kembalikan** hanya untuk status `pending_review`/`under_review`; alasan wajib. Status menjadi `returned`.
- **Tunda** untuk status dalam proses; catat alasan; status menjadi `deferred`.
- **Batalkan** untuk status belum final; alasan wajib; status menjadi `cancelled` dan `is_current = false`.
- Keputusan final tidak dapat dikembalikan, ditunda, atau dibatalkan langsung.

## Koreksi Setelah Final

Bila keputusan final perlu diperbaiki, gunakan tombol **Koreksi** (permission `certification-decision.correct`). Sistem membuat versi draf baru dan menonaktifkan versi lama tanpa mengubah isinya. Lihat `certification-decision-correction-guide.md`.

## Cetak dan PDF

- Pratinjau: `GET /certification-decisions/{decision}/print`.
- PDF: `GET /certification-decisions/{decision}/pdf`.
- Keduanya memerlukan `certification-decision.print` dan tidak dapat diakses Asesi.
- Dokumen selalu berlabel `DRAFT INTERNAL` dan tidak mengklaim sebagai formulir resmi BNSP.

## Daftar Periksa Review

- [ ] Pendaftaran, skema, APL-01/APL-02, dokumen, pelaksanaan, hasil, dan rekomendasi telah sesuai.
- [ ] Rekomendasi asesor tidak dianggap otomatis sebagai keputusan.
- [ ] Pengambil keputusan independen dan ditugaskan.
- [ ] Approval independen tersedia bila diwajibkan.
- [ ] Alasan keputusan jelas dan dapat diaudit.
- [ ] Tidak ada ekspektasi sertifikat terbit pada Sprint 19.

## Pemecahan Masalah

| Gejala | Kemungkinan Penyebab | Tindakan |
| --- | --- | --- |
| Laporan tidak muncul di daftar layak | Ada pemeriksaan kelayakan gagal atau sudah ada keputusan aktif | Periksa rincian kelayakan melalui query/parameter `assessment_result_id`; selesaikan prasyarat atau batalkan keputusan aktif. |
| Tombol review tidak tersedia | Bukan pengambil keputusan yang ditugaskan atau tidak punya permission review | Cek penugasan, role, dan permission. |
| Penetapan final ditolak | Status belum `under_review`, bukan decider yang ditugaskan, atau persetujuan kedua belum ada | Mulai review, pastikan penugasan, atau minta approval independen. |
| Tidak dapat mengoreksi | Bukan keputusan final aktif atau sudah dikoreksi | Periksa `is_current`, `superseded_by_decision_id`, dan permission. |
| Asesi melihat 403 | Akses internal/PDF/lampiran memang dilarang untuk Asesi | Gunakan akun berwenang. |
