# Template Pesan WhatsApp

## 1. Struktur Template

Tabel `whatsapp_message_templates` menyimpan:

- `name` — nama unik template (maks. 150 karakter).
- `category` — salah satu dari 8 kategori:
  `pendaftaran`, `apl_01`, `apl_02`, `administrasi`, `penjadwalan`, `asesmen`, `keputusan`, `sertifikat`.
- `subject` — subjek/judul singkat (opsional, maks. 180 karakter).
- `body` — isi pesan (wajib, maks. `sim_serti.whatsapp.template_max_length`, default 10.000 karakter).
- `allowed_placeholders` — array key placeholder yang diizinkan (jsonb).
- `is_active` — template aktif dapat dipilih saat mengirim; template nonaktif tetap tersimpan untuk riwayat.

## 2. 13 Template Default

Di-seed oleh migration `2026_12_28_000002_create_whatsapp_notification_tables.php` (hanya jika tabel masih kosong):

| # | Nama | Kategori | Subjek |
| --- | --- | --- | --- |
| 1 | Pendaftaran diterima | `pendaftaran` | Pendaftaran sertifikasi diterima |
| 2 | Permintaan perbaikan APL-01 | `apl_01` | APL-01 perlu perbaikan |
| 3 | APL-01 diterima | `apl_01` | APL-01 diterima |
| 4 | Pengisian APL-02 | `apl_02` | Silakan mengisi APL-02 |
| 5 | Permintaan revisi APL-02 | `apl_02` | APL-02 perlu revisi |
| 6 | Dokumen administrasi perlu dilengkapi | `administrasi` | Kelengkapan dokumen administrasi |
| 7 | Jadwal uji kompetensi | `penjadwalan` | Informasi jadwal uji kompetensi |
| 8 | Pengingat pelaksanaan uji | `asesmen` | Pengingat pelaksanaan uji kompetensi |
| 9 | Informasi persiapan asesmen | `asesmen` | Persiapan asesmen |
| 10 | Informasi pelaksanaan asesmen | `asesmen` | Informasi pelaksanaan asesmen |
| 11 | Informasi tindak lanjut hasil asesmen | `asesmen` | Tindak lanjut hasil asesmen |
| 12 | Informasi keputusan sertifikasi | `keputusan` | Informasi keputusan sertifikasi |
| 13 | Sertifikat telah diterbitkan | `sertifikat` | Sertifikat telah diterbitkan |

## 3. 15 Placeholder yang Diizinkan

Didefinisikan pada `TemplatePlaceholderService::ALLOWED`:

| Placeholder | Label | Sumber nilai aktual |
| --- | --- | --- |
| `{nama_asesi}` | Nama Asesi | `applicants.name` |
| `{nomor_pendaftaran}` | Nomor Pendaftaran | `registrations.registration_number` |
| `{nama_skema}` | Nama Skema | `schemes.name` |
| `{nama_mitra}` | Nama Mitra | `mitras.name` |
| `{nama_tuk}` | Nama TUK | `tuks.name`, fallback snapshot jadwal |
| `{tanggal_uji}` | Tanggal Uji | `assessment_schedules.assessment_date` (`d-m-Y`) |
| `{waktu_uji}` | Waktu Uji | `start_time - end_time` jadwal |
| `{lokasi_uji}` | Lokasi Uji | `location_name` / `location` jadwal |
| `{nama_asesor}` | Nama Asesor | penugasan aktif pada jadwal dan/atau asesor pelaksanaan |
| `{status_aplikasi}` | Status Pendaftaran | label `RegistrationStatus` |
| `{status_apl01}` | Status APL-01 | label `FormStatus` / `Belum ada` |
| `{status_apl02}` | Status APL-02 | label `Apl02Status` / `Belum ada` |
| `{status_asesmen}` | Status Asesmen | label `AssessmentStatus`, ditambah `Rekomendasi: ...` bila rekomendasi sudah ditetapkan |
| `{status_keputusan}` | Status Keputusan Sertifikasi | label `CertificationDecisionStatus` / `Belum ada` |
| `{nomor_sertifikat}` | Nomor Sertifikat | `certificates.certificate_number` / `-` |

Aturan:

- Hanya placeholder di daftar 15 yang dikenali. Teks dalam kurung kurawal yang bukan placeholder dikenal **ditolak** saat validasi template, pembaruan pesan, dan penyiapan notifikasi (`ValidationException`).
- Placeholder yang tidak diizinkan pada `allowed_placeholders` template ditolak saat template disimpan dan saat pratinjau/penyiapan.
- Bila data aktual kosong/`null`, placeholder diganti `-`.
- Placeholder asing tidak pernah diganti; lebih baik ditolak agar tidak ada pesan setengah jadi.

## 4. CRUD & Audit

- Melihat template: permission `whatsapp.template.view` (Superadmin, Admin LSP, Asesor).
- Membuat/mengubah/menghapus: permission `whatsapp.template.manage` **dan** policy `manageTemplates` (hanya Superadmin/Admin LSP).
- Form menyediakan checkbox variabel yang diizinkan; jika tidak ada yang dicentang, sistem otomatis mengisi daftar dari placeholder yang terdeteksi pada isi pesan.
- Validasi: nama unik, kategori valid, `allowed_placeholders.*` harus key yang dikenal, isi wajib dan tidak boleh memuat placeholder asing atau di luar daftar izin.
- Setiap create/update/delete dicatat ke `audit_logs` (`whatsapp.template.create`, `whatsapp.template.update`, `whatsapp.template.delete`) dengan nilai lama/baru.
- Menghapus template tidak menghapus riwayat: FK `logs.template_id` memakai `nullOnDelete`, dan snapshot nama/subjek/kategori template tersimpan di `logs.metadata`.

## 5. Keamanan Konten

Template dan pesan adalah teks biasa yang di-escape oleh Blade saat ditampilkan. Saat membentuk tautan WhatsApp, pesan di-`rawurlencode()` sehingga newline, `&`, `?`, `#`, `=`, dan karakter non-ASCII aman berada di query string HTTPS.
