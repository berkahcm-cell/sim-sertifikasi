# Matriks Hak Akses APL-02

## 1. Permission

| Permission | Label | Fungsi |
| --- | --- | --- |
| `apl02.view` | Melihat formulir APL-02 | Membuka daftar/detail dan bukti (pratinjau) |
| `apl02.create` | Membuat formulir APL-02 | Membuat formulir dari pendaftaran |
| `apl02.update` | Mengubah jawaban APL-02 | Simpan draf, unggah/hapus bukti |
| `apl02.submit` | Mengajukan formulir APL-02 | Mengajukan/pengajuan ulang |
| `apl02.review` | Memeriksa formulir APL-02 | Mulai peninjauan |
| `apl02.request_revision` | Meminta revisi APL-02 | Transisi ke `revision` |
| `apl02.accept` | Menerima kelengkapan administratif | Transisi ke `accepted` |
| `apl02.reject` | Menolak formulir APL-02 | Transisi ke `rejected` |
| `apl02.download` | Mengunduh bukti APL-02 | Unduh lampiran |
| `apl02.print` | Mencetak formulir APL-02 | PDF |

## 2. Matriks Role

| Role | view | create | update | submit | review | request_revision | accept | reject | download | print |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Superadmin | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Admin LSP | ✓ | — | — | — | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| Direktur | ✓ | — | — | — | — | — | — | — | ✓ | ✓ |
| Admin Mitra | ✓ | — | — | — | — | — | — | — | ✓ | ✓ |
| Admin TUK | ✓ | — | — | — | — | — | — | — | ✓ | ✓ |
| Asesor | ✓ | — | — | — | — | — | — | — | ✓ | ✓ |
| Asesi | ✓ | ✓ | ✓ | ✓ | — | — | — | — | ✓ | ✓ |

Catatan:

- Permission saja tidak cukup. `Apl02FormPolicy` juga memeriksa `DataScope`, status formulir, dan role.
- `create`, `update`, dan `submit` hanya untuk Asesi (dan Superadmin); Admin LSP tidak dapat mengisi jawaban.
- `review`, `request_revision`, `accept`, dan `reject` hanya untuk Admin LSP dan Superadmin.
- Admin Mitra/TUK, Direktur, dan Asesor hanya baca-saja.

## 3. Data Scope

| Role | Cakupan |
| --- | --- |
| Superadmin | Semua formulir |
| Admin LSP | Semua formulir |
| Admin Mitra | Formulir yang pendaftarannya memiliki `mitra_id` milik user |
| Admin TUK | Formulir yang pendaftarannya memiliki `tuk_id` milik user |
| Asesor | Formulir yang pendaftarannya memiliki asesmen dengan `assessor_id` user atau penugasan jadwal terkait |
| Asesi | Formulir yang pendaftarannya milik applicant dengan `user_id` user |
| Role lain | Ditolak |

`DataScope::apl02Forms()` menjadi sumber tunggal pembatasan. Query yang menampilkan data APL-02 harus dimulai dari scope ini.

## 4. Aturan Kepemilikan dan Status

- Formulir hanya dapat diubah bila status `draft` atau `revision`.
- Setelah pengajuan, `update`/`submit`/unggah bukti ditolak oleh policy dan service.
- Lampiran hanya dapat diakses melalui formulir induk yang lolos policy.
- Lampiran yang bukan milik jawaban pada formulir tersebut menghasilkan 404.
- Transisi status divalidasi dua lapis: `TransitionApl02Request` (nilai target) dan `Apl02Status::canTransitionTo()` (alur).

## 5. Pengujian

`tests/Feature/Apl02/Apl02FormTest.php` memverifikasi:

- matriks permission tiap role;
- penolakan Admin Mitra melakukan transisi LSP;
- isolasi Admin Mitra/TUK pada daftar monitoring;
- penolakan akses/IDOR antar-Asesi;
- otorisasi pratinjau/unduh bukti dan larangan lintas formulir;
- penguncian setelah pengajuan.
