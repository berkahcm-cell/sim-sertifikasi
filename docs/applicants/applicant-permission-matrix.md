# Matriks Permission Master Asesi

## Katalog Permission Baru

Sprint 11A menambah 8 permission sehingga katalog `PermissionCatalog` berjumlah **174**. Total permission grup Asesi/Peserta (termasuk 3 permission lama) menjadi 11:

| Permission | Label |
| --- | --- |
| `applicants.view` | Melihat data asesi |
| `applicants.view_all` | Melihat seluruh data asesi dalam lingkup |
| `applicants.create` | Menambah data asesi |
| `applicants.update` | Mengubah data asesi |
| `applicants.update_identity` | Mengubah data identitas asesi secara langsung |
| `applicants.verify` | Memverifikasi profil asesi |
| `applicants.reject_revision` | Mengembalikan profil asesi untuk revisi |
| `applicants.manage_documents` | Mengelola dokumen asesi |
| `applicants.export` | Mengekspor data asesi |
| `applicants.import` | Mengimpor data asesi |
| `applicants.view_history` | Melihat riwayat perubahan dan sertifikasi asesi |

## Baseline Role

| Permission | SA | LSP | DIR | MIT | TUK | ASR | ASI |
| --- | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| `applicants.view` | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| `applicants.view_all` | ✓ | ✓ | ✓ | – | – | – | – |
| `applicants.create` | ✓ | ✓ | – | ✓ | – | – | – |
| `applicants.update` | ✓ | ✓ | – | ✓ | – | – | ✓ |
| `applicants.update_identity` | ✓ | ✓ | – | – | – | – | – |
| `applicants.verify` | ✓ | ✓ | – | – | – | – | – |
| `applicants.reject_revision` | ✓ | ✓ | – | – | – | – | – |
| `applicants.manage_documents` | ✓ | ✓ | – | ✓ | – | – | ✓ |
| `applicants.export` | ✓ | ✓ | ✓ | ✓ | – | – | – |
| `applicants.import` | ✓ | ✓ | – | – | – | – | – |
| `applicants.view_history` | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |

Jumlah permission per role setelah Sprint 11A: Superadmin 174, Admin LSP 145, Direktur 50, Admin Mitra 37, Admin TUK 33, Asesor 47, Asesi 31.

## Policy dan Scope

`App\Policies\ApplicantPolicy`:

| Ability | Aturan |
| --- | --- |
| `viewAny` | `applicants.view` |
| `view` | `applicants.view` + `DataScope::applicants()` |
| `create` | `applicants.create` + role Superadmin/Admin LSP/Admin Mitra |
| `update` | `applicants.update` + view scope |
| `updateIdentity` | `applicants.update_identity` + view scope + Superadmin/Admin LSP |
| `verify` | `applicants.verify` + view scope + Superadmin/Admin LSP |
| `rejectRevision` | `applicants.reject_revision` + view scope + Superadmin/Admin LSP |
| `manageDocuments` | `applicants.manage_documents` + view scope (portal Asesi) |
| `manageDocumentsAsAdmin` | `manageDocuments` + role Superadmin/Admin LSP/Admin Mitra |
| `export` | `applicants.export` |
| `import` | `applicants.import` + Superadmin/Admin LSP |
| `viewHistory` | `applicants.view_history` + view scope |
| `reviewIdentityChange` | `applicants.update_identity` + Superadmin/Admin LSP + scope asesi pemilik |
| `downloadDocument` | `view` scope |

`DataScope::applicants()`:

- Superadmin/Admin LSP/Direktur: seluruh data (LSP-wide).
- Admin Mitra: asesi yang memiliki pendaftaran pada `mitra_id` miliknya; tanpa `mitra_id` → query kosong.
- Admin TUK: asesi yang memiliki pendaftaran pada `tuk_id` miliknya; tanpa `tuk_id` → query kosong.
- Asesor: asesi dengan asesmen yang ditugaskan kepadanya atau jadwal dengan penugasan asesor tersebut.
- Asesi: hanya `applicants.user_id = auth()->id()`.
- Role lain: query kosong.

## Middleware dan Route

- Semua rute admin memakai `auth` + `permission:applicants.*` sesuai operasi.
- Rute portal memakai `auth`, `role:asesi`, dan permission `applicants.view/update/manage_documents`.
- Policy dipanggil di controller (`Gate::authorize`) untuk memastikan scope objek.
- Menu sidebar muncul berdasarkan permission, tetapi akses endpoint tetap ditegakkan server-side (bukan hanya menyembunyikan menu).
- `whereNumber` pada route binding dan pemeriksaan objek mencegah IDOR lintas asesi/dokumen/permintaan identitas.

## Catatan Least-Privilege

- Admin Mitra dapat membuat/mengubah data asesi yang terdaftar di Mitra-nya dan mengelola dokumen, tetapi tidak dapat memverifikasi, mengubah identitas secara langsung, mengimpor, atau melihat seluruh asesi.
- Admin TUK hanya baca dan riwayat untuk asesi pada TUK-nya.
- Asesor hanya baca dan riwayat untuk asesi yang ditugaskan.
- Asesi hanya data sendiri; perubahan identitas harus melalui permintaan.
- Ekspor hanya mengembalikan data yang lolos scope dan selalu menyamarkan NIK.
