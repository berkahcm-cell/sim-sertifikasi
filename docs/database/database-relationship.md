# Relasi dan Integritas Database — SIM-SERTI KOMSINDO

Dokumen ini menjelaskan relasi antarentitas, kardinalitas, serta aturan integritas yang diterapkan pada database PostgreSQL Sprint 02.

## 1. Pengguna dan Organisasi

| Relasi | Kardinalitas | Implementasi |
| --- | --- | --- |
| Mitra → TUK | Satu ke satu | `tuks.mitra_id` unik + FK `RESTRICT` |
| Mitra → User | Satu ke banyak | `users.mitra_id` FK `SET NULL` |
| TUK → User | Satu ke banyak | `users.tuk_id` FK `SET NULL` |
| User → Asesor | Satu ke nol/satu | `assessors.user_id` unik + FK `SET NULL` |
| User → Asesi | Satu ke nol/satu | `applicants.user_id` unik + FK `SET NULL` |
| Mitra → Asesor | Satu ke banyak | `assessors.mitra_id` FK `SET NULL` |
| TUK → Asesor | Satu ke banyak | `assessors.tuk_id` FK `SET NULL` |
| Asesor ↔ Skema | Banyak ke banyak | `assessor_schemes`, unik `(assessor_id, scheme_id)` |

**Aturan integritas:**

- Database menolak TUK kedua untuk mitra yang sama melalui unique index `tuks_mitra_id_unique`.
- Satu TUK hanya dimiliki satu mitra karena `tuks.mitra_id` adalah FK tunggal dan unik.
- Menghapus mitra yang masih memiliki TUK ditolak (`ON DELETE RESTRICT`).
- User dan asesor/asesi bersifat opsional; akun bisa dibuat sebelum atau sesudah profil.
- `users.deleted_at` dan `assessors.deleted_at` adalah soft delete; status bisnis tetap berada pada kolom `status`.

## 2. Skema dan Kompetensi

| Relasi | Kardinalitas | Implementasi |
| --- | --- | --- |
| Skema → Unit Kompetensi | Satu ke banyak | `competency_units.scheme_id` FK `RESTRICT` |
| Unit → Elemen | Satu ke banyak | `competency_elements.competency_unit_id` FK `CASCADE` |
| Elemen → KUK | Satu ke banyak | `performance_criteria.competency_element_id` FK `CASCADE` |
| Skema → Instrumen | Satu ke banyak | `assessment_instruments.scheme_id` FK `RESTRICT` |
| Unit/Elemen → Instrumen | Satu ke banyak (opsional) | FK `SET NULL` |

**Aturan integritas:**

- `schemes.code`, `competency_units.code`, dan `assessment_instruments.code` unik.
- Skema yang sudah dipakai pendaftaran tidak dapat dihapus fisik (`RESTRICT`).
- Elemen dan KUK mengikuti unit induknya secara struktural (`CASCADE`), tetapi skema induk dilindungi.
- Instrumen dapat berada di level skema, unit, atau elemen; referensi unit/elemen opsional.

## 3. Asesi dan Pendaftaran

| Relasi | Kardinalitas | Implementasi |
| --- | --- | --- |
| Asesi → Pendaftaran | Satu ke banyak | `registrations.applicant_id` FK `RESTRICT` |
| Mitra → Pendaftaran | Satu ke banyak (opsional) | `registrations.mitra_id` FK `SET NULL` |
| Skema → Pendaftaran | Satu ke banyak | `registrations.scheme_id` FK `RESTRICT` |
| TUK → Pendaftaran | Satu ke banyak (opsional) | `registrations.tuk_id` FK `SET NULL` |
| Pendaftaran → APL-01 | Satu ke nol/satu | `apl01_forms.registration_id` unik |
| Pendaftaran → APL-02 | Satu ke nol/satu | `apl02_forms.registration_id` unik |
| Pendaftaran → Dokumen | Satu ke banyak | `apl01_documents.registration_id` FK `RESTRICT` |
| Dokumen → Verifikasi | Satu ke banyak | `document_verifications.apl01_document_id` FK `CASCADE` |
| APL-02 → Jawaban | Satu ke banyak | `apl02_answers.apl02_form_id` FK `CASCADE` |

