# Pratinjau dan Cetak

## Status implementasi

Pratinjau cetak tersedia melalui route:

```text
GET /assessment-executions/{execution}/print
```

Halaman ini merender Blade internal dan dapat dicetak melalui dialog browser
(`window.print()`). Akses memakai policy `viewExecution`.

## Label DRAFT

Template resmi LSP/BNSP, logo, alamat, dan nomor lisensi belum tersedia pada
saat Sprint 17. Karena itu keluaran cetak:

- diberi label **DRAFT**,
- menyebut bahwa dokumen adalah dokumen internal, bukan formulir resmi,
- mencatat versi template `internal-draft` pada metadata riwayat,
- **bukan** pengganti dokumen sertifikasi resmi.

## Isi dokumen

1. Identitas pelaksanaan: nomor, tanggal cetak, asesi, pendaftaran, skema,
   versi skema, TUK, tanggal asesmen, status dokumentasi.
2. Rencana asesmen.
3. Instrumen beserta jawaban (atau “Belum diisi”).
4. Rekap unit kompetensi dan KUK beserta status pendokumentasian.
5. Daftar bukti asesmen.
6. Catatan observasi.
7. Catatan pelaksanaan.

## PDF

PDF resmi belum dihasilkan karena pustaka/template resmi belum tersedia.
Browser dapat menyimpan hasil cetak sebagai PDF melalui dialog cetak. Bila
infrastruktur PDF resmi ditambahkan pada sprint berikutnya, template DRAFT ini
dapat dijadikan dasar dengan tetap memisahkan dokumen internal dari dokumen
resmi.

## Audit cetak

Setiap pembukaan pratinjau menulis riwayat `printed` dengan metadata template dan
versi. Ini memudahkan penelusuran siapa mencetak dan kapan.
