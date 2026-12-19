# Data Dictionary Notifikasi

## `notifications`

Tabel warisan dari Sprint 02, diperluas secara aditif.

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | :---: | --- | --- |
| `id` | bigint | tidak | auto | Primary key. |
| `user_id` | bigint FK `users` | ya | null | Penerima; null on delete. |
| `notifiable_type` | varchar(255) | ya | null | Tipe objek terkait (morph). |
| `notifiable_id` | bigint | ya | null | ID objek terkait. |
| `type` | varchar(100) | tidak | — | Tipe event, mis. `invoice.issued`. |
| `event_key` | varchar(150) | ya | null | Kunci idempotensi per pengguna. |
| `category` | varchar(60) | ya | null | `payment`, `certificate`, `assessment`, `general`. |
| `title` | varchar(255) | tidak | — | Judul. |
| `message` | text | tidak | — | Pesan. |
| `url` | varchar(500) | ya | null | Tautan aksi. |
| `channel` | varchar(30) | tidak | `database` | Kanal asal. |
| `email_status` | varchar(30) | ya | null | Status email bila relevan. |
| `status` | varchar(30) | tidak | `pending` (`NotificationStatus`) | `pending`, `sent`, `read`. |
| `read_at` | timestamp | ya | null | Waktu dibaca. |
| `sent_at` | timestamp | ya | null | Waktu dikirim. |
| `data` | jsonb | ya | null | Payload tambahan tanpa data sensitif. |
| `created_at`, `updated_at` | timestamp | ya | — | Timestamp. |

Indeks: `user_id`, `status`, `read_at`, `type`, `(user_id, read_at)`, `event_key`, `category`.

Catatan: data platform menggunakan kolom top-level `event_key`; notifier legacy dapat menyimpan `event_key` di dalam `data`. Keduanya tidak dicampur untuk event yang sama agar tidak terjadi duplikasi.

## `notification_preferences`

| Kolom | Tipe | Null | Default | Keterangan |
| --- | --- | :---: | --- | --- |
| `id` | bigint | tidak | auto | Primary key. |
| `user_id` | bigint FK `users` | tidak | — | Unik; cascade delete. |
| `email_enabled` | boolean | tidak | true | Kanal email. |
| `database_enabled` | boolean | tidak | true | Kanal database. |
| `payment_notifications` | boolean | tidak | true | Kategori pembayaran. |
| `certificate_notifications` | boolean | tidak | true | Kategori sertifikat. |
| `assessment_notifications` | boolean | tidak | true | Kategori asesmen. |
| `created_at`, `updated_at` | timestamp | ya | — | Timestamp. |

## Enum `NotificationStatus`

| Nilai | Label | Keterangan |
| --- | --- | --- |
| `pending` | Menunggu | Record dibuat, belum terkirim. |
| `sent` | Terkirim | Berhasil ditulis/dikirim. |
| `failed` | Gagal | Pengiriman gagal. |
| `read` | Dibaca | Pengguna telah membaca. |

## Contoh Payload `data`

```json
{
  "invoice_id": 12,
  "invoice_number": "INV/2026/000012",
  "total_amount": 500000,
  "due_date": "2026-12-31"
}
```

Payload tidak boleh memuat:

- Isi berkas bukti pembayaran.
- Password, token, atau signature.
- Kredensial payment gateway.
- Data pribadi yang tidak diperlukan untuk notifikasi.

## Relasi

- `Notification::user()` → `User`.
- `Notification::notifiable()` → morph ke objek terkait (invoice, payment, jadwal, hasil, keputusan, sertifikat).
- `NotificationPreference` tidak memiliki relasi khusus selain `user_id`.

## Retensi

Belum ada kebijakan penghapusan otomatis. Record dapat dibersihkan manual atau melalui pekerjaan terjadwal di masa depan tanpa mengubah skema.