**Aturan integritas:**

- `registrations.registration_number` unik.
- `registrations.mitra_id` nullable untuk mendukung pendaftaran mandiri.
- Satu pendaftaran hanya memiliki satu APL-01 dan satu APL-02.
- Dokumen memakai versi `(registration_id, document_type, version)` unik; hanya satu versi yang ditandai `is_current`.
- Riwayat verifikasi dokumen bersifat append-only; setiap verifikasi baru menjadi record baru.
- Jawaban APL-02 unik per `(apl02_form_id, performance_criteria_id)` bila KUK diisi.

## 4. Penjadwalan

| Relasi | Kardinalitas | Implementasi |
| --- | --- | --- |
| TUK → Jadwal | Satu ke banyak | `assessment_schedules.tuk_id` FK `RESTRICT` |
| Skema → Jadwal | Satu ke banyak | `assessment_schedules.scheme_id` FK `RESTRICT` |
| Jadwal ↔ Pendaftaran | Banyak ke banyak | `schedule_applicants`, unik `(schedule, registration)` |
| Jadwal ↔ Asesi | Banyak ke banyak | `schedule_applicants`, unik `(schedule, applicant)` |
| Jadwal ↔ Asesor | Banyak ke banyak | `schedule_assessors`, unik `(schedule, assessor)` |
| Jadwal → Kehadiran | Satu ke banyak | `attendance_records` |

**Aturan integritas:**

- `assessment_schedules.schedule_number` unik.
- Tabel pivot menyimpan `registration_id` dan `applicant_id`; `applicant_id` didenormalisasi untuk kebutuhan query langsung dan dijaga FK.
- Unique pada pivot mencegah peserta/asesor ganda dalam satu jadwal.
- Jadwal menyimpan `rescheduled_from_id` (self-reference) dan `reschedule_reason` untuk riwayat penjadwalan ulang.
- Validasi konflik waktu asesor/TUK merupakan logika aplikasi Sprint 15–16, bukan constraint database.

## 5. Pelaksanaan Asesmen

| Relasi | Kardinalitas | Implementasi |
| --- | --- | --- |
| Pendaftaran → Asesmen | Satu ke banyak | `assessments.registration_id` FK `RESTRICT` |
| Jadwal → Asesmen | Satu ke banyak (opsional) | `assessments.assessment_schedule_id` FK `SET NULL` |
| Asesor → Asesmen | Satu ke banyak (opsional) | `assessments.assessor_id` FK `SET NULL` |
| Asesmen → Item | Satu ke banyak | `assessment_items.assessment_id` FK `CASCADE` |
| Asesmen → Bukti | Satu ke banyak | `assessment_evidences.assessment_id` FK `CASCADE` |
| Asesmen → Hasil | Satu ke banyak | `assessment_results.assessment_id` FK `CASCADE` |
| Asesmen → Rekomendasi | Satu ke nol/satu | `assessor_recommendations.assessment_id` unik |

**Aturan integritas:**

- Hasil asesmen menyimpan `competent` atau `not_yet_competent` (enum `CompetencyResult`).
- Rekomendasi asesor memakai enum `RecommendationStatus` dan terpisah dari keputusan.
- Bukti asesmen wajib memiliki `content` (teks) atau `file_path` (berkas), dijaga CHECK constraint.
- Satu asesmen hanya memiliki satu rekomendasi asesor (unique + hasOne).

## 6. Keputusan dan Sertifikat

| Relasi | Kardinalitas | Implementasi |
| --- | --- | --- |
| Pendaftaran → Keputusan | Satu ke banyak | `certification_decisions.registration_id` FK `RESTRICT` |
| Asesmen → Keputusan | Satu ke banyak (opsional) | `certification_decisions.assessment_id` FK `SET NULL` |
| Keputusan → Sertifikat | Satu ke nol/satu | `certificates.certification_decision_id` unik |
| Template → Sertifikat | Satu ke banyak | `certificates.certificate_template_id` FK `SET NULL` |
| Sertifikat → Verifikasi | Satu ke banyak | `certificate_verifications.certificate_id` FK `RESTRICT` |

**Aturan integritas:**

