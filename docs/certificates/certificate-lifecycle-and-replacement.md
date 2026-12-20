# Siklus Hidup, Kedaluwarsa, dan Penggantian Sertifikat

## 1. Status dan transisi

| Status | Label |
| --- | --- |
| `not_issued` | Belum Diterbitkan |
| `issued` | Diterbitkan |
| `active` | Aktif |
| `suspended` | Ditangguhkan |
| `expired` | Kedaluwarsa |
| `revoked` | Dicabut |
| `replaced` | Digantikan |

Penerbitan menghasilkan status `issued`. Seluruh transisi dilakukan dalam
transaksi dengan `lockForUpdate` pada baris sertifikat, menulis
`certificate_histories`, dan menulis `audit_logs`.

| Aksi | Diizinkan dari | Menjadi | Field yang diisi |
| --- | --- | --- | --- |
| Aktivasi | `issued` | `active` | `activated_at`, `suspended_by` bila relevan |
| Penangguhan | `active` | `suspended` | `suspension_reason` (min 10 karakter), `suspended_at`, `suspended_by` |
| Pengaktifan kembali | `suspended` | `active` | membersihkan `suspension_reason`, `suspended_at`, `suspended_by` |
| Pencabutan | `issued`, `active`, `suspended` | `revoked` | `revoked_at`, `revoked_by`, `revocation_reason` (min 10 karakter) |
| Kedaluwarsa | `issued`, `active` dan `valid_until < hari ini` | `expired` | `expired_at` |
| Penggantian | `issued`, `active`, `suspended`, `expired` | `replaced` | `replaced_at`, metadata penggantian |

`revoked`, `replaced`, dan `expired` tidak dapat dikembalikan ke status aktif
atau ditangguhkan melalui endpoint siklus hidup. Pencabutan bersifat terminal.
Setiap penolakan transisi mengembalikan galat validasi pada kunci `status`.

## 2. Kedaluwarsa otomatis

`CertificateStatusService::expireDue()` memproses sertifikat `issued/active`
yang `valid_until`-nya sebelum tanggal WIB hari ini, per batch 100 dengan kunci
baris. Operasi idempoten dan mencatat riwayat/audit `certificate.expired`.

Command `certificates:expire` dijadwalkan harian pukul 00:10
(`routes/console.php`) dan mencetak jumlah sertifikat yang diproses. Status
efektif publik juga menghitung `expired` bila tanggal berlaku telah lewat
meskipun job belum berjalan.

## 3. Penggantian sertifikat

Tabel `certificate_replacements` menyimpan permintaan dengan status `pending`,
`completed`, atau `rejected`. Partial unique index
`certificate_replacements_pending_unique` menjamin hanya satu permintaan
pending per sertifikat.

Alur:

1. **Ajukan** — `POST /certificates/{certificate}/replacement` (`reason` min 10
   karakter). Sertifikat harus berstatus yang dapat digantikan, keputusan final
   `competent` aktif harus tersedia, dan tidak ada permintaan pending lain.
   Riwayat `replacement_requested`, audit `certificate.replacement_requested`.
2. **Tolak** — `POST /certificates/{certificate}/replacement/{replacement}/reject`
   dengan `review_notes` min 10 karakter. Status permintaan menjadi `rejected`,
   sertifikat lama tidak berubah, riwayat `replacement_rejected`, audit
   `certificate.replacement_rejected`. Setelah ditolak, permintaan baru boleh
   diajukan.
3. **Setujui** — `POST /certificates/{certificate}/replacement/{replacement}/approve`
   dengan `review_notes` opsional:
   - Sertifikat lama ditandai `replaced` (`replaced_at`, metadata
     `is_superseded`, relasi permintaan) dan riwayat `replaced`.
   - Sertifikat baru diterbitkan melalui `CertificateIssuanceService` (tetap
     melewati 12 pemeriksaan, nomor baru, token baru, snapshot, QR, PDF baru)
     dengan `replacement_of_certificate_id` dan metadata permintaan.
   - Relasi dua arah disimpan pada metadata sertifikat lama, riwayat
     `replacement_issued` pada sertifikat baru, permintaan menjadi `completed`,
     serta audit `certificate.replaced` dan `certificate.replacement_completed`.
   - Bila penerbitan baru gagal, seluruh transaksi dibatalkan sehingga sertifikat
     lama tidak tertinggal dalam status `replaced`.

Sertifikat lama dan baru sama-sama tersimpan sebagai riwayat; dokumen lama
tidak dihapus. Verifikasi publik sertifikat lama menampilkan `Digantikan`
(tidak valid), sedangkan sertifikat baru tampil `Diterbitkan`. Route replacement
memeriksa kepemilikan permintaan terhadap sertifikat pada URL sehingga
permintaan lintas sertifikat ditolak 404.

## 4. Notifikasi dan observer

`CertificateObserver` (terdaftar di `AppServiceProvider`) memancarkan notifikasi
platform untuk perubahan status `issued/ready`, `suspended`, `revoked`, dan
`replaced`, tanpa mengubah logika modul sertifikat. Kegagalan pengiriman route
notifikasi ditangani aman.
