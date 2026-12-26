# Data Model dan Migration

Addendum menambahkan **5 migration aditif** dan **6 tabel** baru di bawah namespace `assessment_admin_*`. Tidak ada migration destruktif dan tidak ada perubahan struktur pada tabel Sprint 15-19. Satu-satunya perubahan pada modul lain adalah relasi `minutes()` pada model `AssessmentSchedule`.

## Tabel

| Tabel | Fungsi | Kolom/relasi penting |
| --- | --- | --- |
| `assessment_admin_templates` | Template dokumen per jenis (7 jenis) | `code` unik, `name`, `document_type`, `version`, `is_active`, `paper_size` (A4), `orientation`, header/kop/footer, `logo_path`, `logo_mime`, `signer_config` JSON, `settings` JSON, `created_by`, `updated_by` |
| `assessment_admin_number_sequences` | Konfigurasi & counter nomor per jenis/periode | `document_type`, `period`, `prefix`, `format`, `sequence`, `sequence_length`, `organization_code`, `last_generated_at`, `updated_by`; unik per jenis+periode |
| `assessment_admin_documents` | Registry tunggal dokumen administrasi | `registry_key` unik, `document_type`, `document_number`, `title`, `version`, `status`, relasi jadwal/pendaftaran/asesi/TUK/skema/asesor/template, `created_by`, `reviewed_by`, `finalized_by`, `print_count`, `first_printed_at`, `last_printed_at`, `archived_at`, `revision_of_id`, `revision_reason`, `source_type`, `source_id`, `content_hash`, `metadata` |
| `assessment_admin_document_histories` | Riwayat perubahan status/versi | `assessment_admin_document_id`, `action`, `from_status`, `to_status`, `version`, `reason`, `snapshot`, `changed_by`, `created_at` |
| `assessment_admin_print_logs` | Log cetak/PDF | `document_type`, `document_number`, `assessment_admin_document_id`, relasi jadwal/pendaftaran/asesi/TUK/skema/asesor, `printed_by`, `action`, `format`, `ip_address` (SHA-256), `user_agent` (SHA-256 64 karakter), `notes`, `created_at` |
| `assessment_admin_minutes` | Berita acara asesmen berversi | `minutes_number`, `assessment_schedule_id`, `version`, `status`, `is_current`, snapshot judul/tanggal/tempat/TUK/skema/peserta/asesor, counter kehadiran, `summary`, `obstacles`, `special_notes`, `prepared_by`, `reviewed_by/at`, `review_notes`, `finalized_by/at`, `revision_of_id`, `revision_reason`, `content_hash`, `archived_at`, `created_by`, `updated_by` |

## Relasi dan Integritas

- Dokumen tidak menduplikasi data asesi/jadwal; hanya menyimpan referensi dan snapshot minimum yang dibutuhkan.
- `registry_key` menjamin idempotensi draf: kunci yang sama tidak membuat baris ganda.
- `assessment_admin_minutes` menyimpan snapshot kehadiran dan asesor pada saat dibuat, sehingga isi berita acara tidak berubah ketika data sumber berubah.
- Model `AssessmentAdminMinute` menolak perubahan field isi setelah status `final` (hanya field pembukuan `is_current`, `archived_at`, `updated_by`, `updated_at` yang boleh berubah) dan menolak penghapusan.
- Nomor dokumen diberi unique index pada registry dan dibuat melalui transaksi PostgreSQL dengan `pg_advisory_xact_lock` + `lockForUpdate`.
- File logo template disimpan privat pada disk `local`; tidak ada file yang diekspos ke `public`.

## Dampak ke Modul Lain

- `AssessmentSchedule::minutes()`: relasi `hasMany` aditif untuk berita acara.
- `AppServiceProvider`: registrasi policy dokumen, berita acara, dan template.
- `App\Support\Rbac\{PermissionCatalog,RolePermissionMatrix,MenuBuilder}`: permission, baseline role, dan menu sidebar.
- `config/sim_serti.php`: blok `assessment_admin` untuk label internal, organisasi, batas logo, periode, dan prefix/format penomoran.
- Tidak ada penulisan ke tabel jadwal, peserta, pelaksanaan asesmen, hasil, atau keputusan.
