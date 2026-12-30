# Alur Status Skema Sertifikasi

Status skema dikelola melalui `App\Enums\SchemeStatus`. Status tidak berubah otomatis karena data dibuat atau diperbarui. Setiap perubahan harus melalui endpoint transisi resmi dengan permission `schemes.change_status`, validasi transisi, alasan bila diwajibkan, dan audit.

## Daftar Status

| Status | Makna Operasional |
| --- | --- |
| `draft` | Skema baru atau hasil versi baru yang belum diajukan. Belum dapat dipakai pendaftaran. |
| `menunggu_verifikasi` | Sudah diajukan dan menunggu pemeriksaan LSP. |
| `aktif` | Terverifikasi, dipublikasikan, dan dapat dipakai sesuai SOP LSP. |
| `perlu_perbaikan` | Dikembalikan untuk diperbaiki; belum operasional. |
| `ditangguhkan` | Sementara tidak dapat dipakai karena evaluasi/penangguhan. |
| `nonaktif` | Tidak dipakai lagi; riwayat tetap tersimpan. |
| `kedaluwarsa` | Masa berlaku berakhir; tidak dapat dipakai untuk pendaftaran baru. |

Status `aktif` **tidak** otomatis berarti skema memenuhi seluruh persyaratan regulasi atau akreditasi. Pemenuhan tetap mengacu pada dokumen resmi dan SOP LSP.

## Matriks Transisi

| Dari | Tujuan yang Diizinkan |
| --- | --- |
| `draft` | `menunggu_verifikasi` (Superadmin juga dapat langsung ke `aktif`) |
| `menunggu_verifikasi` | `aktif`, `perlu_perbaikan` |
| `perlu_perbaikan` | `menunggu_verifikasi` |
| `aktif` | `ditangguhkan`, `nonaktif`, `kedaluwarsa` |
| `ditangguhkan` | `aktif`, `nonaktif` |
| `kedaluwarsa` | `aktif`, `nonaktif` |
| `nonaktif` | `menunggu_verifikasi` |

Transisi lain ditolak oleh service dengan pesan validasi berbahasa Indonesia.

### Jalur Pintas Superadmin

Hanya Superadmin yang dapat melakukan transisi langsung `draft` -> `aktif` tanpa melalui `menunggu_verifikasi`. Admin LSP dan peran lain tetap wajib mengikuti alur normal. Aktivasi langsung tetap mencatat `verified_at`, `verified_by`, `published_at`, `is_active = true`, dan audit `scheme.status_changed` dengan status asal `draft`.

## Alasan Wajib

Alasan wajib diisi untuk transisi ke:

- `perlu_perbaikan`
- `ditangguhkan`
- `nonaktif`
- `kedaluwarsa`

Alasan disimpan pada audit log dan tidak menggantikan catatan internal skema.

## Efek Samping Transisi

| Transisi | Efek |
| --- | --- |
| Ke `menunggu_verifikasi` | Mengisi `submitted_at`, mengosongkan `verified_at`/`verified_by`. |
| Ke `aktif` | Mengisi `verified_at`, `verified_by`, `published_at`, `is_active = true`; versi aktif ikut ditandai `published_at`. |
| Ke `perlu_perbaikan` | Mengisi `verified_at`/`verified_by`; `is_active = false`. |
| Ke `ditangguhkan` | Mengisi `verified_at`/`verified_by`; `is_active = false`. |
| Ke `nonaktif`/`kedaluwarsa` | `is_active = false`; publikasi tidak otomatis dihapus agar jejak audit tetap ada. |

## Aturan Aktivasi

- Aktivasi hanya diizinkan dari status yang tercantum pada matriks.
- Skema dengan `effective_until` yang sudah lewat tidak dapat diaktifkan; masa berlaku harus diperbarui melalui versi baru.
- Pembuatan versi baru tidak pernah mengaktifkan skema otomatis. Versi baru berstatus `draft` atau `menunggu_verifikasi`.
- Verifikasi dan aktivasi tidak boleh dilakukan oleh pihak yang tidak memiliki permission.

## Audit

Setiap transisi mencatat `scheme.status_changed` dengan:

- status asal dan tujuan;
- nilai `is_active` lama/baru;
- alasan bila ada;
- aktor dan waktu;
- ringkasan perubahan.

## Pengarsipan

Pengarsipan bukan status. Pengarsipan memakai soft delete dan hanya untuk Superadmin bila:

- tidak ada pendaftaran/jadwal/sertifikat;
- tidak ada unit kompetensi/instrumen;
- DataScope mengizinkan.

Skema yang sudah digunakan harus dinonaktifkan atau diarsipkan secara logis melalui status, bukan dihapus.

## Hal yang Perlu Dikonfirmasi LSP

- Apakah Direktur atau jabatan lain harus memberikan persetujuan sebelum `aktif`.
- Apakah `ditangguhkan` dapat langsung kembali ke `aktif` tanpa verifikasi ulang.
- Ketentuan otomatis `kedaluwarsa` berdasarkan tanggal (saat ini hanya transisi manual).
- Aturan publikasi dan penarikan skema dari daftar pendaftaran.
