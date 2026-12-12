# PDF dan Cetak APL-01

## Implementasi

- Library: `dompdf/dompdf` 3.1.6.
- Service: `App\Modules\Registration\Services\Apl01PdfService`.
- Template: `resources/views/apl01/pdf/form.blade.php`.
- Ukuran kertas: A4 potret, font DejaVu Sans.
- Remote resource dimatikan (`isRemoteEnabled = false`).

## Isi PDF

1. Identitas aplikasi/LSP dari konfigurasi.
2. Nomor formulir, nomor pendaftaran, versi, status, tanggal pengajuan, dan tanggal cetak.
3. Data pendaftaran: skema, Mitra, TUK, tujuan.
4. Data pribadi dan data pekerjaan.
5. Daftar dokumen aktif beserta versi.
6. Pernyataan, waktu persetujuan, dan versi pernyataan.
7. Kolom tanda tangan Asesi dan Admin LSP.

## Otorisasi

| Route | Permission | Catatan |
| --- | --- | --- |
| `apl01.my.pdf` | `apl01.print` + kepemilikan | Asesi mencetak formulir miliknya |
| `apl01.pdf` | `apl01.print` + DataScope | Admin sesuai wilayah |

Respons:

- `Content-Type: application/pdf`;
- `Content-Disposition: inline; filename="APL01-....pdf"`;
- `Cache-Control: private, no-store, max-age=0`;
- `X-Content-Type-Options: nosniff`.

## Data dan Versi

- PDF dirender dari data formulir (`data`, snapshot, statement) dan relasi pendaftaran, bukan dari profil yang dapat berubah.
- Nomor file dibersihkan dari karakter tidak aman.
- PDF dapat dicetak pada status yang diizinkan UI; verifikasi tidak mengubah isi formulir.

## Keterbatasan

- Logo, alamat, nomor lisensi, dan kop resmi LSP belum tersedia; tidak difabrikasi.
- PDF bukan dokumen bertanda tangan elektronik tersertifikasi. Persetujuan hanya dicatat melalui waktu, versi, dan pengguna.
- Template resmi LSP perlu dikonfirmasi sebelum produksi.
