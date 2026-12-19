# Pusat Notifikasi

## Halaman Daftar

`GET /notifications` menampilkan notifikasi milik pengguna yang sedang login.

Fitur:

- Filter kategori (`payment`, `certificate`, `assessment`, `general`).
- Filter status `unread` atau `read`.
- Judul, pesan, waktu, kategori, dan tautan aksi.
- Pagination.
- Tombol tandai satu notifikasi sebagai dibaca.
- Tombol tandai semua sebagai dibaca.

Semua query memakai `user_id` pengguna. Pengguna tidak dapat melihat notifikasi pengguna lain.

## Tandai Dibaca

- `POST /notifications/{notification}/read`: memeriksa kepemilikan; jika bukan milik pengguna → 404.
- `POST /notifications/read-all`: hanya memperbarui notifikasi milik pengguna.
- Status berubah menjadi `read` dan `read_at` diisi.

## Kanal

| Kanal | Implementasi |
| --- | --- |
| Database | `PlatformDatabaseChannel` menulis ke tabel `notifications`. |
| Email | `MailChannel` Laravel dengan `PlatformNotification::toMail`. |

Notifikasi bersifat `ShouldQueue`. Pada pengujian dan konfigurasi default, antrean dapat berjalan sinkron.

## Status Record

| Status | Arti |
| --- | --- |
| `pending` | Dibuat tetapi belum dikirim (warisan). |
| `sent` | Berhasil ditulis/dikirim. |
| `failed` | Pengiriman gagal (warisan). |
| `read` | Sudah dibaca pengguna. |

## Email

- Subjek: `[SIM-SERTI KOMSINDO] {judul}`.
- Sapaan: `Halo {nama},`.
- Isi: pesan dan `Kategori: {label}.`.
- Tombol `Buka SIM-SERTI` bila `url` tersedia.
- Penutup menyebut organisasi dari `sim_serti.organization`.
- Email hanya dikirim bila `notification_email_enabled=true`, preferensi email aktif, kategori aktif, dan email pengguna terisi.

## Navigasi

- Navbar menampilkan tautan pusat notifikasi.
- Sidebar menyediakan menu Notifikasi untuk role yang memiliki permission.
- `MenuBuilder` menyertakan entri notifikasi dan pembayaran sesuai permission.

## Keamanan

- Permission `notifications.view` diperiksa pada setiap route.
- Kepemilikan record diperiksa di controller/service.
- Output Blade memakai escaping default; tidak ada HTML mentah dari data notifikasi.
- Tidak ada data sensitif (token, isi bukti, kredensial) yang dikirim ke pusat notifikasi.

## Batasan

- Belum ada notifikasi real-time/websocket; halaman diperbarui saat dimuat ulang.
- Belum ada pengelompokan thread atau arsip notifikasi.
- Email bergantung pada konfigurasi mailer lingkungan.
