<?php

return [
    /*
    |--------------------------------------------------------------------------
    | SIM-SERTI KOMSINDO application metadata
    |--------------------------------------------------------------------------
    |
    | Values that describe the product but do not belong to Laravel's core
    | configuration live here so they can be reused by views and services.
    |
    */

    'version' => env('APP_VERSION', '1.0.0-sprint23a'),

    'organization' => env('APP_ORGANIZATION', 'LSP Komsindo'),

    'currency' => env('APP_CURRENCY', 'IDR'),

    'dashboard_cache_ttl' => (int) env('DASHBOARD_CACHE_TTL', 300),

    /*
    |--------------------------------------------------------------------------
    | Mitra management
    |--------------------------------------------------------------------------
    |
    | Documents are always stored on the private "local" disk. The upload
    | rules below are enforced by the document request and are intentionally
    | configurable so operations can tighten them without code changes.
    |
    */

    'mitra_institution_types' => [
        'PT' => 'Perseroan Terbatas (PT)',
        'CV' => 'Commanditaire Vennootschap (CV)',
        'Yayasan' => 'Yayasan',
        'Koperasi' => 'Koperasi',
        'Perkumpulan' => 'Perkumpulan',
        'Institusi Pendidikan' => 'Institusi Pendidikan',
        'Lembaga Pemerintah' => 'Lembaga Pemerintah',
        'Lainnya' => 'Lainnya',
    ],

    'mitra_document_max_kb' => (int) env('MITRA_DOCUMENT_MAX_KB', 5120),

    'mitra_document_mimes' => env('MITRA_DOCUMENT_MIMES', 'pdf,jpg,jpeg,png,doc,docx'),

    /*
    |--------------------------------------------------------------------------
    | TUK management
    |--------------------------------------------------------------------------
    |
    | TUK documents reuse the private local disk and the same validation
    | approach as mitra documents. Facility categories are configuration, not
    | a database enum, so operations can extend them without a migration.
    |
    */

    'tuk_types' => [
        'mandiri' => 'TUK Mandiri',
        'sewaktu' => 'TUK Sewaktu',
        'tempat_kerja' => 'TUK Tempat Kerja',
        'lembaga' => 'TUK Lembaga',
    ],

    'tuk_facility_categories' => [
        'ruang_asesmen' => 'Ruang Asesmen',
        'perangkat_komputer' => 'Perangkat Komputer',
        'jaringan_internet' => 'Jaringan dan Internet',
        'perangkat_praktik' => 'Perangkat Praktik',
        'fasilitas_pendukung' => 'Fasilitas Pendukung',
        'lainnya' => 'Lainnya',
    ],

    'tuk_document_max_kb' => (int) env('TUK_DOCUMENT_MAX_KB', 5120),

    'tuk_document_mimes' => env('TUK_DOCUMENT_MIMES', 'pdf,jpg,jpeg,png,doc,docx'),

    /*
    |--------------------------------------------------------------------------
    | Assessor management
    |--------------------------------------------------------------------------
    |
    | Qualification types are configuration so LSP operations can extend the
    | list without a migration. Assessor documents reuse the private local disk
    | and the same validation approach as mitra and TUK documents.
    |
    */

    'assessor_qualification_types' => [
        'sertifikasi' => 'Sertifikat Kompetensi',
        'lisensi' => 'Lisensi Asesor',
        'pelatihan' => 'Pelatihan Asesor',
        'pendidikan' => 'Pendidikan Formal',
        'lainnya' => 'Lainnya',
    ],

    'assessor_document_max_kb' => (int) env('ASSESSOR_DOCUMENT_MAX_KB', 5120),

    'assessor_document_mimes' => env('ASSESSOR_DOCUMENT_MIMES', 'pdf,jpg,jpeg,png,doc,docx'),

    /*
    |--------------------------------------------------------------------------
    | Scheme management
    |--------------------------------------------------------------------------
    |
    | Jenis skema bersifat konfigurasi agar LSP dapat menyesuaikan tanpa
    | migration. Daftar ini bukan klasifikasi resmi; nilai final harus
    | dikonfirmasi kepada LSP. Dokumen skema memakai private local disk dan
    | validasi yang sama dengan modul sebelumnya.
    |
    */

    'scheme_types' => [
        'okupasi' => 'Okupasi',
        'klaster' => 'Klaster',
        'lainnya' => 'Lainnya',
    ],

    'scheme_document_max_kb' => (int) env('SCHEME_DOCUMENT_MAX_KB', 5120),

    'scheme_document_mimes' => env('SCHEME_DOCUMENT_MIMES', 'pdf,jpg,jpeg,png,doc,docx'),

    /*
    |--------------------------------------------------------------------------
    | Competency unit management (Sprint 10)
    |--------------------------------------------------------------------------
    |
    | Import memakai CSV karena belum ada pustaka Excel/PDF terpasang. Batas
    | ukuran dapat diubah lewat environment tanpa mengubah kode.
    |
    */

    'competency_import_max_kb' => (int) env('COMPETENCY_IMPORT_MAX_KB', 5120),

    /*
    |--------------------------------------------------------------------------
    | Applicant registration (Sprint 11)
    |--------------------------------------------------------------------------
    |
    | Format nomor pendaftaran dapat diubah tanpa mengubah kode. Token yang
    | didukung: {prefix}, {org}, {year}, {month}, {day}, {sequence}. Token
    | {sequence} wajib berada di akhir format agar generator dapat menghitung
    | urutan berikutnya secara deterministik.
    |
    */

    'registration_number' => [
        'format' => env('REGISTRATION_NUMBER_FORMAT', 'REG/{org}/{year}/{sequence}'),
        'prefix' => env('REGISTRATION_NUMBER_PREFIX', 'REG'),
        'organization_code' => env('REGISTRATION_ORG_CODE', 'KOM'),
        'sequence_length' => (int) env('REGISTRATION_SEQUENCE_LENGTH', 6),
    ],

    'registration_number_max_retries' => (int) env('REGISTRATION_NUMBER_MAX_RETRIES', 5),

    'registration_sources' => [
        'self' => 'Pendaftaran Mandiri',
        'admin_mitra' => 'Didaftarkan Admin Mitra',
        'admin_lsp' => 'Didaftarkan Admin LSP',
    ],

    'applicant_education_levels' => [
        'SD' => 'SD/Sederajat',
        'SMP' => 'SMP/Sederajat',
        'SMA' => 'SMA/SMK/Sederajat',
        'D1' => 'Diploma 1',
        'D2' => 'Diploma 2',
        'D3' => 'Diploma 3',
        'D4' => 'Diploma 4',
        'S1' => 'Sarjana (S1)',
        'S2' => 'Magister (S2)',
        'S3' => 'Doktor (S3)',
    ],

    /*
    |--------------------------------------------------------------------------
    | APL-01 application form (Sprint 12)
    |--------------------------------------------------------------------------
    |
    | Daftar tujuan, status pekerjaan, versi formulir, dan teks pernyataan
    | bersifat konfigurasi karena formulir resmi LSP KOMSINDO belum tersedia
    | di repositori ini. Nilai final harus dikonfirmasi kepada LSP sebelum
    | produksi. Dokumen APL-01 selalu disimpan pada private local disk.
    |
    */

    'apl01_form_version' => env('APL01_FORM_VERSION', '1.0'),
    'apl01_form_number_prefix' => env('APL01_FORM_NUMBER_PREFIX', 'APL01'),
    'apl01_statement_version' => env('APL01_STATEMENT_VERSION', '1.0'),
    'apl01_document_max_kb' => (int) env('APL01_DOCUMENT_MAX_KB', 5120),
    'apl01_document_mimes' => env('APL01_DOCUMENT_MIMES', 'pdf,jpg,jpeg,png'),

    'apl01_statement' => env('APL01_STATEMENT', 'Saya menyatakan bahwa data yang saya sampaikan benar, dokumen yang saya unggah sesuai dengan dokumen asli, saya bersedia mengikuti proses sertifikasi sesuai ketentuan LSP, dan saya menyetujui penggunaan data untuk keperluan proses sertifikasi sesuai kebijakan privasi LSP.'),

    'apl01_purposes' => [
        'initial' => 'Sertifikasi Awal',
        'renewal' => 'Sertifikasi Ulang',
        'recognition' => 'Pengakuan Kompetensi',
        'other' => 'Tujuan Lainnya',
    ],

    'apl01_employment_statuses' => [
        'employed' => 'Bekerja',
        'self_employed' => 'Wirausaha',
        'unemployed' => 'Belum Bekerja',
        'other' => 'Lainnya',
    ],

    /*
    |--------------------------------------------------------------------------
    | APL-02 self assessment form (Sprint 13)
    |--------------------------------------------------------------------------
    |
    | APL-02 adalah asesmen mandiri Asesi, bukan keputusan kompetensi final.
    | Format nomor, pilihan K/BK, pernyataan, dan aturan bukti bersifat
    | konfigurasi karena formulir resmi LSP KOMSINDO belum tersedia di
    | repositori ini. Nilai final harus dikonfirmasi kepada LSP sebelum
    | produksi. Dokumen bukti selalu disimpan pada private local disk.
    |
    */

    'apl02_form_version' => env('APL02_FORM_VERSION', '1.0'),
    'apl02_statement_version' => env('APL02_STATEMENT_VERSION', '1.0'),
    'apl02_evidence_max_kb' => (int) env('APL02_EVIDENCE_MAX_KB', 5120),
    'apl02_evidence_mimes' => env('APL02_EVIDENCE_MIMES', 'pdf,jpg,jpeg,png,doc,docx'),
    'apl02_evidence_required' => (bool) env('APL02_EVIDENCE_REQUIRED', false),

    'apl02_statement' => env('APL02_STATEMENT', 'Saya menyatakan bahwa penilaian mandiri yang saya isi pada formulir APL-02 merupakan hasil penilaian saya sendiri berdasarkan pengetahuan dan pengalaman yang saya miliki, serta bukti pendukung yang saya sampaikan benar adanya. Saya memahami bahwa hasil asesmen mandiri ini bukan keputusan kompetensi final dan akan diverifikasi lebih lanjut oleh Asesor.'),

    'apl02_number' => [
        'format' => env('APL02_NUMBER_FORMAT', 'APL02/{org}/{year}/{sequence}'),
        'prefix' => env('APL02_NUMBER_PREFIX', 'APL02'),
        'organization_code' => env('APL02_ORG_CODE', 'KOM'),
        'sequence_length' => (int) env('APL02_SEQUENCE_LENGTH', 6),
    ],

    'apl02_number_max_retries' => (int) env('APL02_NUMBER_MAX_RETRIES', 5),

    'apl02_self_assessment_options' => [
        'K' => 'Kompeten',
        'BK' => 'Belum Kompeten',
    ],

    'apl02_evidence_categories' => [
        'pengalaman_kerja' => 'Dokumen Pengalaman Kerja',
        'portofolio' => 'Portofolio',
        'sertifikat_pelatihan' => 'Sertifikat Pelatihan',
        'hasil_pekerjaan' => 'Hasil Pekerjaan',
        'lainnya' => 'Dokumen Pendukung Lainnya',
    ],

    /*
    |--------------------------------------------------------------------------
    | Assessment execution (Sprint 17)
    |--------------------------------------------------------------------------
    |
    | Bukti asesmen selalu disimpan pada private local disk. Batas ukuran dan
    | MIME dapat diubah tanpa mengubah kode. Jumlah instrumen tidak dipaksakan
    | karena setiap skema dapat memakai kombinasi instrumen berbeda.
    |
    */

    'assessment_evidence_max_kb' => (int) env('ASSESSMENT_EVIDENCE_MAX_KB', 5120),

    'assessment_evidence_mimes' => env('ASSESSMENT_EVIDENCE_MIMES', 'pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,txt'),

    'assessment_documentation_require_plan' => (bool) env('ASSESSMENT_REQUIRE_PLAN', true),

    /*
    |--------------------------------------------------------------------------
    | Hasil asesmen K/BK dan rekomendasi asesor (Sprint 18)
    |--------------------------------------------------------------------------
    |
    | Rekomendasi Kompeten tidak boleh otomatis ditetapkan dari persentase KUK.
    | Bila konsistensi diaktifkan, rekomendasi Kompeten ditolak ketika masih ada
    | KUK Belum Kompeten, dan sebaliknya. Nilai ini dapat diubah sesuai SOP LSP.
    |
    */

    'assessment_result_require_consistent_recommendation' => (bool) env('ASSESSMENT_RESULT_REQUIRE_CONSISTENT_RECOMMENDATION', true),

    'assessment_result_pdf_template_version' => env('ASSESSMENT_RESULT_PDF_TEMPLATE_VERSION', '1.0'),

    'assessment_result_pdf_label' => env('ASSESSMENT_RESULT_PDF_LABEL', 'DRAFT INTERNAL'),

    /*
    |--------------------------------------------------------------------------
    | Keputusan sertifikasi (Sprint 19)
    |--------------------------------------------------------------------------
    |
    | Keputusan tidak pernah dibuat otomatis dari K/BK atau rekomendasi asesor.
    | Pengambil keputusan harus memiliki permission `certification-decision.decide`
    | dan role pada daftar `decider_roles` (default: direktur). Admin LSP tidak
    | dapat memutuskan kecuali ditambahkan secara sadar ke daftar tersebut.
    | Kebijakan independensi, approval kedua, koreksi setelah final, dan
    | pembatalan dapat diubah melalui environment tanpa mengubah kode.
    |
    */

    'certification_decision_pdf_label' => env('CERTIFICATION_DECISION_PDF_LABEL', 'DRAFT INTERNAL'),

    'certification_decision_pdf_template_version' => env('CERTIFICATION_DECISION_PDF_TEMPLATE_VERSION', '1.0'),

    'certification_decision_decider_roles' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CERTIFICATION_DECISION_DECIDER_ROLES', 'direktur'))
    ))),

    'certification_decision_reviewer_roles' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CERTIFICATION_DECISION_REVIEWER_ROLES', 'direktur,superadmin'))
    ))),

    'certification_decision_require_independent_decider' => (bool) env('CERTIFICATION_DECISION_REQUIRE_INDEPENDENT_DECIDER', true),

    'certification_decision_require_second_approval' => (bool) env('CERTIFICATION_DECISION_REQUIRE_SECOND_APPROVAL', false),

    'certification_decision_allow_correction_after_final' => (bool) env('CERTIFICATION_DECISION_ALLOW_CORRECTION_AFTER_FINAL', true),

    'certification_decision_cancellation_requires_reason' => (bool) env('CERTIFICATION_DECISION_CANCELLATION_REQUIRES_REASON', true),

    'certification_decision_attachment_max_kb' => (int) env('CERTIFICATION_DECISION_ATTACHMENT_MAX_KB', 5120),

    'certification_decision_attachment_mimes' => env('CERTIFICATION_DECISION_ATTACHMENT_MIMES', 'pdf,jpg,jpeg,png,doc,docx'),

    /*
    |--------------------------------------------------------------------------
    | Master data asesi (Sprint 11A)
    |--------------------------------------------------------------------------
    |
    | Nomor asesi dibuat otomatis dan unik. Format dapat diubah lewat env;
    | token {sequence} wajib berada di akhir. Status profil terpisah dari
    | status akun dan status pendaftaran. Dokumen memakai private local disk.
    |
    */

    'applicant_number' => [
        'format' => env('APPLICANT_NUMBER_FORMAT', 'ASE-{org}-{year}-{sequence}'),
        'prefix' => env('APPLICANT_NUMBER_PREFIX', 'ASE'),
        'organization_code' => env('APPLICANT_NUMBER_ORG_CODE', 'KMS'),
        'sequence_length' => (int) env('APPLICANT_NUMBER_SEQUENCE_LENGTH', 6),
    ],

    'applicant_number_max_retries' => (int) env('APPLICANT_NUMBER_MAX_RETRIES', 5),

    'applicant_allow_profile_without_account' => (bool) env('APPLICANT_ALLOW_PROFILE_WITHOUT_ACCOUNT', true),

    'applicant_employment_statuses' => [
        'bekerja' => 'Bekerja',
        'wirausaha' => 'Wirausaha',
        'belum_bekerja' => 'Belum Bekerja',
        'pelajar_mahasiswa' => 'Pelajar/Mahasiswa',
        'lainnya' => 'Lainnya',
    ],

    'applicant_document_types' => [
        'ktp' => 'KTP',
        'pas_foto' => 'Pas Foto',
        'ijazah' => 'Ijazah',
        'cv' => 'Curriculum Vitae (CV)',
        'surat_pengalaman_kerja' => 'Surat Pengalaman Kerja',
        'sertifikat_pelatihan' => 'Sertifikat Pelatihan',
        'lainnya' => 'Dokumen Pendukung Lainnya',
    ],

    'applicant_document_max_kb' => (int) env('APPLICANT_DOCUMENT_MAX_KB', 5120),

    'applicant_document_mimes' => env('APPLICANT_DOCUMENT_MIMES', 'pdf,jpg,jpeg,png,doc,docx'),

    'applicant_photo_max_kb' => (int) env('APPLICANT_PHOTO_MAX_KB', 2048),

    'applicant_import_max_kb' => (int) env('APPLICANT_IMPORT_MAX_KB', 5120),

    'applicant_import_queue_threshold' => (int) env('APPLICANT_IMPORT_QUEUE_THRESHOLD', 100),

    'applicant_import_chunk_size' => (int) env('APPLICANT_IMPORT_CHUNK_SIZE', 100),

    'assessor_import_max_kb' => (int) env('ASSESSOR_IMPORT_MAX_KB', 5120),

    'assessor_import_queue_threshold' => (int) env('ASSESSOR_IMPORT_QUEUE_THRESHOLD', 100),

    'assessor_import_chunk_size' => (int) env('ASSESSOR_IMPORT_CHUNK_SIZE', 100),

    'applicant_registration_verification_hours' => (int) env('APPLICANT_REGISTRATION_VERIFICATION_HOURS', 24),
    'applicant_registration_email_subject' => env('APPLICANT_REGISTRATION_EMAIL_SUBJECT', 'Verifikasi Email Pendaftaran Akun Asesi'),
    'applicant_registration_email_intro' => env(
        'APPLICANT_REGISTRATION_EMAIL_INTRO',
        'Terima kasih telah mendaftar akun Asesi. Klik tombol di bawah ini untuk memverifikasi alamat email Anda sebelum akun dibuat dan diaktifkan.',
    ),
    'assessor_registration_email_subject' => env('ASSESSOR_REGISTRATION_EMAIL_SUBJECT', 'Verifikasi Email Pendaftaran Akun Asesor'),
    'assessor_registration_email_intro' => env(
        'ASSESSOR_REGISTRATION_EMAIL_INTRO',
        'Terima kasih telah mendaftar akun Asesor. Klik tombol di bawah ini untuk memverifikasi alamat email Anda sebelum akun dan profil asesor dibuat serta diaktifkan.',
    ),

    'account_invitation_expiry_hours' => (int) env('ACCOUNT_INVITATION_EXPIRY_HOURS', 72),

    'applicant_citizenships' => [
        'WNI' => 'Warga Negara Indonesia (WNI)',
        'WNA' => 'Warga Negara Asing (WNA)',
    ],

    'applicant_religions' => [
        'Islam' => 'Islam',
        'Kristen' => 'Kristen',
        'Katolik' => 'Katolik',
        'Hindu' => 'Hindu',
        'Buddha' => 'Buddha',
        'Konghucu' => 'Konghucu',
        'Kepercayaan' => 'Kepercayaan',
        'Lainnya' => 'Lainnya',
    ],

    'applicant_marital_statuses' => [
        'belum_kawin' => 'Belum Kawin',
        'kawin' => 'Kawin',
        'cerai_hidup' => 'Cerai Hidup',
        'cerai_mati' => 'Cerai Mati',
    ],

    /*
    |--------------------------------------------------------------------------
    | Pembayaran, invoice, dan notifikasi (Sprint 21)
    |--------------------------------------------------------------------------
    |
    | Tarif disimpan di database; konfigurasi di bawah mengatur nomor invoice,
    | pembayaran, bukti pembayaran, dan notifikasi. Kredensial payment gateway
    | tidak pernah ditulis di source code dan hanya dibaca dari environment.
    |
    */

    'payment_number_prefix' => env('PAYMENT_NUMBER_PREFIX', 'PAY'),
    'invoice_number_prefix' => env('INVOICE_NUMBER_PREFIX', 'INV'),
    'invoice_number_sequence_length' => (int) env('INVOICE_NUMBER_SEQUENCE_LENGTH', 6),
    'invoice_number_max_retries' => (int) env('INVOICE_NUMBER_MAX_RETRIES', 5),
    'invoice_default_due_days' => (int) env('INVOICE_DEFAULT_DUE_DAYS', 7),
    'invoice_due_soon_days' => (int) env('INVOICE_DUE_SOON_DAYS', 3),
    'payment_proof_max_kb' => (int) env('PAYMENT_PROOF_MAX_KB', 5120),
    'payment_proof_mimes' => env('PAYMENT_PROOF_MIMES', 'jpg,jpeg,png,pdf'),
    'payment_allow_cash' => filter_var(env('PAYMENT_ALLOW_CASH', true), FILTER_VALIDATE_BOOLEAN),
    'payment_allow_partial' => filter_var(env('PAYMENT_ALLOW_PARTIAL', true), FILTER_VALIDATE_BOOLEAN),
    'payment_partial_minimum' => (float) env('PAYMENT_PARTIAL_MINIMUM', 100000),
    'payment_webhook_secret' => env('PAYMENT_GATEWAY_WEBHOOK_SECRET'),
    'payment_gateway_driver' => env('PAYMENT_GATEWAY_DRIVER', 'null'),
    'payment_gateway_provider' => env('PAYMENT_GATEWAY_PROVIDER', 'null'),
    'notification_email_enabled' => filter_var(env('NOTIFICATION_EMAIL_ENABLED', true), FILTER_VALIDATE_BOOLEAN),

    'certificate_organization_name' => env('CERTIFICATE_ORGANIZATION_NAME', 'LSP Komsindo'),
    'certificate_organization_address' => env('CERTIFICATE_ORGANIZATION_ADDRESS', 'Alamat LSP belum diatur.'),
    'certificate_organization_contact' => env('CERTIFICATE_ORGANIZATION_CONTACT', 'Kontak LSP belum diatur.'),
    'certificate_organization_website' => env('CERTIFICATE_ORGANIZATION_WEBSITE', ''),
    'certificate_organization_code' => env('CERTIFICATE_ORGANIZATION_CODE', 'KOMSINDO'),
    'certificate_default_validity_years' => (int) env('CERTIFICATE_DEFAULT_VALIDITY_YEARS', 3),
    'certificate_number_format' => env('CERTIFICATE_NUMBER_FORMAT', 'KOMSINDO/{scheme}/{year}/{sequence}'),
    'certificate_number_sequence_length' => (int) env('CERTIFICATE_NUMBER_SEQUENCE_LENGTH', 6),
    'certificate_number_reset_policy' => env('CERTIFICATE_NUMBER_RESET_POLICY', 'yearly'),
    'certificate_pdf_label' => env('CERTIFICATE_PDF_LABEL', 'DRAFT TEMPLATE'),
    'certificate_pdf_paper_size' => env('CERTIFICATE_PDF_PAPER_SIZE', 'A4'),
    'certificate_pdf_orientation' => env('CERTIFICATE_PDF_ORIENTATION', 'portrait'),
    'certificate_verification_rate_limit' => (int) env('CERTIFICATE_VERIFICATION_RATE_LIMIT', 30),
    'certificate_verification_notice' => env('CERTIFICATE_VERIFICATION_NOTICE', 'Halaman verifikasi hanya menampilkan ringkasan status sertifikat.'),

    'payment_default_settings' => [
        'bank_name' => env('PAYMENT_BANK_NAME', 'Bank Pusat LSP Komsindo'),
        'bank_account_name' => env('PAYMENT_BANK_ACCOUNT_NAME', 'LSP Komsindo'),
        'bank_account_number' => env('PAYMENT_BANK_ACCOUNT_NUMBER', '0000000000000000'),
        'payment_instructions' => env('PAYMENT_INSTRUCTIONS', 'Transfer sesuai nominal invoice dan cantumkan nomor invoice pada berita transfer.'),
        'due_days' => (int) env('INVOICE_DEFAULT_DUE_DAYS', 7),
        'allow_cash' => filter_var(env('PAYMENT_ALLOW_CASH', true), FILTER_VALIDATE_BOOLEAN),
        'allow_partial' => filter_var(env('PAYMENT_ALLOW_PARTIAL', true), FILTER_VALIDATE_BOOLEAN),
        'partial_minimum' => (float) env('PAYMENT_PARTIAL_MINIMUM', 100000),
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication and audit
    |--------------------------------------------------------------------------
    |
    | Login history is retained for a limited period and pruned on demand by
    | the scheduled command. Password reset tokens use Laravel's broker with
    | the expiry configured in config/auth.php.
    |
    */

    'login_log_retention_days' => (int) env('LOGIN_LOG_RETENTION_DAYS', 180),

    /*
    |--------------------------------------------------------------------------
    | Laporan dan rekapitulasi (Sprint 22)
    |--------------------------------------------------------------------------
    |
    | Batas rentang tanggal, jumlah baris per halaman, batas aman ekspor, logo
    | lokal opsional, dan label dokumen internal. Laporan tidak pernah mengklaim
    | format resmi BNSP; template resmi hanya dipakai jika asetnya tersedia.
    |
    */

    'reports' => [
        'timezone' => 'Asia/Jakarta',
        'max_range_days' => (int) env('REPORT_MAX_RANGE_DAYS', 366),
        'per_page' => (int) env('REPORT_PER_PAGE', 20),
        'export_max_rows' => (int) env('REPORT_EXPORT_MAX_ROWS', 5000),
        'logo_path' => env('REPORT_LOGO_PATH'),
        'organization_name' => env('REPORT_ORGANIZATION_NAME', env('CERTIFICATE_ORGANIZATION_NAME', 'LSP Komsindo')),
        'organization_address' => env('REPORT_ORGANIZATION_ADDRESS', env('CERTIFICATE_ORGANIZATION_ADDRESS', 'Alamat LSP belum diatur.')),
        'organization_contact' => env('REPORT_ORGANIZATION_CONTACT', env('CERTIFICATE_ORGANIZATION_CONTACT', 'Kontak LSP belum diatur.')),
        'internal_label' => 'DOKUMEN INTERNAL LSP KOMSINDO',
    ],

    /*
    |--------------------------------------------------------------------------
    | Administrasi asesmen dan cetak dokumen (Sprint 22 addendum)
    |--------------------------------------------------------------------------
    |
    | Modul administrasi hanya menyimpan template, penomoran, registri dokumen,
    | berita acara, dan riwayat cetak. Data jadwal, peserta, asesor, hasil, dan
    | keputusan tetap dibaca dari modul Sprint 15-19 tanpa duplikasi. Dokumen
    | berlabel internal dan tidak mengklaim format resmi BNSP. Logo/kop resmi
    | hanya dimuat bila aset lokal tersedia.
    |
    */

    'assessment_admin' => [
        'timezone' => 'Asia/Jakarta',
        'internal_label' => env('ASSESSMENT_ADMIN_INTERNAL_LABEL', 'DOKUMEN INTERNAL LSP KOMSINDO'),
        'draft_label' => env('ASSESSMENT_ADMIN_DRAFT_LABEL', 'DRAFT'),
        'organization_name' => env('ASSESSMENT_ADMIN_ORGANIZATION_NAME', env('REPORT_ORGANIZATION_NAME', 'LSP Komsindo')),
        'organization_address' => env('ASSESSMENT_ADMIN_ORGANIZATION_ADDRESS', env('REPORT_ORGANIZATION_ADDRESS', 'Alamat LSP belum diatur.')),
        'organization_contact' => env('ASSESSMENT_ADMIN_ORGANIZATION_CONTACT', env('REPORT_ORGANIZATION_CONTACT', 'Kontak LSP belum diatur.')),
        'organization_license_number' => env('ASSESSMENT_ADMIN_ORGANIZATION_LICENSE_NUMBER'),
        'logo_path' => env('ASSESSMENT_ADMIN_LOGO_PATH', env('REPORT_LOGO_PATH', 'assessment-admin/logo.png')),
        'logo_path_legacy' => env('ASSESSMENT_ADMIN_LOGO_PATH', env('REPORT_LOGO_PATH')),
        'template_max_kb' => (int) env('ASSESSMENT_ADMIN_TEMPLATE_MAX_KB', 2048),
        'template_mimes' => env('ASSESSMENT_ADMIN_TEMPLATE_MIMES', 'jpg,jpeg,png'),
        'per_page' => (int) env('ASSESSMENT_ADMIN_PER_PAGE', 20),
        'minutes_min_reason_length' => (int) env('ASSESSMENT_ADMIN_MIN_REASON_LENGTH', 5),
        'numbering' => [
            'organization_code' => env('ASSESSMENT_ADMIN_ORG_CODE', 'KOM'),
            'sequence_length' => (int) env('ASSESSMENT_ADMIN_SEQUENCE_LENGTH', 5),
            'format' => env('ASSESSMENT_ADMIN_NUMBER_FORMAT', '{prefix}/{org}/{year}/{sequence}'),
            'max_retries' => (int) env('ASSESSMENT_ADMIN_NUMBER_MAX_RETRIES', 5),
        ],
        'numbering_defaults' => [
            'attendance_applicant' => ['prefix' => 'DHA', 'format' => '{prefix}/{org}/{year}/{sequence}'],
            'attendance_assessor' => ['prefix' => 'DHT', 'format' => '{prefix}/{org}/{year}/{sequence}'],
            'assignment_letter' => ['prefix' => 'ST', 'format' => '{prefix}/{org}/{year}/{sequence}'],
            'preparation' => ['prefix' => 'PRS', 'format' => '{prefix}/{org}/{year}/{sequence}'],
            'forms' => ['prefix' => 'FRM', 'format' => '{prefix}/{org}/{year}/{sequence}'],
            'minutes' => ['prefix' => 'BA', 'format' => '{prefix}/{org}/{year}/{sequence}'],
            'results' => ['prefix' => 'HSL', 'format' => '{prefix}/{org}/{year}/{sequence}'],
            'recommendation' => ['prefix' => 'REK', 'format' => '{prefix}/{org}/{year}/{sequence}'],
            'decisions' => ['prefix' => 'KEP', 'format' => '{prefix}/{org}/{year}/{sequence}'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Administrasi dan Pelaporan Fisik Sertifikasi
    |--------------------------------------------------------------------------
    |
    | Modul ini membaca data inti (jadwal, peserta, asesor, hasil, keputusan,
    | sertifikat) tanpa menduplikasi tabel domain. Dokumen berlabel internal
    | LSP KOMSINDO dan tidak mengklaim nomor formulir resmi BNSP.
    |
    */

    'physical_admin' => [
        'timezone' => 'Asia/Jakarta',
        'internal_label' => env('PHYSICAL_ADMIN_INTERNAL_LABEL', 'DOKUMEN INTERNAL LSP KOMSINDO'),
        'draft_label' => env('PHYSICAL_ADMIN_DRAFT_LABEL', 'DRAFT'),
        'per_page' => (int) env('PHYSICAL_ADMIN_PER_PAGE', 20),
        'template_max_kb' => (int) env('PHYSICAL_ADMIN_TEMPLATE_MAX_KB', 5120),
        'template_mimes' => env('PHYSICAL_ADMIN_TEMPLATE_MIMES', 'pdf,doc,docx,jpg,jpeg,png'),
        'storage_disk' => env('PHYSICAL_ADMIN_DISK', 'local'),
        'storage_root' => 'physical-documents',
        'numbering' => [
            'organization_code' => env('PHYSICAL_ADMIN_ORG_CODE', 'KOM'),
            'sequence_length' => (int) env('PHYSICAL_ADMIN_SEQUENCE_LENGTH', 5),
            'format' => env('PHYSICAL_ADMIN_NUMBER_FORMAT', '{prefix}/{org}/{year}/{sequence}'),
            'max_retries' => (int) env('PHYSICAL_ADMIN_NUMBER_MAX_RETRIES', 5),
            'prefixes' => [
                'keputusan_pelaksanaan' => 'KPU',
                'daftar_hadir_asesi' => 'DHA',
                'daftar_hadir_asesor' => 'DHT',
                'daftar_hadir_penyelenggara' => 'DHP',
                'surat_tugas_asesor' => 'ST',
                'surat_keterangan_tuk' => 'SKT',
                'berita_acara_pelaksanaan' => 'BAP',
                'berita_acara_verifikasi' => 'BAV',
                'rekap_hasil_asesmen' => 'RHA',
                'rekap_keputusan_sertifikasi' => 'RKS',
                'daftar_kelengkapan_administrasi' => 'DKA',
                'laporan_kegiatan' => 'LPK',
                'paket_laporan' => 'PKT',
            ],
        ],
        'checklist_defaults' => [
            'before' => [
                ['label' => 'Surat keputusan pelaksanaan uji kompetensi', 'required' => true],
                ['label' => 'Surat tugas asesor', 'required' => true],
                ['label' => 'Surat keterangan penggunaan TUK', 'required' => false],
                ['label' => 'Daftar hadir asesi', 'required' => true],
                ['label' => 'Daftar hadir asesor', 'required' => true],
            ],
            'during' => [
                ['label' => 'Daftar hadir penyelenggara', 'required' => false],
                ['label' => 'Berita acara pelaksanaan asesmen', 'required' => true],
                ['label' => 'Dokumentasi kegiatan', 'required' => false],
            ],
            'after' => [
                ['label' => 'Rekap hasil asesmen', 'required' => true],
                ['label' => 'Berita acara verifikasi hasil', 'required' => false],
                ['label' => 'Rekap keputusan sertifikasi', 'required' => true],
                ['label' => 'Paket laporan fisik', 'required' => true],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Backup & Restore (Sprint 23A)
    |--------------------------------------------------------------------------
    |
    | Modul backup menyimpan arsip privat di storage/app/backups (di luar
    | public). Kunci enkripsi hanya dibaca dari environment/secret manager dan
    | tidak pernah ditampilkan, dicatat, atau disimpan bersama arsip. Password
    | PostgreSQL dibaca dari konfigurasi koneksi dan diteruskan ke proses anak
    | melalui environment PGPASSWORD, bukan argumen command line.
    |
    */

    'backup' => [
        'timezone' => 'Asia/Jakarta',
        'default_disk' => env('BACKUP_DISK', 'backups'),
        'disks' => [
            'backups' => 'Local Backup Storage (privat)',
            'backup_external' => 'External Storage (S3-compatible)',
            'backup_object' => 'Object Storage (S3-compatible)',
        ],
        'encryption_key' => env('BACKUP_ENCRYPTION_KEY'),
        'encryption_cipher' => 'aes-256-gcm',
        'encryption_chunk_bytes' => (int) env('BACKUP_ENCRYPTION_CHUNK_BYTES', 1048576),
        'pg_bin' => env('BACKUP_PG_BIN'),
        'pg_timeout' => (int) env('BACKUP_PG_TIMEOUT', 3600),
        'source_roots' => [
            'storage/app/private',
            'storage/app/public',
        ],
        'excluded_directories' => [
            'storage/app/backups',
            'storage/framework',
            'storage/logs',
            'storage/app/private/backups',
        ],
        'retention' => [
            'daily_days' => (int) env('BACKUP_RETENTION_DAILY_DAYS', 7),
            'weekly_days' => (int) env('BACKUP_RETENTION_WEEKLY_DAYS', 28),
            'monthly_days' => (int) env('BACKUP_RETENTION_MONTHLY_DAYS', 365),
            'manual_days' => (int) env('BACKUP_RETENTION_MANUAL_DAYS', 0),
        ],
        'capacity_warning_percent' => (int) env('BACKUP_CAPACITY_WARNING_PERCENT', 85),
        'min_free_bytes' => (int) env('BACKUP_MIN_FREE_BYTES', 52428800),
        'missed_grace_minutes' => (int) env('BACKUP_MISSED_GRACE_MINUTES', 15),
        'queue_large_backup_bytes' => (int) env('BACKUP_QUEUE_LARGE_BYTES', 52428800),
        'email' => [
            'enabled' => filter_var(env('BACKUP_EMAIL_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
            'to' => array_values(array_filter(array_map(
                static fn (string $email): string => trim($email),
                explode(',', (string) env('BACKUP_EMAIL_TO', 'd32@alfath.ac.id')),
            ))),
            'attach' => filter_var(env('BACKUP_EMAIL_ATTACH', true), FILTER_VALIDATE_BOOLEAN),
            'max_attachment_bytes' => (int) env('BACKUP_EMAIL_MAX_ATTACHMENT_BYTES', 20971520),
        ],
        'restore_auth_ttl_minutes' => (int) env('BACKUP_RESTORE_AUTH_TTL', 10),
        'restore_reason_min_length' => (int) env('BACKUP_RESTORE_REASON_MIN_LENGTH', 10),
        'restore_maintenance' => filter_var(env('BACKUP_RESTORE_MAINTENANCE', true), FILTER_VALIDATE_BOOLEAN),
        'restore_connection' => env('BACKUP_RESTORE_CONNECTION'),
        'restore_target_database' => env('BACKUP_RESTORE_TARGET_DATABASE'),
        'restore_allowed_environments' => array_values(array_filter(array_map(
            static fn (string $environment): string => trim($environment),
            explode(',', (string) env('BACKUP_RESTORE_ALLOWED_ENVIRONMENTS', 'production')),
        ))),
        'restore_max_files' => (int) env('BACKUP_RESTORE_MAX_FILES', 10000),
        'restore_max_uncompressed_bytes' => (int) env('BACKUP_RESTORE_MAX_UNCOMPRESSED_BYTES', 2147483648),
        'restore_max_compression_ratio' => (int) env('BACKUP_RESTORE_MAX_COMPRESSION_RATIO', 200),
        'source_connection' => env('BACKUP_SOURCE_CONNECTION'),
        'restore_async' => filter_var(env('BACKUP_RESTORE_ASYNC', false), FILTER_VALIDATE_BOOLEAN),
        'safety_backup_enabled' => filter_var(env('BACKUP_SAFETY_BACKUP_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'per_page' => (int) env('BACKUP_PER_PAGE', 20),
        'recommended_offsite_note' => 'Simpan salinan arsip di lokasi/server terpisah secara berkala untuk perlindungan bencana.',
    ],

    /*
    |--------------------------------------------------------------------------
    | WhatsApp Notification (Sprint 21C)
    |--------------------------------------------------------------------------
    |
    | Click-to-Chat only. Tidak ada API/gateway WhatsApp dan tidak ada klaim
    | status terkirim otomatis. Retensi membatasi penyimpanan snapshot pesan.
    |
    */
    'whatsapp' => [
        'retention_days' => (int) env('WHATSAPP_LOG_RETENTION_DAYS', 365),
        'max_bulk_recipients' => (int) env('WHATSAPP_MAX_BULK_RECIPIENTS', 50),
        'per_page' => (int) env('WHATSAPP_PER_PAGE', 20),
        'template_max_length' => 10000,
        'message_max_length' => 5000,
    ],

    'module_namespace' => 'App\\Modules',

    /*
    |--------------------------------------------------------------------------
    | Module roadmap
    |--------------------------------------------------------------------------
    |
    | Sprint 01 registered the module boundaries. Sprint 02 adds the database
    | foundation. Business behaviour remains deferred to the sprint listed
    | next to each module.
    |
    */

    'modules' => [
        ['name' => 'User Management', 'directory' => 'UserManagement', 'icon' => 'bi-people', 'sprint' => '03 - 04, 08'],
        ['name' => 'Partner Management', 'directory' => 'PartnerManagement', 'icon' => 'bi-building', 'sprint' => '06'],
        ['name' => 'TUK Management', 'directory' => 'TUKManagement', 'icon' => 'bi-geo-alt', 'sprint' => '07'],
        ['name' => 'Scheme Management', 'directory' => 'SchemeManagement', 'icon' => 'bi-journal-check', 'sprint' => '09 - 10'],
        ['name' => 'Applicant Management', 'directory' => 'ApplicantManagement', 'icon' => 'bi-person-vcard', 'sprint' => '11'],
        ['name' => 'Registration', 'directory' => 'Registration', 'icon' => 'bi-clipboard-plus', 'sprint' => '11 - 14'],
        ['name' => 'Assessment', 'directory' => 'Assessment', 'icon' => 'bi-clipboard2-check', 'sprint' => '17 - 18'],
        ['name' => 'Assessment Execution', 'directory' => 'AssessmentExecution', 'icon' => 'bi-clipboard-data', 'sprint' => '17'],
        ['name' => 'Assessment Results', 'directory' => 'AssessmentResults', 'icon' => 'bi-clipboard-check', 'sprint' => '18'],
        ['name' => 'Scheduling', 'directory' => 'Scheduling', 'icon' => 'bi-calendar3', 'sprint' => '15 - 16'],
        ['name' => 'Assessor Assignment', 'directory' => 'AssessorAssignment', 'icon' => 'bi-person-workspace', 'sprint' => '16'],
        ['name' => 'Certification', 'directory' => 'Certification', 'icon' => 'bi-award', 'sprint' => '19 - 20'],
        ['name' => 'Certification Decisions', 'directory' => 'CertificationDecisions', 'icon' => 'bi-check2-square', 'sprint' => '19'],
        ['name' => 'Reporting', 'directory' => 'Reporting', 'icon' => 'bi-bar-chart-line', 'sprint' => '22'],
        ['name' => 'Notification', 'directory' => 'Notification', 'icon' => 'bi-bell', 'sprint' => '21'],
    ],
];
