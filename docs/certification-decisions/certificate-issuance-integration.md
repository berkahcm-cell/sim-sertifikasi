# Integrasi Keputusan dengan Penerbitan Sertifikat (Sprint 20)

Dokumen ini menjelaskan kontrak baca yang disediakan Sprint 19 untuk modul penerbitan sertifikat Sprint 20. Sprint 19 **tidak** membuat, menerbitkan, atau mengubah data sertifikat.

## Service

`App\Modules\CertificationDecisions\Services\CertificateIssuanceQueryService` menyediakan:

| Method | Keluaran | Keterangan |
| --- | --- | --- |
| `currentDecisionFor(Registration\|int $registration): ?CertificationDecision` | Keputusan atau `null` | Hanya keputusan final `competent` yang `is_current = true`. |
| `forRegistration(Registration\|int $registration): ?array` | Payload siap pakai atau `null` | Memuat data asesi, pendaftaran, skema, versi, mitra, TUK, hasil asesmen, rekomendasi, keputusan, penetap, dan waktu. |
| `latestResultFor(Registration $registration): ?AssessmentResult` | Hasil asesmen terbaru | Tidak bergantung pada status keputusan; untuk verifikasi ulang. |

## Kriteria `currentDecisionFor`

Query memakai scope `finalCompetent()`:

- `decision_status = competent`
- `is_current = true`
- `registration_id` sesuai.

Dengan demikian query mengembalikan `null` untuk:

- belum ada keputusan,
- draf/pending/under_review/returned/deferred,
- `not_yet_competent`,
- `cancelled`,
- versi lama yang sudah digantikan koreksi,
- versi draf koreksi yang belum ditetapkan final.

## Bentuk Payload `forRegistration`

```php
[
    'applicant' => ...,
    'registration' => Registration,
    'scheme' => ...,
    'scheme_version' => ...,
    'mitra' => ...,
    'tuk' => ...,
    'assessment_result' => ?AssessmentResult,
    'recommendation' => ?string, // nilai enum rekomendasi asesor
    'decision' => CertificationDecision,
    'decider' => ...,
    'decided_at' => ...,
]
```

## Aturan untuk Sprint 20

1. Penerbitan sertifikat hanya boleh merujuk keputusan dari `currentDecisionFor()`/`forRegistration()`.
2. Rekomendasi asesor (`recommendation`) hanya informasi pendukung, bukan syarat otomatis atau pengganti keputusan.
3. Status `issued` tidak boleh ditambahkan ke `CertificationDecisionStatus`; status penerbitan menjadi domain sertifikat.
4. Modul sertifikat wajib memverifikasi idempotensi dan independensi datanya sendiri sebelum membuat `certificates`.
5. Koreksi keputusan menghasilkan versi baru yang harus ditetapkan final ulang; selama itu query mengembalikan `null` sehingga penerbitan tidak boleh memakai versi lama.

## Pengujian Kontrak

Test Sprint 19 memverifikasi:

- `currentDecisionFor()` dan `forRegistration()` `null` sebelum ada keputusan final.
- Keputusan `not_yet_competent` tidak pernah dikembalikan.
- Setelah `competent` final, query mengembalikan keputusan tersebut.
- Setelah koreksi, query `null` sampai versi koreksi ditetapkan `competent`.
- Tidak ada baris `certificates` yang dibuat oleh seluruh alur Sprint 19.
