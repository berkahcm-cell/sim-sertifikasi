# Versioning Skema Sertifikasi

Sprint 09 menerapkan versioning karena skema sertifikasi dapat direvisi dan riwayatnya harus tetap dapat ditelusuri. Implementasi memakai tabel `scheme_versions` sebagai snapshot imutabel; tabel `schemes` tetap menyimpan data versi aktif yang didenormalisasi untuk kebutuhan daftar dan pencarian.

## Prinsip

1. **Snapshot, bukan timpa.** Setiap versi disimpan sebagai baris baru berisi salinan data penting saat versi dibuat.
2. **Versi lama tetap ada.** Snapshot lama hanya ditandai `is_current = false` dan `superseded_at`, tidak dihapus.
3. **Tidak aktif otomatis.** Versi baru tidak mengaktifkan skema. Status kembali ke `draft` atau `menunggu_verifikasi` sesuai status asal.
4. **Alasan wajib.** Pembuatan versi baru memerlukan alasan perubahan.
5. **Audit.** Aksi dicatat sebagai `scheme.version_created` dengan versi lama, versi baru, status, alasan, aktor, dan waktu.
6. **Satu versi aktif per skema.** Unique `(scheme_id, version)` mencegah duplikasi label; service menonaktifkan versi aktif sebelumnya dalam transaksi database.

## Alur Pembuatan Versi

1. Pengguna membuka detail skema dan memilih tab **Versi**.
2. Pengguna mengisi versi baru, data skema, dan alasan perubahan.
3. Service mengunci baris skema (`lockForUpdate`).
4. Versi yang sedang aktif diubah menjadi `is_current = false` dan diisi `superseded_at`.
5. Snapshot baru dibuat dengan `is_current = true`, `created_by`, dan `change_reason`.
6. Data skema utama diperbarui ke snapshot baru.
7. Status diatur ulang:
   - dari `aktif`, `ditangguhkan`, `kedaluwarsa`, atau `nonaktif` → `menunggu_verifikasi`;
   - dari `draft` atau `perlu_perbaikan` → `draft`.
8. `published_at`, `verified_at`, dan `verified_by` dikosongkan; `is_active = false`.
9. Audit dicatat dan halaman detail dimuat ulang.

## Perlindungan Skema yang Sudah Dipakai

`Scheme::hasOperationalHistory()` memeriksa:

- pendaftaran (`registrations`),
- jadwal asesmen (`assessmentSchedules`),
- sertifikat (`certificates`).

Bila riwayat ada, perubahan field identitas melalui form edit ditolak. Perubahan harus melalui versi baru agar rekaman pendaftaran/asesmen lama tidak berubah.

Field yang dilindungi pada skema terpakai:

- `code`
- `name`
- `type`
- `description`
- `requirements`
- `document_number`
- `effective_from`
- `effective_until`
- `review_date`

Catatan internal (`notes`) tidak termasuk field identitas yang dilindungi.

## Integrasi dengan Pendaftaran dan Asesmen

Saat ini tabel `registrations`, `assessment_schedules`, dan `certificates` masih merujuk `schemes.id`. Sprint 09 **belum** menambahkan `scheme_version_id`.

Rancangan integrasi untuk sprint berikutnya:

1. Tambahkan `scheme_version_id` nullable dengan FK ke `scheme_versions.id`.
2. Saat pendaftaran dibuat, isi `scheme_version_id` dengan versi aktif skema.
3. Asesmen dan sertifikat mengikuti versi yang dipakai pendaftaran.
4. Tampilan riwayat menampilkan versi yang dirujuk, bukan hanya data skema terbaru.
5. Backfill data lama memakai versi yang paling mendekati, setelah dikonfirmasi LSP.

Sampai integrasi tersebut dilakukan, versi lama tetap tersimpan dan dapat diaudit, tetapi transaksi lama belum secara eksplisit menunjuk baris versi.

## Batasan

- Versi tidak dapat dihapus melalui UI.
- Penghapusan skema secara fisik hanya mungkin bila tidak ada riwayat dan dependensi; dalam praktiknya pengarsipan memakai soft delete sehingga versi tetap tersimpan.
- Perbandingan diff antarversi belum disediakan.
- Aturan retensi versi dan dokumen lama perlu disesuaikan dengan SOP arsip LSP.
