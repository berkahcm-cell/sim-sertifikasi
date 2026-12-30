# Panduan Pengujian Sprint 21C

## 1. Pengujian Otomatis

Lokasi: `tests/Feature/WhatsAppNotification/`.

Jalankan:

```bash
php artisan test tests/Feature/WhatsAppNotification
```

Basis `WhatsAppNotificationTestCase` memakai `RefreshDatabase` dan `RbacSeeder`, serta helper pembuat pengguna, Asesor, dan pendaftaran.

### Cakupan File Uji

| File | Fokus |
| --- | --- |
| `PhoneAndUrlTest.php` | Normalisasi `08`/`62`/`+62`/`8`/`00`, nomor internasional, penolakan kosong/huruf/panjang salah, `isValidNormalized`, URL HTTPS, encoding newline/karakter khusus, normalisasi CRLF, penolakan nomor/pesan tidak valid, `buildOrNull` |
| `TemplatePlaceholderTest.php` | Seed 13 template aktif bersubjek dan placeholder valid, 15 placeholder, render nilai dan fallback `-`, penolakan placeholder asing/tidak diizinkan, CRUD template oleh Superadmin, audit create/update/delete, validasi input, Asesor hanya baca, Admin LSP tanpa permission tidak bisa mengelola |
| `AccessRbacTest.php` | Akses halaman per role, guest redirect, matriks permission, Asesor hanya melihat/mengirim pendaftaran yang ditugaskan, penolakan IDOR pratinjau & POST, Asesor tanpa profil ditolak, sumber nomor `assessors.phone` (mengabaikan `users.phone`), pembaruan nomor Asesor vs Admin, scoping riwayat Asesor, larangan ekspor Asesor, larangan operasi log milik orang lain |
| `NotificationFlowTest.php` | Penyiapan notifikasi + snapshot + audit, fallback nomor penerima, penolakan nomor penerima/pengirim kosong atau tidak valid, template nonaktif, draft, batch per penerima dengan error terisolasi, penolakan batch tidak ditugaskan, buka WhatsApp redirect HTTPS ter-encode, konfirmasi manual wajib checkbox dan tidak otomatis, pembatalan + alasan, edit pesan hanya sebelum dibuka, snapshot tidak berubah saat data master berubah/template dihapus, prune log lama, halaman pratinjau, dashboard & filter, ekspor CSV dengan proteksi formula & audit |
| `CertificationProgressTest.php` | 10 tahap & label, data kosong tetap pending tanpa data karangan, APL-02 diterima + rekomendasi kompeten tidak menandai keputusan final, data lengkap 100% dan seluruh placeholder aktual, keputusan belum kompeten menyelesaikan keputusan tanpa sertifikat, halaman progress & data placeholder, kartu progress pada detail pendaftaran |

### Skenario Wajib yang Terpenuhi

- Normalisasi nomor dan validasi nomor kosong/tidak valid.
- URL encoding, dukungan newline, dan skema HTTPS.
- Validasi placeholder.
- Hak Admin LSP dan Asesor, termasuk penolakan pendaftaran tidak ditugaskan (server-side).
- Sumber nomor Asesor dari `assessors.phone`.
- Riwayat, snapshot, dan perlindungan privasi/scoping.
- Konfirmasi manual.
- Progress aktual dan anti-inferensi kompeten dari APL-02/rekomendasi.

## 2. Pemeriksaan Database & Migrasi

```bash
php artisan migrate
php artisan migrate:status
php artisan route:list --path=whatsapp
```

Pastikan:

- Tabel `whatsapp_message_templates` dan `whatsapp_notification_logs` ada dengan FK dan index.
- Terdapat 13 baris template aktif setelah migrasi pertama.
- 21 route `whatsapp.*` terdaftar.

## 3. Uji Manual Singkat

1. Login sebagai Admin LSP dengan `users.phone` valid (mis. `081234567890`).
2. Buka **WhatsApp → Dashboard**, pastikan statistik dan info Click-to-Chat tampil.
3. Buka **Kirim Notifikasi**, pilih satu Asesi dengan nomor valid → **Pratinjau**. Periksa pengirim, penerima, progress, dan pesan.
4. Klik **Siapkan Pesan** → halaman detail berstatus **Disiapkan**.
5. Klik **Buka WhatsApp** → browser diarahkan ke `https://wa.me/628...?text=...` dengan pesan terisi dan newline tercetak benar.
6. Kembali ke aplikasi, centang konfirmasi manual dan simpan → status **Konfirmasi Manual**.
7. Uji **Batalkan** pada pesan lain dan pastikan alasan tersimpan.
8. Buka **Riwayat Notifikasi**, terapkan filter, lalu **Ekspor CSV** (Admin LSP). Pastikan audit log mencatat ekspor.
9. Login sebagai Asesor yang ditugaskan: pastikan hanya Asesi yang ditugaskan tampil, nomor pengirim berasal dari profil Asesor, dan Asesi lain mendapat `403` bila URL pratinjau diubah.
10. Buka **Template Pesan** sebagai Admin LSP, buat template dengan placeholder asing → harus ditolak; buat dengan placeholder valid → tersimpan dan audit tercatat.
11. Buka pengaturan nomor pengirim sebagai Asesor → perubahan tersimpan ke `assessors.phone`; sebagai Admin LSP → ke `users.phone`.
12. Login sebagai Admin Mitra/Admin TUK/Direktur/Asesi → akses menu/URL `/whatsapp` ditolak.

## 4. Uji Command Retensi

```bash
php artisan whatsapp:prune-logs --days=365
```

Pastikan output menyebut jumlah log dihapus dan log yang lebih baru tetap ada. Untuk pengujian, backdate `created_at` pada satu baris log terlebih dahulu.

## 5. Regresi Terkait

Setelah perubahan modul, jalankan minimal:

```bash
php artisan test tests/Feature/WhatsAppNotification
php artisan test tests/Feature/Rbac
php artisan test tests/Feature/Registration
```

Pastikan penambahan permission/menu tidak mengubah jumlah role (tetap 7), katalog permission konsisten dengan seeder, dan halaman detail pendaftaran tetap berfungsi.
