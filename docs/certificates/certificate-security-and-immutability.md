# Keamanan dan Imutabilitas Sertifikat Digital

## 1. Otorisasi dan anti-IDOR

- Seluruh route pengelolaan `/certificates/*` menggunakan middleware `auth`,
  middleware permission, dan `Gate::authorize` pada controller.
- Query daftar/ekspor memakai `DataScope::certificates($user)`; detail/aksi
  memeriksa objek melalui policy yang juga memanggil scope tersebut.
- Pengujian mencakup penolakan lintas mitra, lintas TUK, lintas asesi, dan
  permintaan penggantian lintas sertifikat (404).
- Asesor tanpa permission sertifikat menerima 403; Direktur hanya baca; Admin
  Mitra/TUK hanya baca + unduh + cetak; Asesi hanya sertifikat sendiri.

## 2. Imutabilitas dokumen dan riwayat

- Model `Certificate` memblokir perubahan `snapshot` yang sudah terisi dan
  perubahan `pdf_hash`/`file_path` yang sudah terkunci (`LogicException`).
- Model `CertificateHistory` memblokir update dan delete.
- PDF tidak pernah dibuat ulang setelah `pdf_hash` terisi. Unduhan memeriksa
  existence dan SHA-256 dengan `hash_equals`; berkas hilang -> 404, hash tidak
  cocok -> 409.
- File PDF/QR disimpan di disk privat `local`, nama berkas deterministik berbasis
  ID dan potongan hash, dan dilayani melalui controller ber-policy dengan
  header `Cache-Control: private, no-store` dan `X-Content-Type-Options: nosniff`.
- Snapshot, PDF, dan QR lama tetap utuh meskipun data master, template, atau
  pengaturan berubah.

## 3. Integritas transaksi dan konkurensi

- Penerbitan mengunci baris pendaftaran dan memeriksa ulang kelayakan di dalam
  transaksi; indeks unik parsial `certificates_active_decision_unique`
  (status `issued/active/suspended/expired`) mencegah dua sertifikat aktif untuk
  keputusan yang sama.
- Penomoran memakai advisory transaction lock PostgreSQL per scope dan
  `lockForUpdate` pada `certificate_number_sequences`, ditambah pengecekan
  tabrakan terhadap tabel `certificates`.
- Transisi status dan penggantian mengunci baris sertifikat/permintaan; partial
  unique index `certificate_replacements_pending_unique` membatasi satu
  permintaan pending per sertifikat.
- Kegagalan membuat PDF/penggantian membatalkan seluruh transaksi.

## 4. Perlindungan data publik dan rahasia

- Verifikasi publik hanya mengembalikan ringkasan minimal dengan nama
  tersamar; tidak ada NIK, alamat, kontak, nomor keputusan/pendaftaran, atau
  data internal.
- Yang disimpan pada log verifikasi hanya hash (kode/token, IP, User-Agent);
  token mentah tidak ditulis ke riwayat/audit/log.
- Rate limiter berbasis IP melindungi endpoint publik dari penyalahgunaan.
- Audit log tidak menyimpan token verifikasi, isi PDF, atau berkas biner.
- `.env` dan `pass.txt` tidak dilacak/dikomit; hanya `.env.example` yang memuat
  placeholder konfigurasi.

## 5. Validasi dan penanganan berkas

- Alasan penangguhan/pencabutan/penggantian minimal 10 karakter; catatan
  penolakan minimal 10 karakter.
- Unggah latar template dibatasi tipe `jpg,jpeg,png,webp` dan ukuran maksimal
  2 MB, disimpan di direktori privat `certificates/templates`.
- Format nomor divalidasi terhadap daftar token yang diizinkan; kode organisasi
  dan kode skema disanitasi/dinormalisasi.
- Parameter filter daftar/ekspor divalidasi (`status` harus nilai enum, tanggal
  `date_to >= date_from`, skema harus ada); sel CSV diformulasikan aman dari
  formula injection.

## 6. Konfigurasi placeholder

Label default `DRAFT TEMPLATE`, identitas organisasi, dan data resmi LSP lainnya
adalah placeholder yang harus diisi melalui pengaturan/template resmi sebelum
penerbitan massal. Runtime memverifikasi ketersediaan Dompdf dan BaconQrCode
sebelum menerbitkan.
