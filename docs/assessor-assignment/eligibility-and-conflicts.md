# Kelayakan, Benturan, dan Ketersediaan Asesor

Semua pemeriksaan berjalan di backend melalui `AssessorEligibilityService`. UI hanya menampilkan hasil dan alasan; keputusan akhir tetap divalidasi ulang saat penawaran disimpan.

## Hasil Kelayakan

Enum `App\Enums\AssessorEligibilityResult`:

| Nilai | Label | Dapat ditugaskan |
| --- | --- | :---: |
| `eligible` | Memenuhi Syarat | ya |
| `needs_review` | Perlu Pemeriksaan Manual | ya, dengan `acknowledge_review=1` |
| `ineligible` | Tidak Memenuhi Syarat | tidak |

Hasil tidak menyembunyikan asesor bermasalah. Kandidat tetap tampil beserta alasannya agar Admin LSP dapat menindaklanjuti.

## Urutan Pemeriksaan

### A. Status Asesor dan Akun

| Pemeriksaan | Kondisi gagal | Dampak |
| --- | --- | --- |
| Profil asesor aktif | Status bukan `active` atau `is_active` false | `ineligible` |
| Akun pengguna terhubung | `user_id` kosong | `ineligible` |
| Akun pengguna aktif | `users.is_active` false | `ineligible` |

### B. Kewenangan Skema

Asesor harus memiliki baris `assessor_schemes` dengan:

- `scheme_id` sama dengan skema jadwal;
- `is_active = true`;
- `expires_at` kosong atau tidak lebih awal dari tanggal asesmen.

Kegagalan menghasilkan `ineligible` dengan alasan yang menyebut skema atau tanggal kedaluwarsa.

### C. Sertifikat dan Kualifikasi

| Pemeriksaan | Kondisi | Dampak |
| --- | --- | --- |
| Sertifikat asesor | `certificate_expires_at` lebih awal dari tanggal asesmen | `ineligible` |
| Kualifikasi aktif | Tidak ada `assessor_qualifications` dengan `is_active = true` | `needs_review` |
| Kualifikasi kedaluwarsa | Ada kualifikasi aktif yang `expires_at` lebih awal dari tanggal asesmen | `needs_review` |

Kualifikasi yang perlu ditinjau tidak otomatis menggagalkan penugasan, tetapi Admin LSP wajib mencentang persetujuan pemeriksaan manual.

### D. Benturan Jadwal dan Ketersediaan

Benturan penugasan memakai aturan interval:

```text
start_a < end_b AND end_a > start_b
```

Dua jadwal pada tanggal yang sama dianggap bentrok bila interval waktunya bertumpang tindih. Jadwal yang bersentuhan tepat di batas (misalnya 08.00–10.00 dan 10.00–12.00) tidak dianggap bentrok.

Penugasan yang dihitung sebagai benturan hanya penugasan aktif (`pending`, `offered`, `accepted`, `confirmed`) pada jadwal aktif. Penugasan `rejected`, `replaced`, `cancelled`, dan `completed` diabaikan.

Ketersediaan asesor diperiksa dari `assessor_availability`:

- status selain `available` menghalangi penugasan;
- tanggal harus sama dengan tanggal jadwal;
- bila `start_time`/`end_time` kosong, blokir berlaku sepanjang hari;
- bila diisi, interval ketersediaan memakai aturan tumpang tindih yang sama.

Setiap benturan menghasilkan `ineligible` dengan alasan yang menyebut nomor jadwal atau status ketersediaan.

### E. Duplikasi dan Asesor Utama

| Pemeriksaan | Kondisi gagal | Dampak |
| --- | --- | --- |
| Belum ditugaskan | Sudah ada penugasan aktif untuk asesor yang sama pada jadwal | `ineligible` |
| Slot asesor utama | Peran `lead_assessor` dan sudah ada asesor utama aktif | `ineligible` |

Bila beberapa masalah sekaligus terjadi, seluruh alasan `ineligible` dikembalikan. Alasan `needs_review` hanya dikembalikan bila tidak ada alasan `ineligible`.

## Contoh Hasil

```json
{
  "status": "ineligible",
  "label": "Tidak Memenuhi Syarat",
  "reasons": [
    "Asesor sudah ditugaskan pada jadwal JAD-20261214-0003 (14-12-2026, 11:00-14:00) yang waktunya bertumpang tindih.",
    "Asesor tidak tersedia pada 14-12-2026 (Cuti): cuti tahunan."
  ]
}
```

## Pemeriksaan Ulang Saat Penyimpanan

Form hanya menampilkan pratinjau. Saat tombol **Kirim Penawaran** ditekan, service memanggil ulang `evaluate()` di dalam transaksi dengan baris jadwal dikunci. Perubahan data di antara pratinjau dan penyimpanan tidak dapat melewati validasi.

## Batasan

- Pemeriksaan tidak menggantikan verifikasi dokumen manual oleh Admin LSP.
- Modul tidak menilai kompetensi asesor; ia hanya memeriksa data kewenangan, kualifikasi, sertifikat, ketersediaan, dan benturan jadwal.
- Zona waktu mengikuti `Asia/Jakarta`; tanggal dan waktu jadwal dibandingkan sebagai tanggal dan jam lokal aplikasi.
