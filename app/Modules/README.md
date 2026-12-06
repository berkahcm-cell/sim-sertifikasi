# Modul Aplikasi

Aplikasi menggunakan **Modular Monolith**. Semua modul berada dalam satu deployment Laravel, tetapi tanggung jawab, route, migration, dan business logic dipisahkan per domain.

## Daftar Modul Sprint 01

| Modul                | Tanggung jawab utama                                      | Sprint fitur |
| -------------------- | --------------------------------------------------------- | ------------ |
| `UserManagement`     | Pengguna, peran, hak akses, profil, audit aktivitas        | 03 - 04      |
| `PartnerManagement`  | Mitra, kontak, status kerja sama                          | 06           |
| `TUKManagement`      | TUK dan relasi satu TUK per mitra                         | 07           |
| `SchemeManagement`   | Skema, unit kompetensi, elemen, KUK                       | 09 - 10      |
| `ApplicantManagement`| Data asesi dan riwayat                                    | 11           |
| `Registration`       | Pendaftaran, APL-01, APL-02, verifikasi dokumen           | 11 - 14      |
| `Assessment`         | Instrumen, bukti, hasil, rekomendasi asesor               | 17 - 18      |
| `Scheduling`         | Jadwal, TUK, peserta, penugasan, validasi konflik         | 15 - 16      |
| `Certification`      | Keputusan, sertifikat digital, QR, verifikasi publik      | 19 - 20      |
| `Reporting`          | Laporan, ekspor, audit log, pengaturan                    | 22           |
| `Notification`       | Notifikasi internal/email dan riwayat pengiriman          | 21           |
| `PaymentManagement`  | Tagihan, transaksi, dan status pembayaran                 | 02 (skema)   |

## Struktur Modul

```text
app/Modules/NamaModul/
├── Database/
│   ├── Migrations/
│   └── Seeders/
├── Http/
│   ├── Controllers/
│   └── Requests/
├── Models/
├── Policies/
├── Services/
├── routes/
│   ├── api.php      # opsional, dimuat otomatis
│   └── web.php      # opsional, dimuat otomatis
└── README.md
```

`App\Providers\ModuleServiceProvider` akan:

- Memuat `routes/web.php` dengan middleware `web`.
- Memuat `routes/api.php` dengan prefix `/api` dan middleware `api`.
- Memuat migration dari `Database/Migrations`.

## Aturan

1. Satu domain bisnis berada dalam satu modul.
2. Controller hanya menangani HTTP; business logic diletakkan di `Services`.
3. Semua aksi penting harus melalui policy/gate pada sprint terkait.
4. Jangan mengakses model modul lain secara langsung tanpa contract/service yang jelas.
5. Jangan membuat fitur sebelum sprint-nya dimulai.
