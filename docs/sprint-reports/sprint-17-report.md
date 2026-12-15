# Laporan Sprint 17 - Pelaksanaan Asesmen dan Instrumen

**Tanggal:** 15 Desember 2026
**Versi aplikasi:** `1.0.0-sprint17`
**Status:** Selesai dan lulus pengujian PostgreSQL.

## 1. Tujuan Sprint

Membangun modul pelaksanaan asesmen di atas penjadwalan dan penugasan asesor
Sprint 15–16, meliputi:

- pencatatan pelaksanaan asesmen dari jadwal dan pendaftaran terverifikasi;
- master instrumen per skema/versi dengan bagian dan butir;
- snapshot instrumen agar dokumen berjalan tidak berubah saat master diubah;
- pengisian instrumen, catatan KUK, rencana asesmen, bukti, dan observasi;
- penyimpanan bukti privat;
- alur penyerahan, penguncian, pengembalian untuk perbaikan, dan penyerahan ulang;
- RBAC, data scoping, perlindungan IDOR, audit trail, dan notifikasi;
- pratinjau cetak internal.

Sprint ini **tidak** menetapkan keputusan kompeten/belum kompeten, tidak membuat
rekomendasi asesor final, dan tidak menerbitkan sertifikat. Hal tersebut menjadi
ruang lingkup Sprint 18.

## 2. Temuan Audit Sprint 16

| Area | Temuan | Tindakan |
| --- | --- | --- |
| Tabel pelaksanaan | `assessments` sudah ada sejak Sprint 02. | Diperluas secara aditif; tidak membuat `assessment_executions`. |
| Instrumen | `assessment_instruments` baru menyimpan metadata dasar. | Ditambah versi, status, jenis, masa berlaku, bagian, dan butir. |
| Bukti | `assessment_evidences` sudah ada tetapi belum mendukung KUK, jenis, dan verifikasi. | Diperluas secara aditif dengan constraint konten/berkas. |
| Snapshot | Belum ada mekanisme pembekuan instrumen. | `instrument_snapshot` dan `item_snapshot` JSONB. |
| Riwayat | Belum ada jejak pelaksanaan. | Tabel `assessment_execution_histories`. |
| Keputusan | Belum ada hasil kompetensi. | Sengaja ditunda ke Sprint 18. |

## 3. Implementasi

### 3.1 Database

12 migration baru (`2026_12_16_000001`–`000012`):

1. `add_execution_fields_to_assessments_table`
2. `add_instrument_management_fields_to_assessment_instruments_table`
3. `create_assessment_instrument_sections_table`
4. `create_assessment_instrument_items_table`
5. `create_assessment_execution_assessors_table`
6. `create_assessment_execution_instruments_table`
7. `create_assessment_instrument_responses_table`
8. `create_assessment_execution_criteria_table`
9. `add_evidence_fields_to_assessment_evidences_table`
10. `create_assessment_execution_plans_table`
11. `create_assessment_observations_table`
12. `create_assessment_execution_histories_table`

Seluruh migration bersifat aditif. Database terisi tidak dijalankan dengan
`migrate:fresh`.

### 3.2 Backend

- `AssessmentExecutionService` — `ensureFor()`, mulai, rencana, pengisian
  instrumen, KUK, catatan, penyerahan, penerimaan, dan pengembalian.
- `ExecutionPrerequisiteService` — APL-01, APL-02, pendaftaran, asesi, dan
  kesiapan penugasan asesor.
- `InstrumentSnapshotService` — pemilihan instrumen dan pembekuan snapshot.
- `AssessmentInstrumentService` — CRUD master instrumen, struktur, dan arsip.
- `AssessmentEvidenceService` — bukti privat, checksum, verifikasi, dan unduhan.
- `AssessmentObservationService` — observasi berversi.
- `DocumentationCompletenessService` — kelengkapan dokumentasi (bukan
  persentase kompetensi).
- `ExecutionNumberGenerator` — nomor `EKS-YYYYMMDD-NNNN` dan
  `BKT-YYYYMMDD-NNNN`.
- `ExecutionHistoryRecorder` dan `AssessmentExecutionNotificationService` —
  riwayat dan notifikasi dengan deduplikasi `event_key`.

### 3.3 Otorisasi

- Permission baru: `assessment-execution.*`, `assessment-instrument.*`,
  `assessment-evidence.*`, `assessment-observation.*`.
- `AssessmentPolicy` mendapat ability pelaksanaan; `AssessmentInstrumentPolicy`
  mengatur master instrumen.
- `DataScope::assessments()` membatasi data per role.
- Route memakai `auth`, `role:asesor`, dan `permission:*`; controller memeriksa
  kepemilikan objek anak untuk mencegah IDOR.
- Asesi tidak memiliki akses pelaksanaan.

### 3.4 UI

**Admin LSP dan role baca**

- Daftar pelaksanaan dengan statistik, filter status, dokumentasi, skema, dan
  tanggal.
- Detail pelaksanaan 12 tab: ringkasan, asesi, pendaftaran, APL-01, APL-02,
  rencana, instrumen, KUK, bukti, observasi, catatan, dan riwayat.
- Pemeriksaan dokumentasi: terima administratif atau kembalikan dengan alasan.

**Asesor**

- **Pelaksanaan Asesmen Saya** dengan statistik dan filter.
- Mulai pelaksanaan, isi rencana/instrumen/KUK/bukti/observasi/catatan, lalu
  serahkan dokumentasi.
- Pratinjau cetak DRAFT.

**Master instrumen**

- Daftar, detail, form bagian/butir dinamis, opsi jawaban, dan arsip.

## 4. Pengujian

