# UserManagement Module

## Tanggung Jawab

Pengguna, peran, hak akses, profil, audit aktivitas pengguna, dan manajemen asesor.

## Status

- Sprint 03–04: autentikasi, profil, pengguna, role, permission, policy, dan DataScope.
- Sprint 08: manajemen asesor (profil, akun tertaut, kualifikasi, kewenangan skema, dokumen privat, status, pengarsipan, audit).

## Konvensi

- Http/Controllers untuk controller modul.
- Http/Requests untuk validasi request.
- Models untuk model Eloquent milik modul.
- Policies untuk otorisasi dan tenant scoping.
- Services untuk business logic yang dapat diuji.
- Database/Migrations dan Database/Seeders untuk skema data modul.
- outes/web.php dan/atau outes/api.php akan dimuat otomatis oleh ModuleServiceProvider.

Jangan menambahkan fitur di luar sprint yang sedang dikerjakan.
