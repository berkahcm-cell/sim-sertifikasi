# Kamus Data APL-02

## 1. `apl02_forms`

Menyimpan satu formulir asesmen mandiri per pendaftaran.

| Kolom | Tipe | Nullable | Keterangan |
| --- | --- | --- | --- |
| `id` | bigint | tidak | Primary key |
| `registration_id` | bigint | tidak | FK `registrations`, unik (satu formulir per pendaftaran) |
| `applicant_id` | bigint | ya | FK `applicants`; diisi saat pembuatan/backfill |
| `apl01_form_id` | bigint | ya | FK `apl01_forms`; syarat APL-01 terverifikasi |
| `form_number` | varchar(100) | ya | Nomor APL-02 unik |
| `scheme_id` | bigint | ya | FK `schemes` |
| `scheme_version_id` | bigint | ya | FK `scheme_versions` (metadata versi) |
| `form_version` | varchar(20) | tidak | Versi formulir, default `1.0` |
| `status` | varchar(30) | tidak | Nilai `Apl02Status`, default `draft` |
| `data` | jsonb | ya | Metadata draf dan status pernyataan |
| `snapshot` | jsonb | ya | Snapshot imutabel saat pengajuan |
| `started_at` | timestamp | ya | Waktu mulai pengisian |
| `submitted_at` | timestamp | ya | Waktu pengajuan terakhir |
| `reviewed_at` | timestamp | ya | Waktu pemeriksaan terakhir |
| `reviewed_by` | bigint | ya | FK `users` |
| `review_notes` | text | ya | Catatan revisi/penolakan |
| `created_by` | bigint | ya | FK `users` |
| `updated_by` | bigint | ya | FK `users` |
| `created_at`, `updated_at` | timestamp | ya | Timestamp Laravel |

Index: `status`, `submitted_at`, `reviewed_by`, `applicant_id`, `apl01_form_id`, `scheme_id`, `scheme_version_id`, `created_by`, `updated_by`, unique `form_number`, unique `registration_id`.

### Struktur `data`

```json
{
  "statement": {
    "accepted": true,
    "version": "1.0"
  }
}
```

`data` hanya menyimpan metadata draf/pernyataan. Jawaban tidak disimpan di sini.

### Struktur `snapshot`

Dibuat sekali saat pengajuan dan tidak diubah setelahnya:

```json
{
  "form": {"number": "...", "version": "1.0", "status": "submitted"},
  "registration": {"number": "...", "scheme": "...", "scheme_code": "...", "mitra": "...", "tuk": "...", "scheme_version": "..."},
  "applicant": {"name": "...", "nik_masked": "...", "email": "..."},
  "units": [
    {
      "id": 1, "code": "...", "title": "...", "description": "...",
      "elements": [
        {
          "id": 1, "code": "...", "title": "...", "description": "...",
          "criteria": [
            {
              "id": 1, "code": "...", "description": "...",
              "self_assessment": "K",
              "self_assessment_label": "Kompeten",
              "evidence_description": "...",
              "experience_reference": "...",
              "applicant_notes": "...",
              "evidences": [{"id": 1, "original_name": "...", "mime_type": "...", "size": 123}]
            }
          ]
        }
      ]
    }
  ],
  "statement": {"text": "...", "version": "1.0", "accepted": true},
  "submitted_at": "2026-12-12T10:00:00+07:00"
}
```

## 2. `apl02_answers`

Menyimpan jawaban Asesi per KUK.

| Kolom | Tipe | Nullable | Keterangan |
| --- | --- | --- | --- |
| `id` | bigint | tidak | Primary key |
| `apl02_form_id` | bigint | tidak | FK `apl02_forms`, cascade delete |
| `competency_unit_id` | bigint | tidak | FK `competency_units` |
| `competency_element_id` | bigint | tidak | FK `competency_elements` |
| `performance_criteria_id` | bigint | tidak | FK `performance_criteria` |
| `self_assessment` | varchar(2) | ya | `K` atau `BK` |
| `evidence_notes` | text | ya | Field lama (dipertahankan) |
| `evidence_description` | text | ya | Deskripsi/keterangan bukti |
| `experience_reference` | text | ya | Referensi pengalaman kerja |
| `applicant_notes` | text | ya | Catatan Asesi |
| `assessor_notes` | text | ya | Catatan asesor (future use) |
| `created_at`, `updated_at` | timestamp | ya | Timestamp Laravel |

Nilai `K`/`BK` mengikuti `config('sim_serti.apl02_self_assessment_options')`.

## 3. Bukti Pendukung (`file_attachments`)

Bukti tidak memiliki tabel khusus. Record `FileAttachment` memakai:

| Kolom | Nilai APL-02 |
| --- | --- |
| `attachable_type` | morph class `Apl02Answer` |
| `attachable_id` | ID jawaban |
| `category` | `apl02_evidence` |
| `disk` | `local` |
| `path` | `apl02/{registration_id}/evidence/...` |
| `original_name` | Nama file asli |
| `mime_type` | MIME terdeteksi |
| `size` | Ukuran byte |
| `checksum` | SHA-256 |
| `is_private` | `true` |
| `uploaded_by` | ID pengguna |
| `metadata` | `apl02_form_id`, `performance_criteria_id` |

## 4. Relasi Utama

- `Apl02Form belongsTo Registration`, `Applicant`, `Apl01Form`, `Scheme`, `SchemeVersion`, `User` (reviewer/creator/updater).
- `Apl02Form hasMany Apl02Answer`.
- `Apl02Form hasMany CompetencyUnit` melalui `scheme_id` (bukan `scheme_version_id`).
- `Apl02Form morphMany AuditLog`.
- `Apl02Answer morphMany FileAttachment`.
- `Apl02Answer belongsTo CompetencyUnit`, `CompetencyElement`, `PerformanceCriterion`.

## 5. Audit

Aksi audit yang dicatat:

| Aksi | Kapan |
| --- | --- |
| `apl02.created` | Formulir dibuat |
| `apl02.draft_saved` | Draf disimpan |
| `apl02.revision_saved` | Draf revisi disimpan |
| `apl02.submitted` | Formulir diajukan |
| `apl02.resubmitted` | Formulir diajukan ulang |
| `apl02.status_changed` | Transisi oleh Admin LSP |
| `apl02.evidence_uploaded` | Bukti diunggah |
| `apl02.evidence_deleted` | Bukti dihapus |
