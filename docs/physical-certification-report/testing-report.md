# Laporan Pengujian Modul Administrasi dan Pelaporan Fisik

## 1. Lingkungan Pengujian

| Komponen | Nilai |
| --- | --- |
| PHP | 8.2.29 (`C:\laragon\bin\php\php-8.2.29\php.exe`) |
| Framework | Laravel 12 |
| Database uji | PostgreSQL `sim_serti_komsindo_test` (terpisah dari database pengembangan) |
| Runner | PHPUnit 11.5.58 (`phpunit.xml`) |
| Trait database | `RefreshDatabase` (transaksi per test) |
| Storage | `Storage::fake('local')` untuk berkas privat |
| Zona waktu | `Asia/Jakarta` |

Perintah yang dijalankan:

```powershell
$php='C:\laragon\bin\php\php-8.2.29\php.exe'
& $php vendor\bin\phpunit tests\Feature\PhysicalCertificationAdministration
& $php vendor\bin\phpunit tests\Feature\CertificationAdministration\AssessmentAdministrationRbacTest.php
```

`php artisan test` tidak dipakai karena pada lingkungan pengembangan ini
mengalami timeout tanpa output; `vendor/bin/phpunit` dijalankan langsung.

## 2. Ringkasan Hasil

| Test class | Test | Assertions | Hasil |
| --- | --- | --- | --- |
| `PhysicalAdminSmokeTest` | `test_superadmin_can_open_all_menu_pages` | 22 | OK — seluruh 20 halaman menu + detail kegiatan + 11 daftar jenis dokumen terbuka untuk Superadmin |
| `PhysicalAdminWorkflowTest` | `test_allowed_and_denied_roles_with_tuk_scope` | — | OK |
| `PhysicalAdminWorkflowTest` | `test_document_workflow_for_all_types_with_immutability_correction_and_numbering` | 154 | OK |
| `PhysicalAdminWorkflowTest` | `test_source_data_integrity_and_snapshot_stability` | — | OK |
| `PhysicalAdminWorkflowTest` | `test_package_workflow_excludes_drafts_and_stores_private_files` | — | OK |
| `PhysicalAdminWorkflowTest` | `test_templates_checklists_dashboard_and_printing` | — | OK |
| `AssessmentAdministrationRbacTest` (regresi) | Inventaris permission & role | — | OK setelah penyesuaian angka katalog menjadi 308/308/262/75 |

Hasil eksekusi terakhir (gabungan):

```
PHPUnit 11.5.58 by Sebastian Bergmann and contributors.

..........                                                        10 / 10 (100%)

Time: 05:37.970, Memory: 96.00 MB

OK (10 tests, 1382 assertions)
```

Sepuluh test tersebut terdiri dari 1 test `PhysicalAdminSmokeTest`,
5 test `PhysicalAdminWorkflowTest`, dan 4 test regresi
`AssessmentAdministrationRbacTest`.

## 3. Cakupan Pengujian per Persyaratan

