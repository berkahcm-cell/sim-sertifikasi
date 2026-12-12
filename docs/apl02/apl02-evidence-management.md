# Manajemen Bukti APL-02

## 1. Prinsip

- Bukti APL-02 adalah dokumen pendukung penilaian mandiri Asesi.
- Bukti **tidak wajib** untuk setiap KUK kecuali kebijakan LSP mengaktifkannya.
- Semua bukti disimpan pada **penyimpanan privat** dan hanya dapat diakses pengguna berwenang melalui route aplikasi.
- Bukti terkait langsung dengan satu jawaban/KUK melalui relasi polimorfik.

## 2. Penyimpanan

| Aspek | Nilai |
| --- | --- |
| Model | `App\Models\FileAttachment` |
| Relasi | `morphMany` dari `Apl02Answer` |
| Kategori | `apl02_evidence` |
| Disk | `local` (privat) |
| Folder | `apl02/{registration_id}/evidence` |
| Privat | `is_private = true` |
| Checksum | SHA-256 |
| Metadata | `apl02_form_id`, `performance_criteria_id` |

Tidak ada tabel bukti terpisah. Tidak ada URL publik langsung ke file.

## 3. Format dan Ukuran

Diatur di `config/sim_serti.php`:

```php
'apl02_evidence_max_kb' => (int) env('APL02_EVIDENCE_MAX_KB', 5120),
'apl02_evidence_mimes' => env('APL02_EVIDENCE_MIMES', 'pdf,jpg,jpeg,png,doc,docx'),
'apl02_evidence_required' => (bool) env('APL02_EVIDENCE_REQUIRED', false),
```

- Ukuran default maksimum: 5 MB.
- Format default: PDF, JPG, JPEG, PNG, DOC, DOCX.
- Validasi memakai aturan Laravel `file`, `max`, dan `mimes`, sehingga ekstensi dan MIME harus sesuai.
- File seperti `.exe` ditolak dan tidak tersimpan.

## 4. Kapan Boleh Mengunggah

| Status formulir | Unggah | Hapus/Ganti |
| --- | --- | --- |
| `draft` | Ya | Ya |
| `revision` | Ya | Ya |
| `submitted`, `under_review`, `resubmitted` | Tidak | Tidak |
| `accepted`, `rejected` | Tidak | Tidak |

Unggahan dilakukan per jawaban/KUK. Jawaban harus sudah tersimpan terlebih dahulu.

## 5. Otorisasi

Semua akses file melalui route:

- Asesi: `/asesi/pendaftaran/{registration}/apl02/bukti/{attachment}/pratinjau|unduh`
- Admin: `/apl02/{apl02Form}/bukti/{attachment}/pratinjau|unduh`

Kontrol:

1. `Apl02FormPolicy` memeriksa permission `apl02.view`/`apl02.download`.
2. `DataScope` membatasi formulir sesuai role dan relasi.
3. Controller memastikan lampiran benar-benar milik jawaban pada formulir tersebut; lampiran lintas formulir menghasilkan 404.
4. Respons memakai `Cache-Control: private, no-store` dan `X-Content-Type-Options: nosniff`.

## 6. Audit

- `apl02.evidence_uploaded`: mencatat ID lampiran, KUK, dan nama file.
- `apl02.evidence_deleted`: mencatat snapshot metadata sebelum file dihapus.

Audit tidak menyimpan isi dokumen.

## 7. Penggantian

Selama status `draft`/`revision`, Asesi dapat menghapus bukti lama lalu mengunggah pengganti. Bukti yang sudah terkunci setelah pengajuan tetap tersimpan sebagai bagian dari snapshot pengajuan (nama, MIME, ukuran).

## 8. Catatan Operasional

- Pastikan folder `storage/app/private` (atau lokasi disk `local`) ikut di-backup.
- Jangan memindahkan file secara manual tanpa memperbarui record `file_attachments`.
- Bila kebijakan LSP mewajibkan bukti per KUK, set `APL02_EVIDENCE_REQUIRED=true`; pengajuan akan menolak KUK tanpa lampiran.
- Konfirmasikan format/ukuran final kepada LSP sebelum produksi.
