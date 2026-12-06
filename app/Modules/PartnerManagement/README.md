# PartnerManagement Module

## Tanggung Jawab

Data mitra LSP, status kerja sama, kontak, dan penanggung jawab mitra.

## Status Sprint 01

Modul ini hanya berupa batas arsitektur. Belum ada model, migration, controller, route, atau business logic yang diimplementasikan.

## Konvensi

- Http/Controllers untuk controller modul.
- Http/Requests untuk validasi request.
- Models untuk model Eloquent milik modul.
- Policies untuk otorisasi dan tenant scoping.
- Services untuk business logic yang dapat diuji.
- Database/Migrations dan Database/Seeders untuk skema data modul.
- outes/web.php dan/atau outes/api.php akan dimuat otomatis oleh ModuleServiceProvider.

Jangan menambahkan fitur di luar sprint yang sedang dikerjakan.
