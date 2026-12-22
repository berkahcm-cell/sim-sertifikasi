# Filter dan Periode Laporan

Semua filter divalidasi di server melalui `App\Modules\Reports\Filters\ReportFilterService`. Parameter yang tidak valid menghasilkan error validasi, bukan diabaikan diam-diam.

## Filter Global

| Parameter | Tipe | Aturan |
| --- | --- | --- |
| `date_from` | tanggal | Wajib bila `date_to` diisi; format `Y-m-d`. |
| `date_to` | tanggal | Tidak boleh sebelum `date_from`. |
| `year` | integer | Rentang wajar (2000-2100). |
| `month` | integer | 1-12; hanya berlaku bersama `year`. |
| `scheme_id` | integer | Harus ada dan dalam scope. |
| `mitra_id` | integer | Harus ada dan dalam scope. |
| `tuk_id` | integer | Harus ada dan dalam scope. |
| `assessor_id` | integer | Harus ada dan dalam scope. |
| `status` | string | Harus salah satu opsi status laporan. |
| `report_type` | string | Hanya untuk tab keuangan; laporan lain menolak nilai berbeda. |
| `search` | string | Maksimum 100 karakter; tidak dicatat ke audit. |
| `sort`, `direction` | string | Harus kolom yang diizinkan dan `asc`/`desc`. |
| `page`, `per_page` | integer | `per_page` dibatasi 5-100. |

Filter tambahan per laporan: `education`, `occupation`, `admin_status`, `assignment_status`, `result_status`, `recommendation_status`.

## Periode

- Timezone aplikasi dan perhitungan periode: `Asia/Jakarta`.
- Bila `date_from`/`date_to` tidak diisi, laporan memakai periode default yang aman (bulan berjalan atau seluruh data sesuai kueri laporan).
- `year`/`month` membentuk rentang awal/akhir bulan.
- Rentang maksimum `reports.max_range_days` (default 366 hari). Rentang lebih panjang ditolak.
- Batas atas dan bawah inklusif (`>= date_from`, `<= date_to`).

## Scope Server-Side

Filter tidak pernah memperluas scope. Urutan penerapan:

1. `DataScope` sesuai peran.
2. Filter pengguna (skema, Mitra, TUK, asesor, status).
3. Pencarian dan pengurutan.

Konsekuensi:

- Admin Mitra hanya melihat data `mitra_id` miliknya.
- Admin TUK hanya melihat data `tuk_id` miliknya.
- Asesor hanya melihat jadwal/asesmen/hasil yang ditugaskan kepadanya.
- Superadmin, Admin LSP, dan Direktur memiliki akses LSP-wide sesuai permission.

ID di luar scope ditolak `403` (bukan menghasilkan daftar kosong yang menyesatkan) pada resolver filter. Upaya IDOR melalui `scheme_id`/`mitra_id`/`tuk_id`/`assessor_id` tidak dapat membuka data.

## Pencarian

- Pencarian hanya diterapkan pada kolom yang diizinkan laporan.
- Istilah pencarian tidak disimpan ke audit log; audit hanya mencatat `search_applied: true`.
- Pencarian tidak pernah mencakup kolom sensitif seperti NIK penuh.

## Pengurutan dan Paginasi

- Kolom pengurutan dibatasi daftar `sort_options` per laporan.
- Default per laporan ditentukan katalog (mis. tanggal terbaru).
- Paginasi memakai `LengthAwarePaginator` Bootstrap 5; jumlah per halaman dari `reports.per_page` dan dapat diubah dalam batas aman.
- Ekspor tidak memakai paginasi halaman tetapi batas `reports.export_max_rows`.

## Contoh

```text
/admin/reports/pendaftaran?date_from=2026-12-01&date_to=2026-12-31&scheme_id=3&status=verified
/admin/reports/keuangan?year=2026&month=12&report_type=finance_payments
/admin/reports/kinerja-asesor?assessor_id=7&assignment_status=confirmed
```

## Validasi yang Diuji

- `date_from` > `date_to` ditolak.
- Rentang melebihi batas ditolak.
- `month` tanpa `year` ditolak.
- `report_type` tidak sesuai halaman ditolak.
- ID filter di luar scope ditolak.
- `per_page` di luar batas dijepit atau ditolak sesuai aturan service.
- `sort`/`direction` tidak valid ditolak.
