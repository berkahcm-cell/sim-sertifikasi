# Hak Akses APL-01

## Permission

| Permission | Fungsi |
| --- | --- |
| `apl01.view` | Melihat formulir dan pratinjau dokumen sesuai scope |
| `apl01.create` | Membuat formulir untuk pendaftaran yang memenuhi syarat |
| `apl01.update` | Mengubah draf/revisi dan mengelola dokumen |
| `apl01.submit` | Mengajukan formulir |
| `apl01.verify` | Memverifikasi formulir |
| `apl01.request_revision` | Meminta revisi dengan catatan |
| `apl01.reject` | Menolak formulir dengan catatan |
| `apl01.download` | Mengunduh dokumen privat |
| `apl01.print` | Mencetak/mengunduh PDF formulir |
| `apl01.manage_requirements` | Mengelola persyaratan APL-01 per skema |

## Matriks Role

| Role | View | Create | Update | Submit | Verify/Revisi/Reject | Download/Print | Kelola Persyaratan |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Superadmin | Ya | Ya | Ya | Ya | Ya | Ya | Ya |
| Admin LSP | Ya | Ya | — | — | Ya | Ya | Ya |
| Admin Mitra | Ya | — | — | — | — | Ya | — |
| Admin TUK | Ya | — | — | — | — | Ya | — |
| Asesor | Ya (scope asesmen) | — | — | — | — | Ya | — |
| Direktur | Ya | — | — | — | — | Ya | — |
| Asesi | Ya (milik sendiri) | Ya | Ya | Ya | — | Ya | — |

Catatan: `Apl01FormPolicy::update()` hanya mengizinkan Asesi dan Superadmin. Admin LSP tidak mengubah isi formulir; Admin LSP memverifikasi atau meminta revisi.

## DataScope

`DataScope::apl01Forms()`:

- **LSP-wide** (Superadmin, Admin LSP, Direktur): seluruh formulir.
- **Admin Mitra**: hanya pendaftaran dengan `mitra_id` milik pengguna.
- **Admin TUK**: hanya pendaftaran dengan `tuk_id` milik pengguna.
- **Asesor**: hanya formulir pendaftaran yang terhubung dengan asesmen/jadwal asesor tersebut.
- **Asesi**: hanya formulir milik pendaftarannya.

## Kepemilikan dan IDOR

- Route Asesi memakai binding pendaftaran dan policy; Asesi lain mendapat `403`.
- Dokumen selalu dicari melalui relasi formulir (`$form->documents()->whereKey(...)`), sehingga ID dokumen milik formulir lain tidak dapat diakses.
- Admin tanpa scope Mitra/TUK tidak dapat membuka formulir di luar wilayahnya, termasuk melalui ID langsung.
- Asesor dan Direktur tidak memiliki izin mengubah atau memverifikasi.

## Prinsip Keamanan

- CSRF aktif pada seluruh form.
- Input divalidasi melalui FormRequest.
- File divalidasi MIME/ekstensi dan ukuran sebelum disimpan.
- Dokumen disimpan privat dan hanya disajikan melalui route berotorisasi.
- Audit mencatat aktor, aksi, entitas, perubahan status, dan metadata dokumen; NIK dimask pada nilai audit.
