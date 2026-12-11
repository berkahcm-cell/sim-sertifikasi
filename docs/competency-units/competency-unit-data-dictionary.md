# Data Dictionary — Unit Kompetensi

Dokumen ini mendokumentasikan tabel yang dipakai modul Manajemen Unit Kompetensi. Struktur awal berasal dari Sprint 02; Sprint 10 menambahkan kolom manajemen secara aditif tanpa menghapus data.

## 1. `competency_units`

Menyimpan unit kompetensi yang selalu terikat pada satu skema sertifikasi.

| Kolom | Tipe | Nullable | Default | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | tidak | auto | Primary key. |
| `scheme_id` | bigint unsigned | tidak | - | FK ke `schemes.id`, `restrictOnDelete`. |
| `code` | varchar(50) | tidak | - | Kode unit, unik global. |
| `title` | varchar(255) | tidak | - | Judul unit. |
| `description` | text | ya | - | Deskripsi unit. |
| `standard_reference` | varchar(255) | ya | - | Nama/nomor standar kompetensi (SKKNI/standar lain). |
| `standard_version` | varchar(50) | ya | - | Versi/tahun standar. |
| `assessment_reference` | text | ya | - | Catatan referensi asesmen (bukan hasil penilaian). |
| `sort_order` | int unsigned | tidak | 0 | Urutan unit dalam skema. |
| `status` | varchar(30) | tidak | `aktif` | Enum `aktif` / `nonaktif`. |
| `is_active` | boolean | tidak | true | Flag lama, diselaraskan dengan `status`. |
| `created_by` | bigint unsigned | ya | - | FK `users.id`, `nullOnDelete`. |
| `updated_by` | bigint unsigned | ya | - | FK `users.id`, `nullOnDelete`. |
| `created_at` | timestamp | ya | - | Waktu dibuat. |
| `updated_at` | timestamp | ya | - | Waktu diperbarui. |
| `deleted_at` | timestamp | ya | - | Soft delete/arsip. |

Index: `(scheme_id, sort_order)`, `status`, `is_active`.

Relasi:
- `scheme()` belongsTo `Scheme`.
- `elements()` hasMany `CompetencyElement` (urut `sort_order`, `id`).
- `instruments()`, `assessmentItems()`, `assessmentResults()`, `apl02Answers()` untuk deteksi riwayat.
- `creator()`, `updater()` belongsTo `User`.
- `auditLogs()` morphMany `AuditLog`.

## 2. `competency_elements`

Menyimpan elemen kompetensi di dalam unit.

| Kolom | Tipe | Nullable | Default | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | tidak | auto | Primary key. |
| `competency_unit_id` | bigint unsigned | tidak | - | FK ke `competency_units.id`, `cascadeOnDelete`. |
| `code` | varchar(50) | ya | - | Kode/nomor elemen. |
| `title` | varchar(255) | tidak | - | Judul elemen. |
| `description` | text | ya | - | Deskripsi elemen. |
| `sort_order` | int unsigned | tidak | 0 | Urutan elemen dalam unit. |
| `created_at` | timestamp | ya | - | Waktu dibuat. |
| `updated_at` | timestamp | ya | - | Waktu diperbarui. |
| `deleted_at` | timestamp | ya | - | Soft delete/arsip. |

Index: `(competency_unit_id, sort_order)`, `competency_unit_id`.

Relasi: `unit()`, `performanceCriteria()`, `instruments()`, `assessmentItems()`, `assessmentResults()`, `apl02Answers()`.

## 3. `performance_criteria`

Menyimpan Kriteria Unjuk Kerja (KUK) di dalam elemen.

| Kolom | Tipe | Nullable | Default | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | bigint unsigned | tidak | auto | Primary key. |
| `competency_element_id` | bigint unsigned | tidak | - | FK ke `competency_elements.id`, `cascadeOnDelete`. |
| `code` | varchar(50) | ya | - | Kode/nomor KUK. |
| `description` | text | tidak | - | Deskripsi KUK. |
| `sort_order` | int unsigned | tidak | 0 | Urutan KUK dalam elemen. |
| `created_at` | timestamp | ya | - | Waktu dibuat. |
| `updated_at` | timestamp | ya | - | Waktu diperbarui. |
| `deleted_at` | timestamp | ya | - | Soft delete/arsip. |

Index: `(competency_element_id, sort_order)`, `competency_element_id`.

Relasi: `element()`, `apl02Answers()`, `assessmentItems()`.

## 4. Referensi Asesmen

Referensi asesmen tidak memakai tabel duplikat. Dua sumber dipakai ulang:

- `competency_units.assessment_reference` — catatan metode/bukti/referensi yang disarankan.
- `assessment_instruments` — instrumen asesmen yang dapat terhubung ke `scheme_id`, `competency_unit_id`, dan `competency_element_id`.

Referensi ini **bukan** hasil penilaian aktual. Hasil asesmen tetap berada pada tabel asesmen pada sprint terkait.

## 5. Integritas dan Proteksi

- Foreign key unit → skema memakai `restrictOnDelete`, sehingga skema yang masih memiliki unit tidak dapat dihapus permanen.
- Foreign key elemen → unit dan KUK → elemen memakai `cascadeOnDelete`; penghapusan fisik unit akan menghapus turunannya. Karena itu aplikasi **tidak** menghapus fisik, melainkan soft delete dengan proteksi riwayat.
- Kolom `deleted_at` memungkinkan arsip tanpa memutus referensi historis.
- Aplikasi memeriksa `assessment_items`, `assessment_results`, `apl02_answers`, dan `assessment_instruments` sebelum mengizinkan arsip.
- Soft delete membuat query normal tidak menampilkan data arsip, tetapi data historis tetap dapat direkonstruksi melalui `withTrashed()` bila diperlukan audit.

## 6. Catatan Migrasi

Migration Sprint 10: `app/Modules/SchemeManagement/Database/Migrations/2026_12_10_000001_add_management_fields_to_competency_tables.php`.

- Bersifat aditif (tidak menurunkan/menghapus kolom lama).
- Menyelaraskan `status` dengan `is_active` data lama.
- Tidak menjalankan `migrate:fresh` dan tidak menghapus data.
