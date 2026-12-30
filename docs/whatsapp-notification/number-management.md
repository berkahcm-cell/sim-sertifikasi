# Manajemen Nomor WhatsApp

## 1. Sumber Nomor

Tidak ada tabel nomor khusus WhatsApp. Nomor diambil dari kolom resmi yang sudah ada:

| Pihak | Sumber | Catatan |
| --- | --- | --- |
| Admin LSP / Superadmin (pengirim) | `users.phone` | Nomor pada profil akun pengguna |
| Asesor (pengirim) | `assessors.phone` | Nomor pada profil Asesor di database melalui relasi `User::assessor()`; bukan input bebas saat mengirim |
| Asesi (penerima) | `applicants.whatsapp`, fallback `applicants.phone` | Jika `whatsapp` kosong/tidak valid, sistem mencoba `phone`; jika keduanya tidak valid, notifikasi ditolak |

Nomor Asesor **tidak pernah** diambil dari `users.phone` atau input manual pada form pengiriman. Superadmin menggunakan `users.phone` karena dikirim melalui jalur Admin LSP.

## 2. Normalisasi (`PhoneNumberService::normalize`)

Urutan proses:

1. `null`, string kosong, atau spasi saja → `null`.
2. Hanya karakter `0-9`, `+`, spasi, `(`, `)`, `.`, dan `-` yang diterima. Huruf atau karakter lain → `null` (tidak dibersihkan diam-diam).
3. Hapus pemisah non-digit.
4. Awalan `00` (format internasional lama) dihapus sehingga `0062...` diproses seperti `62...`.
5. Awalan `0` diganti `62` (`0812...` → `62812...`).
6. Awalan `8` (nomor seluler Indonesia tanpa `0`) ditambah `62` (`812...` → `62812...`).
7. Jika hasil diawali `62`, harus cocok `^628[0-9]{6,12}$` (nomor Indonesia seluler 10–16 digit setelah `62`). Selain itu ditolak.
8. Nomor internasional lain harus cocok E.164 `^[1-9][0-9]{7,14}$` (8–15 digit, tidak diawali `0`).

Nilai yang disimpan pada kolom snapshot dan `users.phone`/`assessors.phone` setelah pengaturan adalah digit ternormalisasi **tanpa tanda `+`**, misalnya `6281234567890`.

Contoh:

| Input | Hasil |
| --- | --- |
| `0812-3456-7890` | `6281234567890` |
| `+62 812 3456 7890` | `6281234567890` |
| `(62) 812.3456.7890` | `6281234567890` |
| `81234567890` | `6281234567890` |
| `+1 (415) 555-2671` | `14155552671` |
| `abc`, `0812abc7890`, `0812`, `+62 123`, `621234567890` | `null` |

`isValid()` mengembalikan `true` bila hasil normalisasi tidak `null`. `isValidNormalized()` memastikan nilai sudah berupa digit tanpa `+` dan sama dengan hasil normalisasinya (dipakai sebelum membentuk URL `wa.me`).

## 3. Pengaturan Nomor Pengirim

Menu **Pengaturan Nomor Pengirim** (`whatsapp.sender.edit`) tersedia untuk Superadmin, Admin LSP, dan Asesor dengan permission `whatsapp.view`.

- Pengguna hanya mengubah nomornya sendiri.
- Admin LSP/Superadmin: nilai disimpan ke `users.phone`.
- Asesor: nilai disimpan ke `assessors.phone` pada profil Asesor yang tertaut ke akun. Jika akun Asesor belum memiliki profil `Assessor`, pembaruan ditolak dengan pesan validasi.
- Nomor disimpan dalam bentuk ternormalisasi.
- Perubahan dicatat pada `audit_logs` action `whatsapp.sender_phone.update` dengan nomor **disamarkan** (`phone_masked`), bukan nomor penuh.
- Halaman menampilkan daftar nomor pengirim Admin LSP/Superadmin (khusus pengguna dengan role tersebut) beserta status validitasnya.

## 4. Penolakan Nomor Tidak Valid

Saat menyiapkan notifikasi:

- Nomor pengirim kosong/tidak valid → validasi gagal dengan error `sender_phone` dan panduan ke halaman pengaturan nomor.
- Nomor penerima kosong/tidak valid → validasi gagal dengan error `recipient_phone`.
- Tautan `https://wa.me` tidak pernah dibentuk dari nomor yang tidak lolos `isValidNormalized()`.

## 5. Batas Penting Click-to-Chat

Nomor pengirim yang tercatat di aplikasi adalah **identitas/jejak audit** pada snapshot, bukan nomor yang dipaksa oleh tautan `wa.me`. WhatsApp Click-to-Chat membuka aplikasi/web dengan nomor tujuan dan pesan terisi; nomor pengirim yang benar-benar mengirim ditentukan oleh akun/perangkat yang dipakai pengirim saat menekan tombol kirim di WhatsApp.
