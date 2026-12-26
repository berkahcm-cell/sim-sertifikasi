# Penomoran dan Registry Dokumen

## Registry Tunggal

Setiap dokumen administrasi tercatat pada `assessment_admin_documents` dengan kunci registry unik:

| Jenis dokumen | Prefix default | Contoh kunci registry |
| --- | --- | --- |
| Daftar Hadir Asesi | `DHA` | `attendance_applicant:schedule:{id}` |
| Daftar Hadir Asesor | `DHT` | `attendance_assessor:schedule:{id}` |
| Surat Tugas | `ST` | `assignment:{id}` |
| Dokumen Persiapan | `PRS` | `preparation:schedule:{id}` |
| Formulir | `FRM` | sesuai sumber instrumen |
| Berita Acara | `BA` | `minutes:{id}` |
| Hasil Asesmen | `HSL` | `results:result:{id}` |
| Rekomendasi | `REK` | `recommendation:result:{id}` |
| Keputusan Sertifikasi | `KEP` | `decision:{id}` |

Draf dibuat idempoten melalui `ensureDraft`/`ensureForMinute`; kunci yang sama mengembalikan baris yang sama. Dokumen belum final tidak memiliki nomor resmi.

## Siklus Status Registry

`draft` → (`under_review`/`reviewed`) → `final` → `archived`, atau `final` → `superseded` saat revisi berita acara difinalisasi.

- Nomor dibuat saat dokumen menjadi final/dicetak (atau saat berita acara difinalisasi).
- Baris final tidak diubah isinya; pencetakan ulang hanya menambah `print_count`, `last_printed_at`, dan riwayat.
- Setiap perubahan status/versi/pencetakan dicatat di `assessment_admin_document_histories` (`action`, `from_status`, `to_status`, `version`, `reason`, `snapshot`, `changed_by`) dan audit log.

## Konfigurasi Penomoran

Route `GET /penomoran` (`admin.assessment-admin.numbering.edit`) dan `PUT /penomoran` (`...update`), hanya `assessment-admin.templates.manage`.

Nilai yang diatur per jenis dokumen dan periode tahun: `prefix`, `format`, `sequence` (nomor terakhir terpakai), `sequence_length` (1-10), dan `organization_code`. Format default `{prefix}/{org}/{year}/{sequence}`; token yang didukung: `{prefix}`, `{org}`, `{year}`, `{period}`, `{sequence}`.

Validasi:

- `document_type` harus salah satu dari 9 jenis dokumen.
- `period` 4 digit; layanan juga membatasi periode tidak wajar.
- `prefix` maksimal 30 karakter dengan huruf/angka/`_`/`-`/`/`/`.`; disimpan huruf besar.
- `format` wajib memuat `{sequence}` dan tidak boleh memuat token kurung kurawal lain.
- `sequence` >= 0, `sequence_length` 1-10, `organization_code` alfanumerik/`_`/`-`.

## Atomisitas

`DocumentNumberGenerator`:

1. Menjalankan seluruh proses dalam transaksi database.
2. Di PostgreSQL mengambil `pg_advisory_xact_lock(hashtext(...))` per jenis+periode, lalu mengunci baris sequence dengan `lockForUpdate`.
3. Menambah `sequence` dan menyusun nomor dengan padding panjang tertentu.
4. Bila nomor hasil format kustom sudah dipakai dokumen lain, terus menaikkan sequence hingga menemukan nomor unik.
5. Mengulang transaksi maksimal `numbering.max_retries` (default 5) bila terjadi unique constraint violation.

Urutan terpisah per jenis dokumen dan periode. Contoh setelah mengatur `minutes` prefix `BA`, organisasi `KOM`, sequence 5, panjang 4, format `{prefix}/{org}/{period}/{sequence}`: nomor berikutnya `BA/KOM/{tahun}/0006`, lalu `0007`. Bila `.../0008` sudah ada, generator melewatinya dan menghasilkan `.../0009`.

## Audit

Setiap pembuatan/perubahan dokumen, finalisasi, cetak/PDF, revisi, arsip, perubahan template, unggah logo, aktivasi/deaktivasi, dan perubahan penomoran dicatat melalui `AuditLogService` tanpa memuat PII sensitif.
