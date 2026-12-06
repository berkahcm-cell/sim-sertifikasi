# ERD — SIM-SERTI KOMSINDO (Sprint 02)

Diagram berikut menampilkan entitas utama dan relasinya. Atribut yang ditampilkan hanya kunci primer, kunci asing, kode/nomor unik, dan kolom status utama. Kamus lengkap ada di [`database-dictionary.md`](./database-dictionary.md).

```mermaid
erDiagram
    USERS {
        bigint id PK
        varchar name
        varchar email UK
        bigint mitra_id FK
        bigint tuk_id FK
        boolean is_active
    }

    MITRAS {
        bigint id PK
        varchar code UK
        varchar name
        varchar status
        boolean is_active
    }

    TUKS {
        bigint id PK
        bigint mitra_id FK,UK
        varchar code UK
        varchar name
        varchar status
    }

    ASSESSORS {
        bigint id PK
        bigint user_id FK,UK
        bigint mitra_id FK
        bigint tuk_id FK
        varchar registration_number UK
        varchar status
    }

    ASSESSOR_SCHEMES {
        bigint id PK
        bigint assessor_id FK
        bigint scheme_id FK
        boolean is_active
    }

    SCHEMES {
        bigint id PK
        varchar code UK
        varchar name
        varchar status
    }

    COMPETENCY_UNITS {
        bigint id PK
        bigint scheme_id FK
        varchar code UK
        varchar title
    }

    COMPETENCY_ELEMENTS {
        bigint id PK
        bigint competency_unit_id FK
        varchar title
    }

    PERFORMANCE_CRITERIA {
        bigint id PK
        bigint competency_element_id FK
        text description
    }

    ASSESSMENT_INSTRUMENTS {
        bigint id PK
        bigint scheme_id FK
        bigint competency_unit_id FK
        bigint competency_element_id FK
        varchar code UK
        varchar type
    }

    APPLICANTS {
        bigint id PK
        bigint user_id FK,UK
        varchar nik UK
        varchar name
        varchar status
    }

    REGISTRATIONS {
        bigint id PK
        varchar registration_number UK
        bigint applicant_id FK
        bigint mitra_id FK
        bigint scheme_id FK
        bigint tuk_id FK
        varchar status
    }

    APL01_FORMS {
        bigint id PK
        bigint registration_id FK,UK
        varchar status
    }

    APL01_DOCUMENTS {
        bigint id PK
        bigint registration_id FK
        bigint apl01_form_id FK
        varchar document_type
        varchar status
        boolean is_current
    }

    DOCUMENT_VERIFICATIONS {
        bigint id PK
        bigint apl01_document_id FK
        bigint verified_by FK
        varchar status
    }

    APL02_FORMS {
        bigint id PK
        bigint registration_id FK,UK
        varchar status
    }

    APL02_ANSWERS {
        bigint id PK
        bigint apl02_form_id FK
        bigint competency_unit_id FK
        bigint competency_element_id FK
        bigint performance_criteria_id FK
        varchar self_assessment
    }

    ASSESSMENT_SCHEDULES {
        bigint id PK
        varchar schedule_number UK
        bigint tuk_id FK
        bigint scheme_id FK
        date assessment_date
        varchar status
    }

    SCHEDULE_APPLICANTS {
        bigint id PK
        bigint assessment_schedule_id FK
        bigint registration_id FK
        bigint applicant_id FK
        varchar status
    }

    SCHEDULE_ASSESSORS {
        bigint id PK
        bigint assessment_schedule_id FK
        bigint assessor_id FK
        varchar role
    }

    ATTENDANCE_RECORDS {
        bigint id PK
        bigint assessment_schedule_id FK
        bigint registration_id FK
        varchar status
    }

    ASSESSMENTS {
        bigint id PK
        bigint registration_id FK
        bigint assessment_schedule_id FK
        bigint assessor_id FK
        varchar status
    }

    ASSESSMENT_ITEMS {
        bigint id PK
        bigint assessment_id FK
        bigint assessment_instrument_id FK
        bigint competency_unit_id FK
        bigint competency_element_id FK
        bigint performance_criteria_id FK
        varchar result
    }

    ASSESSMENT_EVIDENCES {
        bigint id PK
        bigint assessment_id FK
        bigint assessment_item_id FK
        varchar type
        text content
        varchar file_path
    }

    ASSESSMENT_RESULTS {
        bigint id PK
        bigint assessment_id FK
        bigint competency_unit_id FK
        bigint competency_element_id FK
        varchar result
        decimal score
    }

    ASSESSOR_RECOMMENDATIONS {
        bigint id PK
        bigint assessment_id FK,UK
        bigint assessor_id FK
        varchar recommendation
    }

    CERTIFICATION_DECISIONS {
        bigint id PK
        bigint registration_id FK
        bigint assessment_id FK
        varchar decision_number UK
        varchar status
    }

    CERTIFICATES {
        bigint id PK
        varchar certificate_number UK
        bigint certification_decision_id FK,UK
        bigint registration_id FK
        bigint applicant_id FK
        bigint scheme_id FK
        bigint certificate_template_id FK
        varchar verification_code UK
        varchar status
    }

    CERTIFICATE_TEMPLATES {
        bigint id PK
        varchar code UK
        varchar name
        boolean is_active
    }

    CERTIFICATE_VERIFICATIONS {
        bigint id PK
        bigint certificate_id FK
        varchar result
        timestamp verified_at
    }

    PAYMENTS {
        bigint id PK
        bigint registration_id FK
        varchar invoice_number UK
        decimal amount
        varchar status
    }

    PAYMENT_TRANSACTIONS {
        bigint id PK
        bigint payment_id FK
        varchar transaction_reference UK
        decimal amount
        varchar status
    }

    NOTIFICATIONS {
        bigint id PK
        bigint user_id FK
        varchar notifiable_type
        bigint notifiable_id
        varchar status
    }

    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        varchar action
        varchar entity_type
        bigint entity_id
        timestamp created_at
    }

    SYSTEM_SETTINGS {
        bigint id PK
        varchar key UK
        text value
        varchar group
        boolean is_public
    }

    FILE_ATTACHMENTS {
        bigint id PK
        varchar attachable_type
        bigint attachable_id
        varchar path
        boolean is_private
    }

    %% User dan organisasi
    MITRAS ||--o| TUKS : "memiliki tepat satu"
    MITRAS ||--o{ USERS : "menaungi"
    TUKS ||--o{ USERS : "menaungi"
    MITRAS ||--o{ ASSESSORS : "memiliki"
    TUKS ||--o{ ASSESSORS : "berlokasi"
    USERS ||--o| ASSESSORS : "akun asesor"
    USERS ||--o| APPLICANTS : "akun asesi"
    ASSESSORS ||--o{ ASSESSOR_SCHEMES : "kewenangan"
    SCHEMES ||--o{ ASSESSOR_SCHEMES : "dimiliki"

    %% Skema dan kompetensi
    SCHEMES ||--o{ COMPETENCY_UNITS : "memiliki"
    COMPETENCY_UNITS ||--o{ COMPETENCY_ELEMENTS : "memiliki"
    COMPETENCY_ELEMENTS ||--o{ PERFORMANCE_CRITERIA : "memiliki KUK"
    SCHEMES ||--o{ ASSESSMENT_INSTRUMENTS : "memiliki"
    COMPETENCY_UNITS ||--o{ ASSESSMENT_INSTRUMENTS : "instrumen"
    COMPETENCY_ELEMENTS ||--o{ ASSESSMENT_INSTRUMENTS : "instrumen"

    %% Asesi dan pendaftaran
    APPLICANTS ||--o{ REGISTRATIONS : "mendaftar"
    MITRAS ||--o{ REGISTRATIONS : "mendaftarkan"
    SCHEMES ||--o{ REGISTRATIONS : "dipilih"
    TUKS ||--o{ REGISTRATIONS : "ditempatkan"
    REGISTRATIONS ||--o| APL01_FORMS : "memiliki"
    REGISTRATIONS ||--o{ APL01_DOCUMENTS : "memiliki"
    APL01_FORMS ||--o{ APL01_DOCUMENTS : "berisi"
    APL01_DOCUMENTS ||--o{ DOCUMENT_VERIFICATIONS : "diverifikasi"
    REGISTRATIONS ||--o| APL02_FORMS : "memiliki"
    APL02_FORMS ||--o{ APL02_ANSWERS : "berisi"
    COMPETENCY_UNITS ||--o{ APL02_ANSWERS : "dinilai"
    COMPETENCY_ELEMENTS ||--o{ APL02_ANSWERS : "dinilai"
    PERFORMANCE_CRITERIA ||--o{ APL02_ANSWERS : "dinilai"

    %% Jadwal
    TUKS ||--o{ ASSESSMENT_SCHEDULES : "menyelenggarakan"
    SCHEMES ||--o{ ASSESSMENT_SCHEDULES : "diujikan"
    ASSESSMENT_SCHEDULES ||--o{ SCHEDULE_APPLICANTS : "peserta"
    REGISTRATIONS ||--o{ SCHEDULE_APPLICANTS : "terjadwal"
    APPLICANTS ||--o{ SCHEDULE_APPLICANTS : "peserta"
    ASSESSMENT_SCHEDULES ||--o{ SCHEDULE_ASSESSORS : "penugasan"
    ASSESSORS ||--o{ SCHEDULE_ASSESSORS : "ditugaskan"
    ASSESSMENT_SCHEDULES ||--o{ ATTENDANCE_RECORDS : "kehadiran"
    REGISTRATIONS ||--o{ ATTENDANCE_RECORDS : "hadir"

    %% Asesmen
    REGISTRATIONS ||--o{ ASSESSMENTS : "diasesmen"
    ASSESSMENT_SCHEDULES ||--o{ ASSESSMENTS : "pelaksanaan"
    ASSESSORS ||--o{ ASSESSMENTS : "menilai"
    ASSESSMENTS ||--o{ ASSESSMENT_ITEMS : "memiliki item"
    ASSESSMENT_ITEMS ||--o{ ASSESSMENT_EVIDENCES : "bukti"
    ASSESSMENTS ||--o{ ASSESSMENT_EVIDENCES : "bukti"
    ASSESSMENTS ||--o{ ASSESSMENT_RESULTS : "hasil"
    ASSESSMENTS ||--o| ASSESSOR_RECOMMENDATIONS : "rekomendasi"

    %% Keputusan dan sertifikat
    REGISTRATIONS ||--o{ CERTIFICATION_DECISIONS : "keputusan"
    ASSESSMENTS ||--o{ CERTIFICATION_DECISIONS : "mengacu"
    CERTIFICATION_DECISIONS ||--o| CERTIFICATES : "menerbitkan"
    CERTIFICATE_TEMPLATES ||--o{ CERTIFICATES : "template"
    CERTIFICATES ||--o{ CERTIFICATE_VERIFICATIONS : "verifikasi"

    %% Pembayaran dan notifikasi
    REGISTRATIONS ||--o{ PAYMENTS : "tagihan"
    PAYMENTS ||--o{ PAYMENT_TRANSACTIONS : "transaksi"
    USERS ||--o{ NOTIFICATIONS : "menerima"

    %% Audit dan sistem
    USERS ||--o{ AUDIT_LOGS : "aktor"
    USERS ||--o{ FILE_ATTACHMENTS : "mengunggah"
    USERS ||--o{ SYSTEM_SETTINGS : "memperbarui"
```

## Legenda kardinalitas

| Simbol | Arti |
| --- | --- |
| `||--||` | tepat satu ke tepat satu |
| `||--o|` | satu ke nol atau satu |
| `||--o{` | satu ke nol atau banyak |
| `}o--o{` | banyak ke banyak (diwakili tabel pivot) |

## Catatan desain

1. **Mitra–TUK one-to-one** dijamin oleh `UNIQUE (tuks.mitra_id)` dan foreign key `RESTRICT`.
2. **Asesor–Skema many-to-many** diwakili `assessor_schemes` dengan unique `(assessor_id, scheme_id)`.
3. **Jadwal–Asesi/Asesor many-to-many** diwakili `schedule_applicants` dan `schedule_assessors`.
4. **Rekomendasi asesor** dipisahkan dari **keputusan sertifikasi**.
5. **Sertifikat** hanya dapat dibuat dari keputusan berstatus `competent` (dijaga model dan diuji).
6. **Audit log** bersifat append-only; model menolak update/delete.
7. **Dokumen dan bukti** menyimpan path storage privat, bukan isi berkas di database.
