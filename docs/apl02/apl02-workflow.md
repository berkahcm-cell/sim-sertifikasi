# Alur Kerja APL-02

## 1. Diagram Status

```
draft ──ajukan──> submitted ──tinjau──> under_review
                     │                       │
                     ├──minta revisi──> revision ──ajukan ulang──> resubmitted
                     ├──terima──────────────────────────────────────> accepted
                     └──tolak───────────────────────────────────────> rejected

revision ──ajukan ulang──> resubmitted ──tinjau──> under_review / accepted / rejected
```

Transisi resmi:

| Dari | Ke |
| --- | --- |
| `draft` | `submitted` |
| `submitted` | `under_review`, `revision`, `accepted`, `rejected` |
| `under_review` | `revision`, `accepted`, `rejected` |
| `revision` | `resubmitted` |
| `resubmitted` | `under_review`, `revision`, `accepted`, `rejected` |
| `accepted` | — |
| `rejected` | — |

Transisi lain ditolak dengan pesan validasi.

## 2. Status dan Makna

| Status | Label | Dapat diubah Asesi | Makna |
| --- | --- | --- | --- |
| `draft` | Draf | Ya | Formulir masih diisi |
| `submitted` | Diajukan | Tidak | Menunggu pemeriksaan |
| `under_review` | Dalam Peninjauan | Tidak | Sedang diperiksa Admin LSP |
| `revision` | Perlu Revisi | Ya | Asesi wajib memperbaiki |
| `resubmitted` | Diajukan Ulang | Tidak | Menunggu pemeriksaan ulang |
| `accepted` | Diterima Administratif | Tidak | Kelengkapan formulir diterima |
| `rejected` | Ditolak | Tidak | Formulir ditolak secara administratif |

**Penting:** `accepted` bukan penetapan Kompeten. Keputusan kompetensi hanya dibuat melalui modul asesmen oleh pihak berwenang.

## 3. Alur Asesi

1. Buka pendaftaran yang APL-01-nya sudah `verified`.
2. Buat formulir APL-02 (nomor dibuat otomatis).
3. Isi K/BK, deskripsi bukti, referensi pengalaman, dan catatan untuk setiap KUK.
4. Unggah bukti bila diperlukan (opsional kecuali dikonfigurasi wajib).
5. Simpan draf kapan saja; progres tersimpan per KUK.
6. Buka pratinjau untuk memeriksa hasil.
7. Setujui pernyataan dan ajukan.
8. Setelah diajukan, jawaban terkunci.
9. Bila Admin LSP meminta revisi, perbaiki lalu ajukan ulang.

## 4. Alur Admin LSP

1. Buka `/apl02` dan gunakan filter/pencarian.
2. Periksa detail formulir, jawaban, bukti, dan progres.
3. Pilih transisi yang tersedia:
   - **Dalam Peninjauan** saat mulai memeriksa;
   - **Perlu Revisi** dengan catatan wajib;
   - **Diterima Administratif** bila lengkap;
   - **Ditolak** dengan alasan wajib.
4. Setiap transisi dicatat pada audit log dan dikirim sebagai notifikasi ke Asesi.

Admin LSP tidak dapat mengubah jawaban Asesi dan tidak dapat menetapkan hasil kompetensi.

## 5. Penguncian

- `draft` dan `revision` adalah satu-satunya status yang dapat diubah Asesi.
- Setelah `submitted`, `under_review`, `resubmitted`, `accepted`, atau `rejected`, endpoint simpan jawaban dan unggah/hapus bukti ditolak.
- Formulir final tidak memiliki transisi lanjutan.

## 6. Notifikasi

Notifikasi database dibuat saat:

- formulir diajukan (`apl02.submitted`);
- masuk peninjauan (`apl02.under_review`);
- diminta revisi (`apl02.revision`);
- diajukan ulang (`apl02.resubmitted`);
- diterima (`apl02.accepted`);
- ditolak (`apl02.rejected`).

Catatan revisi/penolakan disertakan pada pesan notifikasi.

## 7. Audit

Seluruh perubahan penting dicatat melalui `AuditLogService`:

- pembuatan formulir;
- penyimpanan draf/revisi;
- pengajuan/pengajuan ulang;
- perubahan status;
- unggah/hapus bukti.

Audit tidak menyimpan NIK lengkap; hanya nilai yang diperlukan.
