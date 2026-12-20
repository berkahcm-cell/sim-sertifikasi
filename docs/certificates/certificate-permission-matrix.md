# Matriks Permission Sertifikat Digital

Katalog permission bertambah 14 permission baru pada grup `certificates.*`
sehingga grup ini berisi **17 permission** dan total katalog menjadi **214**.
Permission lama yang dipertahankan: `certificates.view`, `certificates.issue`,
`certificates.revoke`.

## Daftar permission

| Permission | Keterangan |
| --- | --- |
| `certificates.view` | Melihat daftar/detail sertifikat. |
| `certificates.issue` | Menerbitkan sertifikat (Superadmin/Admin LSP). |
| `certificates.revoke` | Mencabut sertifikat (Superadmin/Admin LSP). |
| `certificates.check-eligibility` | Memeriksa kelayakan penerbitan (Superadmin/Admin LSP). |
| `certificates.download` | Mengunduh PDF sertifikat. |
| `certificates.print` | Pratinjau cetak dari snapshot. |
| `certificates.export` | Ekspor CSV data sertifikat. |
| `certificates.view-history` | Melihat riwayat siklus hidup. |
| `certificates.view-verifications` | Melihat riwayat verifikasi publik. |
| `certificates.activate` | Aktivasi `issued -> active`. |
| `certificates.suspend` | Penangguhan `active -> suspended`. |
| `certificates.reactivate` | Aktivasi kembali `suspended -> active`. |
| `certificates.request-replacement` | Mengajukan permintaan penggantian. |
| `certificates.approve-replacement` | Menyetujui/menolak penggantian. |
| `certificates.manage-templates` | Mengelola template berversi. |
| `certificates.manage-settings` | Mengelola pengaturan organisasi (Superadmin). |
| `certificates.manage-numbering` | Mengelola penomoran dan reset (Superadmin). |

## Baseline role

| Role | Permission sertifikat | Scope data |
| --- | --- | --- |
| Superadmin | Seluruh 17 permission. | LSP-wide. |
| Admin LSP | 15 permission (seluruhnya kecuali `manage-settings` dan `manage-numbering`). | LSP-wide. |
| Direktur | `view`, `download`, `print`, `export`, `view-history`, `view-verifications`. | LSP-wide. |
| Admin Mitra | `view`, `download`, `print`. | Hanya sertifikat dengan `mitra_id` pendaftaran miliknya. |
| Admin TUK | `view`, `download`, `print`. | Hanya sertifikat dengan `tuk_id` pendaftaran miliknya. |
| Asesor | Tidak memiliki permission sertifikat. | Akses ditolak (403). |
| Asesi | `view`, `download`. | Hanya sertifikat miliknya sendiri (`applicant.user_id`). |

## Aturan policy

- `CertificatePolicy::view` mensyaratkan `certificates.view` dan sertifikat
  berada dalam `DataScope::certificates($user)`.
- Aksi siklus hidup (`issue`, `checkEligibility`, `activate`, `suspend`,
  `reactivate`, `revoke`, `requestReplacement`, `approveReplacement`)
  mensyaratkan permission terkait, scope akses, dan role `superadmin` atau
  `admin_lsp`.
- `manageSettings` dan `manageNumbering` hanya untuk role `superadmin` dengan
  permission masing-masing.
- `CertificateTemplatePolicy` mensyaratkan `certificates.manage-templates` dan
  role `superadmin` atau `admin_lsp`.
- Endpoint pengelolaan berada di middleware `auth` dan permission route;
  policy tetap menjadi lapisan otorisasi objek (anti-IDOR).
- `DataScope::certificates()` memberi akses luas untuk Superadmin/Admin LSP/
  Direktur, membatasi Admin Mitra pada `registration.mitra_id`, Admin TUK pada
  `registration.tuk_id`, Asesi pada pemilik `applicant.user_id`, dan menolak
  Asesor tanpa relasi penugasan.

## Ringkasan jumlah permission role

| Role | Jumlah permission |
| --- | ---: |
| `superadmin` | 214 |
| `admin_lsp` | 183 |
| `direktur` | 65 |
| `admin_mitra` | 47 |
| `admin_tuk` | 41 |
| `asesor` | 49 |
| `asesi` | 40 |
