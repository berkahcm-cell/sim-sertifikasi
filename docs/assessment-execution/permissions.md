# Hak Akses Pelaksanaan Asesmen

## Permission baru

### `assessment-execution`

| Permission | Kegunaan |
| --- | --- |
| `assessment-execution.view` | Melihat daftar pelaksanaan |
| `assessment-execution.view-assigned` | Melihat pelaksanaan sesuai penugasan |
| `assessment-execution.view-all` | Melihat seluruh pelaksanaan |
| `assessment-execution.start` | Memulai pelaksanaan |
| `assessment-execution.update` | Memperbarui pelaksanaan |
| `assessment-execution.submit` | Menyerahkan dokumentasi |
| `assessment-execution.review-documentation` | Menerima dokumentasi secara administratif |
| `assessment-execution.return-documentation` | Mengembalikan dokumentasi |
| `assessment-execution.view-history` | Melihat riwayat pelaksanaan |

### `assessment-instrument`

`assessment-instrument.view`, `assessment-instrument.manage`,
`assessment-instrument.fill`.

### `assessment-evidence`

`assessment-evidence.view`, `assessment-evidence.create`,
`assessment-evidence.update`, `assessment-evidence.download`,
`assessment-evidence.verify`.

### `assessment-observation`

`assessment-observation.view`, `assessment-observation.create`,
`assessment-observation.update`.

## Matriks role

| Aksi | Superadmin | Admin LSP | Direktur | Admin Mitra | Admin TUK | Asesor | Asesi |
| --- | :-: | :-: | :-: | :-: | :-: | :-: | :-: |
| Lihat pelaksanaan | ✓ | ✓ (semua) | ✓ (scope) | ✓ (mitra) | ✓ (TUK) | ✓ (ditugaskan) | – |
| Mulai pelaksanaan | ✓ | – | – | – | – | ✓ | – |
| Ubah catatan/instrumen | ✓ | – | – | – | – | ✓ | – |
| Serahkan dokumentasi | ✓ | – | – | – | – | ✓ | – |
| Terima administratif | ✓ | ✓ | – | – | – | – | – |
| Kembalikan dokumentasi | ✓ | ✓ | – | – | – | – | – |
| Kelola master instrumen | ✓ | ✓ | – | – | – | – | – |
| Isi instrumen | ✓ | – | – | – | – | ✓ | – |
| Tambah/ubah bukti | ✓ | – | – | – | – | ✓ | – |
| Unduh bukti | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | – |
| Verifikasi bukti | ✓ | ✓ | – | – | – | – | – |
| Catat/ubah observasi | ✓ | – | – | – | – | ✓ | – |
| Lihat riwayat | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | – |

Catatan:

- Admin LSP **tidak** boleh memulai pelaksanaan, mengubah catatan asesor, atau
  mengisi instrumen. Peran tersebut khusus asesor yang ditugaskan.
- Superadmin memiliki seluruh permission, tetapi aksi tulis asesor tetap
  melewati policy `isAssignedAssessor()`.
- Asesi tidak memiliki permission pelaksanaan; akses asesi dibatasi pada
  dokumen miliknya di modul lain.

## Policy

`AssessmentPolicy` menambahkan ability:

`viewExecution`, `startExecution`, `updateExecution`, `submitDocumentation`,
`reviewDocumentation`, `returnDocumentation`, `viewHistory`, `viewInstrument`,
`fillInstrument`, `createEvidence`, `updateEvidence`, `viewEvidence`,
`downloadEvidence`, `verifyEvidence`, `createObservation`,
`updateObservation`, `viewObservation`.

`AssessmentInstrumentPolicy` mengatur `viewAny`, `view`, `create`, `update`,
dan `manage` untuk master instrumen.

## Middleware route

Setiap route memakai kombinasi `auth`, `role:asesor`, dan `permission:*`.
Pemeriksaan policy tetap dijalankan di controller untuk mencegah URL tampering
(IDOR), termasuk pencocokan parameter anak (`executionInstrument`, `criterion`,
`observation`, `evidence`) dengan pelaksanaan induknya.

## Menu

- Admin LSP, Direktur, Admin Mitra, Admin TUK: **Pelaksanaan Asesmen**.
- Asesor: **Pelaksanaan Asesmen Saya**.
- Master instrumen ditautkan dari halaman pelaksanaan sesuai permission.
