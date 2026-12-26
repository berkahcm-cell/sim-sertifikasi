# Dashboard dan Filter

Dashboard administrasi asesmen tersedia di `GET /admin/administrasi-asesmen` (route `admin.assessment-admin.dashboard`, permission `assessment-admin.dashboard.view`).

## Sepuluh Kartu Metrik

Seluruh angka dihitung dari PostgreSQL nyata dalam scope pengguna dan filter aktif:

1. **Jadwal Hari Ini** — jadwal pada tanggal hari ini (`Asia/Jakarta`) dalam scope.
2. **Jadwal Mendatang** — jadwal dengan tanggal setelah hari ini.
3. **Asesi Terdaftar** — peserta jadwal dengan status menghuni (`confirmed`, `registered`, `scheduled`, `attended`).
4. **Asesi Hadir** — catatan kehadiran berstatus `present`/`late`, ditambah peserta warisan berstatus `attended` yang belum memiliki catatan kehadiran.
5. **Asesi Belum Konfirmasi** — peserta berstatus `registered`/`scheduled`.
6. **Asesor Bertugas** — jumlah asesor unik dengan penugasan valid (`accepted`, `confirmed`, `completed`).
7. **Berita Acara Belum Dibuat** — jadwal belum memiliki berita acara final.
8. **Dokumen Belum Dicetak** — dokumen berstatus belum final/arsip/superseded dengan `print_count = 0`.
9. **Dokumen Menunggu Review** — dokumen berstatus `draft` atau `under_review`.
10. **Dokumen Final** — dokumen berstatus `final`.

Dashboard juga menampilkan daftar jadwal hari ini/mendatang, sebaran status dokumen, periode aktif, dan tombol menuju Administrasi Asesmen, Riwayat Cetak, serta pembuatan berita acara. Seluruh halaman memuat label `DOKUMEN INTERNAL LSP KOMSINDO` dan catatan tidak mengklaim format resmi BNSP.

## Filter

Filter global divalidasi server-side di `AssessmentAdminScopeService::filters()`:

- `date_from`, `date_to` — format `Y-m-d`; default periode hari ini -30 hingga +30 hari. Rentang terbalik (`date_from > date_to`) menghasilkan error pada `date_to`.
- `scheme_id`, `mitra_id`, `tuk_id`, `assessor_id` — integer >= 1 dan harus berada dalam himpunan ID yang boleh diakses pengguna. ID di luar scope menghasilkan redirect dengan error validasi (web) atau 422 (JSON).
- `status` — nilai yang sah dari `ScheduleStatus`.

Filter lain per halaman: `document_type`, `document_status`, `minute_status`, `form_type`, `result_status`, `schedule_id`, `printed_by`. Semua nilai divalidasi terhadap enum/daftar yang diizinkan.

## Scope Opsi Filter

`AssessmentAdminScopeService::options()`:

- Admin LSP/Superadmin: skema, mitra, TUK, asesor yang relevan.
- Admin TUK: hanya TUK sendiri, mitra terkait TUK, skema dan asesor pada TUK tersebut.
- Asesor: skema dengan penugasan aktif yang belum kedaluwarsa, TUK dari jadwal yang ditugaskan, dan asesor diri sendiri.

Opsi filter tidak pernah membocorkan daftar lintas TUK kepada Admin TUK atau lintas penugasan kepada Asesor.
