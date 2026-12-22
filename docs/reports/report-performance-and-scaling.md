# Kinerja dan Skalabilitas Laporan

Laporan membaca data operasional secara langsung. Tidak ada tabel salinan, materialized view, atau cache lintas pengguna yang dapat membocorkan scope.

## Prinsip

- Agregasi dilakukan di PostgreSQL, bukan di PHP, untuk data besar.
- Gunakan subquery berkorelasi/`withCount`/`withSum` daripada join banyak hasMany yang menggandakan baris.
- Terapkan scope dan filter sebelum paginasi.
- Paginasi server-side; jangan memuat seluruh tabel ke memori untuk halaman.
- Ekspor memakai batas baris aman dan streaming CSV.

## Indeks yang Dimanfaatkan

Indeks domain yang sudah ada, antara lain:

- `registrations(status)`, `registrations(mitra_id)`, `registrations(tuk_id)`, `registrations(registered_at)`.
- `assessment_schedules(assessment_date)`, `(tuk_id, assessment_date)`, `(scheme_id, assessment_date)`.
- `schedule_applicants(status)`, `(assessment_schedule_id)`.
- `schedule_assessors(assessor_id)`, `(assessment_schedule_id)`.
- `assessments(status)`, `(assessor_id)`, `(registration_id)`.
- `assessment_results(result_status)`, `(registration_id)`.
- `certification_decisions(is_current)`, `(decision_status)`, `(mitra_id)`, `(tuk_id)`.
- `certificates(status)`, `(issued_at)`.
- `invoices(invoice_status)`, `(invoice_date)`, `(mitra_id)`, `(tuk_id)`.
- `payments(payment_status)`, `(payment_date)`, `(invoice_id)`.

Bila kueri baru membutuhkan indeks komposit, migration aditif dapat ditambahkan tanpa mengubah data.

## Paginasi

- Default 20 baris; batas 5-100.
- `withQueryString()` mempertahankan filter saat berpindah halaman.
- Statistik dan total dihitung dari kueri agregat terpisah, bukan dari baris halaman.

## Ekspor

- CSV ditulis baris demi baris (streaming) untuk mengurangi memori.
- XLSX memuat hingga `reports.export_max_rows` (default 5000).
- PDF dibatasi jumlah baris yang sama agar rendering Dompdf tetap wajar.
- Pemotongan dicatat pada audit (`truncated: true`) dan ditampilkan pada ringkasan ekspor.

## Menghindari N+1

- Query memuat relasi yang dibutuhkan dengan `with()`/`withCount()`.
- Kolom yang diproyeksikan dibatasi.
- Test memeriksa jumlah kueri stabil pada halaman utama dan tidak bertambah seiring jumlah baris.

## Cache

- Dashboard laporan tidak memakai cache lintas pengguna.
- Bila cache ditambahkan di masa depan, kunci wajib memuat user/scope/filter dan TTL pendek; invalidasi mengikuti perubahan model domain.
- Data laporan dianggap sensitif; jangan menyimpan hasil laporan di cache publik.

## Rekomendasi Operasional

- Jalankan `EXPLAIN (ANALYZE, BUFFERS)` untuk laporan dengan volume besar.
- Pantau ekspor yang sering terpotong; pertimbangkan ekspor terjadwal/queue bila kebutuhan meningkat.
- Jangan menaikkan `export_max_rows` tanpa mengukur memori dan waktu respons.
- Gunakan read replica bila beban laporan mengganggu transaksi operasional (belum dikonfigurasi di sprint ini).
