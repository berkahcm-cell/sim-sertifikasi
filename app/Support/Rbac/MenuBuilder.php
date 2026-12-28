<?php

namespace App\Support\Rbac;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Route;

class MenuBuilder
{
    /**
     * Build the sidebar menu for a user. Items are hidden when the user lacks
     * the required permission, and placeholder items stay disabled until the
     * corresponding module route exists.
     *
     * @return array<int, array{label: string, items: array<int, array<string, mixed>>}>
     */
    public function for(User $user): array
    {
        $role = $user->preferredRole();

        $applicantRoute = $role === UserRole::Asesi ? 'applicant.profile.edit' : 'applicants.index';
        $applicantActive = $role === UserRole::Asesi ? 'applicant.*' : 'applicants.*';
        $registrationRoute = $role === UserRole::Asesi ? 'registrations.my.index' : 'registrations.index';
        $registrationActive = $role === UserRole::Asesi ? 'registrations.my.*' : 'registrations.*';

        $sections = [
            [
                'label' => 'MENU UTAMA',
                'items' => [
                    $this->item($this->dashboardLabel($role), 'bi-speedometer2', 'dashboard', 'dashboard.view', 'dashboard'),
                    $this->item('Profil Saya', 'bi-person-circle', 'profile.show', null, 'profile.*'),
                    $this->item('Notifikasi', 'bi-bell', 'notifications.index', 'notifications.view', 'notifications.*'),
                ],
            ],
            [
                'label' => 'ADMINISTRASI AKSES',
                'items' => [
                    $this->item('Pengguna', 'bi-people', 'users.index', 'users.view', 'users.*'),
                    $this->item('Role', 'bi-person-badge', 'roles.index', 'roles.view', 'roles.*'),
                    $this->item('Permission', 'bi-shield-lock', 'permissions.index', 'permissions.view', 'permissions.*'),
                ],
            ],
            [
                'label' => 'OPERASIONAL',
                'items' => [
                    $this->item($this->label($role, ['admin_mitra' => 'Profil Mitra Saya', 'direktur' => 'Data Mitra'], 'Mitra'), 'bi-building', 'mitras.index', 'mitras.view', 'mitras.*'),
                    $this->item($this->label($role, ['admin_tuk' => 'Profil TUK Saya'], 'TUK'), 'bi-geo-alt', 'tuks.index', 'tuks.view', 'tuks.*'),
                    $this->item('Asesor', 'bi-person-badge', 'assessors.index', 'assessors.view', 'assessors.*'),
                    $this->item('Import Asesor', 'bi-upload', 'assessors.import.index', 'assessors.create', 'assessors.import.*'),
                    $this->item('Skema Sertifikasi', 'bi-journal-check', 'schemes.index', 'schemes.view', 'schemes.*'),
                    $this->item('Unit Kompetensi', 'bi-diagram-3', 'competency-units.index', 'competency_units.view', 'competency-units.*'),
                    $this->item($this->label($role, ['admin_mitra' => 'Data Peserta', 'asesi' => 'Data Saya', 'asesor' => 'Daftar Asesi'], 'Master Asesi'), 'bi-person-vcard', $applicantRoute, 'applicants.view', $applicantActive),
                    $this->item('Import Asesi', 'bi-upload', 'applicants.import.index', 'applicants.import', 'applicants.import.*'),
                    $this->item($this->label($role, ['admin_mitra' => 'Pendaftaran Peserta', 'asesi' => 'Pendaftaran Saya'], 'Pendaftaran'), 'bi-clipboard-plus', $registrationRoute, 'registrations.view', $registrationActive),
                    $this->item($this->label($role, ['asesi' => 'Formulir APL-01'], 'Formulir APL-01'), 'bi-file-earmark-text', $role === UserRole::Asesi ? 'registrations.my.index' : 'apl01.index', 'apl01.view', $role === UserRole::Asesi ? 'registrations.my.*' : 'apl01.*'),
                    $this->item($this->label($role, ['asesi' => 'Formulir APL-02'], 'Formulir APL-02'), 'bi-file-earmark-check', $role === UserRole::Asesi ? 'apl02.my.index' : 'apl02.index', 'apl02.view', $role === UserRole::Asesi ? 'apl02.my.*' : 'apl02.*'),
                    $this->item(
                        $this->label($role, ['asesi' => 'Jadwal Asesmen Saya', 'asesor' => 'Jadwal Penugasan'], 'Jadwal Asesmen'),
                        'bi-calendar3',
                        $role === UserRole::Asesi ? 'assessment-schedules.my.index' : 'assessment-schedules.index',
                        $role === UserRole::Asesi ? 'assessment-schedule.view-own' : 'assessment-schedule.view',
                        $role === UserRole::Asesi ? 'assessment-schedules.my.*' : 'assessment-schedules.*',
                    ),
                    $this->item(
                        $this->label($role, ['asesor' => 'Penugasan Saya'], 'Penugasan Asesor'),
                        'bi-person-workspace',
                        $role === UserRole::Asesor ? 'assessor-assignments.my.index' : 'assessor-assignments.index',
                        $role === UserRole::Asesor ? 'assessor-assignment.view-own' : 'assessor-assignment.view',
                        $role === UserRole::Asesor ? 'assessor-assignments.my.*' : 'assessor-assignments.*',
                    ),
                    $this->item(
                        $this->label($role, ['asesor' => 'Pelaksanaan Asesmen Saya', 'asesi' => 'Pelaksanaan Asesmen'], 'Pelaksanaan Asesmen'),
                        'bi-clipboard2-check',
                        $role === UserRole::Asesor ? 'assessment-executions.my.index' : 'assessment-executions.index',
                        $role === UserRole::Asesor ? 'assessment-execution.view-assigned' : 'assessment-execution.view',
                        $role === UserRole::Asesor ? 'assessment-executions.my.*' : 'assessment-executions.*',
                    ),
                    ...($role === UserRole::Asesor ? [] : [
                        $this->item('Instrumen Asesmen', 'bi-list-check', 'assessment-instruments.index', 'assessment-instrument.view', 'assessment-instruments.*'),
                    ]),
                    $this->item(
                        $this->label($role, ['asesi' => 'Hasil Saya', 'asesor' => 'Hasil Asesmen Saya'], 'Hasil Asesmen'),
                        'bi-clipboard-data',
                        $role === UserRole::Asesor ? 'assessment-results.my.index' : 'assessment-results.index',
                        $role === UserRole::Asesor ? 'assessment-result.view-assigned' : 'assessment-result.view',
                        $role === UserRole::Asesor ? 'assessment-results.my.*' : 'assessment-results.*',
                    ),
                    $this->item(
                        $role === UserRole::Asesi ? 'Keputusan Sertifikasi Saya' : 'Keputusan Sertifikasi',
                        'bi-check2-square',
                        'certification-decisions.index',
                        'certification-decision.view',
                        'certification-decisions.*',
                    ),
                    $this->item('Sertifikat', 'bi-award', 'certificates.index', 'certificates.view', 'certificates.*'),
                ],
            ],
            [
                'label' => 'KEUANGAN',
                'items' => [
                    $this->item('Tarif Sertifikasi', 'bi-cash-coin', 'admin.certification-fees.index', 'certification-fees.view', 'admin.certification-fees.*'),
                    $this->item(
                        $this->label($role, ['asesi' => 'Invoice Saya', 'admin_mitra' => 'Invoice Mitra', 'admin_tuk' => 'Invoice TUK'], 'Invoice'),
                        'bi-receipt',
                        in_array($role, [UserRole::AdminLsp, UserRole::Superadmin], true) ? 'admin.invoices.index' : 'payments.my.invoices.index',
                        'invoices.view',
                        in_array($role, [UserRole::AdminLsp, UserRole::Superadmin], true) ? 'admin.invoices.*' : 'payments.my.invoices.*',
                    ),
                    $this->item(
                        $this->label($role, ['asesi' => 'Pembayaran Saya', 'admin_mitra' => 'Pembayaran Mitra', 'admin_tuk' => 'Pembayaran TUK'], 'Pembayaran'),
                        'bi-credit-card',
                        in_array($role, [UserRole::AdminLsp, UserRole::Superadmin], true) ? 'admin.payments.index' : 'payments.my.index',
                        'payments.view',
                        in_array($role, [UserRole::AdminLsp, UserRole::Superadmin], true) ? 'admin.payments.*' : 'payments.my.*',
                    ),
                    $this->item('Laporan Keuangan', 'bi-graph-up-arrow', 'admin.finance.index', 'payment-reports.view', 'admin.finance.*'),
                    $this->item('Pengaturan Pembayaran', 'bi-credit-card-2-front', 'admin.payment-settings.edit', 'payment-settings.view', 'admin.payment-settings.*'),
                ],
            ],
            [
                'label' => 'Laporan dan Rekapitulasi',
                'items' => [
                    $this->item('Dashboard Laporan', 'bi-speedometer2', 'admin.reports.dashboard', 'reports.dashboard.view', 'admin.reports.dashboard'),
                    $this->item('Laporan Asesi', 'bi-person-vcard', 'admin.reports.applicants.index', 'reports.applicants.view', 'admin.reports.applicants.*'),
                    $this->item('Laporan Pendaftaran', 'bi-clipboard-plus', 'admin.reports.registrations.index', 'reports.registrations.view', 'admin.reports.registrations.*'),
                    $this->item('Laporan APL-01', 'bi-file-earmark-text', 'admin.reports.apl01.index', 'reports.apl01.view', 'admin.reports.apl01.*'),
                    $this->item('Laporan APL-02', 'bi-file-earmark-check', 'admin.reports.apl02.index', 'reports.apl02.view', 'admin.reports.apl02.*'),
                    $this->item('Laporan Mitra', 'bi-building', 'admin.reports.mitras.index', 'reports.mitra.view', 'admin.reports.mitras.*'),
                    $this->item('Laporan TUK', 'bi-geo-alt', 'admin.reports.tuks.index', 'reports.tuk.view', 'admin.reports.tuks.*'),
                    $this->item('Laporan Asesor', 'bi-person-badge', 'admin.reports.assessors.index', 'reports.assessors.view', 'admin.reports.assessors.*'),
                    $this->item('Laporan Asesmen', 'bi-clipboard2-check', 'admin.reports.assessments.index', 'reports.assessments.view', 'admin.reports.assessments.*'),
                    $this->item('Laporan Keputusan Sertifikasi', 'bi-check2-square', 'admin.reports.decisions.index', 'reports.decisions.view', 'admin.reports.decisions.*'),
                    $this->item('Laporan Sertifikat', 'bi-award', 'admin.reports.certificates.index', 'reports.certificates.view', 'admin.reports.certificates.*'),
                    $this->item('Laporan Keuangan', 'bi-cash-stack', 'admin.reports.finance.index', 'reports.finance.view', 'admin.reports.finance*'),
                ],
            ],
            [
                'label' => 'Administrasi Sertifikasi',
                'items' => [
                    $this->item('Dashboard Administrasi', 'bi-speedometer2', 'admin.assessment-admin.dashboard', 'assessment-admin.dashboard.view', 'admin.assessment-admin.dashboard'),
                    $this->item('Administrasi Asesmen', 'bi-file-earmark-text', 'admin.assessment-admin.documents.index', 'assessment-admin.document-history.view', 'admin.assessment-admin.documents.index'),
                    $this->item('Daftar Hadir Asesi', 'bi-person-check', 'admin.assessment-admin.attendance.applicant.index', 'assessment-admin.attendance.applicant.view', 'admin.assessment-admin.attendance.applicant.*'),
                    $this->item('Daftar Hadir Asesor', 'bi-person-badge', 'admin.assessment-admin.attendance.assessor.index', 'assessment-admin.attendance.assessor.view', 'admin.assessment-admin.attendance.assessor.*'),
                    $this->item('Surat Tugas Asesor', 'bi-envelope-paper', 'admin.assessment-admin.assignment-letters.index', 'assessment-admin.assignment-letter.view', 'admin.assessment-admin.assignment-letters.*'),
                    $this->item('Dokumen Persiapan Asesmen', 'bi-journal-text', 'admin.assessment-admin.preparation.index', 'assessment-admin.preparation-documents.view', 'admin.assessment-admin.preparation.*'),
                    $this->item('Formulir Pelaksanaan Asesmen', 'bi-ui-checks', 'admin.assessment-admin.forms.index', 'assessment-admin.forms.view', 'admin.assessment-admin.forms.*'),
                    $this->item('Berita Acara Asesmen', 'bi-file-earmark-medical', 'admin.assessment-admin.minutes.index', 'assessment-admin.minutes.create', 'admin.assessment-admin.minutes.*'),
                    $this->item('Hasil Asesmen', 'bi-clipboard-data', 'admin.assessment-admin.results.index', 'assessment-admin.results.view', 'admin.assessment-admin.results.*'),
                    $this->item('Rekomendasi Asesor', 'bi-chat-square-quote', 'admin.assessment-admin.recommendations.index', 'assessment-admin.recommendations.view', 'admin.assessment-admin.recommendations.*'),
                    $this->item('Keputusan Sertifikasi', 'bi-check2-square', 'admin.assessment-admin.decisions.index', 'assessment-admin.decisions.view', 'admin.assessment-admin.decisions.*'),
                    $this->item('Rekapitulasi Dokumen', 'bi-bar-chart-steps', 'admin.assessment-admin.documents.recap', 'assessment-admin.document-history.view', 'admin.assessment-admin.documents.recap'),
                    $this->item('Template Dokumen', 'bi-layout-text-window-reverse', 'admin.assessment-admin.templates.index', 'assessment-admin.templates.manage', 'admin.assessment-admin.templates.*'),
                    $this->item('Riwayat Cetak', 'bi-clock-history', 'admin.assessment-admin.print-history.index', 'assessment-admin.document-history.view', 'admin.assessment-admin.print-history.*'),
                ],
            ],
            [
                'label' => 'PORTAL PUBLIK',
                'items' => [
                    $this->item('Dashboard Portal', 'bi-globe2', 'admin.public-portal.dashboard', 'public_portal.view', 'admin.public-portal.dashboard'),
                    $this->item('Panduan Asesi', 'bi-book', 'admin.public-portal.guides.index', 'public_portal.manage-guides', 'admin.public-portal.guides.*'),
                    $this->item('FAQ', 'bi-question-circle', 'admin.public-portal.faqs.index', 'public_portal.manage-faqs', 'admin.public-portal.faqs.*'),
                    $this->item('Pengumuman', 'bi-megaphone', 'admin.public-portal.announcements.index', 'public_portal.manage-announcements', 'admin.public-portal.announcements.*'),
                    $this->item('Banner', 'bi-image', 'admin.public-portal.banners.index', 'public_portal.manage-banners', 'admin.public-portal.banners.*'),
                    $this->item('Publikasi Skema & Jadwal', 'bi-broadcast', 'admin.public-portal.publications.index', 'public_portal.manage-publications', 'admin.public-portal.publications.*'),
                    $this->item('Pengaturan Portal', 'bi-toggles', 'admin.public-portal.settings.edit', 'public_portal.manage-settings', 'admin.public-portal.settings.*'),
                ],
            ],
            [
                'label' => 'PENGATURAN APLIKASI',
                'items' => [
                    $this->item('Backup & Restore', 'bi-shield-fill-check', 'admin.backup-restore.dashboard', 'backup.view', 'admin.backup-restore.*'),
                ],
            ],
            [
                'label' => 'LAPORAN & SISTEM',
                'items' => [
                    $this->item('Pengaturan', 'bi-gear', null, 'settings.view'),
                    $this->item('Audit Log', 'bi-clock-history', null, 'audit_logs.view'),
                ],
            ],
        ];

        foreach ($sections as $sectionIndex => $section) {
            $sections[$sectionIndex]['items'] = array_values(array_filter(
                $section['items'],
                fn (array $item): bool => $item['permission'] === null || $user->can($item['permission']),
            ));
        }

        return array_values(array_filter($sections, fn (array $section): bool => $section['items'] !== []));
    }

    /**
     * @return array<string, mixed>
     */
    private function item(
        string $label,
        string $icon,
        ?string $routeName,
        ?string $permission,
        ?string $active = null,
    ): array {
        return [
            'label' => $label,
            'icon' => $icon,
            'url' => $routeName && Route::has($routeName) ? route($routeName) : '#',
            'active' => $active,
            'permission' => $permission,
            'disabled' => ! ($routeName && Route::has($routeName)),
            'badge' => $routeName && Route::has($routeName) ? null : 'Modul berikutnya',
        ];
    }

    private function dashboardLabel(?UserRole $role): string
    {
        return match ($role) {
            UserRole::Direktur => 'Dashboard Eksekutif',
            UserRole::AdminMitra => 'Dashboard Mitra',
            UserRole::AdminTuk => 'Dashboard TUK',
            UserRole::Asesor => 'Dashboard Asesor',
            UserRole::Asesi => 'Dashboard Asesi',
            default => 'Dashboard',
        };
    }

    /**
     * @param  array<string, string>  $overrides
     */
    private function label(?UserRole $role, array $overrides, string $default): string
    {
        return $overrides[$role?->value] ?? $default;
    }
}
