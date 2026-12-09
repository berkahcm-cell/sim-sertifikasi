# Kualifikasi, Kewenangan Skema, dan Dokumen Asesor

## 1. Kualifikasi dan Kompetensi

Kualifikasi dicatat pada tabel `assessor_qualifications` dan dikelola dari tab **Kualifikasi**.

Field:

- jenis: `sertifikasi`, `lisensi`, `pelatihan`, `pendidikan`, `lainnya` (dapat diperluas lewat `config/sim_serti.php`);
- nama kualifikasi/kompetensi;
- nomor dokumen (unik per asesor);
- penerbit;
- tanggal terbit dan kedaluwarsa;
- status aktif;
- catatan.

Aturan:

- `expires_at` tidak boleh lebih awal dari `issued_at`;
- kualifikasi yang kedaluwarsa ditandai pada tampilan;
- perubahan dan penghapusan dicatat pada audit log;
- akses hanya melalui relasi milik asesor sehingga ID kualifikasi asesor lain tidak dapat dipakai (IDOR).

## 2. Kewenangan Skema

Kewenangan skema memakai pivot `assessor_schemes` dan dikelola dari tab **Kewenangan Skema**.

Field:

- skema sertifikasi;
- tanggal pemberian;
- tanggal berakhir;
- status aktif.

Aturan:

- satu asesor tidak boleh memiliki baris ganda untuk skema yang sama;
- `expires_at` tidak boleh lebih awal dari `assigned_at`;
- **menonaktifkan** kewenangan mengubah `is_active` menjadi `false` dan tidak menghapus baris, agar riwayat penugasan tetap telusur;
- skema nonaktif tetap ditampilkan dengan penanda pada pilihan.

## 3. Dokumen Privat

Dokumen memakai `file_attachments` dan disimpan pada disk `local`:

```
storage/app/private/assessors/{assessor_id}/documents/{random-name}
```

Jenis dokumen (`AssessorDocumentType`):

- Sertifikat Asesor;
- Dokumen Kualifikasi/Kompetensi;
- Dokumen Identitas;
- Curriculum Vitae;
- Dokumen Pendukung Lainnya.

Aturan:

- validasi ukuran dan MIME/ekstensi melalui `config/sim_serti.php` (`assessor_document_max_kb`, `assessor_document_mimes`);
- semua dokumen `is_private = true`;
- unduhan hanya melalui route terotorisasi dengan header `Cache-Control: private, no-store` dan `X-Content-Type-Options: nosniff`;
- verifikasi memakai status `pending`, `valid`, `invalid`, `needs_revision` beserta catatan;
- unggah, verifikasi, dan hapus dicatat pada audit log;
- menghapus dokumen juga menghapus berkas fisik dari disk privat.

## 4. Audit

| Aksi | Pemicu |
| --- | --- |
| `assessor.qualification_created` | Tambah kualifikasi. |
| `assessor.qualification_updated` | Ubah kualifikasi. |
| `assessor.qualification_deleted` | Hapus kualifikasi. |
| `assessor.scheme_authorized` | Beri kewenangan skema. |
| `assessor.scheme_updated` | Ubah kewenangan skema. |
| `assessor.scheme_deactivated` | Nonaktifkan kewenangan skema. |
| `assessor.document_uploaded` | Unggah dokumen. |
| `assessor.document_verified` | Verifikasi dokumen. |
| `assessor.document_deleted` | Hapus dokumen. |
