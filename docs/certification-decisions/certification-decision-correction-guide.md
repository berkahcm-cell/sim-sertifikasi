# Panduan Koreksi dan Versi Keputusan

Dokumen ini menjelaskan mekanisme koreksi keputusan final melalui versi baru tanpa mengubah riwayat.

## Prinsip Imutabilitas

- Keputusan final (`competent` atau `not_yet_competent`) tidak boleh diubah isinya secara langsung.
- Model `CertificationDecision` hanya mengizinkan perubahan `is_current`, `superseded_by_decision_id`, `updated_by`, dan `updated_at` pada keputusan final.
- Penghapusan keputusan selalu ditolak dengan `LogicException`.
- Koreksi tidak mengubah baris lama; dibuat baris versi baru.

## Kapan Koreksi Dapat Dilakukan

Policy `correct()` mensyaratkan:

1. Pengguna memiliki permission `certification-decision.correct` (default: `admin_lsp` dan `superadmin`; `direktur` tidak).
2. Pengguna berada dalam `DataScope` keputusan.
3. `certification_decision_allow_correction_after_final = true`.
4. `is_current = true`.
5. Status dapat dikoreksi (`competent`, `not_yet_competent`, atau `cancelled`).
6. Belum ada versi pengganti.

## Langkah Koreksi

1. Buka detail keputusan final aktif.
2. Klik **Koreksi**, isi alasan koreksi (wajib) dan catatan/perubahan yang diperlukan.
3. Simpan.

Yang terjadi dalam satu transaksi:

- Baris lama:
  - `is_current = false`
  - `superseded_by_decision_id = id versi baru`
  - status dan isi tidak berubah
  - riwayat `superseded` dan audit `certification_decision.corrected` dicatat.
- Baris baru:
  - `version_number = versi lama + 1`
  - status `draft`
  - `is_current = true`
  - `supersedes_decision_id = id versi lama`
  - nomor keputusan baru `KEP-YYYYMMDD-####`
  - `metadata.correction_of` dan `metadata.correction_reason` diisi
  - snapshot kelayakan dihitung ulang (keputusan lama dikecualikan dari pemeriksaan konflik)
  - riwayat `correction_created` dan audit `certification_decision.created`/terkait dicatat.

## Setelah Koreksi

Versi baru harus menjalani alur normal: penugasan → review → (approval) → penetapan final. Selama versi baru masih `draft`:

- `CertificateIssuanceQueryService::currentDecisionFor()` mengembalikan `null`, karena tidak ada keputusan final `competent` yang aktif.
- Versi lama tetap tersimpan dan dapat dilihat sebagai riwayat, tetapi `is_current = false`.

Setelah versi baru ditetapkan `competent`, query Sprint 20 kembali mengembalikan versi baru tersebut.

## Pembatalan Draf Koreksi

Draf koreksi dapat dibatalkan dengan alasan. Status menjadi `cancelled` dan `is_current = false`. Data lama tetap utuh dan audit lengkap. Untuk membuat versi baru setelah pembatalan, alur koreksi mengikuti aturan versi aktif yang berlaku.

## Nomor Versi dan Nomor Keputusan

- Nomor versi selalu `max(version_number) + 1` per pendaftaran.
- Nomor keputusan baru dibuat oleh `DecisionNumberGenerator`; tidak menggunakan ulang nomor versi lama.
- Unique constraint `(registration_id, version_number)` mencegah duplikasi versi.
- Unique parsial `(registration_id) WHERE is_current = true AND decision_status <> 'cancelled'` mencegah dua versi aktif non-batal.

## Jejak Audit

Koreksi tercatat pada:

- `certification_decision_histories`: `superseded` pada versi lama, `correction_created` pada versi baru.
- `audit_logs`: `certification_decision.corrected` dan aksi lanjutan.
- `metadata` keputusan baru: `correction_of`, `correction_reason`.

## Yang Tidak Dilakukan

- Tidak menghapus atau menimpa baris keputusan lama.
- Tidak membuat sertifikat.
- Tidak mengubah hasil asesmen K/BK atau rekomendasi asesor.
