# Manajemen Data Asesi (Master Asesi)

## Ringkasan

Sprint 11A menambahkan pengelolaan master data asesi pada `/admin/asesi` untuk Admin LSP/Superadmin (dan operasi ter-scope bagi Admin Mitra), serta portal profil pada `/asesi/profil` untuk Asesi. Implementasi memperluas tabel `applicants` dan model `App\Modules\ApplicantManagement\Models\Applicant`; seluruh logika baru berada di modul `App\Modules\Applicants`.

## Halaman Admin LSP

| Halaman | Route | Permission minimum | Isi |
| --- | --- | --- | --- |
| Daftar Asesi | `applicants.index` | `applicants.view` | Kolom nomor asesi, nama, NIK tersamar, kontak, pendidikan/pekerjaan, status profil, status aktif, aksi; pencarian; filter status profil, pendidikan, status pekerjaan, skema, Mitra, status aktif; urutan; paginasi |
| Tambah Asesi | `applicants.create`, `applicants.store` | `applicants.create` | Mode akun: tanpa akun (bila diizinkan konfigurasi), buat akun Asesi baru, atau tautkan akun yang sudah ada |
| Detail Asesi | `applicants.show` | `applicants.view` | 11 tab: Profil & Identitas, Kontak & Alamat, Pendidikan & Pekerjaan, Akun Tertaut, Verifikasi Profil, Perubahan Identitas, Riwayat Identitas, Dokumen, Riwayat Sertifikasi, Audit Log, Linimasa |
| Ubah Asesi | `applicants.edit`, `applicants.update` | `applicants.update` | Data non-sensitif dan identitas; perubahan identitas langsung membutuhkan `applicants.update_identity` dan tercatat di riwayat |
| Verifikasi Profil | `applicants.verify` | `applicants.verify` | Mengubah status profil menjadi `verified`, mengisi `profile_verified_at/by`, menghapus catatan revisi, mencatat audit |
| Kembalikan untuk Revisi | `applicants.reject-revision` | `applicants.reject_revision` | Wajib alasan; status menjadi `needs_revision` dan catatan tersimpan |
| Aktif/Nonaktif | `applicants.toggle-active` | `applicants.update` | Menonaktifkan mengubah status profil menjadi `inactive` |
| Impor CSV | `applicants.import.*` | `applicants.import` | Template, pratinjau, konfirmasi (lihat dokumen impor/ekspor) |
| Ekspor CSV | `applicants.export` | `applicants.export` | CSV tersaring, ter-scope, NIK tersamar, sel aman formula |
| Dokumen | `applicants.documents.*` | `applicants.manage_documents` | Unggah, arsipkan, verifikasi, unduh dokumen privat |

## Portal Asesi

| Halaman/Aksi | Route | Keterangan |
| --- | --- | --- |
| Lihat/ubah profil | `applicant.profile.edit`, `applicant.profile.update` | Hanya untuk Asesi pemilik akun; data sensitif yang diubah tidak langsung diterapkan melainkan dibuatkan permintaan perubahan identitas |
| Ajukan perubahan identitas | `applicant.profile.identity.store` | Hanya field identitas sensitif; duplikat pending ditolak |
| Unggah/arsipkan dokumen | `applicant.profile.documents.store`, `documents.archive` | Hanya dokumen milik Asesi sendiri |
| Unduh dokumen | `applicant.profile.documents.download` | Hanya dokumen milik sendiri |

## Status Profil

Enum `App\Enums\ApplicantProfileStatus`:

- `draft` — belum ada data yang cukup untuk dinilai.
- `incomplete` — data wajib belum lengkap.
- `complete` — data wajib lengkap, menunggu verifikasi Admin.
- `verified` — telah diverifikasi Admin LSP/Superadmin.
- `needs_revision` — dikembalikan Admin dengan catatan revisi.
- `inactive` — profil/akun dinonaktifkan.

Status profil terpisah dari status akun (`users.is_active`), status pendaftaran (`registrations.status`), dan status sertifikat. Perhitungan kelengkapan diambil dari field wajib di `Applicant::isProfileComplete()` (identitas, kontak/alamat, pendidikan). Perubahan data setelah `verified` atau `needs_revision` menurunkan status kembali melalui `ApplicantProfileStatusService::refresh()` kecuali dipertahankan oleh aturan status.

## Perubahan Data dan Integritas

- `Applicant::save()` membungkus pembuatan nomor + insert dalam satu transaksi database dengan retry untuk bentrok nomor otomatis.
- Nomor asesi tidak dapat diubah (`Applicant::updating` melempar `LogicException`) jika sudah dipakai pada pendaftaran, sertifikat, atau penjadwalan.
- Perubahan profil tidak mengubah snapshot data pada pendaftaran, keputusan sertifikasi, atau sertifikat.
- NIK ditampilkan tersamar pada daftar/riwayat/audit/ekspor menggunakan `ApplicantDataMapper::maskNik()`.
- Akun tertaut disinkronkan hanya untuk nama saat approval identitas dan telepon saat Asesi mengubah teleponnya sendiri.

## Batasan

- Pembuatan akun Asesi mengikuti alur pengguna yang ada (password wajib, role `asesi`); undangan email belum tersedia.
- Perubahan identitas tidak memiliki SLA/notifikasi email; persetujuan dilakukan manual oleh Admin LSP/Superadmin.
- Penghapusan permanen data asesi tidak disediakan; hanya penonaktifan.
