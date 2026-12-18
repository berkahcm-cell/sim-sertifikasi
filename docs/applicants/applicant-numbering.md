# Penomoran Nomor Asesi

## Format

Nomor asesi dibuat otomatis saat `Applicant` pertama kali disimpan. Format default:

```text
ASE-{org}-{year}-{sequence}
```

Contoh untuk tahun 2026: `ASE-KMS-2026-000001`.

Konfigurasi di `config/sim_serti.php` (dapat dioverride env):

| Key | Default | Env | Keterangan |
| --- | --- | --- | --- |
| `applicant_number.format` | `ASE-{org}-{year}-{sequence}` | `APPLICANT_NUMBER_FORMAT` | Token `{sequence}` wajib di akhir; token lain `{org}`, `{prefix}`, `{year}`, `{month}`, `{day}` |
| `applicant_number.prefix` | `ASE` | `APPLICANT_NUMBER_PREFIX` | Mengisi `{prefix}` |
| `applicant_number.organization_code` | `KMS` | `APPLICANT_NUMBER_ORG_CODE` | Mengisi `{org}` |
| `applicant_number.sequence_length` | `6` | `APPLICANT_NUMBER_SEQUENCE_LENGTH` | Panjang nol di depan; minimal 1 |
| `applicant_number_max_retries` | `5` | `APPLICANT_NUMBER_MAX_RETRIES` | Jumlah percobaan maksimum bila nomor otomatis bentrok |

## Pemisahan dari Nomor Lain

- Nomor pendaftaran (`registrations.registration_number`, format `REG/...`) dibuat oleh `RegistrationNumberGenerator`.
- Nomor sertifikat berada pada modul sertifikasi dan tidak memakai urutan nomor asesi.
- Nomor asesi bukan turunan nomor pendaftaran dan tidak berubah ketika asesi mendaftar, dijadwalkan, atau memperoleh sertifikat.

## Konkurensi dan Integritas

Implementasi di `App\Modules\Applicants\Services\ApplicantNumberGenerator`:

1. Memvalidasi bahwa format memuat `{sequence}` dan token berada di akhir.
2. Menghitung prefix dari format dan konfigurasi.
3. Pada PostgreSQL mengambil `pg_advisory_xact_lock(abs(crc32('applicant:'.$prefix)))` sehingga dua permintaan untuk prefix yang sama tidak menghitung urutan bersamaan.
4. Mencari nomor terakhir berprefix sama (termasuk data soft-deleted) lalu menambah urutan; melewati kandidat yang sudah ada.

Keamanan transaksi: `Applicant::save()` membungkus pembuatan nomor dan insert dalam satu `DB::transaction()`. Karena advisory lock bersifat transaction-scoped, lock tetap dipegang sampai insert ikut ter-commit; transaksi lain yang mencoba prefix sama akan menunggu dan membaca nomor terbaru. Unique index `applicants.applicant_number` menjadi pengaman terakhir. Bila nomor otomatis tetap bentrok (misalnya driver non-PostgreSQL atau kondisi langka), `Applicant::save()` mengulang pembuatan nomor sampai `applicant_number_max_retries`. Nomor yang diberikan eksplisit tidak diubah otomatis dan langsung ditolak constraint bila duplikat.

## Imutabilitas

- Nomor asesi boleh dikoreksi hanya sebelum dipakai transaksi sertifikasi.
- Hook `updating` pada model `Applicant` melempar `LogicException` bila `applicant_number` diubah setelah ada data pada `registrations`, `certificates`, atau `schedule_applicants` terkait.
- Soft-delete tidak menghapus nomor dan tidak membebaskan nomor untuk dipakai ulang karena pencarian urutan memakai `withTrashed()`.

## Backfill Data Lama

Migration `2026_12_19_000001_add_sprint11a_fields_to_applicants_table.php` memberi nomor pada baris `applicants` yang sudah ada berdasarkan tahun `created_at` dan urutan per tahun, mengisi `citizenship = 'WNI'`, serta menentukan status profil awal (`complete` bila field wajib terisi, selain itu `incomplete`). Baris yang sudah memiliki nomor tidak ditimpa.

## Pengujian

- `ApplicantManagementTest::test_applicant_number_is_generated_unique_configurable_and_distinct_from_registration`
- `ApplicantManagementTest::test_applicant_number_is_unique_in_database_and_immutable_once_used`
