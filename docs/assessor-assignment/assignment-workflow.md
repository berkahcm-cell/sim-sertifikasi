# Alur Kerja Penugasan Asesor

## Status Penugasan

Status disimpan pada `schedule_assessors.status` dan menggunakan enum `App\Enums\AssessorAssignmentStatus`.

| Status | Label | Aktif | Siap | Dapat direspons | Keterangan |
| --- | --- | :---: | :---: | :---: | --- |
| `pending` | Menunggu | ya | tidak | ya | Status awal data historis; dapat dikonfirmasi Admin LSP |
| `offered` | Ditawarkan | ya | tidak | ya | Penawaran baru dikirim ke asesor |
| `accepted` | Diterima Asesor | ya | ya | tidak | Asesor menerima penawaran |
| `rejected` | Ditolak Asesor | tidak | tidak | tidak | Asesor menolak dengan alasan wajib |
| `confirmed` | Dikonfirmasi | ya | ya | tidak | Admin LSP mengonfirmasi penugasan |
| `replaced` | Diganti | tidak | tidak | tidak | Penugasan lama diganti asesor lain |
| `cancelled` | Dibatalkan | tidak | tidak | tidak | Penugasan dibatalkan dengan alasan |
| `completed` | Selesai | tidak | tidak | tidak | Penugasan selesai bersama jadwal |

Status aktif (`pending`, `offered`, `accepted`, `confirmed`) menempati slot asesor. Status `accepted` dan `confirmed` dihitung sebagai kesiapan pelaksanaan. Status `rejected`, `replaced`, `cancelled`, dan `completed` tidak dihitung sebagai penugasan aktif.

## Peran

| Nilai | Label | Keterangan |
| --- | --- | --- |
| `lead_assessor` | Asesor Utama | Hanya boleh satu penugasan aktif per jadwal |
| `member_assessor` | Anggota Tim | Anggota tim asesor |
| `observer` | Pengamat | Tidak dihitung sebagai asesor utama |
| `member` | Anggota | Nilai pivot lama; dipertahankan untuk data historis dan tidak dapat dipilih pada form |

## Transisi Utama

```text
offered ──accept──> accepted ──confirm──> confirmed ──complete──> completed
   │                    │                     │
   ├──reject──> rejected│                     ├──replace──> replaced
   │                    │                     │
   └──confirm───────────┴──confirm────────────┘
                        │
                        └──cancel──> cancelled
```

- `pending` diperlakukan seperti `offered` untuk respons dan konfirmasi.
- `replace` hanya berlaku untuk penugasan `pending`, `offered`, `accepted`, atau `confirmed`.
- `cancel` hanya berlaku untuk penugasan aktif.
- `completed` dijalankan otomatis saat jadwal asesmen diselesaikan.

## Langkah Operasional

### 1. Menawarkan Penugasan

Admin LSP membuka **Penugasan Asesor → Jadwal Butuh Asesor**, memilih jadwal, lalu **Tugaskan Asesor**.

Saat penawaran dikirim, backend:

1. mengunci baris jadwal (`lockForUpdate`);
2. memastikan status jadwal masih dapat menerima penugasan (`draft`, `open`, `full`, `confirmed`, `scheduled`);
3. mengevaluasi ulang kelayakan asesor;
4. menolak asesor `ineligible`;
5. meminta persetujuan `acknowledge_review` untuk asesor `needs_review`;
6. membuat nomor penugasan `TGS-YYYYMMDD-NNNN`;
7. menyimpan status `offered`;
8. mencatat riwayat `offered`, audit log, dan notifikasi in-app.

### 2. Respons Asesor

Asesor membuka **Penugasan Saya** dan hanya melihat penugasan miliknya.

- **Terima** mengubah status menjadi `accepted`, mengisi `responded_at` dan `accepted_at`, mencatat riwayat, audit, dan notifikasi ke Admin LSP.
- **Tolak** mewajibkan alasan minimal 5 karakter, mengisi `rejection_reason` dan `rejected_at`, mencatat riwayat, audit, dan notifikasi ke Admin LSP.

Asesor tidak dapat menerima atau menolak penugasan asesor lain. Percobaan tersebut menghasilkan HTTP 403.

### 3. Konfirmasi Admin LSP

Admin LSP mengonfirmasi penugasan yang masih `pending`, `offered`, atau `accepted`. Status berubah menjadi `confirmed`, `confirmed_at` diisi, dan riwayat `confirmed` dicatat.

### 4. Penggantian Asesor

Penggantian memerlukan asesor pengganti dan alasan minimal 5 karakter. Backend:

1. mengevaluasi kelayakan asesor pengganti;
2. mengubah penugasan lama menjadi `replaced`, mengisi `replaced_at` dan `replacement_reason`;
3. membuat penugasan baru berstatus `offered`;
4. menautkan `replaced_by_assignment_id`;
5. mencatat riwayat pada penugasan lama dan baru;
6. mengirim notifikasi ke asesor lama dan asesor pengganti.

Baris lama tidak dihapus sehingga riwayat tetap utuh. Status `replaced` tidak menempati slot, sehingga asesor lama dapat ditugaskan kembali pada jadwal yang sama di masa mendatang.

### 5. Pembatalan Penugasan

Admin LSP membatalkan penugasan aktif dengan alasan minimal 5 karakter. Status berubah menjadi `cancelled`, `cancelled_at` dan `cancellation_reason` diisi, riwayat dan notifikasi dicatat. Slot asesor menjadi bebas.

### 6. Penyelesaian

Saat jadwal asesmen diselesaikan, seluruh penugasan aktif pada jadwal tersebut diubah menjadi `completed` dan riwayat `completed` dicatat.

## Riwayat dan Audit

Setiap aksi penugasan menulis dua jejak:

1. **`assessor_assignment_histories`** — status lama/baru, aksi, catatan, pelaku, waktu, dan metadata (misalnya hasil kelayakan atau nomor penugasan pengganti).
2. **`audit_logs`** — aksi `assessor_assignment.*` dengan nilai lama/baru.

Riwayat ditampilkan pada halaman detail Admin LSP dan halaman **Penugasan Saya**.

## Notifikasi

| Event | Penerima | Tipe |
| --- | --- | --- |
| Penawaran dikirim | Asesor | `assessor_assignment.offered` |
| Penugasan diterima | Admin LSP | `assessor_assignment.accepted` |
| Penugasan ditolak | Admin LSP | `assessor_assignment.rejected` |
| Penugasan diganti | Asesor lama + asesor baru | `assessor_assignment.replaced`, `assessor_assignment.offered` |
| Penugasan dibatalkan | Asesor | `assessor_assignment.cancelled` |

Notifikasi memakai `data.event_key` untuk mencegah duplikasi saat aksi diulang.
