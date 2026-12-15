# Keterbatasan dan Tindak Lanjut

## Keterbatasan Sprint 17

1. **Keputusan kompetensi belum tersedia.** Sprint 17 tidak menetapkan
   kompeten/belum kompeten, tidak membuat rekomendasi asesor final, dan tidak
   menerbitkan sertifikat. Hasil kompetensi menjadi lingkup Sprint 18.
2. **Template resmi belum tersedia.** Pratinjau cetak memakai Blade internal
   berlabel DRAFT. Logo, alamat, nomor lisensi, dan formulir resmi LSP/BNSP
   belum diintegrasikan.
3. **PDF server-side belum dibuat.** Pengguna dapat mencetak/menyimpan sebagai
   PDF melalui browser, tetapi belum ada generator PDF resmi.
4. **Verifikasi runtime Docker belum dilakukan.** Docker CLI tidak tersedia pada
   lingkungan pengembangan; pengujian dilakukan dengan PHP 8.2/8.3 lokal dan
   PostgreSQL 16.
5. **Instrumen tipe berkas belum memiliki unggahan khusus.** Butir bertipe
   `file` saat ini diisi melalui mekanisme bukti asesmen, bukan unggahan per
   butir.
6. **Penilaian otomatis belum ada.** Skor/rating instrumen disimpan sebagai
   jawaban, tetapi belum dihitung menjadi nilai atau keputusan.
7. **Template cetak belum menampilkan bukti bergambar.** Bukti hanya diringkas
   berupa nomor dan judul untuk menjaga privasi berkas.

## Tindak lanjut Sprint 18

- Rekomendasi asesor dan keputusan kompetensi K/BK.
- Perhitungan hasil dari jawaban instrumen dan bukti.
- Validasi silang dengan MAPA 01/02.
- Tanda tangan elektronik dan pengesahan dokumen.
- Template PDF resmi dan nomor lisensi LSP.

## Catatan operasional

- Jalankan `php artisan migrate` pada database yang sudah terisi; jangan
  menggunakan `migrate:fresh` pada data produksi.
- Jalankan `php artisan db:seed --class=RbacSeeder` setelah migration agar
  permission baru terdaftar pada role.
- Pastikan `storage/app/private` dapat ditulis dan tidak diekspos oleh web
  server.
- Atur `ASSESSMENT_EVIDENCE_MAX_KB` dan `ASSESSMENT_EVIDENCE_MIMES` sesuai
  kebijakan LSP.
