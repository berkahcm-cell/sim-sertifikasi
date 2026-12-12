# Status Pendaftaran

Dokumen ini menjelaskan status pendaftaran, transisi, pelaku, dan pemisahannya dari status domain lain.

## 1. Daftar Status

| Nilai | Label | Badge | Final | Dapat diubah Asesi |
| --- | --- | --- | --- | --- |
| `draft` | Draf | secondary | Tidak | Ya |
| `submitted` | Diajukan | info | Tidak | Tidak |
| `under_review` | Dalam Peninjauan | primary | Tidak | Tidak |
| `revision` | Perlu Revisi | warning | Tidak | Ya |
| `verified` | Terverifikasi | success | Ya | Tidak |
| `rejected` | Ditolak | danger | Ya | Tidak |
| `withdrawn` | Ditarik | dark | Ya | Tidak |

Status didefinisikan pada `App\Enums\RegistrationStatus` dan disimpan pada `registrations.status`.

## 2. Diagram Transisi

```text
draft ──────────────> submitted ──────────────> under_review
  |                       |   |                      |   |
  |                       |   +--> revision          |   +--> revision
  |                       |   +--> verified          |   +--> verified
  |                       |   +--> rejected          |   +--> rejected
  |                       |   +--> withdrawn         |   +--> withdrawn
  |                       |
  +-----------------------+--> withdrawn

revision ───────────> submitted
     |
     +------------> withdrawn

verified / rejected / withdrawn = final, tanpa transisi
```

## 3. Matriks Transisi

| Dari | Ke | Pelaku | Syarat |
| --- | --- | --- | --- |
| `draft` | `submitted` | Asesi | Profil lengkap, skema/Mitra/TUK valid, menyetujui pernyataan. |
| `draft` | `withdrawn` | Asesi | Alasan wajib. |
| `submitted` | `under_review` | Admin LSP/Superadmin | - |
| `submitted` | `revision` | Admin LSP/Superadmin | Catatan wajib. |
| `submitted` | `verified` | Admin LSP/Superadmin | - |
| `submitted` | `rejected` | Admin LSP/Superadmin | Alasan wajib. |
| `submitted` | `withdrawn` | Asesi | Alasan wajib. |
| `under_review` | `revision` | Admin LSP/Superadmin | Catatan wajib. |
| `under_review` | `verified` | Admin LSP/Superadmin | - |
| `under_review` | `rejected` | Admin LSP/Superadmin | Alasan wajib. |
| `under_review` | `withdrawn` | Asesi | Alasan wajib. |
| `revision` | `submitted` | Asesi | Data diperbaiki, pernyataan disetujui. |
| `revision` | `withdrawn` | Asesi | Alasan wajib. |

Pelaku admin tidak dapat mengirim ulang (`revision -> submitted`); transisi ini khusus Asesi. Sebaliknya Asesi tidak dapat memverifikasi atau menolak.

## 4. Aturan Perubahan

1. Semua perubahan status melalui `RegistrationService`.
2. Service mengunci record dengan `lockForUpdate()` untuk mencegah perubahan bersamaan.
3. Transisi diperiksa terhadap `RegistrationStatus::allowedTransitions()`.
4. Catatan wajib untuk `revision`, `rejected`, dan `withdrawn`.
5. Setiap perubahan dicatat pada `registration_status_histories`.
6. Setiap perubahan juga dicatat pada `audit_logs`.
7. Notifikasi database dibuat untuk perubahan yang relevan.
8. Status final tidak dapat diubah lagi.
9. Verifikasi tidak pernah otomatis; harus berupa aksi admin.

## 5. Efek Samping per Status

| Status | Field yang diisi |
| --- | --- |
| `submitted` | `registration_number` (jika belum ada), `submitted_at`, `registered_at`, `updated_by` |
| `under_review` | `updated_by` |
| `revision` | `revision_notes`, `updated_by` |
| `verified` | `verified_at`, `verified_by`, `updated_by`; `rejection_reason` dikosongkan |
| `rejected` | `rejection_reason`, `updated_by` |
| `withdrawn` | `withdrawn_at`, `withdrawal_reason`, `updated_by` |

## 6. Pemisahan dari Status Lain

Status pendaftaran **tidak boleh** dipakai untuk:

- status jadwal asesmen;
- status pelaksanaan asesmen;
- rekomendasi asesor;
- keputusan sertifikasi;
- status sertifikat.

Masing-masing domain memiliki tabel, enum, dan siklus status sendiri. Pendaftaran hanya menjadi pintu masuk administrasi.

## 7. Tampilan dan Riwayat

- Badge status memakai komponen `x-registration-status`.
- Detail Asesi dan admin menampilkan riwayat `from_status -> to_status`, waktu, pelaku, dan catatan.
- Dashboard Asesi menghitung status `draft`, dalam proses (`submitted`, `under_review`, `revision`), `revision`, dan `verified`.

## 8. Pengujian

Test yang mencakup status:

- transisi `submitted -> under_review -> revision -> submitted -> verified`;
- permintaan revisi dan penolakan tanpa catatan ditolak;
- status final tidak dapat ditransisikan;
- penarikan dengan alasan;
- pencatatan riwayat dan notifikasi;
- pembatasan akses perubahan status per role.
