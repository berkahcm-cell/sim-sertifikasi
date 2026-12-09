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

    'version' => env('APP_VERSION', '1.0.0-sprint07'),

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
    | Authentication and audit
    |--------------------------------------------------------------------------
    |
    | Login history is retained for a limited period and pruned on demand by
    | the scheduled command. Password reset tokens use Laravel's broker with
    | the expiry configured in config/auth.php.
    |
    */

    'login_log_retention_days' => (int) env('LOGIN_LOG_RETENTION_DAYS', 180),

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
        ['name' => 'User Management', 'directory' => 'UserManagement', 'icon' => 'bi-people', 'sprint' => '03 - 04'],
        ['name' => 'Partner Management', 'directory' => 'PartnerManagement', 'icon' => 'bi-building', 'sprint' => '06'],
        ['name' => 'TUK Management', 'directory' => 'TUKManagement', 'icon' => 'bi-geo-alt', 'sprint' => '07'],
        ['name' => 'Scheme Management', 'directory' => 'SchemeManagement', 'icon' => 'bi-journal-check', 'sprint' => '09 - 10'],
        ['name' => 'Applicant Management', 'directory' => 'ApplicantManagement', 'icon' => 'bi-person-vcard', 'sprint' => '11'],
        ['name' => 'Registration', 'directory' => 'Registration', 'icon' => 'bi-clipboard-plus', 'sprint' => '11 - 14'],
        ['name' => 'Assessment', 'directory' => 'Assessment', 'icon' => 'bi-clipboard2-check', 'sprint' => '17 - 18'],
        ['name' => 'Scheduling', 'directory' => 'Scheduling', 'icon' => 'bi-calendar3', 'sprint' => '15 - 16'],
        ['name' => 'Certification', 'directory' => 'Certification', 'icon' => 'bi-award', 'sprint' => '19 - 20'],
        ['name' => 'Reporting', 'directory' => 'Reporting', 'icon' => 'bi-bar-chart-line', 'sprint' => '22'],
        ['name' => 'Notification', 'directory' => 'Notification', 'icon' => 'bi-bell', 'sprint' => '21'],
    ],
];
