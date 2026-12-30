<?php

namespace App\Support\Rbac;

/**
 * Single source of truth for permission names and human readable labels.
 *
 * Permissions follow the `module.action` convention so the UI can group them
 * by module without an extra database column.
 */
class PermissionCatalog
{
    /**
     * @return array<string, array{label: string, permissions: array<string, string>}>
     */
    public static function groups(): array
    {
        return [
            'dashboard' => [
                'label' => 'Dashboard',
                'permissions' => [
                    'dashboard.view' => 'Melihat dashboard',
                ],
            ],
            'users' => [
                'label' => 'Pengguna',
                'permissions' => [
                    'users.view' => 'Melihat pengguna',
                    'users.create' => 'Menambah pengguna',
                    'users.update' => 'Mengubah pengguna',
                    'users.delete' => 'Menghapus pengguna',
                    'users.assign_role' => 'Memberikan atau mengubah role pengguna',
                ],
            ],
            'roles' => [
                'label' => 'Role',
                'permissions' => [
                    'roles.view' => 'Melihat role',
                    'roles.create' => 'Menambah role',
                    'roles.update' => 'Mengubah role dan permission',
                    'roles.delete' => 'Menghapus role',
                ],
            ],
            'permissions' => [
                'label' => 'Permission',
                'permissions' => [
                    'permissions.view' => 'Melihat daftar permission',
                ],
            ],
            'mitras' => [
                'label' => 'Mitra',
                'permissions' => [
                    'mitras.view' => 'Melihat mitra',
                    'mitras.create' => 'Menambah mitra',
                    'mitras.update' => 'Mengubah mitra',
                    'mitras.delete' => 'Menghapus mitra',
                    'mitras.activate' => 'Mengaktifkan mitra',
                    'mitras.suspend' => 'Menangguhkan mitra',
                    'mitras.archive' => 'Menonaktifkan atau mengarsipkan mitra',
                    'mitras.manage_documents' => 'Mengelola dokumen mitra',
                    'mitras.manage_admin_users' => 'Mengelola akun Admin Mitra',
                ],
            ],
            'tuks' => [
                'label' => 'TUK',
                'permissions' => [
                    'tuks.view' => 'Melihat TUK',
                    'tuks.create' => 'Menambah TUK',
                    'tuks.update' => 'Mengubah TUK',
                    'tuks.delete' => 'Menghapus TUK',
                    'tuks.verify' => 'Memverifikasi pengajuan TUK',
                    'tuks.activate' => 'Mengaktifkan TUK',
                    'tuks.suspend' => 'Menangguhkan atau menonaktifkan TUK',
                    'tuks.manage_facilities' => 'Mengelola fasilitas TUK',
                    'tuks.manage_documents' => 'Mengelola dokumen TUK',
                ],
            ],
            'assessors' => [
                'label' => 'Asesor',
                'permissions' => [
                    'assessors.view' => 'Melihat asesor',
                    'assessors.create' => 'Menambah asesor',
                    'assessors.update' => 'Mengubah asesor',
                    'assessors.delete' => 'Menghapus asesor',
                    'assessors.change_status' => 'Mengubah status asesor',
                    'assessors.manage_qualifications' => 'Mengelola kualifikasi dan kompetensi asesor',
                    'assessors.manage_schemes' => 'Mengelola kewenangan skema asesor',
                    'assessors.manage_documents' => 'Mengelola dokumen asesor',
                ],
            ],
            'schemes' => [
                'label' => 'Skema Sertifikasi',
                'permissions' => [
                    'schemes.view' => 'Melihat skema',
                    'schemes.create' => 'Menambah skema',
                    'schemes.update' => 'Mengubah skema',
                    'schemes.delete' => 'Menghapus skema',
                    'schemes.change_status' => 'Mengubah status skema',
                    'schemes.manage_documents' => 'Mengelola dokumen skema',
                    'schemes.manage_versions' => 'Mengelola versi skema',
                ],
            ],
            'competency_units' => [
                'label' => 'Unit Kompetensi',
                'permissions' => [
                    'competency_units.view' => 'Melihat unit kompetensi',
                    'competency_units.create' => 'Menambah unit kompetensi',
                    'competency_units.update' => 'Mengubah unit kompetensi',
                    'competency_units.delete' => 'Mengarsipkan unit kompetensi',
                    'competency_units.import' => 'Mengimpor unit kompetensi',
                    'competency_units.export' => 'Mengekspor unit kompetensi',
                    'competency_elements.manage' => 'Mengelola elemen kompetensi',
                    'performance_criteria.manage' => 'Mengelola kriteria unjuk kerja (KUK)',
                ],
            ],
            'applicants' => [
                'label' => 'Asesi / Peserta',
                'permissions' => [
                    'applicants.view' => 'Melihat data asesi',
                    'applicants.view_all' => 'Melihat seluruh data asesi dalam lingkup',
                    'applicants.create' => 'Menambah data asesi',
                    'applicants.update' => 'Mengubah data asesi',
                    'applicants.update_identity' => 'Mengubah data identitas asesi secara langsung',
                    'applicants.verify' => 'Memverifikasi profil asesi',
                    'applicants.reject_revision' => 'Mengembalikan profil asesi untuk revisi',
                    'applicants.manage_documents' => 'Mengelola dokumen asesi',
                    'applicants.export' => 'Mengekspor data asesi',
                    'applicants.import' => 'Mengimpor data asesi',
                    'applicants.view_history' => 'Melihat riwayat perubahan dan sertifikasi asesi',
                ],
            ],
            'applicant_registrations' => [
                'label' => 'Verifikasi Pendaftaran Akun',
                'permissions' => [
                    'applicant_registrations.view' => 'Melihat permintaan pendaftaran akun asesi',
                    'applicant_registrations.verify' => 'Memverifikasi dan mengaktifkan pendaftaran akun asesi',
                    'applicant_registrations.resend' => 'Mengirim ulang email verifikasi pendaftaran akun',
                    'applicant_registrations.reject' => 'Menolak pendaftaran akun asesi',
                ],
            ],
            'assessor_registrations' => [
                'label' => 'Verifikasi Pendaftaran Akun Asesor',
                'permissions' => [
                    'assessor_registrations.view' => 'Melihat permintaan pendaftaran akun asesor',
                    'assessor_registrations.verify' => 'Memverifikasi dan mengaktifkan pendaftaran akun asesor',
                    'assessor_registrations.resend' => 'Mengirim ulang email verifikasi pendaftaran akun asesor',
                    'assessor_registrations.reject' => 'Menolak pendaftaran akun asesor',
                ],
            ],
            'registrations' => [
                'label' => 'Pendaftaran',
                'permissions' => [
                    'registrations.view' => 'Melihat pendaftaran',
                    'registrations.create' => 'Membuat pendaftaran',
                    'registrations.update' => 'Mengubah pendaftaran',
                    'registrations.verify' => 'Memverifikasi pendaftaran',
                ],
            ],
            'apl01' => [
                'label' => 'Formulir APL-01',
                'permissions' => [
                    'apl01.view' => 'Melihat formulir APL-01',
                    'apl01.create' => 'Membuat formulir APL-01',
                    'apl01.update' => 'Mengubah formulir APL-01',
                    'apl01.submit' => 'Mengajukan formulir APL-01',
                    'apl01.verify' => 'Memverifikasi formulir APL-01',
                    'apl01.request_revision' => 'Meminta revisi formulir APL-01',
                    'apl01.reject' => 'Menolak formulir APL-01',
                    'apl01.download' => 'Mengunduh dokumen APL-01',
                    'apl01.print' => 'Mencetak formulir APL-01',
                    'apl01.manage_requirements' => 'Mengelola persyaratan APL-01',
                ],
            ],
            'apl02' => [
                'label' => 'Formulir APL-02',
                'permissions' => [
                    'apl02.view' => 'Melihat formulir APL-02',
                    'apl02.create' => 'Membuat formulir APL-02',
                    'apl02.update' => 'Mengubah jawaban APL-02',
                    'apl02.submit' => 'Mengajukan formulir APL-02',
                    'apl02.review' => 'Memeriksa formulir APL-02',
                    'apl02.request_revision' => 'Meminta revisi formulir APL-02',
                    'apl02.accept' => 'Menerima kelengkapan administratif APL-02',
                    'apl02.reject' => 'Menolak formulir APL-02',
                    'apl02.download' => 'Mengunduh bukti APL-02',
                    'apl02.print' => 'Mencetak formulir APL-02',
                ],
            ],
            'schedules' => [
                'label' => 'Jadwal',
                'permissions' => [
                    'schedules.view' => 'Melihat jadwal',
                    'schedules.create' => 'Membuat jadwal',
                    'schedules.update' => 'Mengubah jadwal',
                ],
            ],
            'assessment-schedule' => [
                'label' => 'Penjadwalan Asesmen',
                'permissions' => [
                    'assessment-schedule.view' => 'Melihat jadwal asesmen',
                    'assessment-schedule.view-own' => 'Melihat jadwal asesmen milik sendiri',
                    'assessment-schedule.create' => 'Membuat jadwal asesmen',
                    'assessment-schedule.update' => 'Mengubah jadwal asesmen',
                    'assessment-schedule.delete-draft' => 'Menghapus jadwal draf',
                    'assessment-schedule.publish' => 'Membuka jadwal asesmen',
                    'assessment-schedule.confirm' => 'Mengonfirmasi jadwal asesmen',
                    'assessment-schedule.cancel' => 'Membatalkan jadwal asesmen',
                    'assessment-schedule.reschedule' => 'Menjadwalkan ulang asesmen',
                    'assessment-schedule.manage-participants' => 'Mengelola peserta jadwal',
                    'assessment-schedule.view-calendar' => 'Melihat kalender asesmen',
                    'assessment-schedule.export' => 'Mengekspor data jadwal',
                ],
            ],
            'assessor-assignment' => [
                'label' => 'Penugasan Asesor',
                'permissions' => [
                    'assessor-assignment.view' => 'Melihat penugasan asesor',
                    'assessor-assignment.view-own' => 'Melihat penugasan asesor milik sendiri',
                    'assessor-assignment.create' => 'Menawarkan penugasan asesor',
                    'assessor-assignment.confirm' => 'Mengonfirmasi penugasan asesor',
                    'assessor-assignment.replace' => 'Mengganti asesor dengan alasan',
                    'assessor-assignment.cancel' => 'Membatalkan penugasan asesor',
                    'assessor-assignment.respond-own' => 'Menerima atau menolak penugasan sendiri',
                    'assessor-assignment.manage-requirements' => 'Mengelola ketentuan jumlah asesor',
                    'assessor-assignment.manage-availability' => 'Mengelola ketersediaan asesor',
                ],
            ],
            'assessments' => [
                'label' => 'Asesmen',
                'permissions' => [
                    'assessments.view' => 'Melihat asesmen',
                    'assessments.manage' => 'Mengelola pelaksanaan asesmen',
                ],
            ],
            'assessment-execution' => [
                'label' => 'Pelaksanaan Asesmen',
                'permissions' => [
                    'assessment-execution.view' => 'Melihat pelaksanaan asesmen',
                    'assessment-execution.view-assigned' => 'Melihat pelaksanaan asesmen sesuai penugasan',
                    'assessment-execution.view-all' => 'Melihat seluruh pelaksanaan asesmen',
                    'assessment-execution.start' => 'Memulai pelaksanaan asesmen',
                    'assessment-execution.update' => 'Memperbarui pelaksanaan asesmen',
                    'assessment-execution.submit' => 'Menyerahkan dokumentasi pelaksanaan',
                    'assessment-execution.review-documentation' => 'Memeriksa kelengkapan dokumentasi pelaksanaan',
                    'assessment-execution.return-documentation' => 'Mengembalikan dokumentasi untuk perbaikan',
                    'assessment-execution.view-history' => 'Melihat riwayat pelaksanaan asesmen',
                ],
            ],
            'assessment-instrument' => [
                'label' => 'Instrumen Asesmen',
                'permissions' => [
                    'assessment-instrument.view' => 'Melihat instrumen asesmen',
                    'assessment-instrument.manage' => 'Mengelola master instrumen asesmen',
                    'assessment-instrument.fill' => 'Mengisi instrumen asesmen',
                ],
            ],
            'assessment-evidence' => [
                'label' => 'Bukti Asesmen',
                'permissions' => [
                    'assessment-evidence.view' => 'Melihat bukti asesmen',
                    'assessment-evidence.create' => 'Menambahkan bukti asesmen',
                    'assessment-evidence.update' => 'Memperbarui bukti asesmen',
                    'assessment-evidence.download' => 'Mengunduh bukti asesmen',
                    'assessment-evidence.verify' => 'Memeriksa dokumentasi bukti asesmen',
                ],
            ],
            'assessment-observation' => [
                'label' => 'Observasi Asesmen',
                'permissions' => [
                    'assessment-observation.view' => 'Melihat catatan observasi asesmen',
                    'assessment-observation.create' => 'Mencatat observasi asesmen',
                    'assessment-observation.update' => 'Memperbarui catatan observasi asesmen',
                ],
            ],
            'assessment_results' => [
                'label' => 'Hasil Asesmen (warisan)',
                'permissions' => [
                    'assessment_results.view' => 'Melihat hasil asesmen',
                    'assessment_results.submit' => 'Mengirim hasil asesmen',
                ],
            ],
            'assessment-result' => [
                'label' => 'Hasil Asesmen K/BK',
                'permissions' => [
                    'assessment-result.view' => 'Melihat laporan hasil asesmen',
                    'assessment-result.view-all' => 'Melihat seluruh laporan hasil asesmen',
                    'assessment-result.view-assigned' => 'Melihat laporan hasil asesmen sesuai penugasan',
                    'assessment-result.update' => 'Mengisi dan mengubah penilaian K/BK',
                    'assessment-result.submit' => 'Mengajukan rekomendasi dan laporan hasil asesmen',
                    'assessment-result.link-evidence' => 'Mengaitkan bukti asesmen dengan penilaian KUK',
                    'assessment-result.print' => 'Mencetak dan mengekspor PDF laporan hasil asesmen',
                    'assessment-result.view-history' => 'Melihat riwayat perubahan laporan hasil asesmen',
                    'assessment-result.view-internal-notes' => 'Melihat catatan internal asesor',
                    'assessment-result.export' => 'Mengekspor data laporan hasil asesmen',
                ],
            ],
            'assessment-result-review' => [
                'label' => 'Review Hasil Asesmen',
                'permissions' => [
                    'assessment-result-review.view' => 'Melihat antrean review laporan hasil asesmen',
                    'assessment-result-review.review' => 'Menerima laporan hasil asesmen secara administratif',
                    'assessment-result-review.return' => 'Mengembalikan laporan hasil asesmen untuk perbaikan',
                    'assessment-result-review.close' => 'Menutup laporan hasil asesmen',
                ],
            ],
            'certification_decisions' => [
                'label' => 'Keputusan Sertifikasi',
                'permissions' => [
                    'certification_decisions.view' => 'Melihat keputusan sertifikasi',
                    'certification_decisions.manage' => 'Mengelola keputusan sertifikasi',
                ],
            ],
            'certification-decision' => [
                'label' => 'Keputusan Sertifikasi (Sprint 19)',
                'permissions' => [
                    'certification-decision.view' => 'Melihat keputusan sertifikasi',
                    'certification-decision.create' => 'Membuat draf keputusan sertifikasi dari hasil asesmen',
                    'certification-decision.manage' => 'Mengelola administrasi keputusan sertifikasi',
                    'certification-decision.assign' => 'Menugaskan pengambil keputusan sertifikasi',
                    'certification-decision.review' => 'Memulai review keputusan sertifikasi',
                    'certification-decision.decide' => 'Menyetujui dan menetapkan keputusan sertifikasi final',
                    'certification-decision.return' => 'Mengembalikan keputusan sertifikasi untuk perbaikan',
                    'certification-decision.defer' => 'Menunda keputusan sertifikasi',
                    'certification-decision.cancel' => 'Membatalkan keputusan sertifikasi',
                    'certification-decision.correct' => 'Membuat versi koreksi setelah keputusan final',
                    'certification-decision.print' => 'Mencetak dan mengekspor PDF keputusan sertifikasi',
                    'certification-decision.export' => 'Mengekspor daftar keputusan sertifikasi',
                    'certification-decision.view-history' => 'Melihat riwayat perubahan keputusan sertifikasi',
                    'certification-decision.view-internal-notes' => 'Melihat catatan internal keputusan sertifikasi',
                    'certification-decision.manage-documents' => 'Mengelola lampiran dan dokumen pendukung keputusan',
                ],
            ],
            'certificates' => [
                'label' => 'Sertifikat',
                'permissions' => [
                    'certificates.view' => 'Melihat sertifikat',
                    'certificates.issue' => 'Menerbitkan sertifikat',
                    'certificates.revoke' => 'Mencabut sertifikat',
                    'certificates.check-eligibility' => 'Memeriksa kelayakan penerbitan sertifikat',
                    'certificates.download' => 'Mengunduh PDF sertifikat',
                    'certificates.print' => 'Mencetak pratinjau sertifikat',
                    'certificates.export' => 'Mengekspor data sertifikat',
                    'certificates.view-history' => 'Melihat riwayat siklus hidup sertifikat',
                    'certificates.view-verifications' => 'Melihat riwayat verifikasi publik sertifikat',
                    'certificates.activate' => 'Mengaktifkan sertifikat',
                    'certificates.suspend' => 'Menangguhkan sertifikat',
                    'certificates.reactivate' => 'Mengaktifkan kembali sertifikat',
                    'certificates.request-replacement' => 'Mengajukan penggantian sertifikat',
                    'certificates.approve-replacement' => 'Menyetujui atau menolak penggantian sertifikat',
                    'certificates.manage-templates' => 'Mengelola template sertifikat',
                    'certificates.manage-settings' => 'Mengelola pengaturan sertifikat',
                    'certificates.manage-numbering' => 'Mengelola penomoran sertifikat',
                ],
            ],
            'payments' => [
                'label' => 'Pembayaran, Invoice, dan Biaya',
                'permissions' => [
                    'certification-fees.view' => 'Melihat tarif sertifikasi',
                    'certification-fees.create' => 'Menambah tarif sertifikasi',
                    'certification-fees.update' => 'Mengubah tarif sertifikasi',
                    'certification-fees.deactivate' => 'Menonaktifkan tarif sertifikasi',
                    'invoices.view' => 'Melihat invoice',
                    'invoices.create' => 'Membuat invoice',
                    'invoices.update' => 'Mengubah draf invoice',
                    'invoices.issue' => 'Menerbitkan invoice',
                    'invoices.cancel' => 'Membatalkan invoice',
                    'invoices.print' => 'Mencetak dan mengunduh PDF invoice',
                    'invoices.export' => 'Mengekspor daftar invoice',
                    'payments.view' => 'Melihat pembayaran',
                    'payments.create' => 'Mencatat pembayaran',
                    'payments.submit' => 'Mengajukan pembayaran dan bukti',
                    'payments.verify' => 'Memverifikasi pembayaran',
                    'payments.reject' => 'Menolak pembayaran',
                    'payments.cancel' => 'Membatalkan pembayaran',
                    'payments.refund' => 'Mencatat pengembalian dana',
                    'payments.print' => 'Mencetak bukti pembayaran',
                    'payments.export' => 'Mengekspor data pembayaran',
                    'payment-settings.view' => 'Melihat pengaturan pembayaran',
                    'payment-settings.update' => 'Mengubah pengaturan pembayaran',
                    'payment-reports.view' => 'Melihat laporan keuangan',
                    'payment-reports.export' => 'Mengekspor laporan keuangan',
                ],
            ],
            'notifications' => [
                'label' => 'Notifikasi',
                'permissions' => [
                    'notifications.view' => 'Melihat pusat notifikasi',
                    'notifications.preferences' => 'Mengelola preferensi notifikasi',
                ],
            ],
            'reports' => [
                'label' => 'Laporan dan Rekapitulasi',
                'permissions' => [
                    'reports.view' => 'Melihat laporan (warisan)',
                    'reports.export' => 'Mengekspor laporan (warisan)',
                    'reports.dashboard.view' => 'Melihat dashboard laporan dan rekapitulasi',
                    'reports.applicants.view' => 'Melihat laporan master data asesi',
                    'reports.registrations.view' => 'Melihat laporan pendaftaran sertifikasi',
                    'reports.apl01.view' => 'Melihat laporan APL-01',
                    'reports.apl02.view' => 'Melihat laporan APL-02',
                    'reports.mitra.view' => 'Melihat laporan mitra',
                    'reports.tuk.view' => 'Melihat laporan TUK',
                    'reports.assessors.view' => 'Melihat laporan kinerja asesor',
                    'reports.assessments.view' => 'Melihat laporan pelaksanaan dan hasil asesmen',
                    'reports.decisions.view' => 'Melihat laporan keputusan sertifikasi',
                    'reports.certificates.view' => 'Melihat laporan sertifikat',
                    'reports.finance.view' => 'Melihat laporan keuangan',
                    'reports.export.pdf' => 'Mengekspor laporan format PDF',
                    'reports.export.xlsx' => 'Mengekspor laporan format XLSX',
                    'reports.export.csv' => 'Mengekspor laporan format CSV',
                ],
            ],
            'assessment-admin' => [
                'label' => 'Administrasi Asesmen dan Cetak Dokumen',
                'permissions' => [
                    'assessment-admin.dashboard.view' => 'Melihat dashboard administrasi asesmen',
                    'assessment-admin.attendance.applicant.view' => 'Melihat daftar hadir asesi',
                    'assessment-admin.attendance.applicant.print' => 'Mencetak daftar hadir asesi',
                    'assessment-admin.attendance.assessor.view' => 'Melihat daftar hadir asesor',
                    'assessment-admin.attendance.assessor.print' => 'Mencetak daftar hadir asesor',
                    'assessment-admin.assignment-letter.view' => 'Melihat surat tugas asesor',
                    'assessment-admin.assignment-letter.print' => 'Mencetak surat tugas asesor',
                    'assessment-admin.preparation-documents.view' => 'Melihat dokumen persiapan asesmen',
                    'assessment-admin.preparation-documents.print' => 'Mencetak dokumen persiapan asesmen',
                    'assessment-admin.forms.view' => 'Melihat formulir pelaksanaan asesmen',
                    'assessment-admin.forms.print' => 'Mencetak formulir pelaksanaan asesmen',
                    'assessment-admin.minutes.create' => 'Membuat draf berita acara asesmen',
                    'assessment-admin.minutes.review' => 'Melakukan review berita acara asesmen',
                    'assessment-admin.minutes.finalize' => 'Memfinalisasi, merevisi, dan mengarsipkan berita acara',
                    'assessment-admin.minutes.print' => 'Mencetak berita acara asesmen',
                    'assessment-admin.results.view' => 'Melihat hasil asesmen',
                    'assessment-admin.results.print' => 'Mencetak hasil asesmen',
                    'assessment-admin.recommendations.view' => 'Melihat rekomendasi asesor',
                    'assessment-admin.recommendations.print' => 'Mencetak rekomendasi asesor',
                    'assessment-admin.decisions.view' => 'Melihat keputusan sertifikasi',
                    'assessment-admin.decisions.print' => 'Mencetak keputusan sertifikasi final',
                    'assessment-admin.templates.manage' => 'Mengelola template dan penomoran dokumen',
                    'assessment-admin.document-history.view' => 'Melihat registri dokumen dan riwayat cetak',
                ],
            ],
            'physical-admin' => [
                'label' => 'Administrasi dan Pelaporan Fisik Sertifikasi',
                'permissions' => [
                    'physical-admin.dashboard.view' => 'Melihat dashboard administrasi dan pelaporan fisik',
                    'physical-admin.activities.view' => 'Melihat daftar kegiatan sertifikasi',
                    'physical-admin.documents.view' => 'Melihat dokumen fisik dan pusat dokumen kegiatan',
                    'physical-admin.documents.create' => 'Membuat draft dokumen fisik',
                    'physical-admin.documents.edit' => 'Mengubah draft dokumen fisik dalam kewenangan',
                    'physical-admin.documents.review' => 'Memeriksa dan meminta revisi dokumen fisik',
                    'physical-admin.documents.approve' => 'Menyetujui dokumen fisik',
                    'physical-admin.documents.finalize' => 'Memfinalisasi dokumen fisik dan menerbitkan nomor',
                    'physical-admin.documents.print' => 'Mencetak dokumen fisik',
                    'physical-admin.documents.cancel' => 'Membatalkan dokumen fisik dengan mempertahankan nomor',
                    'physical-admin.documents.correct' => 'Membuat koreksi berversi dokumen final',
                    'physical-admin.documents.archive' => 'Mengarsipkan dokumen fisik final',
                    'physical-admin.packages.view' => 'Melihat paket laporan fisik',
                    'physical-admin.packages.manage' => 'Menyusun draft dan item paket laporan fisik',
                    'physical-admin.packages.finalize' => 'Memfinalisasi dan mengarsipkan paket laporan fisik',
                    'physical-admin.checklists.view' => 'Melihat checklist kelengkapan laporan',
                    'physical-admin.checklists.manage' => 'Mengelola checklist kelengkapan laporan',
                    'physical-admin.templates.view' => 'Melihat template dokumen fisik',
                    'physical-admin.templates.manage' => 'Mengelola template dokumen fisik',
                    'physical-admin.numbering.view' => 'Melihat penomoran dokumen fisik',
                    'physical-admin.numbering.manage' => 'Mengatur penomoran dokumen fisik',
                    'physical-admin.print-history.view' => 'Melihat riwayat pencetakan dokumen fisik',
                    'physical-admin.certificates.view' => 'Melihat daftar sertifikat terbit',
                    'physical-admin.documentation.view' => 'Melihat dokumentasi kegiatan',
                    'physical-admin.documentation.manage' => 'Mengunggah dan menghapus dokumentasi kegiatan',
                    'physical-admin.archive.view' => 'Melihat arsip dokumen dan paket fisik',
                ],
            ],
            'public_portal' => [
                'label' => 'Portal Informasi Publik',
                'permissions' => [
                    'public_portal.view' => 'Melihat dashboard dan data publikasi portal publik',
                    'public_portal.manage-guides' => 'Mengelola panduan asesi portal publik',
                    'public_portal.manage-faqs' => 'Mengelola FAQ portal publik',
                    'public_portal.manage-announcements' => 'Mengelola pengumuman portal publik',
                    'public_portal.manage-banners' => 'Mengelola banner portal publik',
                    'public_portal.manage-publications' => 'Mempublikasikan skema dan jadwal ke portal publik',
                    'public_portal.manage-settings' => 'Mengelola pengaturan publikasi portal publik',
                ],
            ],
            'settings' => [
                'label' => 'Pengaturan Sistem',
                'permissions' => [
                    'settings.view' => 'Melihat pengaturan',
                    'settings.update' => 'Mengubah pengaturan',
                ],
            ],
            'whatsapp' => [
                'label' => 'Notifikasi WhatsApp',
                'permissions' => [
                    'whatsapp.view' => 'Melihat dashboard dan menu notifikasi WhatsApp',
                    'whatsapp.send.admin' => 'Menyiapkan notifikasi WhatsApp sebagai Admin LSP',
                    'whatsapp.send.assessor' => 'Menyiapkan notifikasi WhatsApp untuk asesi yang ditugaskan sebagai Asesor',
                    'whatsapp.template.view' => 'Melihat template pesan WhatsApp',
                    'whatsapp.template.manage' => 'Mengelola template pesan WhatsApp',
                    'whatsapp.history.view' => 'Melihat riwayat notifikasi WhatsApp',
                    'whatsapp.history.export' => 'Mengekspor riwayat notifikasi WhatsApp',
                ],
            ],
            'backup' => [
                'label' => 'Backup & Restore',
                'permissions' => [
                    'backup.view' => 'Melihat dashboard backup',
                    'backup.create' => 'Membuat backup manual',
                    'backup.create_database' => 'Membuat backup database PostgreSQL',
                    'backup.create_files' => 'Membuat backup file dan dokumen',
                    'backup.create_full' => 'Membuat full backup database dan file',
                    'backup.download' => 'Mengunduh file backup privat',
                    'backup.verify' => 'Memverifikasi integritas backup',
                    'backup.delete' => 'Menghapus backup',
                    'backup.manage_schedule' => 'Mengelola jadwal backup otomatis',
                    'backup.manage_retention' => 'Mengelola kebijakan retensi backup',
                    'backup.manage_storage' => 'Mengelola lokasi penyimpanan backup',
                    'backup.restore_database' => 'Melakukan restore database',
                    'backup.restore_files' => 'Melakukan restore file dan dokumen',
                    'backup.restore_full' => 'Melakukan full restore database dan file',
                    'backup.view_history' => 'Melihat riwayat backup dan restore',
                    'backup.manage' => 'Mengelola seluruh fungsi backup dan restore',
                ],
            ],
            'audit_logs' => [
                'label' => 'Audit Log',
                'permissions' => [
                    'audit_logs.view' => 'Melihat audit log',
                ],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        $permissions = [];

        foreach (self::groups() as $group) {
            foreach (array_keys($group['permissions']) as $permission) {
                $permissions[] = $permission;
            }
        }

        return $permissions;
    }

    public static function groupFor(string $permission): string
    {
        return explode('.', $permission)[0];
    }

    public static function labelFor(string $permission): string
    {
        foreach (self::groups() as $group) {
            if (isset($group['permissions'][$permission])) {
                return $group['permissions'][$permission];
            }
        }

        return $permission;
    }

    public static function moduleLabel(string $module): string
    {
        return self::groups()[$module]['label'] ?? ucfirst(str_replace('_', ' ', $module));
    }
}