- `certificates.certificate_number` dan `certificates.verification_code` unik.
- `certificates.certification_decision_id` unik: satu keputusan hanya menghasilkan satu sertifikat.
- Model `Certificate` menolak pembuatan jika keputusan bukan `competent` (diuji otomatis).
- Sertifikat menyimpan `verification_url`, `qr_code_path`, dan status domain `CertificateStatus`.
- Log verifikasi hanya menyimpan `ip_hash` dan `user_agent_hash`, bukan IP/user agent mentah.

## 7. Pembayaran dan Notifikasi

| Relasi | Kardinalitas | Implementasi |
| --- | --- | --- |
| Pendaftaran → Pembayaran | Satu ke banyak | `payments.registration_id` FK `RESTRICT` |
| Pembayaran → Transaksi | Satu ke banyak | `payment_transactions.payment_id` FK `RESTRICT` |
| User → Notifikasi | Satu ke banyak (opsional) | `notifications.user_id` FK `SET NULL` |
| Notifikasi → Entitas | Polimorfik (opsional) | `notifiable_type`, `notifiable_id` |

**Aturan integritas:**

- Nominal uang memakai `decimal(15,2)`, bukan float.
- `payments.invoice_number` unik; `payment_transactions.transaction_reference` unik bila diisi.
- Integrasi payment gateway tidak diimplementasikan pada Sprint 02; kolom referensi eksternal sudah disiapkan.
- Notifikasi tidak boleh menghapus data transaksi utama; relasi user memakai `SET NULL`.

## 8. Audit, Pengaturan, dan Berkas

| Relasi | Kardinalitas | Implementasi |
| --- | --- | --- |
| User → Audit Log | Satu ke banyak (opsional) | `audit_logs.user_id` FK `SET NULL` |
| Audit Log → Entitas | Polimorfik | `entity_type`, `entity_id` |
| User → System Setting | Satu ke banyak (opsional) | `system_settings.updated_by` FK `SET NULL` |
| User → File Attachment | Satu ke banyak (opsional) | `file_attachments.uploaded_by` FK `SET NULL` |
| File Attachment → Entitas | Polimorfik | `attachable_type`, `attachable_id` |

**Aturan integritas:**

- `audit_logs` tidak memiliki `updated_at`; model menolak operasi update dan delete.
- `system_settings.key` unik; nilai sensitif ditandai `is_public = false`.
- Berkas pribadi memakai `is_private = true` dan disimpan di disk privat, bukan `public`.
- Metadata berkas disimpan di database; isi berkas tidak disimpan sebagai BLOB.

## 9. Kebijakan `ON DELETE`

| Kebijakan | Dipakai pada | Alasan |
| --- | --- | --- |
| `RESTRICT` | mitra→tuk, skema→unit/pendaftaran, pendaftaran→dokumen/asesmen/keputusan, sertifikat→verifikasi | Melindungi data historis dan referensi master |
| `SET NULL` | user→mitra/tuk, user→asesor/asesi, pendaftaran→mitra/tuk, jadwal/asesmen→asesor, keputusan→asesmen | Relasi opsional; record historis tetap ada |
| `CASCADE` | dokumen→verifikasi, APL-02→jawaban, asesmen→item/bukti/hasil, jadwal→pivot/kehadiran, asesor/skema→assessor_schemes | Child struktural/pivot yang tidak bermakna tanpa induk |

Tidak ada `CASCADE` pada jalur yang dapat menghapus riwayat sertifikasi utama.

## 10. Integritas yang Diuji

Pengujian otomatis PostgreSQL mencakup:

- Semua migration berjalan dan seluruh tabel/kolom tersedia.
- FK menolak referensi yang tidak ada.
- Unique constraint pada nomor registrasi, kode skema, kewenangan asesor, dan `tuks.mitra_id`.
- Relasi Mitra–TUK satu-ke-satu.
- Relasi skema → unit → elemen → KUK.
- Relasi asesi → pendaftaran → APL → asesmen.
- Relasi jadwal ↔ asesor dan jadwal ↔ peserta.
- Relasi asesmen → rekomendasi dan keputusan → sertifikat.
- Seeder idempotent dan tidak membuat akun default.
- Audit log tidak dapat diubah.
