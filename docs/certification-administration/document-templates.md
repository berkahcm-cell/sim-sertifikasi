# Template Dokumen

Route `admin.assessment-admin.templates.*` dan `admin.assessment-admin.numbering.*` hanya untuk pemegang `assessment-admin.templates.manage` (Superadmin/Admin LSP). Role lain mendapat **403**.

## 7 Jenis Template

`TemplateType`:

1. `attendance` — Daftar Hadir
2. `assignment_letter` — Surat Tugas
3. `minutes` — Berita Acara
4. `assessment_form` — Formulir Asesmen
5. `assessment_result` — Hasil Asesmen
6. `assessor_recommendation` — Rekomendasi Asesor
7. `certification_decision` — Keputusan Sertifikasi

Dokumen persiapan tidak memiliki jenis template khusus dan memakai layout internal bawaan.

## Fitur

| Fitur | Route |
| --- | --- |
| Daftar + filter `type`, `active` | `GET /template` |
| Form buat | `GET /template/buat` |
| Simpan | `POST /template` |
| Form ubah | `GET /template/{template}/ubah` |
| Perbarui | `PUT /template/{template}` |
| Unggah logo | `POST /template/{template}/logo` |
| Aktifkan | `POST /template/{template}/aktifkan` |
| Nonaktifkan | `POST /template/{template}/nonaktifkan` |
| Pratinjau | `GET /template/{template}/pratinjau` |

Field yang didukung: kode unik (2-30 karakter alfanumerik/`_`/`-`), nama, jenis, versi, orientasi kertas A4 (`portrait`/`landscape`), status aktif, header/kop (judul, subjudul/alamat, teks kop, header HTML sebagai teks polos), footer, dan hingga 4 kolom penandatangan (`label`, `name`, `title`). Template tidak memalsukan tanda tangan; nama dapat dikosongkan untuk diisi manual.

## Aktivasi dan Versi

- Hanya satu template aktif per jenis dokumen. Mengaktifkan template menonaktifkan template aktif lain sejenis secara otomatis; menyimpan template aktif juga menonaktifkan pesaing.
- Memperbarui template tanpa menyertakan `version` otomatis menaikkan versi (`version + 1`).
- Kode duplikat dan jenis/orientasi tidak valid ditolak dengan error validasi.
- Template tidak pernah dihapus melalui endpoint; cukup dinonaktifkan.

## Logo

- Unggahan hanya JPG/PNG (maksimal 2048 KB, dapat dikonfigurasi via `assessment_admin.template_mimes` dan `template_max_kb`).
- File disimpan privat di disk `local` pada `assessment-admin/templates/{template_id}/`.
- Logo pengganti akan menghapus file lama; unggahan tidak valid tidak mengubah logo yang ada.
- Logo dibaca sebagai data URI saat mencetak; bila tidak ada logo template, sistem memakai `assessment_admin.logo_path` bila tersedia atau mencetak tanpa logo.

## Pratinjau dan Pencetakan

- Pratinjau template (`admin.assessment-admin.templates.preview`) menampilkan contoh blok identitas dan tabel dengan orientasi/ukuran A4, header/kop, footer, logo, penandatangan, nomor, dan label internal, berstatus `DRAFT`.
- Dokumen nyata memakai template aktif sesuai jenisnya; badge menampilkan `Template: {kode} v{versi}` atau `Template bawaan internal`.
- Pratinjau/dokumen selalu memuat `DOKUMEN INTERNAL LSP KOMSINDO`, tidak mengklaim format resmi BNSP, dan PDF/DOCX memakai orientasi template.
- Ekspor DOCX memakai data yang sama dengan HTML/PDF: kop/header, subjudul, logo tertanam, footer, penandatangan, orientasi lanskap, serta footer Word berisi `Halaman {PAGE} dari {NUMPAGES}` dan label internal.
