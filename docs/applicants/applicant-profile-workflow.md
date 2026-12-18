# Alur Kerja Profil Asesi

## 1. Siklus Status Profil

```text
draft ──(data wajib terisi)──▶ complete ──(Admin verifikasi)──▶ verified
  │                                │                               │
  └──(belum lengkap)──▶ incomplete │                               │
                                   ▼                               ▼
                            needs_revision ◀──(Admin kembalikan)───┘
                                   │
                                   ▼ (data diperbarui / dikirim ulang)
                            complete / incomplete
```

- Status `inactive` menggantikan status lain ketika `is_active = false`.
- `ApplicantProfileStatusService::derive()` menghitung kelengkapan dari `Applicant::isProfileComplete()`.
- Saat data non-sensitif diubah, `refresh($applicant, true)` dipanggil: status `verified`/`needs_revision` diturunkan menjadi `complete`/`incomplete` sampai diverifikasi ulang.
- Verifikasi hanya diizinkan bila profil lengkap; jika belum, validasi menolak dengan pesan agar melengkapi field wajib.
- Pengembalian revisi wajib menyertakan alasan; catatan disimpan di `profile_revision_notes` dan ditampilkan di portal Asesi.

## 2. Pembuatan Asesi oleh Admin

Endpoint `POST /admin/asesi` (`applicants.store`) menerima `account_mode`:

1. **`without_account`** — membuat profil tanpa akun. Hanya diizinkan bila `sim_serti.applicant_allow_profile_without_account` bernilai true (default). Asesi belum dapat login sampai akun ditautkan.
2. **`with_account`** — membuat `users` baru dengan role `asesi`, username/email unik, password (aturan kekuatan password Laravel), lalu menautkan `applicants.user_id`. Data profil memakai data yang dikirim; bila kosong sebagian, diambil dari akun.
3. **`link_account`** — menautkan `user_id` yang sudah ada dan belum tertaut ke asesi lain (unik di `applicants.user_id`).

Semua mode berjalan dalam transaksi database. Setelah dibuat, status profil dihitung otomatis dan audit `applicant.created` dicatat dengan NIK tersamar.

## 3. Portal Asesi (`/asesi/profil`)

- Asesi hanya dapat mengakses profil miliknya (`role:asesi` + `DataScope::applicants()` yang membatasi `user_id = auth->id`).
- `PUT /asesi/profil` memisahkan input:
  - **Non-sensitif** (email, telepon, WhatsApp, alamat/wilayah, pendidikan, program studi, tahun lulus, nomor ijazah, pekerjaan, status/bidang pekerjaan, institusi, alamat perusahaan, jabatan, pengalaman kerja, catatan) langsung diterapkan, status dihitung ulang, audit `applicant.profile_updated` dicatat.
  - **Sensitif** (`name`, `nik`, `birth_place`, `birth_date`, `gender`, `citizenship`, `religion`, `marital_status`) tidak pernah langsung diterapkan; perbedaan nilai dibanding data tersimpan diterjemahkan menjadi permintaan perubahan identitas `pending` (bila belum ada pending).
- Telepon yang diubah Asesi juga disinkronkan ke akun pengguna miliknya.
- `POST /asesi/profil/perubahan-identitas` mengajukan perubahan identitas secara eksplisit dengan alasan.
- Dokumen diunggah/diarsipkan melalui `/asesi/profil/dokumen`; unduhan hanya untuk dokumen milik sendiri.

## 4. Perubahan Identitas Sensitif

```text
Asesi mengajukan (portal)  ──▶  pending  ──▶ Admin LSP / Superadmin review
Admin mengubah langsung (butuh applicants.update_identity) ──▶ tercatat di riwayat
                                      │
                     ┌────────────────┴─────────────────┐
                     ▼                                  ▼
                 approved                            rejected
          data diterapkan ke applicants      data tidak berubah,
          + siklus status dihitung ulang     alasan wajib dicatat
```

Aturan penting:

- Minimal satu field identitas harus berubah; permintaan tanpa perubahan ditolak.
- Hanya boleh ada satu permintaan `pending` per asesi; pengajuan kedua ditolak.
- Approve memeriksa duplikasi NIK terhadap asesi lain (soft-deleted disertakan); kegagalan validasi dikembalikan pada field `identity`.
- Penolakan wajib alasan.
- Hanya Superadmin/Admin LSP dengan `applicants.update_identity` yang dapat menyetujui/menolak; perubahan status kepemilikan objek diverifikasi (lintas asesi → 404).
- Setiap pengajuan, persetujuan, penolakan, dan perubahan langsung dicatat pada `applicant_identity_change_histories` dan `audit_logs`. Nilai NIK disamarkan pada riwayat/audit; `old_values`/`new_values` permintaan tetap menyimpan data untuk kebutuhan review terotorisasi.

## 5. Verifikasi dan Revisi oleh Admin

- `POST /{applicant}/verifikasi`: hanya untuk profil lengkap; mengisi `profile_verified_at`, `profile_verified_by`, menghapus catatan revisi, audit `applicant.verified`.
- `POST /{applicant}/revisi`: alasan wajib; status `needs_revision`, verifikasi lama dikosongkan, audit `applicant.revision_rejected` beserta catatan.
- `POST /{applicant}/status-aktif`: menonaktifkan membuat status `inactive`; mengaktifkan kembali menghitung ulang status dari kelengkapan.
- Perubahan oleh Admin mengikuti pemisahan field yang sama: identitas memerlukan `applicants.update_identity`; non-sensitif memerlukan `applicants.update`. Audit selalu mencatat nilai lama dan baru dengan NIK tersamar.

## 6. Integritas Snapshot

Perubahan pada `applicants` (profil maupun identitas) tidak menulis ke `registrations`, `certification_decisions`, atau `certificates`. Snapshot data asesi pada dokumen/keputusan/sertifikat tetap seperti saat dibuat. Ini diuji pada `ApplicantPortalIdentityTest::test_profile_and_identity_changes_do_not_alter_registration_or_certificate_snapshots`.
