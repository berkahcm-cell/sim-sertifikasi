# Perubahan Identitas Asesi

## Field Sensitif

`ApplicantDataMapper::IDENTITY_FIELDS`:

```text
name, nik, birth_place, birth_date, gender, citizenship, religion, marital_status
```

Field tersebut tidak boleh diubah langsung oleh Asesi melalui portal. Perubahan harus berupa permintaan yang ditinjau Admin LSP/Superadmin. Sebaliknya, field non-sensitif (kontak, alamat, pendidikan, pekerjaan, catatan) dapat diubah langsung oleh Asesi dan tetap diaudit.

## Pengajuan

- **Portal:** `PUT /asesi/profil` membandingkan input identitas dengan nilai tersimpan. Bila berbeda, sistem membuat permintaan `pending`; perubahan non-sensitif pada request yang sama tetap diterapkan. `POST /asesi/profil/perubahan-identitas` tersedia untuk pengajuan eksplisit beserta alasan.
- **Admin:** perubahan identitas melalui `PUT /admin/asesi/{applicant}` hanya diterapkan langsung bila aktor memiliki `applicants.update_identity` dan berrole Superadmin/Admin LSP. Perubahan langsung dicatat sebagai `updated_directly` pada riwayat.
- Minimal satu field harus berubah. Bila tidak ada perbedaan, tidak ada permintaan yang dibuat.
- Hanya satu permintaan `pending` per asesi. Pengajuan berikutnya ditolak sampai yang lama diselesaikan.
- `old_values` dan `new_values` disimpan sebagai JSONB pada `applicant_identity_change_requests`. Nilai NIK pada audit dan riwayat disamarkan, sedangkan data permintaan tetap utuh untuk peninjau berwenang.

## Persetujuan

`POST /admin/asesi/{applicant}/perubahan-identitas/{changeRequest}` dengan `decision=approve`:

1. Memuat permintaan dengan `lockForUpdate` di dalam transaksi.
2. Memastikan permintaan masih `pending`, milik asesi pada URL, dan aktor berwenang (`applicants.update_identity` + Superadmin/Admin LSP + scope).
3. Memeriksa duplikasi NIK terhadap asesi lain (termasuk yang soft-deleted).
4. Menerapkan `new_values` ke `applicants`, menyinkronkan nama akun tertaut bila ada.
5. Menghitung ulang status profil.
6. Menulis `applicant_identity_change_histories` (`approved`) dan audit `applicant.identity_change_approved` dengan NIK tersamar.

Kegagalan duplikasi NIK dikembalikan sebagai error validasi pada field `identity`, bukan error 500.

## Penolakan

`decision=reject` wajib menyertakan alasan. Status permintaan menjadi `rejected`, data asesi tidak berubah, riwayat dan audit mencatat alasan penolakan. Permintaan yang sudah diproses tidak dapat diproses ulang.

## Pencegahan IDOR

- Route model binding memakai `whereNumber` untuk `{applicant}` dan `{changeRequest}`.
- Controller memeriksa `changeRequest->applicant_id === applicant->id`; ketidakcocokan menghasilkan 404.
- Policy `reviewIdentityChange` memeriksa permission, role, dan `DataScope::applicants()` terhadap asesi pemilik permintaan.
- Hanya Superadmin/Admin LSP yang dapat menyetujui/menolak; Admin Mitra/TUK/Asesor/Asesi ditolak meskipun memiliki akses baca.

## Snapshot Transaksi

Perubahan identitas hanya memperbarui master `applicants` dan (nama) akun tertaut. Snapshot pada `registrations`, `certification_decisions`, dan `certificates` tidak diubah. Ini memastikan dokumen/keputusan yang sudah terbit tetap sah dan dapat diaudit.

## Riwayat dan Audit

`applicant_identity_change_histories` menyimpan `action`, `changed_fields`, `old_values`, `new_values`, `actor_id`, dan `notes`. Halaman detail Admin memiliki tab **Perubahan Identitas** (permintaan + aksi review) dan **Riwayat Identitas**. Semua aksi juga masuk `audit_logs`:

- `applicant.identity_change_submitted`
- `applicant.identity_change_approved`
- `applicant.identity_change_rejected`
- `applicant.identity_updated_directly`

## Pengujian

- `ApplicantPortalIdentityTest::test_asesi_submits_identity_change_request_and_duplicate_pending_is_blocked`
- `test_admin_lsp_approves_identity_change_and_masks_audit_values`
- `test_approval_rejects_duplicate_nik_and_reject_requires_reason`
- `test_only_admin_lsp_or_superadmin_can_review_identity_change_and_cross_applicant_is_rejected`
- `test_profile_and_identity_changes_do_not_alter_registration_or_certificate_snapshots`
