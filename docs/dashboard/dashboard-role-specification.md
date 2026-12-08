# Spesifikasi Dashboard per Role

Dokumen ini merinci isi setiap dashboard Sprint 05. Nama KPI, judul grafik, dan judul tabel mengikuti implementasi aktual pada `app/Services/Dashboard/`.

## Ringkasan Route dan Cakupan

| Role | Route | Service | Cakupan data |
| --- | --- | --- | --- |
| `superadmin` | `/dashboard/superadmin` | `SuperadminDashboardService` | Seluruh sistem |
| `admin_lsp` | `/dashboard/admin-lsp` | `AdminLspDashboardService` | Seluruh operasional LSP |
| `direktur` | `/dashboard/direktur` | `DirekturDashboardService` | Seluruh data agregat |
| `admin_mitra` | `/dashboard/admin-mitra` | `AdminMitraDashboardService` | `mitra_id` pengguna |
| `admin_tuk` | `/dashboard/admin-tuk` | `AdminTukDashboardService` | `tuk_id` pengguna |
| `asesor` | `/dashboard/asesor` | `AsesorDashboardService` | Penugasan `assessor_id` |
| `asesi` | `/dashboard/asesi` | `AsesiDashboardService` | `applicant.user_id` pengguna |

Semua route memakai `auth`, `permission:dashboard.view`, dan `role:{role}`. `/dashboard` memilih dashboard berdasarkan role efektif.

## 1. Superadmin

**Tujuan:** memantau kesehatan sistem, komposisi pengguna, dan volume data utama.

**KPI**

- Total Pengguna
- Superadmin, Admin LSP, Direktur, Admin Mitra, Admin TUK, Asesor, Asesi
- Total Mitra, Total TUK, Total Skema Sertifikasi
- Total Pendaftaran, Total Asesmen, Sertifikat Diterbitkan

**Grafik**

- Distribusi Pengguna per Role (doughnut)
- Pendaftaran per Bulan (line)
- Asesmen per Bulan (bar)
- Sertifikat per Bulan (line)
- Distribusi Status Pendaftaran (doughnut)

**Tabel**

- Pengguna Terbaru (nama, role, waktu bergabung)
- Riwayat Perubahan Sistem (waktu, aksi, entitas, ringkasan dari audit log)

**Aktivitas & navigasi cepat**

- Aktivitas terbaru dari `audit_logs` (maksimal 8).
- Manajemen Pengguna, Role & Permission, Mitra, TUK, Skema, Audit Log.

## 2. Admin LSP

**Tujuan:** mengelola verifikasi pendaftaran, kelengkapan formulir, jadwal, asesmen, dan penerbitan sertifikat.

**KPI**

- Pendaftaran Baru
- Menunggu Verifikasi
- Perlu Revisi
- Terverifikasi
- APL-01 Belum Lengkap
- APL-02 Belum Lengkap
- Jadwal Mendatang
- Asesmen Berlangsung
- Asesmen Selesai
- Keputusan Menunggu
- Sertifikat Diterbitkan

**Grafik**

- Pendaftaran per Bulan (line)
- Peserta berdasarkan Status (doughnut)
- Hasil Asesmen K/BK (doughnut)
- Sertifikasi berdasarkan Skema (bar, 8 teratas)
- Jumlah Asesmen berdasarkan TUK (bar, 8 teratas)

**Tabel**

- Pendaftaran Terbaru
- Jadwal Terdekat
- Asesmen Belum Selesai
- Proses Keputusan Sertifikasi

**Navigasi cepat**

- Verifikasi Pendaftaran, Jadwal Asesmen, Penugasan Asesor, Keputusan Sertifikasi, Sertifikat, Laporan.

## 3. Direktur

**Tujuan:** memantau kinerja sertifikasi, produktivitas mitra/TUK, dan kualitas hasil asesmen.

**KPI**

- Total Peserta, Total Mitra, Total TUK, Asesor Aktif
- Asesmen Selesai, Sertifikat Diterbitkan
- Persentase Kompeten, Persentase Belum Kompeten

**Grafik**

- Tren Sertifikasi Bulanan (line)
- Kompeten dan Belum Kompeten (doughnut)
- Produktivitas Mitra (bar, 8 teratas)
- Produktivitas TUK (bar, 8 teratas)
- Distribusi Skema Sertifikasi (bar, 8 teratas)

**Tabel**

- Ringkasan Kinerja Mitra (pendaftaran, sertifikat, status)
- Ringkasan Kinerja TUK (jadwal, asesmen, status)
- Keputusan Sertifikasi Menunggu

**Navigasi cepat**

- Laporan Kinerja, Data Mitra, Data TUK, Data Asesor, Keputusan Sertifikasi, Sertifikat.

## 4. Admin Mitra

