# PaymentManagement Module

## Tanggung Jawab

Tagihan sertifikasi, transaksi pembayaran, status pembayaran, bukti pembayaran, dan referensi transaksi eksternal. Integrasi payment gateway belum diimplementasikan.

## Status Sprint 02

Sprint 02 menambahkan migration dan Eloquent model untuk `payments` dan `payment_transactions`. Route, controller, tampilan, dan business logic pembayaran belum diimplementasikan.

## Konvensi

- Http/Controllers untuk controller modul.
- Http/Requests untuk validasi request.
- Models untuk model Eloquent milik modul.
- Policies untuk otorisasi dan tenant scoping.
- Services untuk business logic yang dapat diuji.
- Database/Migrations dan Database/Seeders untuk skema data modul.
- routes/web.php dan/atau routes/api.php akan dimuat otomatis oleh ModuleServiceProvider.

Jangan menambahkan fitur di luar sprint yang sedang dikerjakan.