File baru: `tests/Feature/AssessmentExecution/AssessmentExecutionTest.php`.
Seluruh pengujian memakai PostgreSQL, `RefreshDatabase`, seeder RBAC, dan
`Storage::fake('local')`.

Skenario yang diuji:

1. Asesor hanya melihat pelaksanaan yang ditugaskan.
2. Asesor tidak dapat membuka pelaksanaan asesor lain.
3. Asesor dapat membuka profil asesi pada pelaksanaan yang ditugaskan.
4. Pelaksanaan tidak dapat dimulai tanpa prasyarat.
5. Instrumen mengikuti skema dan versi skema.
6. Snapshot instrumen tidak berubah saat master diubah.
7. Asesor dapat menyimpan instrumen sebagai draf.
8. Asesor dapat menambahkan bukti privat.
9. Bukti dapat ditautkan ke KUK.
10. Bukti privat tidak dapat diunduh tanpa otorisasi.
11. Asesor dapat membuat catatan observasi.
12. Pembaruan observasi tercatat pada riwayat.
13. Penyerahan ditolak bila dokumentasi belum lengkap.
14. Dokumentasi yang telah diserahkan terkunci.
15. Dokumentasi dapat dikembalikan untuk perbaikan.
16. Revisi setelah pengembalian tercatat pada riwayat.
17. Aksi Admin LSP dibatasi permission.
18. Admin Mitra tidak dapat mengakses mitra lain.
19. Admin TUK tidak dapat mengakses TUK lain.
20. Hasil kompetensi tidak diisi otomatis setelah penyerahan.
21. Nomor pelaksanaan unik per catatan.
22. `ensureFor()` idempoten dalam transaksi.
23. Duplikasi pelaksanaan untuk jadwal+pendaftaran yang sama ditolak database.
24. Endpoint tidak membocorkan data pelaksanaan lain.
25. Admin LSP dapat membuat dan mengarsipkan instrumen.
26. Opsi instrumen menolak payload script.
27. Asesi tidak dapat mengakses pengelolaan pelaksanaan.

Hasil:

```text
Tests: 27 passed (65 assertions) — suite terarah AssessmentExecution
Duration: 66.99s
```
```text
Tests: 369 passed (2186 assertions) — seluruh suite regresi PostgreSQL
Duration: 979.90s
```

Pemeriksaan tambahan:

- `vendor/bin/pint --dirty`: berhasil.
- `php artisan view:cache`: seluruh template Blade berhasil dikompilasi.
- `php artisan migrate`: 12 migration berhasil pada database pengembangan.
- `php artisan route:list`: route pelaksanaan, instrumen, bukti, dan observasi
  terdaftar.

## 5. Keputusan Teknis

| Keputusan | Alasan |
| --- | --- |
| Memperluas `assessments` | Menghindari tabel pelaksanaan duplikat dan mempertahankan relasi lama. |
| Snapshot JSONB | Dokumen pelaksanaan tidak berubah saat master instrumen diperbarui. |
| Status pelaksanaan dan dokumentasi terpisah | Mencegah status dokumentasi disalahartikan sebagai hasil kompetensi. |
| Bukti wajib berkas atau konten | Constraint database menjaga bukti tidak kosong. |
| Disk privat `local` | Bukti tidak dapat diakses langsung dari web. |
| Hanya asesor ditugaskan yang boleh menulis | Memenuhi least privilege dan pemisahan tugas admin/asesor. |
| Template cetak DRAFT | Template resmi LSP belum tersedia. |
| Deduplikasi notifikasi `event_key` | Mencegah notifikasi ganda saat aksi diulang. |

## 6. Batasan

- Keputusan K/BK dan rekomendasi final belum tersedia (Sprint 18).
- Template cetak resmi, logo, alamat, dan nomor lisensi belum tersedia; keluaran
  berlabel DRAFT.
- PDF server-side belum dibuat; pengguna dapat mencetak/menyimpan sebagai PDF
  melalui browser.
- Verifikasi runtime Docker belum dilakukan karena Docker CLI tidak tersedia.
- Butir instrumen bertipe berkas belum memiliki unggahan per butir; bukti
  diunggah melalui modul bukti.

## 7. Berkas Utama

- `app/Modules/AssessmentExecution/`
- `app/Modules/Assessment/Models/Assessment.php`
- `app/Modules/Assessment/Models/AssessmentEvidence.php`
- `app/Modules/SchemeManagement/Models/AssessmentInstrument.php`
- `app/Policies/AssessmentPolicy.php`
- `app/Policies/AssessmentInstrumentPolicy.php`
- `app/Support/Rbac/PermissionCatalog.php`
- `app/Support/Rbac/RolePermissionMatrix.php`
- `app/Support/Rbac/MenuBuilder.php`
- `app/Support/Rbac/DataScope.php`
- `config/sim_serti.php`
- `resources/views/assessment-executions/`
- `tests/Feature/AssessmentExecution/AssessmentExecutionTest.php`
- `docs/assessment-execution/`

## 8. Dokumentasi

- [Ikhtisar Pelaksanaan Asesmen](../assessment-execution/README.md)
- [Alur Kerja](../assessment-execution/workflow.md)
- [Instrumen dan Snapshot](../assessment-execution/instruments.md)
- [Bukti dan Observasi](../assessment-execution/evidence-and-observations.md)
- [Hak Akses dan Matriks Permission](../assessment-execution/permissions.md)
- [Keamanan dan Scoping](../assessment-execution/security-and-scoping.md)
- [Pratinjau dan Cetak](../assessment-execution/printing-and-preview.md)
- [Kamus Data](../assessment-execution/data-dictionary.md)
- [Pengujian](../assessment-execution/testing.md)
- [Keterbatasan](../assessment-execution/limitations.md)
