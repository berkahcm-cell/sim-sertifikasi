# Panduan Rekomendasi Asesor

## Tujuan

Rekomendasi asesor adalah kesimpulan profesional asesor atas seluruh hasil penilaian KUK, bukti, dan ketentuan skema. Rekomendasi ini **bukan** keputusan sertifikasi final.

## Prasyarat

Sebelum mengajukan rekomendasi:

1. Asesor ditugaskan pada pelaksanaan asesmen (penugasan Sprint 16/17).
2. Seluruh KUK telah dinilai K atau BK.
3. Setiap KUK yang dinilai sudah memiliki justifikasi.
4. Bukti asesmen relevan sudah dikaitkan atau diringkas pada KUK terkait.
5. Ringkasan hasil asesmen sudah disusun.
6. Rekomendasi dan justifikasi profesional sudah diisi.

## Isian Form Rekomendasi

| Field | Wajib | Aturan |
| --- | --- | --- |
| Rekomendasi | Ya | `competent` (Kompeten) atau `not_yet_competent` (Belum Kompeten). |
| Ringkasan hasil asesmen (`summary`) | Ya | 20–5000 karakter. |
| Justifikasi profesional (`justification`) | Ya | 20–5000 karakter; disimpan pada `recommendation_notes`. |
| Catatan khusus (`special_notes`) | Tidak | Maksimal 5000 karakter; disimpan pada header laporan. |
| Konfirmasi pengajuan | Opsional di server | Modal/konfirmasi JavaScript sebelum submit. |

Rekomendasi harus mempertimbangkan:

- Ringkasan seluruh hasil KUK.
- KUK yang bernilai Belum Kompeten beserta alasan/bukti pendukung.
- Referensi bukti asesmen.
- Ketentuan skema sertifikasi dan SOP LSP.
- Identitas asesor penanggung jawab (ditampilkan dari `lead_assessor_id`).

## Konsistensi Rekomendasi

Dengan konfigurasi default (`assessment_result_require_consistent_recommendation = true`):

- **Kompeten** tidak dapat diajukan jika masih ada KUK **Belum Kompeten**.
- **Belum Kompeten** tidak dapat diajukan jika seluruh KUK **Kompeten**.

Sistem tidak pernah menetapkan rekomendasi secara otomatis dari persentase KUK.

## Setelah Pengajuan

- Status berubah menjadi `submitted` (pertama kali) atau `resubmitted` (setelah pengembalian).
- `submitted_at` diisi waktu pengajuan.
- Laporan dikunci: asesor tidak dapat mengubah detail KUK, bukti, atau rekomendasi sampai reviewer mengembalikan laporan.
- Histori `submitted`/`resubmitted` mencatat status, rekomendasi, ringkasan, justifikasi, catatan khusus, versi, kelengkapan, dan snapshot seluruh detail KUK.
- Audit log mencatat event `assessment_result.submitted` atau `assessment_result.resubmitted`.

## Jika Laporan Dikembalikan

1. Reviewer memberikan alasan pengembalian; status menjadi `returned`.
2. Asesor membuka kembali laporan dan memperbaiki sesuai alasan.
3. Asesor mengajukan ulang.
4. Versi laporan bertambah (`version_number` + 1); versi sebelumnya tetap tersimpan di histori.

## Yang Tidak Terjadi Setelah Pengajuan

- Tidak ada keputusan sertifikasi otomatis.
- Tidak ada sertifikat yang diterbitkan.
- Tidak ada perubahan data Sprint 19 (`certification_decisions`, `certificates`) kecuali dibuat oleh modul Sprint 19 pada tahap berikutnya.
- Rekomendasi `reviewed` oleh admin bukan keputusan final kompetensi.
