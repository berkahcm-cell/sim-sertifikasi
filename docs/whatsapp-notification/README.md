# WhatsApp Notification & Certification Progress (Sprint 21C)

Modul `app/Modules/WhatsAppNotification/` menyediakan notifikasi WhatsApp **Click-to-Chat** (`https://wa.me`) dari Admin LSP dan Asesor yang ditugaskan, serta indikator **Progress Sertifikasi** yang dihitung dari data aktual modul terkait.

> Modul ini **tidak** memakai WhatsApp Business API, gateway, atau broadcast otomatis. Status `confirmed_sent` adalah **konfirmasi manual pengirim**, bukan bukti pengiriman atau penerimaan dari WhatsApp.

## Daftar Dokumen

| Dokumen | Isi |
| --- | --- |
| [audit.md](audit.md) | Audit awal sumber data, modul, RBAC, dan keputusan desain |
| [architecture.md](architecture.md) | Arsitektur modul, tabel, status, route, dan integrasi |
| [number-management.md](number-management.md) | Sumber nomor pengirim/penerima, normalisasi E.164, validasi, dan pengaturan nomor |
| [templates.md](templates.md) | 13 template default, kategori, 15 placeholder, validasi, dan audit perubahan |
| [admin-flow.md](admin-flow.md) | Alur Admin LSP: kirim satu/banyak asesi, pratinjau, buka WhatsApp, konfirmasi manual, riwayat |
| [assessor-flow.md](assessor-flow.md) | Alur Asesor: hanya asesi yang ditugaskan, sumber nomor `assessors.phone`, IDOR |
| [progress-integration.md](progress-integration.md) | 10 indikator progress dari data aktual dan batas penafsiran keputusan kompetensi |
| [security-click-to-chat.md](security-click-to-chat.md) | RBAC, scoping, privasi, retensi, batas Click-to-Chat, dan CSV export |
| [testing-guide.md](testing-guide.md) | Skenario pengujian otomatis dan manual |

## Permission

| Permission | Superadmin | Admin LSP | Asesor | Admin Mitra / Admin TUK / Direktur / Asesi |
| --- | --- | --- | --- | --- |
| `whatsapp.view` | Ya | Ya | Ya | Tidak |
| `whatsapp.send.admin` | Ya | Ya | Tidak | Tidak |
| `whatsapp.send.assessor` | Tidak* | Tidak | Ya | Tidak |
| `whatsapp.template.view` | Ya | Ya | Ya | Tidak |
| `whatsapp.template.manage` | Ya | Ya | Tidak | Tidak |
| `whatsapp.history.view` | Ya | Ya | Ya (hanya milik sendiri) | Tidak |
| `whatsapp.history.export` | Ya | Ya | Tidak | Tidak |

\* Superadmin dapat mengirim melalui jalur Admin LSP karena memiliki seluruh permission katalog; policy tetap membatasi role pengirim pada `admin_lsp`/`superadmin` untuk jalur admin dan `asesor` untuk jalur asesor.

## Menu Sidebar

Section **WHATSAPP & PROGRESS** (hanya tampil sesuai permission):

1. Dashboard WhatsApp
2. Kirim Notifikasi
3. Progress Sertifikasi
4. Template Pesan
5. Riwayat Notifikasi
6. Pengaturan Nomor Pengirim

## Ringkasan Konfigurasi

`config/sim_serti.php` → `whatsapp`:

| Key | Default | Env |
| --- | --- | --- |
| `retention_days` | 365 | `WHATSAPP_LOG_RETENTION_DAYS` |
| `max_bulk_recipients` | 50 | `WHATSAPP_MAX_BULK_RECIPIENTS` |
| `per_page` | 20 | `WHATSAPP_PER_PAGE` |
| `template_max_length` | 10000 | - |
| `message_max_length` | 5000 | - |

Scheduler harian `whatsapp:prune-logs` berjalan pada `03:45 Asia/Jakarta` melalui `routes/console.php`.
