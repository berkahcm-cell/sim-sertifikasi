<?php

namespace App\Modules\Reports\Support;

use App\Enums\Apl02Status;
use App\Enums\ApplicantProfileStatus;
use App\Enums\AssessmentResultStatus;
use App\Enums\AssessmentStatus;
use App\Enums\AssessorAssignmentStatus;
use App\Enums\AssessorRecommendationStatus;
use App\Enums\AssessorStatus;
use App\Enums\CertificateStatus;
use App\Enums\CertificationDecisionStatus;
use App\Enums\FormStatus;
use App\Enums\InvoiceStatus;
use App\Enums\MitraStatus;
use App\Enums\PaymentRecordStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TukStatus;

/**
 * Katalog laporan Sprint 22: metadata halaman, kolom, opsi filter status,
 * permission, dan nama route. Tidak ada angka statistik di katalog ini.
 */
final class ReportCatalog
{
    public const INTERNAL_LABEL = 'DOKUMEN INTERNAL LSP KOMSINDO';

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            'applicants' => [
                'key' => 'applicants',
                'slug' => 'asesi',
                'title' => 'Laporan Asesi',
                'description' => 'Rekapitulasi master data asesi. NIK selalu disamarkan secara default dan data mengikuti lingkup pengguna.',
                'permission' => 'reports.applicants.view',
                'icon' => 'bi-person-vcard',
                'columns' => [
                    'applicant_number' => ['label' => 'Nomor Induk Asesi', 'type' => 'string'],
                    'name' => ['label' => 'Nama Lengkap', 'type' => 'string'],
                    'nik' => ['label' => 'NIK', 'type' => 'string'],
                    'email' => ['label' => 'Email', 'type' => 'string'],
                    'phone' => ['label' => 'Nomor Telepon', 'type' => 'string'],
                    'education_level' => ['label' => 'Pendidikan Terakhir', 'type' => 'string'],
                    'occupation' => ['label' => 'Pekerjaan', 'type' => 'string'],
                    'profile_status' => ['label' => 'Status Profil', 'type' => 'status'],
                    'created_at' => ['label' => 'Tanggal Registrasi', 'type' => 'date'],
                ],
                'status_label' => 'Status Profil',
                'status_options' => ApplicantProfileStatus::options(),
                'extra_filters' => [
                    'education' => ['label' => 'Pendidikan', 'type' => 'select', 'options' => (array) config('sim_serti.applicant_education_levels', [])],
                    'occupation' => ['label' => 'Pekerjaan', 'type' => 'text'],
                ],
                'sort_options' => [
                    'created_at' => 'Tanggal Registrasi',
                    'name' => 'Nama Lengkap',
                    'applicant_number' => 'Nomor Induk Asesi',
                    'profile_status' => 'Status Profil',
                ],
                'default_sort' => 'created_at',
                'default_direction' => 'desc',
                'search_placeholder' => 'Cari nama, nomor induk, atau email...',
            ],
            'registrations' => [
                'key' => 'registrations',
                'slug' => 'pendaftaran',
                'title' => 'Laporan Pendaftaran Sertifikasi',
                'description' => 'Rekapitulasi pendaftaran asesi beserta status APL-01, APL-02, dan verifikasi administrasi.',
                'permission' => 'reports.registrations.view',
                'icon' => 'bi-clipboard-plus',
                'columns' => [
                    'registration_number' => ['label' => 'Nomor Registrasi', 'type' => 'string'],
                    'applicant_name' => ['label' => 'Nama Asesi', 'type' => 'string'],
                    'scheme_name' => ['label' => 'Skema Sertifikasi', 'type' => 'string'],
                    'scheme_version' => ['label' => 'Versi Skema', 'type' => 'string'],
                    'mitra_name' => ['label' => 'Mitra', 'type' => 'string'],
                    'tuk_name' => ['label' => 'TUK', 'type' => 'string'],
                    'registered_at' => ['label' => 'Tanggal Pendaftaran', 'type' => 'date'],
                    'status' => ['label' => 'Status Pendaftaran', 'type' => 'status'],
                    'apl01_status' => ['label' => 'Status APL-01', 'type' => 'status'],
                    'apl02_status' => ['label' => 'Status APL-02', 'type' => 'status'],
                    'admin_status' => ['label' => 'Verifikasi Administrasi', 'type' => 'status'],
                ],
                'status_label' => 'Status Pendaftaran',
                'status_options' => RegistrationStatus::options(),
                'extra_filters' => [
                    'admin_status' => [
                        'label' => 'Status Administrasi',
                        'type' => 'select',
                        'options' => [
                            'draft' => 'Belum Diajukan',
                            'pending' => 'Menunggu Verifikasi',
                            'revision' => 'Perlu Revisi',
                            'verified' => 'Terverifikasi',
                            'rejected' => 'Ditolak',
                            'cancelled' => 'Dibatalkan',
                        ],
                    ],
                ],
                'sort_options' => [
                    'registered_at' => 'Tanggal Pendaftaran',
                    'registration_number' => 'Nomor Registrasi',
                    'status' => 'Status Pendaftaran',
                ],
                'default_sort' => 'registered_at',
                'default_direction' => 'desc',
                'search_placeholder' => 'Cari nomor registrasi atau nama asesi...',
            ],
            'apl01' => [
                'key' => 'apl01',
                'slug' => 'apl-01',
                'title' => 'Laporan APL-01',
                'description' => 'Rekapitulasi formulir APL-01 dan kelengkapan dokumen pendukung yang tersimpan pada sistem.',
                'permission' => 'reports.apl01.view',
                'icon' => 'bi-file-earmark-text',
                'columns' => [
                    'form_number' => ['label' => 'Nomor Formulir', 'type' => 'string'],
                    'registration_number' => ['label' => 'Nomor Registrasi', 'type' => 'string'],
                    'applicant_name' => ['label' => 'Nama Asesi', 'type' => 'string'],
                    'scheme_name' => ['label' => 'Skema', 'type' => 'string'],
                    'purpose' => ['label' => 'Tujuan', 'type' => 'string'],
                    'status' => ['label' => 'Status APL-01', 'type' => 'status'],
                    'documents_count' => ['label' => 'Dokumen Terkini', 'type' => 'int', 'align' => 'end', 'total' => true],
                    'submitted_at' => ['label' => 'Diajukan Pada', 'type' => 'date'],
                    'reviewed_at' => ['label' => 'Ditinjau Pada', 'type' => 'date'],
                ],
                'status_label' => 'Status APL-01',
                'status_options' => FormStatus::workflowOptions(),
                'extra_filters' => [],
                'sort_options' => [],
                'default_sort' => 'id',
                'default_direction' => 'desc',
                'search_placeholder' => 'Cari nomor formulir, registrasi, atau nama asesi...',
            ],
            'apl02' => [
                'key' => 'apl02',
                'slug' => 'apl-02',
                'title' => 'Laporan APL-02',
                'description' => 'Rekapitulasi formulir APL-02 dan pengisian K/BK asesmen mandiri.',
                'note' => 'K/BK pada APL-02 adalah penilaian mandiri Asesi, bukan hasil asesmen resmi atau keputusan kompetensi.',
                'permission' => 'reports.apl02.view',
                'icon' => 'bi-file-earmark-check',
                'columns' => [
                    'form_number' => ['label' => 'Nomor Formulir', 'type' => 'string'],
                    'registration_number' => ['label' => 'Nomor Registrasi', 'type' => 'string'],
                    'applicant_name' => ['label' => 'Nama Asesi', 'type' => 'string'],
                    'scheme_name' => ['label' => 'Skema', 'type' => 'string'],
                    'status' => ['label' => 'Status APL-02', 'type' => 'status'],
                    'submitted_at' => ['label' => 'Diajukan Pada', 'type' => 'date'],
                    'k_count' => ['label' => 'Jawaban K (Mandiri)', 'type' => 'int', 'align' => 'end', 'total' => true],
                    'bk_count' => ['label' => 'Jawaban BK (Mandiri)', 'type' => 'int', 'align' => 'end', 'total' => true],
                    'unanswered_count' => ['label' => 'Belum Diisi', 'type' => 'int', 'align' => 'end', 'total' => true],
                ],
                'status_label' => 'Status APL-02',
                'status_options' => Apl02Status::options(),
                'extra_filters' => [],
                'sort_options' => [],
                'default_sort' => 'id',
                'default_direction' => 'desc',
                'search_placeholder' => 'Cari nomor formulir, registrasi, atau nama asesi...',
            ],
            'mitras' => [
                'key' => 'mitras',
                'slug' => 'mitra',
                'title' => 'Laporan Mitra',
                'description' => 'Rekapitulasi mitra beserta jumlah asesi, pendaftaran, asesmen, dan sertifikat dalam lingkupnya.',
                'permission' => 'reports.mitra.view',
                'icon' => 'bi-building',
                'columns' => [
                    'code' => ['label' => 'Kode Mitra', 'type' => 'string'],
                    'name' => ['label' => 'Nama Mitra', 'type' => 'string'],
                    'status' => ['label' => 'Status Mitra', 'type' => 'status'],
                    'cooperation_started_at' => ['label' => 'Tanggal Kerja Sama', 'type' => 'date'],
                    'applicants_count' => ['label' => 'Jumlah Asesi', 'type' => 'int', 'align' => 'end', 'total' => true],
                    'registrations_count' => ['label' => 'Jumlah Pendaftaran', 'type' => 'int', 'align' => 'end', 'total' => true],
                    'assessments_count' => ['label' => 'Jumlah Asesmen', 'type' => 'int', 'align' => 'end', 'total' => true],
                    'certificates_count' => ['label' => 'Jumlah Sertifikat', 'type' => 'int', 'align' => 'end', 'total' => true],
                ],
                'status_label' => 'Status Mitra',
                'status_options' => MitraStatus::options(),
                'extra_filters' => [],
                'sort_options' => [
                    'cooperation_started_at' => 'Tanggal Kerja Sama',
                    'name' => 'Nama Mitra',
                    'code' => 'Kode Mitra',
                ],
                'default_sort' => 'name',
                'default_direction' => 'asc',
                'search_placeholder' => 'Cari nama atau kode mitra...',
            ],
            'tuks' => [
                'key' => 'tuks',
                'slug' => 'tuk',
                'title' => 'Laporan TUK',
                'description' => 'Rekapitulasi TUK beserta Mitra pemilik, lokasi, kapasitas, jadwal, peserta, dan asesmen selesai.',
                'permission' => 'reports.tuk.view',
                'icon' => 'bi-geo-alt',
                'columns' => [
                    'code' => ['label' => 'Kode TUK', 'type' => 'string'],
                    'name' => ['label' => 'Nama TUK', 'type' => 'string'],
                    'mitra_name' => ['label' => 'Mitra Pemilik', 'type' => 'string'],
                    'type' => ['label' => 'Jenis TUK', 'type' => 'string'],
                    'city' => ['label' => 'Kota/Kabupaten', 'type' => 'string'],
                    'province' => ['label' => 'Provinsi', 'type' => 'string'],
                    'status' => ['label' => 'Status TUK', 'type' => 'status'],
                    'capacity' => ['label' => 'Kapasitas', 'type' => 'int', 'align' => 'end', 'total' => true],
                    'schedules_count' => ['label' => 'Jumlah Jadwal', 'type' => 'int', 'align' => 'end', 'total' => true],
                    'applicants_count' => ['label' => 'Jumlah Asesi', 'type' => 'int', 'align' => 'end', 'total' => true],
                    'completed_assessments_count' => ['label' => 'Asesmen Selesai', 'type' => 'int', 'align' => 'end', 'total' => true],
                ],
                'status_label' => 'Status TUK',
                'status_options' => TukStatus::options(),
                'extra_filters' => [],
                'sort_options' => [
                    'name' => 'Nama TUK',
                    'code' => 'Kode TUK',
                ],
                'default_sort' => 'name',
                'default_direction' => 'asc',
                'search_placeholder' => 'Cari nama atau kode TUK...',
            ],
            'assessors' => [
                'key' => 'assessors',
                'slug' => 'kinerja-asesor',
                'title' => 'Laporan Kinerja Asesor',
                'description' => 'Rekapitulasi aktivitas asesor: penugasan, asesmen, dan rekomendasi. Tidak ada skor kinerja otomatis.',
                'note' => 'Angka rekomendasi bukan satu-satunya indikator kinerja dan tidak dipakai sebagai skor otomatis tanpa metodologi yang disetujui LSP.',
                'permission' => 'reports.assessors.view',
                'icon' => 'bi-person-badge',
                'columns' => [
                    'name' => ['label' => 'Nama Asesor', 'type' => 'string'],
                    'registration_number' => ['label' => 'Nomor Registrasi Asesor', 'type' => 'string'],
                    'status' => ['label' => 'Status Asesor', 'type' => 'status'],
                    'schemes_mastered' => ['label' => 'Skema yang Dikuasai', 'type' => 'text'],
                    'assignments_count' => ['label' => 'Jumlah Penugasan', 'type' => 'int', 'align' => 'end', 'total' => true],
                    'completed_assessments_count' => ['label' => 'Asesmen Selesai', 'type' => 'int', 'align' => 'end', 'total' => true],
                    'in_progress_assessments_count' => ['label' => 'Asesmen Berjalan', 'type' => 'int', 'align' => 'end', 'total' => true],
                    'cancelled_assignments_count' => ['label' => 'Penugasan Dibatalkan', 'type' => 'int', 'align' => 'end', 'total' => true],
                    'competent_recommendations_count' => ['label' => 'Rekomendasi Kompeten', 'type' => 'int', 'align' => 'end', 'total' => true],
                    'not_yet_competent_recommendations_count' => ['label' => 'Rekomendasi Belum Kompeten', 'type' => 'int', 'align' => 'end', 'total' => true],
                ],
                'status_label' => 'Status Asesor',
                'status_options' => AssessorStatus::options(),
                'extra_filters' => [
                    'assignment_status' => ['label' => 'Status Penugasan', 'type' => 'select', 'options' => AssessorAssignmentStatus::options()],
                ],
                'sort_options' => [
                    'name' => 'Nama Asesor',
                    'registration_number' => 'Nomor Registrasi Asesor',
                    'status' => 'Status Asesor',
                ],
                'default_sort' => 'name',
                'default_direction' => 'asc',
                'search_placeholder' => 'Cari nama, nomor registrasi, atau email asesor...',
            ],
            'assessments' => [
                'key' => 'assessments',
                'slug' => 'pelaksanaan-asesmen',
                'title' => 'Laporan Pelaksanaan dan Hasil Asesmen',
                'description' => 'Rekapitulasi pelaksanaan asesmen, status hasil, dan rekomendasi asesor yang ditampilkan terpisah dari keputusan sertifikasi resmi.',
                'note' => 'Rekomendasi asesor bukan keputusan sertifikasi resmi. Status hasil mengikuti laporan hasil asesmen, bukan keputusan final.',
                'permission' => 'reports.assessments.view',
                'icon' => 'bi-clipboard2-check',
                'columns' => [
                    'execution_number' => ['label' => 'Nomor Asesmen', 'type' => 'string'],
                    'registration_number' => ['label' => 'Nomor Registrasi', 'type' => 'string'],
                    'applicant_name' => ['label' => 'Nama Asesi', 'type' => 'string'],
                    'scheme_name' => ['label' => 'Skema', 'type' => 'string'],
                    'mitra_name' => ['label' => 'Mitra', 'type' => 'string'],
                    'tuk_name' => ['label' => 'TUK', 'type' => 'string'],
                    'assessment_date' => ['label' => 'Tanggal Asesmen', 'type' => 'date'],
                    'assessor_name' => ['label' => 'Asesor', 'type' => 'string'],
                    'status' => ['label' => 'Status Pelaksanaan', 'type' => 'status'],
                    'result_status' => ['label' => 'Status Hasil', 'type' => 'status'],
                    'assessor_recommendation' => ['label' => 'Rekomendasi Asesor', 'type' => 'status'],
                ],
                'status_label' => 'Status Pelaksanaan',
                'status_options' => AssessmentStatus::options(),
                'extra_filters' => [
                    'result_status' => ['label' => 'Status Hasil', 'type' => 'select', 'options' => AssessmentResultStatus::options()],
                    'recommendation_status' => ['label' => 'Rekomendasi Asesor', 'type' => 'select', 'options' => AssessorRecommendationStatus::options()],
                ],
                'sort_options' => [],
                'default_sort' => 'id',
                'default_direction' => 'desc',
                'search_placeholder' => 'Cari nomor asesmen, registrasi, atau nama asesi...',
            ],
            'decisions' => [
                'key' => 'decisions',
                'slug' => 'keputusan-sertifikasi',
                'title' => 'Laporan Keputusan Sertifikasi',
                'description' => 'Rekapitulasi keputusan sertifikasi resmi yang berlaku. Keputusan final hanya menghitung keputusan berlaku berstatus kompeten atau belum kompeten.',
                'note' => 'Versi keputusan lama yang telah digantikan tidak dihitung. Hanya keputusan berlaku (is_current) berstatus kompeten/belum kompeten yang masuk statistik keputusan final.',
                'permission' => 'reports.decisions.view',
                'icon' => 'bi-check2-square',
                'columns' => [
                    'decision_number' => ['label' => 'Nomor Keputusan', 'type' => 'string'],
                    'registration_number' => ['label' => 'Nomor Registrasi', 'type' => 'string'],
                    'applicant_name' => ['label' => 'Nama Asesi', 'type' => 'string'],
                    'scheme_name' => ['label' => 'Skema', 'type' => 'string'],
                    'decided_at' => ['label' => 'Tanggal Keputusan', 'type' => 'date'],
                    'decision_maker' => ['label' => 'Pejabat Pengambil Keputusan', 'type' => 'string'],
                    'decision_status' => ['label' => 'Status Keputusan', 'type' => 'status'],
                    'decision_reason' => ['label' => 'Alasan Keputusan', 'type' => 'text'],
                    'assessment_reference' => ['label' => 'Referensi Asesmen', 'type' => 'string'],
                ],
                'status_label' => 'Status Keputusan',
                'status_options' => CertificationDecisionStatus::options(),
                'extra_filters' => [],
                'sort_options' => [
                    'decided_at' => 'Tanggal Keputusan',
                    'decision_number' => 'Nomor Keputusan',
                    'decision_status' => 'Status Keputusan',
                ],
                'default_sort' => 'decided_at',
                'default_direction' => 'desc',
                'search_placeholder' => 'Cari nomor keputusan, registrasi, atau nama asesi...',
            ],
            'certificates' => [
                'key' => 'certificates',
                'slug' => 'sertifikat',
                'title' => 'Laporan Sertifikat',
                'description' => 'Rekapitulasi penerbitan sertifikat berdasarkan status aktual data sertifikat, bukan sekadar keputusan kompeten.',
                'permission' => 'reports.certificates.view',
                'icon' => 'bi-award',
                'columns' => [
                    'certificate_number' => ['label' => 'Nomor Sertifikat', 'type' => 'string'],
                    'applicant_name' => ['label' => 'Nama Asesi', 'type' => 'string'],
                    'scheme_name' => ['label' => 'Skema', 'type' => 'string'],
                    'issued_at' => ['label' => 'Tanggal Terbit', 'type' => 'date'],
                    'valid_until' => ['label' => 'Tanggal Kedaluwarsa', 'type' => 'date'],
                    'status' => ['label' => 'Status Sertifikat', 'type' => 'status'],
                    'registration_number' => ['label' => 'Nomor Registrasi', 'type' => 'string'],
                    'decision_status' => ['label' => 'Status Keputusan', 'type' => 'status'],
                ],
                'status_label' => 'Status Sertifikat',
                'status_options' => CertificateStatus::options(),
                'extra_filters' => [],
                'sort_options' => [
                    'issued_at' => 'Tanggal Terbit',
                    'certificate_number' => 'Nomor Sertifikat',
                    'status' => 'Status Sertifikat',
                ],
                'default_sort' => 'issued_at',
                'default_direction' => 'desc',
                'search_placeholder' => 'Cari nomor sertifikat atau nama asesi...',
            ],
            'finance' => [
                'key' => 'finance',
                'slug' => 'keuangan',
                'title' => 'Laporan Keuangan',
                'description' => 'Rekapitulasi keuangan LSP: tagihan invoice, pembayaran terverifikasi, pembayaran menunggu verifikasi, dan piutang. Laporan bersifat baca-saja.',
                'note' => 'Hanya pembayaran berstatus verified yang dihitung sebagai penerimaan. Pembayaran pending/rejected dan invoice dibatalkan tidak dihitung sebagai pendapatan.',
                'permission' => 'reports.finance.view',
                'icon' => 'bi-cash-stack',
                'columns' => [
                    'category' => ['label' => 'Kategori', 'type' => 'string'],
                    'status_label' => ['label' => 'Status / Rekap', 'type' => 'string'],
                    'count' => ['label' => 'Jumlah Transaksi', 'type' => 'int', 'align' => 'end'],
                    'amount' => ['label' => 'Nominal', 'type' => 'money', 'align' => 'end'],
                ],
                'status_label' => null,
                'status_options' => [],
                'extra_filters' => [],
                'sort_options' => [],
                'default_sort' => 'id',
                'default_direction' => 'desc',
                'search_placeholder' => null,
            ],
            'finance_invoices' => [
                'key' => 'finance_invoices',
                'slug' => 'keuangan/invoice',
                'title' => 'Laporan Invoice',
                'description' => 'Daftar invoice beserta total tagihan, pembayaran terverifikasi, dan sisa tagihan.',
                'note' => 'Invoice dibatalkan tidak dihitung dalam total tagihan. Laporan bersifat baca-saja.',
                'permission' => 'reports.finance.view',
                'icon' => 'bi-receipt',
                'columns' => [
                    'invoice_number' => ['label' => 'Nomor Invoice', 'type' => 'string'],
                    'applicant_name' => ['label' => 'Nama Asesi', 'type' => 'string'],
                    'registration_number' => ['label' => 'Nomor Registrasi', 'type' => 'string'],
                    'scheme_name' => ['label' => 'Skema', 'type' => 'string'],
                    'invoice_date' => ['label' => 'Tanggal Invoice', 'type' => 'date'],
                    'due_date' => ['label' => 'Jatuh Tempo', 'type' => 'date'],
                    'total_amount' => ['label' => 'Total Invoice', 'type' => 'money', 'align' => 'end', 'total' => true],
                    'paid_amount' => ['label' => 'Total Dibayar (Terverifikasi)', 'type' => 'money', 'align' => 'end', 'total' => true],
                    'outstanding_amount' => ['label' => 'Sisa Tagihan', 'type' => 'money', 'align' => 'end', 'total' => true],
                    'invoice_status' => ['label' => 'Status Invoice', 'type' => 'status'],
                ],
                'status_label' => 'Status Invoice',
                'status_options' => InvoiceStatus::options(),
                'extra_filters' => [],
                'sort_options' => [
                    'invoice_date' => 'Tanggal Invoice',
                    'invoice_number' => 'Nomor Invoice',
                    'invoice_status' => 'Status Invoice',
                ],
                'default_sort' => 'invoice_date',
                'default_direction' => 'desc',
                'search_placeholder' => 'Cari nomor invoice, registrasi, atau nama asesi...',
            ],
            'finance_payments' => [
                'key' => 'finance_payments',
                'slug' => 'keuangan/pembayaran',
                'title' => 'Laporan Pembayaran',
                'description' => 'Daftar pembayaran beserta status verifikasi. Hanya pembayaran terverifikasi yang dihitung sebagai penerimaan.',
                'note' => 'Pembayaran menunggu verifikasi, ditolak, dibatalkan, atau dikembalikan tidak dihitung sebagai penerimaan.',
                'permission' => 'reports.finance.view',
                'icon' => 'bi-credit-card',
                'columns' => [
                    'payment_number' => ['label' => 'Nomor Pembayaran', 'type' => 'string'],
                    'invoice_number' => ['label' => 'Nomor Invoice', 'type' => 'string'],
                    'applicant_name' => ['label' => 'Nama Asesi', 'type' => 'string'],
                    'payment_method' => ['label' => 'Metode Pembayaran', 'type' => 'string'],
                    'payment_date' => ['label' => 'Tanggal Pembayaran', 'type' => 'date'],
                    'amount' => ['label' => 'Nominal', 'type' => 'money', 'align' => 'end', 'total' => true],
                    'payment_status' => ['label' => 'Status Pembayaran', 'type' => 'status'],
                    'verifier_name' => ['label' => 'Verifikator', 'type' => 'string'],
                ],
                'status_label' => 'Status Pembayaran',
                'status_options' => PaymentRecordStatus::options(),
                'extra_filters' => [],
                'sort_options' => [
                    'payment_date' => 'Tanggal Pembayaran',
                    'payment_number' => 'Nomor Pembayaran',
                    'payment_status' => 'Status Pembayaran',
                ],
                'default_sort' => 'payment_date',
                'default_direction' => 'desc',
                'search_placeholder' => 'Cari nomor pembayaran, invoice, atau nama asesi...',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function get(string $key): array
    {
        $reports = self::all();

        abort_if(! isset($reports[$key]), 404);

        return $reports[$key];
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    /**
     * @return list<string>
     */
    public static function financeTabs(): array
    {
        return ['finance', 'finance_invoices', 'finance_payments'];
    }

    public static function routeName(string $key, string $action = 'index'): string
    {
        return 'admin.reports.'.$key.'.'.$action;
    }

    public static function exportPermission(string $format): ?string
    {
        return ReportPermissions::exportPermission($format);
    }
}