**Tujuan:** memantau peserta, pendaftaran, jadwal, hasil, dan sertifikat milik satu mitra.

**KPI**

- Total Peserta
- Pendaftaran Baru
- Menunggu Verifikasi
- Perlu Revisi
- Terverifikasi
- Peserta Terjadwal
- Kompeten
- Belum Kompeten
- Sertifikat Diterbitkan

**Grafik**

- Pendaftaran Peserta per Bulan (line)
- Status Pendaftaran (doughnut)
- Hasil Asesmen (doughnut)
- Distribusi Skema Sertifikasi (bar, 8 teratas)

**Tabel**

- Peserta Terbaru
- Rekap Status Pendaftaran
- Jadwal Peserta
- Sertifikat Terbaru

**Isolasi data**

- Semua query dimulai dari `DataScope::registrations($user)` yang membatasi `mitra_id`.
- Sertifikat, keputusan, dan jadwal difilter melalui registrasi milik mitra.
- Akun tanpa `mitra_id` menampilkan data kosong.

## 5. Admin TUK

**Tujuan:** memantau operasional jadwal, peserta, asesor, dan asesmen pada satu TUK.

**KPI**

- Jumlah Jadwal
- Jadwal Hari Ini
- Jadwal Mendatang
- Jumlah Peserta
- Asesor Bertugas
- Asesmen Berlangsung
- Asesmen Selesai
- Jumlah Hasil Asesmen

**Grafik**

- Asesmen per Bulan (line)
- Jumlah Peserta per Skema (bar, 8 teratas)
- Hasil Asesmen (doughnut)
- Aktivitas TUK (bar, jumlah jadwal per bulan)

**Tabel**

- Jadwal Hari Ini
- Jadwal Mendatang
- Peserta Terdaftar
- Asesor yang Bertugas

**Isolasi data**

- Jadwal dibatasi `tuk_id` pengguna melalui `DataScope::schedules($user)`.
- Peserta, asesor, dan asesmen diambil melalui relasi jadwal TUK tersebut.
- Akun tanpa `tuk_id` menampilkan data kosong.

## 6. Asesor

**Tujuan:** menampilkan penugasan, jadwal terdekat, asesi yang ditugaskan, asesmen yang perlu diselesaikan, dan riwayat rekomendasi.

**KPI**

- Total Penugasan
- Jadwal Hari Ini
- Jadwal Mendatang
- Asesmen Belum Dimulai
- Asesmen Berlangsung
- Menunggu Penyelesaian
- Asesmen Selesai

**Grafik**

- Penugasan per Bulan (line)
- Hasil Rekomendasi K/BK (doughnut)
- Distribusi Asesmen per Skema (bar, 8 teratas)

**Tabel**

- Jadwal Asesmen Terdekat
- Asesi yang Ditugaskan
- Asesmen yang Perlu Diselesaikan
- Riwayat Rekomendasi

**Isolasi data**

- Jadwal dan asesmen dibatasi penugasan `assessor_id` melalui `DataScope`.
- Perhitungan jadwal, asesi, dan rekomendasi memakai relasi `schedule_assessors`.
- Akun tanpa profil asesor menampilkan data kosong.

## 7. Asesi

**Tujuan:** menampilkan progres sertifikasi pribadi dari pendaftaran sampai sertifikat.

**KPI**

- Status Pendaftaran
- Status Verifikasi APL-01
- Kelengkapan Dokumen
- Status APL-02
- Jadwal Asesmen
- Status Asesmen
- Status Keputusan
- Status Sertifikat

**Progres sertifikasi**

1. Registrasi
2. Pengisian APL-01
3. Verifikasi Administrasi
4. Pengisian APL-02
5. Penjadwalan
6. Pelaksanaan Asesmen
7. Keputusan Sertifikasi
8. Penerbitan Sertifikat

Setiap langkah berstatus `done`, `current`, atau `pending` berdasarkan data aktual (status formulir, registrasi, jadwal, asesmen, keputusan, sertifikat).

**Tabel**

- Riwayat Pendaftaran
- Dokumen yang Perlu Dilengkapi
- Jadwal Asesmen
- Riwayat Sertifikat

**Isolasi data**

- Registrasi, asesmen, jadwal, dan sertifikat dibatasi `applicant.user_id` pengguna.
- Asesi tidak memiliki grafik agregat; data bersifat pribadi.
- Pengguna tanpa profil asesi atau tanpa pendaftaran melihat empty state.

## Empty State

Seluruh dashboard menampilkan “Data belum tersedia” atau pesan kontekstual lain ketika:

- Tidak ada data pada rentang tanggal terpilih.
- Role tenant tidak memiliki relasi mitra/TUK/asesor/asesi.
- Modul sumber belum memiliki record.

Tidak ada angka palsu atau placeholder yang diklaim sebagai statistik nyata.
