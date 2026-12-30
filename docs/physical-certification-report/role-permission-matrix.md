# Matriks Role dan Permission

Modul menambahkan grup permission `physical-admin` dengan 26 permission pada
`App\Support\Rbac\PermissionCatalog`. Total katalog permission aplikasi menjadi
308 (sebelumnya 282; modul `assessment-admin` tetap 23 permission).

## 1. Ringkasan Role

| Role | Akses modul | Jumlah permission total | Keterangan |
| --- | --- | --- | --- |
| `superadmin` | Penuh | 308 | Seluruh katalog permission. |
| `admin_lsp` | Penuh | 262 | Seluruh 26 permission `physical-admin.*`. |
| `admin_tuk` | Terbatas pada TUK sendiri | 80 | 15 permission operasional `physical-admin.*`. |
| `direktur` | Ditolak | 82 | 0 permission `physical-admin.*`; middleware role menolak. |
| `admin_mitra` | Ditolak | 59 | 0 permission. |
| `asesor` | Ditolak | 75 | 0 permission. |
| `asesi` | Ditolak | 40 | 0 permission. |

Penolakan berlapis: middleware `role:superadmin|admin_lsp|admin_tuk`, tidak
adanya permission, `PhysicalAdminScopeService::isAllowed()`, dan policy. Query
untuk role tak diizinkan juga mengembalikan kosong (`whereRaw('1 = 0')`).

## 2. Daftar Permission `physical-admin.*`

| Permission | Superadmin | Admin LSP | Admin TUK |
| --- | --- | --- | --- |
| `physical-admin.dashboard.view` | Ya | Ya | Ya |
| `physical-admin.activities.view` | Ya | Ya | Ya |
| `physical-admin.documents.view` | Ya | Ya | Ya |
| `physical-admin.documents.create` | Ya | Ya | Ya |
| `physical-admin.documents.edit` | Ya | Ya | Ya |
| `physical-admin.documents.review` | Ya | Ya | Tidak |
| `physical-admin.documents.approve` | Ya | Ya | Tidak |
| `physical-admin.documents.finalize` | Ya | Ya | Tidak |
| `physical-admin.documents.print` | Ya | Ya | Ya |
| `physical-admin.documents.cancel` | Ya | Ya | Tidak |
| `physical-admin.documents.correct` | Ya | Ya | Tidak |
| `physical-admin.documents.archive` | Ya | Ya | Tidak |
| `physical-admin.packages.view` | Ya | Ya | Ya |
| `physical-admin.packages.manage` | Ya | Ya | Ya |
| `physical-admin.packages.finalize` | Ya | Ya | Tidak |
| `physical-admin.checklists.view` | Ya | Ya | Ya |
| `physical-admin.checklists.manage` | Ya | Ya | Ya |
| `physical-admin.templates.view` | Ya | Ya | Tidak |
| `physical-admin.templates.manage` | Ya | Ya | Tidak |
| `physical-admin.numbering.view` | Ya | Ya | Tidak |
| `physical-admin.numbering.manage` | Ya | Ya | Tidak |
| `physical-admin.print-history.view` | Ya | Ya | Ya |
| `physical-admin.certificates.view` | Ya | Ya | Ya |
| `physical-admin.documentation.view` | Ya | Ya | Ya |
| `physical-admin.documentation.manage` | Ya | Ya | Ya |
| `physical-admin.archive.view` | Ya | Ya | Ya |

Admin TUK memperoleh 15 permission (semua baris "Ya" pada kolom Admin TUK).

## 3. Batas Kewenangan Admin TUK

- Hanya data dengan `tuk_id` sama dengan `users.tuk_id` (kegiatan, dokumen,
  paket, checklist, riwayat cetak, sertifikat terkait, dokumentasi).
- Dapat membuat draft dokumen, mengubah draft/revisi, mengajukan pemeriksaan,
  mencetak dokumen TUK, mengelola draft paket, checklist, dan dokumentasi.
- Tidak dapat memeriksa/menyetujui/memfinalisasi/membatalkan/mengoreksi/
  mengarsipkan dokumen, memfinalisasi paket, atau mengelola template dan
  penomoran. Upaya langsung mendapat 403/404.
- Tidak dapat mengubah data hasil asesmen, rekomendasi, keputusan sertifikasi,
  atau menerbitkan keputusan LSP karena modul tidak menulis ke tabel domain
  tersebut sama sekali.

## 4. Menu Sidebar

Grup menu `ADMINISTRASI DAN PELAPORAN FISIK` (`administrasi-pelaporan-fisik`)
berisi tepat 20 submenu:

1. Dashboard Administrasi
2. Daftar Kegiatan Sertifikasi
3. Dokumen Persiapan Sertifikasi
4. Daftar Hadir Asesi
5. Daftar Hadir Asesor
6. Daftar Hadir Penyelenggara
7. Surat Tugas Asesor
8. Surat Keterangan TUK
9. Berita Acara Pelaksanaan Asesmen
10. Berita Acara Verifikasi Hasil
11. Rekap Hasil Asesmen
12. Rekap Keputusan Sertifikasi
13. Daftar Sertifikat Terbit
14. Dokumentasi Kegiatan
15. Paket Laporan Fisik
16. Checklist Kelengkapan Laporan
17. Template Dokumen
18. Penomoran Dokumen
19. Riwayat Pencetakan
20. Arsip Dokumen

Setiap item memakai named route dan permission masing-masing sehingga menu
otomatis tersembunyi bagi role tanpa akses.
