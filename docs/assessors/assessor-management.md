# Panduan Manajemen Asesor

Modul Manajemen Asesor mengelola profil asesor, akun pengguna tertaut, kualifikasi/kompetensi, kewenangan skema, dokumen privat, status, dan audit aktivitas.

## 1. Prinsip Bisnis

1. Asesor boleh belum memiliki akun pengguna; bila ditautkan, satu akun hanya boleh terhubung ke satu asesor.
2. Nomor registrasi asesor wajib unik. NIK dan nomor sertifikat juga unik bila diisi.
3. Asesor dapat terikat pada satu mitra dan satu TUK; TUK harus milik mitra yang sama.
4. Status asesor hanya berubah melalui aksi transisi resmi, bukan melalui form edit.
5. Asesor dengan riwayat operasional tidak boleh dihapus/diarsipkan secara fisik.
6. Kewenangan skema yang dinonaktifkan tidak dihapus agar riwayat tetap telusur.
7. Semua perubahan penting dicatat pada `audit_logs` append-only.

## 2. Hak Akses

| Role | Kemampuan |
| --- | --- |
| Superadmin | Seluruh operasi termasuk pengarsipan asesor tanpa riwayat. |
| Admin LSP | Membuat, mengubah, status, kualifikasi, skema, dan dokumen. |
| Direktur | Melihat daftar dan detail. |
| Admin Mitra | Melihat asesor mitranya. |
| Admin TUK | Melihat asesor TUK-nya. |
| Asesor | Melihat profilnya sendiri. |
| Asesi | Tidak memiliki akses. |

## 3. Alur Kerja

1. Admin LSP membuka **Manajemen Asesor → Tambah Asesor**.
2. Isi identitas, kontak, alamat, relasi mitra/TUK, dan akun pengguna (opsional).
3. Isi nomor registrasi, nomor sertifikat, serta tanggal sertifikasi/kedaluwarsa.
4. Simpan. Sistem membuat audit `assessor.created`.
5. Lengkapi kualifikasi melalui tab **Kualifikasi**.
6. Berikan kewenangan skema melalui tab **Kewenangan Skema**.
7. Unggah dokumen melalui tab **Dokumen** (penyimpanan privat).
8. Ubah status melalui tab **Status** bila diperlukan, dengan alasan.
9. Pantau seluruh perubahan pada tab **Riwayat Perubahan**.

## 4. Route Utama

| Method | URI | Nama |
| --- | --- | --- |
| GET | `/assessors` | `assessors.index` |
| GET | `/assessors/create` | `assessors.create` |
| POST | `/assessors` | `assessors.store` |
| GET | `/assessors/{assessor}` | `assessors.show` |
| GET | `/assessors/{assessor}/edit` | `assessors.edit` |
| PUT | `/assessors/{assessor}` | `assessors.update` |
| DELETE | `/assessors/{assessor}` | `assessors.destroy` |
| PATCH | `/assessors/{assessor}/status` | `assessors.status` |
| GET/POST | `/assessors/{assessor}/qualifications` | `assessors.qualifications.*` |
| GET/POST | `/assessors/{assessor}/schemes` | `assessors.schemes.*` |
| GET/POST | `/assessors/{assessor}/documents` | `assessors.documents.*` |
| GET | `/assessors/{assessor}/activity` | `assessors.activity` |

## 5. Permission

- `assessors.view`
- `assessors.create`
- `assessors.update`
- `assessors.delete`
- `assessors.change_status`
- `assessors.manage_qualifications`
- `assessors.manage_schemes`
- `assessors.manage_documents`

## 6. Catatan Keamanan

- Controller selalu memanggil `Gate::authorize` dan policy memeriksa DataScope.
- ID kualifikasi/skema/dokumen dari URL diresolusi melalui relasi milik asesor untuk mencegah IDOR.
- Dokumen disimpan pada disk `local` dan hanya dapat diunduh melalui route terotorisasi.
- Status tidak dapat diubah lewat mass assignment form edit.
