# Template PDF APL-02

## 1. Tujuan

Dokumen PDF APL-02 adalah cetak resmi **hasil asesmen mandiri Asesi** berdasarkan data yang sudah diajukan. PDF tidak dibuat dari data draf dan tidak berubah setelah pengajuan.

## 2. Ketersediaan

PDF hanya dapat diakses bila status formulir:

- `submitted`
- `under_review`
- `resubmitted`
- `accepted`
- `rejected`

Permintaan PDF untuk `draft` atau `revision` ditolak. Tombol cetak hanya muncul pada halaman yang relevan.

## 3. Sumber Data

`Apl02PdfService` memakai `apl02_forms.snapshot`. Snapshot dibuat sekali saat pengajuan dan berisi:

- identitas formulir dan versi;
- nomor pendaftaran, skema, kode skema, versi skema, Mitra, TUK;
- nama Asesi, NIK disamarkan, email;
- hierarki unit → elemen → KUK;
- jawaban K/BK beserta label;
- deskripsi bukti, referensi pengalaman, catatan Asesi;
- daftar nama file bukti (bukan file binary);
- teks dan versi pernyataan;
- waktu pengajuan.

Untuk formulir lama yang sudah final sebelum kolom snapshot ada, service menyusun fallback snapshot minimal tanpa mengubah data sumber.

## 4. Struktur Dokumen

1. **Header**
   - nama organisasi dari `config('sim_serti.organization')`;
   - subjudul sistem;
   - judul "FORMULIR ASESMEN MANDIRI" dan kode "APL-02".
2. **Metadata**
   - nomor formulir dan nomor pendaftaran;
   - nama dan NIK disamarkan;
   - skema dan versi skema/formulir;
   - Mitra dan TUK;
   - tanggal pengajuan dan tanggal cetak (WIB).
3. **Pernyataan batas**
   - menjelaskan bahwa K/BK adalah asesmen mandiri, bukan keputusan kompetensi final.
4. **Tabel per unit/elemen**
   - kolom KUK, kriteria, K/BK, keterangan bukti/pengalaman, dokumen pendukung.
5. **Pernyataan Asesi**
   - teks pernyataan;
   - waktu persetujuan dan nama Asesi;
   - versi pernyataan;
   - catatan bahwa ini bukan tanda tangan elektronik tersertifikasi.
6. **Blok tanda tangan**
   - Asesi;
   - Admin LSP.

## 5. Identitas LSP

- Hanya memakai nilai konfigurasi aplikasi.
- **Tidak** menambahkan logo, alamat, nomor lisensi, atau nomor telepon yang belum tersedia resmi.
- Placeholder harus dikonfirmasi ke LSP sebelum produksi.

## 6. Teknis

- Library: `dompdf/dompdf` (sudah dipakai APL-01).
- Ukuran: A4 portrait.
- Font: DejaVu Sans.
- Remote resource dimatikan (`isRemoteEnabled = false`).
- Nama file: nomor formulir yang disanitasi + `.pdf`.
- Respons: `application/pdf`, `inline`, `Cache-Control: private, no-store`, `nosniff`.

## 7. Batasan

- PDF tidak menyertakan isi biner dokumen bukti; hanya nama file pada snapshot.
- PDF tidak menetapkan hasil kompetensi.
- Perubahan data master setelah pengajuan tidak memengaruhi PDF karena snapshot bersifat tetap.
- Template resmi APL-02 LSP belum tersedia; struktur saat ini mengikuti kebutuhan Sprint 13 dan wajib disesuaikan bila LSP menerbitkan template resmi.
