# Riwayat Cetak dan Keamanan Dokumen

## Registry, Rekapitulasi, dan Riwayat

Route yang membutuhkan `assessment-admin.document-history.view`:

- `GET /administrasi` — daftar dokumen registry dengan filter periode, skema, mitra, TUK, asesor, jenis dokumen, dan status dokumen.
- `GET /administrasi/{document}` — detail dokumen, riwayat (`assessment_admin_document_histories`), dan riwayat cetak.
- `GET /rekap-dokumen` — rekapitulasi jumlah dokumen per jenis/status.
- `GET /riwayat-cetak` — daftar log cetak dengan filter periode dan jenis dokumen.

Scope:

- Admin LSP/Superadmin melihat seluruh dokumen/log.
- Admin TUK hanya dokumen/log dengan `tuk_id` sendiri.
- Asesor hanya dokumen/log yang dibuat/dicetak sendiri atau dokumen pada jadwal dengan penugasan valid miliknya.
- ID dokumen lintas scope mengembalikan 404.

Halaman daftar, detail, dan rekapitulasi memuat label `DOKUMEN INTERNAL LSP KOMSINDO` serta penegasan bukan format resmi BNSP.

## Log Cetak dan Minimalisasi PII

Setiap cetak HTML, PDF, atau DOCX menulis baris `assessment_admin_print_logs` berisi:

- jenis dokumen, nomor dokumen, relasi jadwal/pendaftaran/asesi/TUK/skema/asesor;
- `printed_by`, `action` (`print`/`pdf`/`docx`), `format` (`html`/`pdf`/`docx`), waktu, catatan;
- `ip_address` berupa **hash SHA-256** alamat IP (64 karakter), bukan IP mentah;
- `user_agent` berupa **hash SHA-256** yang dipotong 64 karakter, bukan user-agent mentah.

Log tidak menyimpan NIK, nama lengkap, atau isi dokumen. Audit log event cetak juga tidak memuat PII.

## Keamanan PDF dan DOCX

- Respons PDF memakai `Content-Type: application/pdf`, `Content-Disposition: attachment; filename="..."`, `Cache-Control: must-revalidate, no-cache, no-store, private`, dan `X-Content-Type-Options: nosniff`.
- Respons DOCX memakai `Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document`, `Content-Disposition: attachment; filename="..."`, `Cache-Control: must-revalidate, no-cache, no-store, private`, dan `X-Content-Type-Options: nosniff`.
- Kedua format memakai nama berkas yang dibersihkan dari karakter tidak aman; ekstensi selalu dinormalisasi sesuai format.
- PDF dibuat oleh Dompdf dengan opsi `isRemoteEnabled=false` sehingga tidak memuat resource jaringan eksternal. DOCX dirakit sebagai OOXML/ZIP native tanpa referensi eksternal (tidak ada hyperlink/gambar jarak jauh).
- Logo disimpan privat di disk `local` dan ditanam sebagai data URI pada PDF atau media tertanam pada paket DOCX; tidak ada URL publik.
- Akses PDF dan DOCX selalu melewati middleware auth+role+permission, Gate policy, dan scope baris yang sama.

## Audit

Audit log mencatat event administrasi asesmen (pembuatan, review, finalisasi, revisi, arsip, cetak, PDF, DOCX, perubahan template/logo/penomoran) melalui `AuditLogService`.
