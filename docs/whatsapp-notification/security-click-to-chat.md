# Keamanan, Privasi, dan Batas Click-to-Chat

## 1. Batas Click-to-Chat (Bukan API/Gateway)

- Modul hanya membentuk tautan `https://wa.me/{nomor_tujuan}?text={pesan_url_encoded}` dan membukanya di browser.
- **Tidak ada** pemanggilan WhatsApp Business API, gateway, service worker, atau broadcast otomatis.
- **Tidak ada** bukti pengiriman/diterima dari WhatsApp. Status `opened` hanya mencatat bahwa pengguna mengklik tombol buka; status `confirmed_sent` (“Konfirmasi Manual”) hanya pernyataan pengirim bahwa pesan sudah dikirim manual dari perangkat/akunnya.
- Aplikasi **tidak mengklaim** dapat memaksa nomor pengirim: `wa.me` membuka WhatsApp dengan nomor tujuan dan pesan terisi, sedangkan akun/perangkat yang mengirim ditentukan oleh pengguna. Snapshot nomor pengirim dipakai sebagai identitas dan jejak audit internal.
- URL selalu `https://` (bukan `http://` atau skema lain), nomor sudah lolos `isValidNormalized()`, dan pesan di-`rawurlencode()`.

## 2. RBAC & Policy

- Route dilindungi middleware `auth`, `role:superadmin|admin_lsp|asesor`, dan permission sesuai grup.
- Policy `WhatsAppPolicy` terdaftar untuk `WhatsAppNotificationLog` dan `WhatsAppMessageTemplate`:
  - `viewAny`, `viewProgress`, `sendAdmin`, `sendAssessor`, `send`, `view`, `operate`, `viewTemplates`, `manageTemplates`, `viewHistory`, `exportHistory`, `manageSender`.
- Admin Mitra, Admin TUK, Direktur, dan Asesi tidak memiliki permission WhatsApp dan ditolak middleware/policy.
- `operate` mensyaratkan `whatsapp.view`, hak kirim admin/asesor, dan `sender_user_id` sama dengan pengguna — mencegah pengguna lain mengubah/membuka/mengonfirmasi/membatalkan pesan orang lain meski dapat melihatnya.
- Policy `manageTemplates` menambah syarat role `superadmin`/`admin_lsp`.

## 3. Scoping & Anti-IDOR

- Admin LSP/Superadmin: pendaftaran mengikuti `DataScope::registrations()`; log terlihat seluruhnya.
- Asesor: pendaftaran harus memenuhi penugasan aktif (pelaksanaan asesmen atau jadwal dengan `schedule_assessors` aktif); log hanya milik `sender_user_id` sendiri.
- Semua pengecekan `canSendTo()` dilakukan ulang di server pada pratinjau, penyimpanan single/batch, detail progress, dan detail log.
- Batch memeriksa otorisasi per penerima; ID tidak berwenang tidak membuat log dan dicatat sebagai error.

## 4. Privasi & Snapshot

- Nomor pengirim/penerima disimpan sebagai snapshot ternormalisasi di log; perubahan data master setelahnya tidak mengubah riwayat.
- Halaman publik tidak pernah menampilkan data WhatsApp/log; seluruh route berada di balik autentikasi.
- Daftar/detail log hanya dapat diakses role berizin sesuai lingkup; Asesor tidak dapat melihat log pengguna lain.
- `audit_logs` untuk perubahan template menyimpan isi template (bukan data pribadi Asesi); audit perubahan nomor pengirim hanya menyimpan nomor tersamar (`phone_masked`).
- Ekspor CSV dibatasi `whatsapp.history.export`, dicatat di audit (`whatsapp.history.export`), dibatasi 10.000 baris, dan setiap sel diamankan dari formula injection (prefix `'` untuk nilai berawalan `=`, `+`, `-`, `@`).
- Jangan membagikan hasil ekspor CSV di luar kepentingan resmi.

## 5. Retensi & Pembersihan

- `sim_serti.whatsapp.retention_days` (default 365) menentukan masa simpan log.
- Command `php artisan whatsapp:prune-logs {--days=}` menghapus log dengan `created_at` lebih lama dari batas retensi. Dijadwalkan harian `03:45 Asia/Jakarta` di `routes/console.php` dengan `withoutOverlapping(30)`.
- Log yang dihapus tidak dapat dipulihkan; pertimbangkan kebutuhan audit sebelum memperpanjang/memperpendek retensi.

## 6. Validasi Input & Escape

- Semua input divalidasi Laravel (`max`, `exists`, `integer`, `Rule::in`, `accepted` untuk checkbox konfirmasi).
- Pesan dibatasi maksimal 5.000 karakter; template maksimal 10.000 karakter; catatan konfirmasi/alasan maksimal 1.000 karakter.
- Placeholder asing ditolak; tidak ada evaluasi kode/SSTI.
- Blade meng-escape seluruh output; tautan WhatsApp dibuka dengan `target="_blank"` dan `rel="noopener noreferrer"`.

## 7. Batasan yang Diketahui

- Tidak ada verifikasi status pengiriman nyata dari perangkat/WhatsApp; status `confirmed_sent` bergantung pada kejujuran pengirim.
- Jika nomor pengirim di database berbeda dengan akun WhatsApp yang dipakai, tautan tetap membuka percakapan dari akun yang aktif di perangkat pengguna; UI mengingatkan hal ini di halaman detail.
- Perubahan nomor oleh pengguna sendiri tidak memerlukan approval admin, namun tercatat pada audit log.
