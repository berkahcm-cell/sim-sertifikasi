# Alur Asesor — Kirim Notifikasi WhatsApp

## 1. Batasan Hak Asesor

Asesor dengan permission `whatsapp.view`, `whatsapp.send.assessor`, `whatsapp.template.view`, dan `whatsapp.history.view` dapat:

- Melihat dashboard, daftar kirim, progress, template (hanya baca), riwayat miliknya sendiri, dan pengaturan nomor pengirim.
- Menyiapkan notifikasi **hanya untuk pendaftaran Asesi yang ditugaskan kepadanya**.
- Tidak dapat mengelola template (`whatsapp.template.manage`) dan tidak dapat mengekspor riwayat (`whatsapp.history.export`).
- Tidak memiliki `whatsapp.send.admin` dan tidak dapat menyiapkan notifikasi atas nama jalur Admin LSP.

Akun ber-role Asesor yang belum memiliki profil `Assessor` tertaut tidak dapat mengirim notifikasi.

## 2. Sumber Nomor Pengirim Asesor

Nomor pengirim Asesor diambil **hanya** dari `assessors.phone` melalui relasi `User::assessor()`:

- `users.phone` milik akun Asesor diabaikan untuk jalur ini.
- Form pengiriman tidak menyediakan input nomor bebas.
- Halaman **Pengaturan Nomor Pengirim** untuk Asesor menulis ke `assessors.phone` (bukan `users.phone`), dalam format ternormalisasi `628...`, dan mencatat audit dengan nomor tersamar.
- Jika `assessors.phone` kosong/tidak valid, penyiapan ditolak dengan error `sender_phone` dan pengguna diarahkan melengkapi profil Asesor.

## 3. Penentuan Pendaftaran yang Ditugaskan

`WhatsAppAccessService::assignedRegistrations()` membatasi query ke pendaftaran yang memenuhi salah satu:

1. Memiliki `assessments` (pelaksanaan asesmen) dengan `assessor_id` atau `lead_assessor_id` sama dengan profil Asesor pengguna; atau
2. Memiliki `scheduleApplicants.schedule.scheduleAssessors` dengan `assessor_id` pengguna dan status penugasan aktif (`AssessorAssignmentStatus::activeValues()`).

Query yang sama digunakan untuk:

- daftar pendaftaran pada halaman **Kirim Notifikasi**,
- daftar pendaftaran pada halaman **Progress Sertifikasi**,
- pengecekan izin `canSendTo()` sebelum membuat log dan sebelum membuka pratinjau/detail progress.

## 4. Perlindungan IDOR / Otorisasi Server-Side

- Route pratinjau memanggil `Gate::authorize('send', [WhatsAppNotificationLog::class, $registration])`; policy memakai `canSendTo()` yang mengecek ulang ke database.
- Route `POST /whatsapp/kirim` memanggil `authorizeSender()` lalu `prepare()`/`prepareBatch()` yang memeriksa `canSendTo()` per pendaftaran. ID pendaftaran yang ditebak di body request tetap ditolak `403` (single) atau masuk daftar error batch tanpa membuat log.
- Route progress detail memakai policy `viewProgress` dengan pengecekan pendaftaran yang sama.
- Route detail/log memakai policy `view`/`operate`: Asesor hanya dapat melihat dan mengoperasikan log yang `sender_user_id`-nya adalah dirinya sendiri; log Asesor lain atau Admin LSP ditolak.
- Daftar riwayat Asesor selalu difilter `sender_user_id = user.id` di sisi server, bukan hanya disembunyikan di UI.

## 5. Alur Kerja Asesor

1. Buka **Kirim Notifikasi** — hanya Asesi yang ditugaskan yang tampil.
2. Pilih **Pratinjau** untuk memeriksa pengirim (nama & nomor `assessors.phone`), penerima, progress, dan pesan.
3. Pilih template aktif; pesan dapat diedit dan placeholder dirender dari data aktual pendaftaran.
4. Klik **Siapkan Pesan** → log `prepared` dibuat dengan snapshot nomor Asesor dari `assessors.phone`.
5. Di halaman detail pesan: **Buka WhatsApp** → redirect ke `https://wa.me/...` dengan status `opened`.
6. Setelah benar-benar mengirim dari perangkat WhatsApp, centang pernyataan dan klik **Simpan Konfirmasi Manual** → status `confirmed_sent`.
7. Buka **Riwayat Notifikasi** untuk melihat riwayat yang dibuat sendiri; status dan waktu konfirmasi tersimpan.

## 6. Yang Tidak Boleh Dilakukan Asesor

- Mengirim ke Asesi yang tidak ditugaskan (termasuk lewat batch atau menebak ID).
- Mengubah/menghapus template pesan.
- Mengekspor CSV riwayat.
- Melihat atau mengoperasikan log milik pengguna lain.
- Mengklaim status terkirim sebagai bukti pengiriman otomatis — status hanya konfirmasi manual.
