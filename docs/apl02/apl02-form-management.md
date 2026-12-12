# Manajemen Formulir APL-02

APL-02 adalah **Formulir Asesmen Mandiri**. Formulir ini menampung penilaian Asesi terhadap KUK pada skema yang didaftarkan. APL-02 **bukan** keputusan kompetensi final.

## 1. Prasyarat Pembuatan

Formulir hanya dapat dibuat bila seluruh kondisi berikut terpenuhi:

1. Pendaftaran sudah memiliki `registration_number`.
2. Status pendaftaran bukan `draft`, `withdrawn`, atau `rejected`.
3. Pendaftaran memiliki APL-01 dengan status `verified`.
4. Pendaftaran belum memiliki APL-02 (satu formulir per pendaftaran).

Pelanggaran kondisi di atas menghasilkan pesan validasi dan tidak membuat record.

## 2. Nomor Formulir

- Format default: `APL02/{org}/{year}/{sequence}`, contoh `APL02/KOM/2026/000001`.
- Format diatur di `config/sim_serti.php` melalui `apl02_number`.
- Token yang didukung: `{prefix}`, `{org}`, `{year}`, `{month}`, `{day}`, `{sequence}`; `{sequence}` wajib berada di akhir.
- Nomor dibuat sekali saat formulir dibuat dan **tidak berubah** saat draf disimpan/diperbarui.
- Generator memakai transaksi, advisory lock PostgreSQL per-prefix, dan retry unique constraint.

## 3. Header Read-Only

Halaman formulir menampilkan data yang berasal dari pendaftaran dan tidak dapat diubah dari APL-02:

- nomor formulir APL-02;
- nomor pendaftaran;
- nama Asesi;
- NIK yang disamarkan;
- nama dan kode skema;
- versi skema;
- Mitra dan TUK;
- tanggal pengisian;
- versi formulir dan versi pernyataan.

## 4. Struktur Formulir

Formulir mengikuti hierarki database:

```
Skema
└── Unit Kompetensi
    └── Elemen
        └── KUK (Performance Criterion)
            └── Jawaban Asesi
```

Setiap jawaban menyimpan:

- `self_assessment`: `K` atau `BK`;
- `evidence_description`: deskripsi/keterangan bukti;
- `experience_reference`: referensi pengalaman kerja;
- `applicant_notes`: catatan Asesi;
- lampiran bukti pada `FileAttachment` (opsional).

## 5. Penyimpanan Draf

- Draf dapat disimpan sebagian, per unit/KUK, tanpa harus lengkap.
- Setiap baris jawaban divalidasi agar KUK benar-benar milik skema pendaftaran.
- `updateOrCreate` mencegah jawaban ganda untuk KUK yang sama.
- Nilai kosong dinormalisasi menjadi `null`.
- Setelah pengajuan, jawaban terkunci sampai Admin LSP meminta revisi resmi.
- Bila validasi gagal, isian sebelumnya tetap ditampilkan kembali melalui `old()` dan data tersimpan tidak dihapus.

## 6. Daftar dan Detail untuk Asesi

- `/asesi/apl02` menampilkan nomor formulir, skema, status, progres KUK, waktu pembaruan, dan aksi lanjut/buka.
- `/asesi/pendaftaran/{registration}/apl02` menampilkan informasi formulir, catatan revisi, progres per unit, daftar KUK belum lengkap, dan tombol tindakan.
- Jika belum ada formulir, halaman menampilkan tombol **Buat Formulir APL-02** dengan penjelasan prasyarat.

## 7. Monitoring Admin LSP

`/apl02` menyediakan:

- pencarian nomor formulir, nomor pendaftaran, atau nama Asesi;
- filter status, skema, Mitra, TUK, dan rentang tanggal pengajuan;
- daftar formulir dengan status dan waktu pengajuan;
- halaman detail berisi seluruh jawaban, bukti, progres, riwayat audit, dan form transisi status.

Admin LSP hanya memeriksa **kelengkapan administratif**. Modul ini tidak memiliki field atau aksi untuk menetapkan Kompeten/Belum Kompeten.

## 8. Batasan

- Asesi tidak dapat mengakses formulir milik Asesi lain (policy + `DataScope`).
- Admin Mitra/TUK hanya melihat formulir dalam lingkupnya.
- Asesor hanya melihat formulir yang terhubung dengan penugasannya.
- Direktur bersifat baca-saja.
- Formulir final (`accepted`/`rejected`) tidak memiliki transisi lanjutan.