| Persyaratan | Test / lokasi |
| --- | --- |
| 3 role diizinkan (`superadmin`, `admin_lsp`, `admin_tuk`) | `test_allowed_and_denied_roles_with_tuk_scope` — dashboard dan daftar kegiatan `200` |
| 4 role ditolak (`direktur`, `admin_mitra`, `asesor`, `asesi`) | Test yang sama — dashboard, kegiatan, dokumen, paket, template, penomoran `403` |
| Scope TUK Admin TUK | Kegiatan/dokumen TUK lain `404`; dashboard dengan parameter `tuk_id` TUK lain tetap hanya menghitung TUK sendiri |
| Setiap jenis dokumen (11) | `foreach (DocumentType::cases())` pada test alur: draft, label, snapshot, submit, approve, finalisasi, nomor dokumen terisi |
| Integritas data sumber | `test_source_data_integrity_and_snapshot_stability`: peserta/asesor sah, penugasan batal tidak masuk, hasil selesai, rekomendasi K/BK bukan dari persentase, keputusan lama vs final berlaku, sertifikat |
| Snapshot stabil | Perubahan judul jadwal dan rekomendasi hasil setelah final tidak mengubah `content`/`snapshot_hash` dokumen final |
| Dokumen final immutable | Perubahan langsung dan penghapusan record final melempar `LogicException`; route refresh dokumen final ditolak |
| Koreksi berversi | Versi lama tersimpan di `physical_document_versions`, versi naik, nomor tetap, status kembali `draft`, audit `physical_admin.document_corrected`, finalisasi ulang mempertahankan nomor |
| Penomoran unik & tidak dipakai ulang | Dua nomor `laporan_kegiatan` berbeda; nomor dokumen batal tetap tersimpan dan nomor berikutnya berbeda; format tanpa `{sequence}` ditolak |
| Aturan finalisasi | BA Pelaksanaan ditolak sebelum jadwal selesai/terverifikasi; setelah jadwal `completed` berhasil; jadwal `cancelled` memblokir finalisasi |
| Paket mengecualikan draft/tidak berwenang | Draft menjadi item `include=false`, `snapshot=null`, peringatan; finalisasi paket gagal bila dokumen wajib belum final; item final tersertakan dengan snapshot; paket final tidak dapat diubah (403) |
| Berkas privat | PDF paket tersimpan di `physical-documents/packages/{schedule_id}/` di disk `local`, berawalan `%PDF`, checksum SHA-256 cocok; unduhan dokumentasi TUK lain `404`, role tanpa akses `403`; template hanya dapat diunduh LSP-wide (Admin TUK `403`) |
| Template resmi terkunci | Tanpa `source_reference` ditolak; template resmi `is_locked=true`; update/review `403`; template internal menyimpan berkas privat dan riwayat perubahan |
| Checklist | Dibuat idempoten dengan butir `before`/`during`/`after`, override per skema, finalisasi ditolak bila butir wajib belum selesai, item tambahan tersimpan, checklist final tidak dapat diubah |
| Dashboard | Statistik dari data nyata (`activities_total`, `completed`, `docs_final`), scoping TUK, filter skema |
| Cetak & riwayat | Pratinjau HTML memuat label internal, judul dokumen, area tanda tangan; PDF `application/pdf` berawalan `%PDF`; status `final → printed`, `print_count` bertambah; log mencatat role, TUK, nomor, versi |
| Penolakan Admin TUK | Submit diizinkan; approve, revision, finalize, cancel `403` |

## 4. Riwayat Perbaikan Selama Pengujian

1. Perbandingan role enum vs string pada `PhysicalAdminScopeService` diperbaiki
   (`preferredRole()?->value`), termasuk kolom `role` audit dan `user_role`
   log cetak.
2. Tiga service yang mengandung UTF-8 BOM dibersihkan.
3. Kesalahan tidak langsung mengubah properti `$record->content[...]` pada
   finalisasi Berita Acara Pelaksanaan diperbaiki dengan menyusun array lokal
   lalu menetapkan ulang `$record->content`.
4. Pratinjau tidak lagi menaikkan `print_count`/mengubah status; hanya aksi
   cetak yang melakukannya.
5. Integrasi penomoran dengan pengaturan aplikasi (`assessment_admin_number_format`,
   `assessment_admin_organization_code`, `assessment_admin_sequence_length`)
   ditambahkan pada `PhysicalDocumentNumberService`.
6. Test pembatalan nomor disesuaikan agar memakai jadwal kedua sehingga tidak
   bertabrakan dengan dokumen final jadwal pertama.
7. Test RBAC modul administrasi asesmen diperbarui ke jumlah permission aktual
   (308 total; Superadmin 308, Admin LSP 262, Admin TUK 80, Direktur 82,
   Admin Mitra 59, Asesor 75, Asesi 40).

## 5. Pemeriksaan Statis

- `php -l` pada seluruh file PHP modul baru dan test: tidak ada kesalahan sintaks.
- `git diff --check`: tidak ada trailing whitespace/kesalahan whitespace.

## 6. Keterbatasan yang Belum Terverifikasi

- **Docker/runtime**: CLI Docker tidak tersedia di lingkungan pengembangan,
  sehingga `docker compose` dan pemeriksaan runtime container tidak dijalankan.
- **Screenshot**: tangkapan layar untuk dashboard, daftar dokumen, pratinjau
  daftar hadir, pratinjau berita acara, rekap keputusan, dan paket laporan
  tidak diambil dari data produksi. Database pengembangan lokal tidak berisi
  kegiatan sertifikasi, dan pengujian memakai database uji terpisah dengan
  `RefreshDatabase`; tangkapan layar berbasis data produksi tidak dilakukan.
  Verifikasi fungsional halaman dilakukan melalui feature test HTTP yang
  memeriksa status `200` dan konten tampilan (label internal, judul, area tanda
  tangan, nomor dokumen pada riwayat cetak).
- **Template resmi BNSP dan referensi regulasi**: tidak tersedia di repositori;
  seluruh template bawaan adalah template internal LSP dan belum diverifikasi
  BNSP.
- **Uji beban/konkurensi nyata**: penomoran memakai transaksi + advisory lock +
  `lockForUpdate` + unique constraint, tetapi belum diuji dengan banyak proses
  paralel pada server terpisah.
