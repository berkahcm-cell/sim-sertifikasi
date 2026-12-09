# Panduan Manajemen TUK

Modul Manajemen TUK mengelola profil Tempat Uji Kompetensi (TUK), relasi dengan mitra, fasilitas, dokumen privat, status verifikasi, dan audit aktivitas.

## 1. Prinsip Bisnis

1. Setiap TUK terhubung dengan tepat satu mitra.
2. Setiap mitra maksimal memiliki satu TUK.
3. `tuks.mitra_id` memiliki foreign key dan unique constraint pada PostgreSQL.
4. Mitra boleh belum memiliki TUK.
5. TUK baru selalu berstatus `draft`; tidak ada aktivasi otomatis.
6. `mitra_id` tidak dapat diubah setelah TUK dibuat.
7. TUK dengan riwayat operasional tidak boleh dihapus fisik.
8. Perubahan status tidak menghapus data historis.
9. Semua perubahan penting dicatat pada `audit_logs`.

## 2. Hak Akses

| Role | Kemampuan |
| --- | --- |
| Superadmin | Seluruh operasi TUK, termasuk hapus fisik bila tidak ada riwayat. |
| Admin LSP | Membuat, mengubah, memverifikasi, mengaktifkan, menangguhkan, mengelola fasilitas/dokumen. |
| Direktur | Melihat daftar dan detail TUK. |
| Admin Mitra | Melihat TUK milik mitranya saja. |
| Admin TUK | Melihat dan mengubah TUK miliknya, mengelola fasilitas/dokumen; tidak dapat memverifikasi atau mengubah status. |
| Asesor | Melihat TUK yang terkait jadwal/penugasan sah. |
| Asesi | Melihat TUK yang terkait pendaftaran/jadwal miliknya. |

Pembatasan diterapkan pada tiga lapis:

1. Middleware route (`permission:tuks.*`).
2. `TukPolicy` dan `Gate::authorize` di controller.
3. `DataScope::tuks()` pada query daftar/detail.

## 3. Alur Penggunaan

### 3.1 Membuat TUK

1. Buka **Manajemen TUK → Tambah TUK**.
2. Pilih mitra yang belum memiliki TUK.
3. Isi nama, jenis, alamat, kontak, penanggung jawab, kapasitas, dan masa berlaku.
4. Kosongkan kode bila ingin dibuat otomatis.
5. Simpan. TUK tersimpan sebagai `draft` dan tercatat pada audit log.
6. Lengkapi fasilitas dan dokumen.
7. Ajukan verifikasi melalui tab **Status & Verifikasi**.

### 3.2 Mengubah Profil

- Admin LSP/Superadmin dapat mengubah seluruh field profil.
- Admin TUK dapat mengubah profil TUK miliknya.
- Relasi mitra ditampilkan read-only saat edit dan tidak pernah diproses dari input.

### 3.3 Melihat Detail

Halaman detail memuat:

- identitas dan mitra induk;
- alamat dan kontak;
- penanggung jawab;
- status dan riwayat verifikasi;
- fasilitas;
- dokumen;
- ringkasan jadwal asesmen;
- riwayat aktivitas.

Jika belum ada jadwal, ditampilkan empty state.

### 3.4 Fasilitas

Lihat [Manajemen Fasilitas dan Dokumen](tuk-facility-and-document-management.md).

### 3.5 Dokumen

Dokumen disimpan privat. Unduhan hanya melalui route terotorisasi. Lihat dokumen terkait.

### 3.6 Status

Lihat [Alur Status TUK](tuk-status-workflow.md).

## 4. Pencarian dan Filter

Daftar TUK mendukung:

- pencarian nama, kode, email, PIC, atau nama mitra;
- filter status, jenis TUK, dan mitra;
- sorting tervalidasi: `name`, `code`, `status`, `valid_until`, `created_at`;
- arah `asc`/`desc`;
- pagination 15 baris.

Semua parameter divalidasi server-side. Nilai sorting di luar daftar putih ditolak.

## 5. Audit Log

Aksi yang dicatat:

| Action | Keterangan |
| --- | --- |
| `tuk.created` | TUK dibuat. |
| `tuk.updated` | Profil diperbarui. |
| `tuk.status_changed` | Status berubah beserta alasan. |
| `tuk.facility_created` | Fasilitas ditambahkan. |
| `tuk.facility_updated` | Fasilitas diperbarui. |
| `tuk.facility_deleted` | Fasilitas dihapus. |
| `tuk.document_uploaded` | Dokumen diunggah. |
| `tuk.document_verified` | Dokumen diverifikasi. |
| `tuk.document_deleted` | Dokumen dihapus. |

Audit log bersifat append-only dan tidak menyimpan password, token, atau isi dokumen.

## 6. Keamanan

- Semua route memerlukan autentikasi dan permission.
- Policy memeriksa kepemilikan/penugasan, bukan hanya ID dari URL.
- ID fasilitas/dokumen selalu diambil melalui relasi TUK, sehingga percobaan lintas TUK menghasilkan 404/403.
- Dokumen memakai private disk, path acak, validasi MIME/ekstensi/ukuran.
- Tidak ada URL storage publik untuk dokumen.
- Perubahan status memakai transisi tervalidasi dan alasan wajib bila diperlukan.
- Hapus fisik dibatasi Superadmin dan diblokir jika ada riwayat operasional.

## 7. Batasan Sprint 07

- Penjadwalan asesmen lengkap belum dibangun; hanya relasi baca untuk ringkasan.
- Verifikasi TUK terintegrasi pada tab status halaman detail.
- Belum ada ekspor/laporan khusus TUK.
- Verifikasi Docker belum dilakukan karena Docker CLI tidak tersedia pada mesin pengembangan.
