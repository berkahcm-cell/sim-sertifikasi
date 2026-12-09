# Alur Status TUK

Sprint 07 menggunakan `App\Enums\TukStatus`. Status disimpan sebagai string pada `tuks.status` dan di-cast ke enum oleh model.

## 1. Daftar Status

| Nilai | Label | Arti | `is_active` |
| --- | --- | --- | --- |
| `draft` | Draft | TUK baru dibuat dan masih dilengkapi. | `false` |
| `menunggu_verifikasi` | Menunggu Verifikasi | Diajukan untuk diverifikasi LSP. | `false` |
| `aktif` | Aktif | Disetujui dan boleh digunakan untuk aktivitas asesmen. | `true` |
| `perlu_perbaikan` | Perlu Perbaikan | Verifikasi menemukan kekurangan. | `false` |
| `ditangguhkan` | Ditangguhkan | Operasional dihentikan sementara. | `false` |
| `nonaktif` | Nonaktif | Tidak lagi digunakan; status final. | `false` |
| `ditolak` | Ditolak | Pengajuan ditolak dan dapat dikembalikan ke draft. | `false` |

## 2. Diagram Transisi

```text
                 +-------------------------+
                 |          draft          |
                 +------------+------------+
                              |
                              | ajukan
                              v
                 +-------------------------+
                 |   menunggu_verifikasi   |
                 +---+---------+--------+--+
                     |         |        |
             setujui |  revisi | tolak  |
                     v         v        v
              +-----------+ +----------------+ +-----------+
              |   aktif   | |perlu_perbaikan | | ditolak   |
              +-----+-----+ +-------+--------+ +-----+-----+
                    |               |                |
        tangguhkan  |      ajukan    |       kembalikan
        / nonaktif  |      ulang     |       ke draft
                    v               v                v
          +------------------+   (menunggu)       (draft)
          | ditangguhkan     |
          +----+--------+----+
               |        |
        aktifkan|        | nonaktif
               v        v
            (aktif)  +-----------+
                     | nonaktif  |
                     +-----------+
```

## 3. Daftar Transisi yang Diizinkan

| Dari | Ke |
| --- | --- |
| `draft` | `menunggu_verifikasi` |
| `menunggu_verifikasi` | `aktif`, `perlu_perbaikan`, `ditolak` |
| `perlu_perbaikan` | `menunggu_verifikasi` |
| `aktif` | `ditangguhkan`, `nonaktif` |
| `ditangguhkan` | `aktif`, `nonaktif` |
| `ditolak` | `draft` |
| `nonaktif` | — (final) |

Transisi di luar daftar ini ditolak oleh service dengan error validasi pada field `status`, walaupun payload dimanipulasi.

## 4. Permission per Transisi

`TukPolicy::transition()` memetakan status tujuan ke ability:

| Status tujuan | Ability | Permission |
| --- | --- | --- |
| `aktif` | `activate` | `tuks.activate` |
| `ditangguhkan`, `nonaktif` | `suspend` | `tuks.suspend` |
| `menunggu_verifikasi`, `perlu_perbaikan`, `ditolak`, `draft` | `verify` | `tuks.verify` |

Seluruh transisi juga mensyaratkan peran administrator LSP (Superadmin/Admin LSP). Admin TUK tidak memiliki permission verify/activate/suspend, sehingga tidak dapat memverifikasi TUK sendiri.

## 5. Alasan Wajib

Alasan wajib diisi ketika status tujuan adalah:

- `perlu_perbaikan`;
- `ditolak`;
- `ditangguhkan`;
- `nonaktif`.

Validasi dilakukan dua kali:

1. `ChangeTukStatusRequest` menolak request tanpa alasan.
2. `TukManagementService::changeStatus()` memeriksa `requiresReason()` sebagai pertahanan berlapis.

## 6. Efek Samping Transisi

| Status tujuan | Efek |
| --- | --- |
| `menunggu_verifikasi` | `submitted_at = now()`, `verified_at`/`verified_by` dikosongkan. |
| `aktif` | `verified_at = now()`, `verified_by = aktor`, `is_active = true`. |
| `perlu_perbaikan`, `ditolak` | `verified_at = now()`, `verified_by = aktor`, `is_active = false`. |
| `ditangguhkan`, `nonaktif` | `is_active = false`. |
| `draft` | Tidak mengubah `is_active` selain turunannya. |

Perubahan status **tidak** menghapus fasilitas, dokumen, jadwal, asesmen, atau audit log.

## 7. Audit

Setiap perubahan status menulis `audit_logs` dengan:

- `action = tuk.status_changed`;
- `old_values`: status lama dan `is_active`;
- `new_values`: status baru, `is_active`, dan alasan;
- `summary` berisi nama TUK, status lama/baru, dan alasan.

## 8. Catatan Implementasi

- Status lama `EntityStatus` dipetakan ke `TukStatus` oleh migration Sprint 07.
- `is_active` dipertahankan untuk kompatibilitas dashboard, tetapi kebenarannya diturunkan dari status.
- Status `nonaktif` bersifat final; reaktivasi harus melalui proses/kebijakan LSP di luar Sprint 07.
- Tanggal `valid_until` tidak otomatis mengubah status; perubahan tetap melalui transisi resmi.
