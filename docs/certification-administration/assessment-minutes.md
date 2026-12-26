# Berita Acara Asesmen

Route `admin.assessment-admin.minutes.*` di bawah `/admin/administrasi-asesmen/berita-acara`. Akses daftar/detail/pratinjau memerlukan salah satu izin `minutes.create`, `minutes.review`, `minutes.finalize`, atau `minutes.print`. Aksi tulis tetap dipisah per izin:

| Aksi | Route | Izin |
| --- | --- | --- |
| Daftar | `GET /` | salah satu dari 4 izin |
| Form buat | `GET /buat` | `assessment-admin.minutes.create` |
| Simpan draf | `POST /` | `assessment-admin.minutes.create` |
| Detail | `GET /{minute}` | salah satu dari 4 izin |
| Pratinjau | `GET /{minute}/pratinjau` | salah satu dari 4 izin |
| Cetak HTML | `GET /{minute}/cetak` | `assessment-admin.minutes.print` |
| PDF | `GET /{minute}/pdf` | `assessment-admin.minutes.print` |
| DOCX | `GET /{minute}/docx` | `assessment-admin.minutes.print` |
| Review | `POST /{minute}/review` | `assessment-admin.minutes.review` |
| Finalisasi | `POST /{minute}/finalize` | `assessment-admin.minutes.finalize` |
| Revisi | `POST /{minute}/revisi` | `assessment-admin.minutes.finalize` |
| Arsip | `POST /{minute}/arsip` | `assessment-admin.minutes.finalize` |

Admin TUK hanya memiliki `create` dan `print`; review/finalisasi/revisi/arsip mengembalikan **403**. Asesor tidak memiliki izin modul berita acara sama sekali (403). Cetak HTML, PDF, dan DOCX memakai izin `print`; DOCX mengikuti aturan draf (tetap draf, tidak memfinalisasi).

## Alur Status

```text
draft -> reviewed -> final -> archived (arsip)
                     |
                     +-> revisi (draf baru versi+1, alasan wajib) -> reviewed -> final (versi lama superseded)
```

### Draf

- Dibuat dari data nyata jadwal, peserta, kehadiran, dan penugasan valid; disimpan sebagai snapshot pada `assessment_admin_minutes`.
- Menyimpan `summary`, `obstacles`, `special_notes`, `content_hash` SHA-256, penyusun, dan waktu.
- Registry dokumen berstatus `draft` tanpa nomor.
- Pratinjau dan cetak draf menampilkan `DRAFT`; **mencetak draf tidak memfinalisasi dan tidak memberi nomor** (`recordPrint(..., finalize: false)`).

### Review dan Finalisasi

- Review hanya untuk draf; mengisi `review_notes`, `reviewed_by`, `reviewed_at`, status `reviewed`, dan mencatat riwayat registry.
- Finalisasi hanya untuk status `reviewed` yang sudah direview. Sistem mengunci baris (`lockForUpdate`), membuat nomor berita acara melalui `DocumentNumberGenerator` (default `BA/KOM/{tahun}/{urutan}`), mengisi `finalized_by/at`, dan menandai registry `final`.

### Imutabilitas Final

- Setelah `final`, field isi tidak dapat diubah; model melempar `LogicException` bila field selain `is_current`, `archived_at`, `updated_by`, `updated_at` berubah.
- Penghapusan berita acara ditolak.
- Review ulang atau finalisasi ulang ditolak dengan error validasi.
- Pencetakan ulang hanya menambah counter cetak dan riwayat cetak; nomor tidak berubah.

### Revisi Beralasan

- Hanya dari berita acara final yang berlaku (`is_current`) dan belum diarsipkan.
- Alasan wajib minimal 5 karakter (`minutes_min_reason_length`).
- Revisi tidak boleh dibuat bila masih ada draf revisi yang belum difinalisasi.
- Revisi menyalin snapshot dan isi versi lama ke baris baru (`version + 1`, status `draft`, `revision_of_id`, `revision_reason`) serta membuat dokumen registry baru dengan riwayat `revision_created`.
- Versi lama tetap berlaku sampai revisi difinalisasi. Saat revisi difinalisasi: versi baru menjadi `final` dan `is_current=true`; versi lama `is_current=false` dan dokumen lamanya berstatus `superseded` dengan alasan tercatat.

### Arsip

- Hanya untuk berita acara final yang belum diarsipkan.
- Mengisi `archived_at`, `is_current=false`, dan status registry `archived`; isi tidak berubah. Arsip ulang ditolak.

## Tampilan

Halaman detail menampilkan identitas, status, versi, hash konten, snapshot kehadiran peserta, snapshot asesor, catatan pelaksanaan, rantai revisi, riwayat dokumen registry, dan riwayat cetak. Aksi yang tampil mengikuti izin pengguna. Pratinjau, cetak, PDF, dan DOCX memuat label `DOKUMEN INTERNAL LSP KOMSINDO`, status `DRAFT`/`FINAL`, nomor, versi, dan template aktif bila ada.
