# Verifikasi Administrasi Pendaftaran

Panduan ini menjelaskan gerbang verifikasi administrasi pendaftaran pada Sprint 14.

## Tujuan

Admin LSP memeriksa kelengkapan administrasi sebelum pendaftaran dilanjutkan ke penjadwalan asesmen. Hasil verifikasi administrasi **bukan** keputusan kompetensi.

## Checklist

| Komponen | Lengkap bila |
| --- | --- |
| Identitas Asesi | Profil Asesi memenuhi seluruh field wajib. |
| Formulir APL-01 | Formulir ada dan berstatus `verified`. |
| Formulir APL-02 | Formulir ada dan berstatus `accepted` (diterima administratif). |
| Dokumen Persyaratan | Semua persyaratan wajib memiliki dokumen aktif berstatus `valid`. |
| Kesesuaian Skema dan TUK | Skema aktif/terpublikasi, Mitra aktif, TUK aktif, dan TUK milik Mitra pendaftaran. |

Status item:

- `pass` - lengkap.
- `pending` - masih menunggu proses (misalnya APL-01/APL-02 masih dalam peninjauan, dokumen belum diverifikasi).
- `fail` - belum memenuhi syarat (misalnya dokumen belum diunggah, ditolak, atau data tidak lengkap).

## Keputusan

Endpoint: `PATCH /pendaftaran/{registration}/administrasi`
Nama route: `registrations.administration`
Permission: `registrations.verify` (Admin LSP/Superadmin).

| Keputusan | Status akhir | Catatan |
| --- | --- | --- |
| `approve` | `verified` | Hanya jika seluruh checklist `pass`. |
| `revision` | `revision` | Catatan wajib. |
| `reject` | `rejected` | Catatan wajib. |

Aturan:

- Keputusan hanya tersedia saat pendaftaran berstatus `submitted` atau `under_review`.
- Persetujuan yang checklist-nya belum lengkap ditolak dengan daftar komponen penghambat.
- Keputusan memakai `RegistrationService::transition`, sehingga validasi transisi, riwayat status, notifikasi, dan audit tetap konsisten.
- Audit tambahan `registration.administrative_verification` menyimpan keputusan dan snapshot status checklist.
- Opsi `Terverifikasi` pada form status generik disembunyikan; persetujuan dilakukan melalui panel **Keputusan Administrasi**.

## Alur

1. Asesi mengirim pendaftaran.
2. Admin LSP membuka detail pendaftaran dan melihat checklist.
3. Admin memverifikasi dokumen per berkas dan memproses APL-01/APL-02 sesuai alur masing-masing.
4. Setelah seluruh checklist lengkap, Admin memilih **Setujui Kelengkapan Administrasi**.
5. Bila belum lengkap, Admin memilih **Kembalikan untuk Perbaikan** atau **Tolak Pendaftaran** dengan catatan.
6. Asesi menerima notifikasi dan dapat memperbaiki sesuai status.

## Batasan

- Verifikasi administrasi tidak menghasilkan keputusan kompeten/belum kompeten.
- Verifikasi administrasi tidak membuat jadwal, penugasan asesor, hasil asesmen, atau sertifikat.
- Tahap penjadwalan dibangun pada sprint berikutnya dan harus memeriksa status administrasi yang sudah terverifikasi.

## Pengujian

`tests/Feature/Registration/AdministrativeVerificationTest.php` mencakup tampilan checklist, penolakan persetujuan saat belum lengkap, persetujuan saat lengkap, validasi dokumen, validasi skema/TUK, revisi/penolakan dengan catatan, pembatasan status, dan otorisasi role.
