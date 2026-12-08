# Alur Status Mitra

Dokumen ini menjelaskan status kerja sama mitra, transisi yang diizinkan, permission yang dibutuhkan, serta jejak audit pada SIM-SERTI KOMSINDO.

## 1. Status

| Status | Label | Arti operasional |
| --- | --- | --- |
| `draft` | Draft | Data mitra baru dibuat dan belum diajukan. |
| `menunggu_verifikasi` | Menunggu Verifikasi | Data/dokumen diajukan dan menunggu pemeriksaan LSP. |
| `aktif` | Aktif | Kerja sama telah diverifikasi dan mitra operasional. |
| `ditangguhkan` | Ditangguhkan | Kerja sama dihentikan sementara karena alasan tertentu. |
| `nonaktif` | Nonaktif | Kerja sama berakhir/diarsipkan; status final pada alur saat ini. |
| `ditolak` | Ditolak | Pengajuan ditolak dan dapat dikembalikan ke draft untuk perbaikan. |

Hanya status `aktif` yang dianggap operasional. Kolom `is_active` disinkronkan otomatis: `true` untuk `aktif`, `false` untuk status lain. Ini menjaga kompatibilitas dashboard Sprint 05.

## 2. Diagram Transisi

```text
draft ──────────────► menunggu_verifikasi
                            │
                ┌───────────┴───────────┐
                ▼                       ▼
              aktif                  ditolak
             │     │                    │
             │     ▼                    ▼
             │  nonaktif               draft
             ▼
        ditangguhkan
          │        │
          ▼        ▼
        aktif   nonaktif
```

Daftar transisi:

| Dari | Ke | Permission/ability |
| --- | --- | --- |
| `draft` | `menunggu_verifikasi` | `mitras.update` |
| `menunggu_verifikasi` | `aktif` | `mitras.activate` |
| `menunggu_verifikasi` | `ditolak` | `mitras.update` |
| `aktif` | `ditangguhkan` | `mitras.suspend` |
| `aktif` | `nonaktif` | `mitras.archive` |
| `ditangguhkan` | `aktif` | `mitras.activate` |
| `ditangguhkan` | `nonaktif` | `mitras.archive` |
| `ditolak` | `draft` | `mitras.update` |

Transisi di luar tabel ini ditolak oleh service, meskipun request dikirim langsung ke endpoint.

## 3. Aturan Alasan

Alasan **wajib** saat status tujuan adalah:

- `ditangguhkan`
- `ditolak`
- `nonaktif`

Alasan maksimal 1000 karakter. Untuk transisi lain, alasan opsional. Validasi dilakukan dua lapis: `ChangeMitraStatusRequest` dan `MitraManagementService`.

## 4. Otorisasi

Setiap perubahan status:

1. Route memakai middleware `permission:mitras.view` (agar halaman detail dapat diakses), lalu controller memanggil Gate.
2. `MitraPolicy::transition()` memetakan status tujuan ke ability: `activate`, `suspend`, `archive`, atau `update`.
3. Setiap ability memeriksa permission, role administrator LSP (`superadmin`/`admin_lsp`), dan DataScope terhadap mitra.
4. Admin Mitra, Admin TUK, Asesor, dan Asesi tidak dapat mengubah status.

Penyembunyian tombol di UI bukan pengganti pemeriksaan backend.

## 5. Audit

Setiap perubahan status menulis `audit_logs` dengan:

- `action`: `mitra.status_changed`
- `actor_id`, `actor_name`
- `entity_type`, `entity_id` mitra
- `old_values`: status lama dan `is_active` lama
- `new_values`: status baru, `is_active` baru, dan alasan
- `summary`: ringkasan perubahan
- `created_at`: waktu aksi (Asia/Jakarta)

Riwayat dapat dilihat pada tab **Riwayat Perubahan** di detail mitra atau halaman `/mitras/{mitra}/activity`.

## 6. Dampak Status

| Status | Dampak |
| --- | --- |
| `draft` | Mitra belum operasional; dashboard menghitung `is_active = false`. |
| `menunggu_verifikasi` | Belum operasional. |
| `aktif` | Operasional; `is_active = true`. |
| `ditangguhkan` | Tidak operasional; data historis tetap ada. |
| `nonaktif` | Tidak operasional; tidak menghapus pendaftaran/asesmen/sertifikat. |
| `ditolak` | Tidak operasional; dapat diperbaiki dan diajukan ulang. |

Perubahan status **tidak** menghapus data historis dan **tidak** menghapus TUK/akun/dokumen. Penghapusan fisik hanya diizinkan untuk Superadmin bila mitra tidak memiliki TUK, user, asesor, atau pendaftaran; fitur ini tidak tersedia di UI.

## 7. Tanggal Kerja Sama

Tanggal mulai dan akhir kerja sama bersifat informatif dan tidak mengubah status secara otomatis. Status hanya berubah melalui aksi resmi dengan transisi yang valid. Ini mencegah sistem menyimpulkan status legal hanya dari tanggal.

## 8. Contoh Alur

1. Admin LSP membuat mitra → `draft`.
2. Admin LSP melengkapi data dan dokumen → tetap `draft`.
3. Admin LSP mengajukan verifikasi → `menunggu_verifikasi`.
4. Admin LSP memverifikasi → `aktif`.
5. Dokumen kerja sama bermasalah → `ditangguhkan` dengan alasan.
6. Masalah selesai → `aktif` kembali.
7. Kerja sama berakhir → `nonaktif` dengan alasan; seluruh riwayat tetap tersimpan.
