# Alur Status Asesor

## 1. Nilai Status

| Status | Label | Dapat Ditugaskan |
| --- | --- | --- |
| `active` | Aktif | Ya |
| `suspended` | Ditangguhkan | Tidak |
| `inactive` | Tidak Aktif | Tidak |
| `expired` | Kedaluwarsa | Tidak |
| `archived` | Diarsipkan | Tidak |

`is_active` selalu diselaraskan: `true` hanya untuk `active`.

## 2. Matriks Transisi

| Dari | Ke | Alasan Wajib |
| --- | --- | --- |
| `active` | `suspended` | Ya |
| `active` | `inactive` | Ya |
| `active` | `expired` | Ya |
| `active` | `archived` | Ya |
| `suspended` | `active` | Tidak |
| `suspended` | `inactive` | Ya |
| `suspended` | `archived` | Ya |
| `inactive` | `active` | Tidak |
| `inactive` | `archived` | Ya |
| `expired` | `active` | Tidak |
| `expired` | `archived` | Ya |
| `archived` | — | Final |

## 3. Aturan

1. Status hanya berubah melalui `PATCH /assessors/{assessor}/status`.
2. Form edit profil tidak memuat perubahan status dan service mempertahankan status lama.
3. Transisi yang tidak diizinkan ditolak dengan `ValidationException`.
4. Alasan wajib untuk status `suspended`, `inactive`, `expired`, dan `archived`.
5. Setiap perubahan status menghasilkan audit `assessor.status_changed` berisi status lama, status baru, dan alasan.
6. Status `archived` bersifat final; pengarsipan terpisah memakai soft delete dan hanya untuk Superadmin tanpa riwayat operasional.

## 4. Kaitan dengan Penugasan

Penjadwalan/penugasan asesor berada pada Sprint 15–16. Modul tersebut wajib memeriksa `is_active` dan status `active` sebelum menugaskan asesor. Sprint 08 hanya menyediakan field `isOperational()` dan scope `active()` untuk dipakai modul berikutnya.
