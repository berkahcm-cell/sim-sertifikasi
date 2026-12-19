# Alur Pembayaran dan Status

## Status Invoice

| Status | Arti | Dapat dibayar |
| --- | --- | --- |
| `draft` | Invoice baru, item masih dapat diubah. | Tidak |
| `issued` | Invoice diterbitkan dan menunggu pembayaran. | Ya |
| `partially_paid` | Ada pembayaran terverifikasi tetapi belum mencapai total. | Ya |
| `paid` | Total pembayaran terverifikasi minimal sama dengan total invoice. | Tidak |
| `overdue` | Melewati jatuh tempo dan belum lunas. | Ya |
| `cancelled` | Dibatalkan dengan alasan. | Tidak |

Transisi utama:

```text
draft ──issue──> issued ──verified payment──> partially_paid ──verified payment──> paid
   │                │                                │
   └──cancel──> cancelled <──cancel──┘                └──overdue──> overdue
```

Invoice yang sudah `paid` atau `cancelled` tidak dapat dibatalkan. Invoice dengan pembayaran terverifikasi juga tidak dapat dibatalkan sebelum refund dicatat.

## Status Pembayaran

| Status | Arti | Dihitung sebagai penerimaan |
| --- | --- | --- |
| `pending` | Pembayaran dicatat, belum diajukan/diverifikasi. | Tidak |
| `submitted` | Bukti/pembayaran diajukan untuk verifikasi. | Tidak |
| `under_review` | Admin LSP sedang memeriksa. | Tidak |
| `verified` | Pembayaran sah dan diterima. | Ya |
| `rejected` | Ditolak dengan alasan wajib. | Tidak |
| `cancelled` | Dibatalkan sebelum verifikasi. | Tidak |
| `refunded` | Dana dikembalikan setelah verifikasi. | Tidak |

Kolom warisan `payments.status` (`PaymentStatus`) tetap disinkronkan:

| Status baru | Status warisan |
| --- | --- |
| `pending`, `submitted`, `under_review` | `pending` |
| `verified` | `paid` |
| `rejected` | `failed` |
| `cancelled` | `cancelled` |
| `refunded` | `refunded` |

## Metode Pembayaran

- `bank_transfer`: transfer manual dengan bukti.
- `cash`: tunai, hanya Admin LSP/Superadmin dan hanya bila `allow_cash` aktif.
- `payment_gateway`: dibuat melalui tombol gateway, bukan formulir manual.
- `other`: metode lain yang dicatat admin.

## Alur Manual

1. **Pencatatan** (`PaymentService::create`):
   - Invoice harus `issued`, `partially_paid`, atau `overdue`.
   - Nominal harus > 0 dan tidak melebihi sisa tagihan dikurangi pembayaran yang masih menunggu.
   - Pembayaran sebagian mengikuti toggle dan minimum dari `payment_settings`.
   - Jika bukti langsung diunggah atau metode tunai, status menjadi `submitted`; jika tidak, `pending`.
2. **Pengajuan** (`submit`): status `pending`/`rejected` dapat diajukan; selain tunai wajib sudah memiliki bukti.
3. **Unggah bukti** (`submitProof`): status menjadi `submitted`, alasan penolakan lama dibersihkan.
4. **Mulai review** (`startReview`): hanya dari `submitted` menjadi `under_review`.
5. **Verifikasi** (`verify`): hanya dari `submitted`/`under_review`; nominal total tidak boleh melebihi total invoice. Invoice dihitung ulang dan notifikasi dikirim.
6. **Penolakan** (`reject`): alasan minimal 5 karakter; invoice dihitung ulang.
7. **Pembatalan** (`cancel`): hanya untuk status belum terverifikasi; pembayaran terverifikasi harus melalui refund.
8. **Refund** (`refund`): hanya untuk status `verified`, alasan minimal 5 karakter, lalu invoice dihitung ulang.

## Perhitungan Invoice

`InvoiceService::recalculateStatus` menghitung hanya pembayaran `verified`:

```text
verified >= total          -> paid
verified > 0               -> partially_paid (atau overdue bila lewat jatuh tempo)
draft                      -> tetap draft
lewat jatuh tempo          -> overdue
selain itu                 -> issued
```

Pembayaran `pending`, `submitted`, dan `under_review` mengurangi sisa yang boleh dibayar (reservasi) tetapi tidak pernah melunasi invoice.

## Payment Gateway Opsional

Driver default `null` (tidak ada provider dikarang). Bila `PAYMENT_GATEWAY_DRIVER=configured`, adapter HMAC generik dipakai:

- `initiate`: membuat pembayaran `pending` untuk sisa tagihan dan transaksi gateway.
- Webhook: `POST /api/payments/webhook/{provider?}`.
- Signature dibaca dari `X-Payment-Signature` atau `X-Signature`, dihitung HMAC-SHA256 atas raw body dengan `PAYMENT_GATEWAY_WEBHOOK_SECRET`.
- Signature tidak valid → 401; gateway belum dikonfigurasi → 503.
- Idempotensi: unique `(provider, provider_transaction_id)` dan `processed_at`.
- Nominal webhook yang tidak sesuai → 422 dan transaksi ditandai `amount_mismatch`.
- Hanya webhook bertanda tangan valid yang boleh memverifikasi pembayaran. Redirect browser tidak pernah menandai lunas.

## Notifikasi yang Terkait

| Event | Penerima |
| --- | --- |
| `invoice.issued` | Asesi |
| `invoice.due_soon` | Asesi |
| `invoice.paid` | Asesi |
| `payment.submitted` | Asesi dan Admin LSP aktif |
| `payment.under_review` | Asesi |
| `payment.verified` | Asesi |
| `payment.rejected` | Asesi |

Detail ada di [Events Notifikasi](../notifications/notification-events.md).

## Aturan Penting

- Pembayaran terverifikasi tidak dapat dihapus atau diubah menjadi status lain tanpa jejak; refund membuat catatan baru pada riwayat.
- Semua aksi finansial menulis `audit_logs` tanpa menyimpan isi bukti atau rahasia gateway.
- Nomor invoice/pembayaran dibuat di dalam transaksi dengan advisory lock PostgreSQL dan unique index.
- Tanggal dan waktu memakai `Asia/Jakarta`.
