# Alur Admin LSP — Kirim Notifikasi WhatsApp

## 1. Prasyarat

- Pengguna memiliki role `admin_lsp` (atau `superadmin`) dan permission `whatsapp.view`, `whatsapp.send.admin`.
- Nomor pengirim valid pada `users.phone` (dapat diatur di **Pengaturan Nomor Pengirim** atau profil akun).
- Terdapat minimal satu template aktif.

Jika nomor pengirim belum valid, halaman **Kirim Notifikasi** menampilkan peringatan dan tautan ke pengaturan nomor; penyiapan pesan akan ditolak dengan error `sender_phone`.

## 2. Daftar Penerima

Menu **Kirim Notifikasi** (`/whatsapp/kirim`) menampilkan pendaftaran dalam lingkup Admin LSP (`DataScope::registrations`), dengan filter:

- Pencarian nama Asesi / nomor pendaftaran
- Status pendaftaran
- Skema
- TUK

Setiap baris menampilkan nama dan nomor Asesi, nomor pendaftaran, skema, TUK, status, serta tombol **Pratinjau**. Nomor ditampilkan sesuai data profil; validasi sesungguhnya dilakukan server saat menyiapkan notifikasi.

## 3. Pratinjau & Edit Pesan

Halaman **Pratinjau** (`/whatsapp/kirim/{registration}`) menampilkan:

- Pengirim: nama, peran, nomor dari database, sumber nomor (`users.phone`).
- Penerima: nama, nomor dari `applicants.whatsapp` atau fallback `applicants.phone`, sumber nomor.
- Ringkasan pendaftaran: nomor, skema, mitra, TUK, status.
- Pilihan template aktif untuk pratinjau dan render placeholder aktual.
- Kartu **Progress Sertifikasi** (10 tahap).
- Textarea pesan yang dapat diedit sebelum disiapkan; newline didukung.

Pratinjau membatasi akses dengan policy `send` sehingga Admin LSP hanya dapat membuka pendaftaran dalam lingkupnya; Asesor hanya pendaftaran yang ditugaskan.

## 4. Menyiapkan Notifikasi

Form pratinjau atau daftar penerima mengirim `POST /whatsapp/kirim`:

- Satu penerima (`registration_id`) → satu log berstatus `prepared` (atau `draft` bila **Simpan sebagai draft** dicentang) lalu diarahkan ke halaman detail pesan.
- Beberapa penerima (`registration_ids[]`) → `prepareBatch()` memproses tiap penerima dalam transaksi terpisah; penerima valid mendapat log sendiri, penerima gagal dicatat pada pesan error tanpa membatalkan yang lain. Pengguna diarahkan ke daftar dengan ringkasan hasil batch.
- Pesan final = hasil render placeholder dari template/override, di-trim, newline dinormalisasi, maksimal 5.000 karakter.
- Snapshot disimpan saat penyiapan: nomor pengirim, nomor penerima, peran, ID pengguna/asesor, template, isi pesan, metadata (nama, sumber nomor, batch, progress).
- Tidak ada pengiriman otomatis; tidak ada broadcast.

## 5. Halaman Detail Pesan

`/whatsapp/notifikasi/{log}` menampilkan pesan, tautan Click-to-Chat, snapshot pengirim/penerima/pendaftaran/template, jejak waktu, dan aksi sesuai status:

1. **Edit pesan** (status `draft`/`prepared`): placeholder dirender ulang dengan data aktual saat disimpan.
2. **Buka WhatsApp** (status `prepared`/`opened`): menyimpan perubahan pesan opsional, mencatat `opened_at`, status menjadi `opened`, lalu redirect ke `https://wa.me/<nomor>?text=<pesan_encoded>`. Pengguna harus menekan kirim sendiri di WhatsApp.
3. **Konfirmasi Manual** (status `prepared`/`opened`): wajib mencentang pernyataan bahwa pesan sudah dikirim dari perangkat/akun pengirim; status menjadi `confirmed_sent`, `confirmed_sent_at` dan `confirmation_note` disimpan, metadata menandai `manual_confirmation_only`.
4. **Batalkan** (status `draft`/`prepared`/`opened`): status menjadi `cancelled`, alasan disimpan di `metadata.cancellation_reason`.

Hanya pengguna yang membuat log (`sender_user_id`) dengan hak kirim admin/asesor yang dapat mengoperasikan aksi-aksi tersebut; pengguna lain ditolak `403`.

## 6. Dashboard & Riwayat

- **Dashboard WhatsApp** menampilkan statistik `draft`, `disiapkan`, `dibuka`, `konfirmasi manual`, `dibatalkan`, total, daftar terbaru, dan filter tanggal/pengirim/Asesi/skema/TUK/status/pencarian.
- **Riwayat Notifikasi** menampilkan daftar lengkap sesuai filter dan lingkup pengguna; Admin LSP/Superadmin melihat seluruh log. Ekspor CSV tersedia bagi pemegang `whatsapp.history.export`, dicatat pada audit log, dan sel berawalan `=`, `+`, `-`, `@` diamankan dari formula injection.
- Retensi: log lebih tua dari `WHATSAPP_LOG_RETENTION_DAYS` (default 365) dihapus oleh command `whatsapp:prune-logs` yang dijadwalkan harian.
