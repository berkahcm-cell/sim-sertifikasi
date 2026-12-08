# Panduan Manajemen Mitra

Dokumen ini menjelaskan penggunaan dan aturan modul Manajemen Mitra SIM-SERTI KOMSINDO (Sprint 06).

## 1. Tujuan

Modul ini memungkinkan administrator LSP mengelola identitas lembaga mitra, legalitas, kerja sama, dokumen, TUK, akun Admin Mitra, dan riwayat aktivitas. Admin Mitra hanya dapat melihat profil mitranya sendiri.

## 2. Hak Akses

| Role | Hak |
| --- | --- |
| Superadmin | Seluruh operasi mitra, termasuk penghapusan fisik bila tidak ada riwayat. |
| Admin LSP | Lihat, tambah, ubah, aktivasi, tangguhkan, arsipkan/nonaktifkan, kelola dokumen, kelola akun Admin Mitra, buat TUK pertama. |
| Direktur | Melihat daftar dan detail mitra. |
| Admin Mitra | Melihat daftar (hanya mitra sendiri), detail, dokumen, dan riwayat mitra sendiri. Tidak dapat mengubah data, status, dokumen, atau akun. |
| Admin TUK / Asesor / Asesi | Tidak memiliki akses manajemen mitra. |

Semua pembatasan ditegakkan di backend melalui middleware `permission`, `MitraPolicy`, dan `DataScope`, bukan hanya menyembunyikan tombol.

## 3. Alur Kerja

1. **Buat mitra** — mitra selalu tersimpan sebagai `draft`.
2. **Lengkapi data** — identitas lembaga, alamat, kontak/PIC, pimpinan, legalitas, dan periode kerja sama.
3. **Unggah dokumen** — legalitas, permohonan kerja sama, MOU, penetapan, atau dokumen pendukung.
4. **Ajukan verifikasi** — `draft` → `menunggu_verifikasi`.
5. **Verifikasi** — `menunggu_verifikasi` → `aktif` atau `ditolak`.
6. **Kelola operasional** — mitra `aktif` dapat ditangguhkan atau dinonaktifkan.
7. **Hubungkan TUK** — satu mitra maksimal satu TUK; mitra boleh ada tanpa TUK.
8. **Buat akun Admin Mitra** — akun terhubung ke mitra dan menerima tautan reset password.

## 4. Daftar Mitra

Fitur daftar:

- Pencarian nama, kode, email, nomor legalitas, dan PIC.
- Filter status dan jenis lembaga.
- Sorting pada kolom kode, nama, status, akhir kerja sama, dan tanggal dibuat.
- Pagination 15 baris dengan query string yang dipertahankan.
- Badge status dan indikator TUK.
- Aksi detail, edit, dan dokumen sesuai permission.
- Empty state bila tidak ada data atau filter tidak cocok.

## 5. Form Mitra

Field wajib: **nama mitra**. Field lain opsional, tetapi disarankan lengkap untuk verifikasi.

Validasi utama:

- Kode mitra unik; jika kosong dibuat otomatis.
- Email dan email PIC harus valid.
- Telepon hanya menerima angka, `+`, `-`, `()`, spasi, dan titik dengan panjang wajar.
- Kode pos numerik maksimal 10 digit.
- Tanggal akhir kerja sama tidak boleh lebih awal dari tanggal mulai.
- Website harus URL valid.
- Jenis lembaga harus salah satu nilai yang dikonfigurasi.

## 6. Detail Mitra

Tab detail:

1. **Profil Lembaga** — identitas, alamat, kontak/PIC, pimpinan, legalitas.
2. **Kerja Sama & TUK** — status, tanggal kerja sama, catatan, perubahan status, dan TUK terkait.
3. **Dokumen** — maksimal 5 dokumen terbaru dan tautan ke halaman dokumen.
4. **Akun Admin Mitra** — daftar akun terhubung.
5. **Ringkasan Peserta** — jumlah peserta, pendaftaran, dan sertifikat mitra tersebut.
6. **Riwayat Perubahan** — maksimal 10 aktivitas audit terbaru.

Status kerja sama tidak disimpulkan dari tanggal. Perubahan status hanya melalui aksi resmi dan transisi yang diizinkan.

## 7. Perubahan Status

Lihat [Alur Status Mitra](mitra-status-workflow.md) untuk diagram dan aturan lengkap.

Ringkasan:

- `draft` → `menunggu_verifikasi`
- `menunggu_verifikasi` → `aktif` / `ditolak`
- `aktif` → `ditangguhkan` / `nonaktif`
- `ditangguhkan` → `aktif` / `nonaktif`
- `ditolak` → `draft`
- `nonaktif` bersifat final pada alur saat ini

Alasan wajib untuk `ditangguhkan`, `ditolak`, dan `nonaktif`. Transisi lain ditolak dengan pesan validasi.

## 8. Dokumen Mitra

- Halaman dokumen: `/mitras/{mitra}/documents`.
- Format yang diterima: PDF, JPG, JPEG, PNG, DOC, DOCX.
- Ukuran maksimum default 5 MB (`MITRA_DOCUMENT_MAX_KB`).
- File disimpan privat di `storage/app/private/mitras/{id}/documents`.
- Unduhan hanya melalui route terotorisasi; URL storage privat tidak pernah ditampilkan.
- Admin LSP dapat mengunggah, memverifikasi, dan menghapus dokumen.
- Admin Mitra dapat mengunduh dokumen milik mitranya, tetapi tidak dapat mengelola.
- Setiap unggah, verifikasi, dan penghapusan dicatat pada audit log.

## 9. Akun Admin Mitra

- Halaman: `/mitras/{mitra}/admin-users`.
- Hanya pemegang `mitras.manage_admin_users` dan Policy mitra terkait yang dapat mengakses.
- Akun baru dibuat dengan password acak; password tidak ditampilkan.
- Role `admin_mitra` diberikan melalui RBAC.
- `mitra_id` berasal dari URL dan divalidasi Policy; tidak dapat diubah dari form.
- Tautan reset password dapat dikirim ulang.
- Akun dapat diaktifkan/dinonaktifkan; status akun nonaktif tidak dapat login.

## 10. Relasi TUK

- Satu mitra maksimal satu TUK.
- Satu TUK hanya dimiliki satu mitra (`tuks.mitra_id` unik).
- Jika mitra belum memiliki TUK, halaman detail menampilkan “TUK belum terdaftar”.
- Pengguna dengan `mitras.update` dan `tuks.create` dapat membuat TUK pertama langsung dari detail mitra.
- Upaya membuat TUK kedua ditolak oleh service dan constraint database.
- Modul TUK lengkap akan tersedia pada Sprint 07.

## 11. Data dan Riwayat

- Menonaktifkan atau menangguhkan mitra tidak menghapus pendaftaran, asesmen, sertifikat, TUK, atau akun.
- Penghapusan fisik dicegah bila mitra memiliki TUK, user, asesor, atau pendaftaran.
- Audit log mencatat pembuatan, perubahan, perubahan status, unggah/verifikasi/hapus dokumen, pembuatan akun Admin Mitra, dan pembuatan TUK.
- `is_active` disinkronkan dari status: hanya `aktif` yang bernilai `true`.

## 12. Batasan dan Catatan Operasional

- Email reset password memerlukan SMTP produksi. Pada `MAIL_MAILER=log`, tautan hanya tercatat di log.
- Admin Mitra bersifat view-only untuk profil mitranya pada Sprint 06.
- Penghapusan fisik tidak tersedia di UI.
- Jangan menjalankan `migrate:fresh` pada database berisi data.
