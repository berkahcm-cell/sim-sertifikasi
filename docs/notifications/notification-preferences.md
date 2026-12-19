# Preferensi Notifikasi

## Tujuan

Preferensi memungkinkan pengguna mengatur kanal dan kategori notifikasi yang ingin diterima tanpa mengubah kode atau konfigurasi global.

## Halaman

| Route | Permission |
| --- | --- |
| `GET /notifications/preferences` | `notifications.preferences` |
| `PUT /notifications/preferences` | `notifications.preferences` |

Pengguna tanpa permission (mis. akun tanpa role) mendapat 403. Tamu diarahkan ke login.

## Pilihan

| Field | Default | Efek |
| --- | --- | --- |
| `email_enabled` | true | Mengaktifkan kanal email. |
| `database_enabled` | true | Mengaktifkan kanal database. |
| `payment_notifications` | true | Kategori invoice/pembayaran. |
| `certificate_notifications` | true | Kategori keputusan/sertifikat. |
| `assessment_notifications` | true | Kategori jadwal/penugasan/hasil asesmen. |

Preferensi disimpan satu baris per pengguna (`user_id` unik). Jika belum ada, sistem menggunakan default aktif tanpa harus membuat baris terlebih dahulu.

## Aturan Kanal

`PlatformNotification::via`:

1. Tentukan preferensi pengguna (bila ada).
2. Jika kategori dimatikan → tidak ada kanal.
3. Database ditambahkan bila `database_enabled`.
4. Email ditambahkan bila:
   - `email_enabled`,
   - `sim_serti.notification_email_enabled` global aktif,
   - pengguna memiliki email.
5. Bila keduanya mati → notifikasi tidak dikirim.

Kategori `general` tidak memiliki toggle khusus dan mengikuti `database_enabled`/`email_enabled`.

## Prioritas Konfigurasi

| Tingkat | Contoh | Efek |
| --- | --- | --- |
| Global | `NOTIFICATION_EMAIL_ENABLED=false` | Mematikan email untuk semua pengguna. |
| Pengguna | `email_enabled=false` | Mematikan email untuk pengguna tersebut. |
| Kategori | `payment_notifications=false` | Mematikan semua kanal untuk kategori pembayaran. |

Global tidak dapat diaktifkan kembali oleh preferensi pengguna; pengguna hanya dapat mempersempit, bukan memperluas, kebijakan global.

## Form

Form preferensi memuat checkbox untuk lima field di atas. Nilai `0`/`1` divalidasi dan disimpan sebagai boolean. Setelah simpan, pengguna kembali ke halaman preferensi dengan pesan sukses.

## Pengujian

- Preferensi database mematikan penulisan record untuk kategori terkait.
- Preferensi email memilih kanal email saja/database saja.
- Konfigurasi global mematikan email meskipun preferensi pengguna aktif.
- Pengguna tanpa permission ditolak 403.
- Preferensi hanya berlaku untuk pengguna yang bersangkutan.
