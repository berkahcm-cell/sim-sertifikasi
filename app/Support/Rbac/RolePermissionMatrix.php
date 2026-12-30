<?php

namespace App\Support\Rbac;

use App\Enums\UserRole;

/**
 * Default role to permission mapping used by RolePermissionSeeder.
 *
 * Superadmin receives every permission explicitly. Other roles follow the
 * least-privilege matrix documented in docs/security/role-permission-matrix.md.
 */
class RolePermissionMatrix
{
    /**
     * @return array<string, list<string>>
     */
    public static function all(): array
    {
        return [
            UserRole::Superadmin->value => PermissionCatalog::all(),
            UserRole::AdminLsp->value => [
                'dashboard.view',
                'users.view', 'users.create', 'users.update', 'users.assign_role',
                'roles.view', 'permissions.view',
                'mitras.view', 'mitras.create', 'mitras.update',
                'mitras.activate', 'mitras.suspend', 'mitras.archive',
                'mitras.manage_documents', 'mitras.manage_admin_users',
                'tuks.view', 'tuks.create', 'tuks.update',
                'tuks.verify', 'tuks.activate', 'tuks.suspend',
                'tuks.manage_facilities', 'tuks.manage_documents',
                'assessors.view', 'assessors.create', 'assessors.update',
                'assessors.change_status', 'assessors.manage_qualifications',
                'assessors.manage_schemes', 'assessors.manage_documents',
                'schemes.view', 'schemes.create', 'schemes.update',
                'schemes.change_status', 'schemes.manage_documents', 'schemes.manage_versions',
                'competency_units.view', 'competency_units.create', 'competency_units.update',
                'competency_units.delete', 'competency_units.import', 'competency_units.export',
                'competency_elements.manage', 'performance_criteria.manage',
                'applicants.view', 'applicants.view_all', 'applicants.create', 'applicants.update',
                'applicants.update_identity', 'applicants.verify', 'applicants.reject_revision',
                'applicants.manage_documents', 'applicants.export', 'applicants.import',
                'applicants.view_history',
                'applicant_registrations.view', 'applicant_registrations.verify',
                'applicant_registrations.resend', 'applicant_registrations.reject',
                'assessor_registrations.view', 'assessor_registrations.verify',
                'assessor_registrations.resend', 'assessor_registrations.reject',
                'registrations.view', 'registrations.create', 'registrations.update', 'registrations.verify',
                'apl01.view', 'apl01.create', 'apl01.update', 'apl01.submit',
                'apl01.verify', 'apl01.request_revision', 'apl01.reject',
                'apl01.download', 'apl01.print', 'apl01.manage_requirements',
                'apl02.view', 'apl02.review', 'apl02.request_revision',
                'apl02.accept', 'apl02.reject', 'apl02.download', 'apl02.print',
                'schedules.view', 'schedules.create', 'schedules.update',
                'assessment-schedule.view', 'assessment-schedule.view-own',
                'assessment-schedule.create', 'assessment-schedule.update',
                'assessment-schedule.delete-draft', 'assessment-schedule.publish',
                'assessment-schedule.confirm', 'assessment-schedule.cancel',
                'assessment-schedule.reschedule', 'assessment-schedule.manage-participants',
                'assessment-schedule.view-calendar', 'assessment-schedule.export',
                'assessor-assignment.view', 'assessor-assignment.view-own',
                'assessor-assignment.create', 'assessor-assignment.confirm',
                'assessor-assignment.replace', 'assessor-assignment.cancel',
                'assessor-assignment.respond-own', 'assessor-assignment.manage-requirements',
                'assessor-assignment.manage-availability',
                'assessments.view', 'assessments.manage',
                'assessment-execution.view', 'assessment-execution.view-all',
                'assessment-execution.review-documentation', 'assessment-execution.return-documentation',
                'assessment-execution.view-history',
                'assessment-instrument.view', 'assessment-instrument.manage',
                'assessment-evidence.view', 'assessment-evidence.download', 'assessment-evidence.verify',
                'assessment-observation.view',
                'assessment_results.view',
                'assessment-result.view', 'assessment-result.view-all',
                'assessment-result.print', 'assessment-result.view-history',
                'assessment-result.view-internal-notes', 'assessment-result.export',
                'assessment-result-review.view', 'assessment-result-review.review',
                'assessment-result-review.return', 'assessment-result-review.close',
                'certification_decisions.view', 'certification_decisions.manage',
                'certification-decision.view', 'certification-decision.create',
                'certification-decision.manage', 'certification-decision.assign',
                'certification-decision.return', 'certification-decision.defer',
                'certification-decision.cancel', 'certification-decision.correct',
                'certification-decision.print', 'certification-decision.export',
                'certification-decision.view-history', 'certification-decision.view-internal-notes',
                'certification-decision.manage-documents',
                'certificates.view', 'certificates.issue', 'certificates.revoke',
                'certificates.check-eligibility', 'certificates.download', 'certificates.print',
                'certificates.export', 'certificates.view-history', 'certificates.view-verifications',
                'certificates.activate', 'certificates.suspend', 'certificates.reactivate',
                'certificates.request-replacement', 'certificates.approve-replacement',
                'certificates.manage-templates',
                'certification-fees.view', 'certification-fees.create',
                'certification-fees.update', 'certification-fees.deactivate',
                'invoices.view', 'invoices.create', 'invoices.update',
                'invoices.issue', 'invoices.cancel', 'invoices.print', 'invoices.export',
                'payments.view', 'payments.create', 'payments.submit',
                'payments.verify', 'payments.reject', 'payments.cancel',
                'payments.refund', 'payments.print', 'payments.export',
                'payment-settings.view', 'payment-settings.update',
                'payment-reports.view', 'payment-reports.export',
                'notifications.view', 'notifications.preferences',
                'whatsapp.view', 'whatsapp.send.admin', 'whatsapp.template.view',
                'whatsapp.template.manage', 'whatsapp.history.view', 'whatsapp.history.export',
                'reports.view', 'reports.export',
                ...self::reportPermissions(true),
                ...self::assessmentAdminPermissions(UserRole::AdminLsp->value),
                ...self::physicalAdminPermissions(UserRole::AdminLsp->value),
                'backup.view', 'backup.view_history',
                'audit_logs.view',
                'public_portal.view', 'public_portal.manage-guides', 'public_portal.manage-faqs',
                'public_portal.manage-announcements', 'public_portal.manage-banners',
                'public_portal.manage-publications', 'public_portal.manage-settings',
            ],
            UserRole::Direktur->value => [
                'dashboard.view',
                'mitras.view', 'tuks.view', 'assessors.view', 'schemes.view',
                'competency_units.view', 'competency_units.export',
                'applicants.view', 'applicants.view_all', 'applicants.export', 'applicants.view_history',
                'registrations.view', 'schedules.view',
                'assessment-schedule.view', 'assessment-schedule.view-calendar', 'assessment-schedule.export',
                'assessor-assignment.view',
                'apl01.view', 'apl01.download', 'apl01.print',
                'apl02.view', 'apl02.download', 'apl02.print',
                'assessments.view', 'assessment_results.view',
                'assessment-result.view', 'assessment-result.view-all',
                'assessment-result.print', 'assessment-result.view-history',
                'assessment-result.view-internal-notes',
                'assessment-execution.view', 'assessment-execution.view-all', 'assessment-execution.view-history',
                'assessment-instrument.view',
                'assessment-evidence.view', 'assessment-evidence.download',
                'assessment-observation.view',
                'certification_decisions.view',
                'certification-decision.view', 'certification-decision.review',
                'certification-decision.decide', 'certification-decision.return',
                'certification-decision.defer', 'certification-decision.print',
                'certification-decision.export', 'certification-decision.view-history',
                'certification-decision.view-internal-notes',
                'certificates.view', 'certificates.download', 'certificates.print',
                'certificates.export', 'certificates.view-history', 'certificates.view-verifications',
                'certification-fees.view',
                'invoices.view', 'invoices.print',
                'payments.view', 'payments.print',
                'payment-settings.view',
                'payment-reports.view', 'payment-reports.export',
                'notifications.view', 'notifications.preferences',
                'reports.view', 'reports.export',
                ...self::reportPermissions(true),
                'backup.view', 'backup.view_history',
            ],
            UserRole::AdminMitra->value => [
                'dashboard.view',
                'mitras.view', 'tuks.view',
                'applicants.view', 'applicants.create', 'applicants.update',
                'applicants.manage_documents', 'applicants.export', 'applicants.view_history',
                'registrations.view', 'registrations.create', 'registrations.update',
                'apl01.view', 'apl01.download', 'apl01.print',
                'apl02.view', 'apl02.download', 'apl02.print',
                'schedules.view',
                'assessment-schedule.view', 'assessment-schedule.view-calendar', 'assessment-schedule.export',
                'assessor-assignment.view',
                'assessments.view', 'assessment_results.view',
                'assessment-result.view', 'assessment-result.print',
                'assessment-execution.view', 'assessment-execution.view-history',
                'assessment-instrument.view',
                'assessment-evidence.view', 'assessment-evidence.download',
                'assessment-observation.view',
                'certification-decision.view', 'certification-decision.print',
                'certificates.view', 'certificates.download', 'certificates.print',
                'invoices.view', 'invoices.print',
                'payments.view', 'payments.create', 'payments.submit', 'payments.print',
                'notifications.view', 'notifications.preferences',
                'reports.view',
                ...self::reportPermissions(false),
            ],
            UserRole::AdminTuk->value => [
                'dashboard.view',
                'tuks.view', 'tuks.update',
                'tuks.manage_facilities', 'tuks.manage_documents',
                'assessors.view',
                'assessor-assignment.view',
                'applicants.view', 'applicants.view_history',
                'applicant_registrations.view', 'applicant_registrations.verify',
                'applicant_registrations.resend', 'applicant_registrations.reject',
                'assessor_registrations.view', 'assessor_registrations.verify',
                'assessor_registrations.resend', 'assessor_registrations.reject',
                'registrations.view',
                'apl01.view', 'apl01.download', 'apl01.print',
                'apl02.view', 'apl02.download', 'apl02.print',
                'schedules.view',
                'assessment-schedule.view', 'assessment-schedule.view-calendar',
                'assessments.view',
                'assessment_results.view',
                'assessment-result.view', 'assessment-result.print',
                'assessment-execution.view', 'assessment-execution.view-history',
                'assessment-instrument.view',
                'assessment-evidence.view', 'assessment-evidence.download',
                'assessment-observation.view',
                'certification-decision.view', 'certification-decision.print',
                'certificates.view', 'certificates.download', 'certificates.print',
                'invoices.view', 'invoices.print',
                'payments.view', 'payments.print',
                'notifications.view', 'notifications.preferences',
                'reports.view',
                ...self::reportPermissions(false),
                ...self::assessmentAdminPermissions(UserRole::AdminTuk->value),
                ...self::physicalAdminPermissions(UserRole::AdminTuk->value),
            ],
            UserRole::Asesor->value => [
                'dashboard.view',
                'tuks.view',
                'assessors.view',
                'schemes.view',
                'competency_units.view',
                'applicants.view', 'applicants.view_history',
                'registrations.view',
                'apl01.view', 'apl01.download', 'apl01.print',
                'apl02.view', 'apl02.download', 'apl02.print',
                'schedules.view',
                'assessment-schedule.view', 'assessment-schedule.view-calendar',
                'assessor-assignment.view-own', 'assessor-assignment.respond-own',
                'assessments.view', 'assessments.manage',
                'assessment_results.view', 'assessment_results.submit',
                'assessment-result.view', 'assessment-result.view-assigned',
                'assessment-result.update', 'assessment-result.submit',
                'assessment-result.link-evidence', 'assessment-result.print',
                'assessment-result.view-history', 'assessment-result.view-internal-notes',
                'assessment-execution.view', 'assessment-execution.view-assigned',
                'assessment-execution.start', 'assessment-execution.update',
                'assessment-execution.submit', 'assessment-execution.view-history',
                'assessment-instrument.view', 'assessment-instrument.fill',
                'assessment-evidence.view', 'assessment-evidence.create',
                'assessment-evidence.update', 'assessment-evidence.download',
                'assessment-observation.view', 'assessment-observation.create',
                'assessment-observation.update',
                'certification-decision.view',
                'notifications.view', 'notifications.preferences',
                'whatsapp.view', 'whatsapp.send.assessor', 'whatsapp.template.view', 'whatsapp.history.view',
                'reports.dashboard.view', 'reports.assessors.view', 'reports.assessments.view',
                'reports.export.pdf', 'reports.export.xlsx', 'reports.export.csv',
                ...self::assessmentAdminPermissions(UserRole::Asesor->value),
            ],
            UserRole::Asesi->value => [
                'dashboard.view',
                'tuks.view',
                'schemes.view',
                'competency_units.view',
                'applicants.view', 'applicants.update', 'applicants.manage_documents', 'applicants.view_history',
                'registrations.view', 'registrations.create', 'registrations.update',
                'apl01.view', 'apl01.create', 'apl01.update', 'apl01.submit', 'apl01.download', 'apl01.print',
                'apl02.view', 'apl02.create', 'apl02.update', 'apl02.submit', 'apl02.download', 'apl02.print',
                'schedules.view', 'assessment-schedule.view-own',
                'assessments.view', 'assessment_results.view',
                'assessment-result.view',
                'certification_decisions.view',
                'certification-decision.view',
                'certificates.view', 'certificates.download',
                'invoices.view', 'invoices.print',
                'payments.view', 'payments.create', 'payments.submit', 'payments.print',
                'notifications.view', 'notifications.preferences',
            ],
        ];
    }

    /**
     * Permission laporan Sprint 22. Mitra dan TUK hanya menerima laporan
     * operasional yang relevan dengan lingkupnya, tanpa laporan asesor,
     * keputusan sertifikasi, maupun keuangan LSP.
     *
     * @return list<string>
     */
    private static function reportPermissions(bool $lspWide): array
    {
        $permissions = [
            'reports.dashboard.view',
            'reports.applicants.view',
            'reports.registrations.view',
            'reports.apl01.view',
            'reports.apl02.view',
            'reports.mitra.view',
            'reports.tuk.view',
        ];

        if ($lspWide) {
            $permissions[] = 'reports.assessors.view';
        }

        $permissions[] = 'reports.assessments.view';

        if ($lspWide) {
            $permissions[] = 'reports.decisions.view';
        }

        $permissions[] = 'reports.certificates.view';

        if ($lspWide) {
            $permissions[] = 'reports.finance.view';
        }

        return [
            ...$permissions,
            'reports.export.pdf',
            'reports.export.xlsx',
            'reports.export.csv',
        ];
    }

    /**
     * Permission administrasi asesmen dan cetak dokumen (Sprint 22 addendum).
     * Superadmin memperoleh seluruh katalog secara eksplisit; Admin LSP
     * seluruh 23 permission modul; Admin TUK 12 permission operasional TUK;
     * Asesor 16 permission untuk penugasan dan dokumen miliknya.
     *
     * @return list<string>
     */
    private static function assessmentAdminPermissions(string $role): array
    {
        $all = [
            'assessment-admin.dashboard.view',
            'assessment-admin.attendance.applicant.view',
            'assessment-admin.attendance.applicant.print',
            'assessment-admin.attendance.assessor.view',
            'assessment-admin.attendance.assessor.print',
            'assessment-admin.assignment-letter.view',
            'assessment-admin.assignment-letter.print',
            'assessment-admin.preparation-documents.view',
            'assessment-admin.preparation-documents.print',
            'assessment-admin.forms.view',
            'assessment-admin.forms.print',
            'assessment-admin.minutes.create',
            'assessment-admin.minutes.review',
            'assessment-admin.minutes.finalize',
            'assessment-admin.minutes.print',
            'assessment-admin.results.view',
            'assessment-admin.results.print',
            'assessment-admin.recommendations.view',
            'assessment-admin.recommendations.print',
            'assessment-admin.decisions.view',
            'assessment-admin.decisions.print',
            'assessment-admin.templates.manage',
            'assessment-admin.document-history.view',
        ];

        return match ($role) {
            UserRole::AdminLsp->value => $all,
            UserRole::AdminTuk->value => [
                'assessment-admin.dashboard.view',
                'assessment-admin.attendance.applicant.view',
                'assessment-admin.attendance.applicant.print',
                'assessment-admin.attendance.assessor.view',
                'assessment-admin.attendance.assessor.print',
                'assessment-admin.preparation-documents.view',
                'assessment-admin.preparation-documents.print',
                'assessment-admin.minutes.create',
                'assessment-admin.minutes.print',
                'assessment-admin.results.view',
                'assessment-admin.results.print',
                'assessment-admin.document-history.view',
            ],
            UserRole::Asesor->value => [
                'assessment-admin.dashboard.view',
                'assessment-admin.attendance.applicant.view',
                'assessment-admin.attendance.applicant.print',
                'assessment-admin.attendance.assessor.view',
                'assessment-admin.attendance.assessor.print',
                'assessment-admin.assignment-letter.view',
                'assessment-admin.assignment-letter.print',
                'assessment-admin.preparation-documents.view',
                'assessment-admin.preparation-documents.print',
                'assessment-admin.forms.view',
                'assessment-admin.forms.print',
                'assessment-admin.results.view',
                'assessment-admin.results.print',
                'assessment-admin.recommendations.view',
                'assessment-admin.recommendations.print',
                'assessment-admin.document-history.view',
            ],
            default => [],
        };
    }

    /**
     * Permission administrasi dan pelaporan fisik. Hanya superadmin (katalog
     * penuh), Admin LSP (seluruh permission modul), dan Admin TUK (operasional
     * terbatas pada TUK sendiri). Role lain tidak menerima satu pun.
     *
     * @return list<string>
     */
    private static function physicalAdminPermissions(string $role): array
    {
        $all = [
            'physical-admin.dashboard.view',
            'physical-admin.activities.view',
            'physical-admin.documents.view',
            'physical-admin.documents.create',
            'physical-admin.documents.edit',
            'physical-admin.documents.review',
            'physical-admin.documents.approve',
            'physical-admin.documents.finalize',
            'physical-admin.documents.print',
            'physical-admin.documents.cancel',
            'physical-admin.documents.correct',
            'physical-admin.documents.archive',
            'physical-admin.packages.view',
            'physical-admin.packages.manage',
            'physical-admin.packages.finalize',
            'physical-admin.checklists.view',
            'physical-admin.checklists.manage',
            'physical-admin.templates.view',
            'physical-admin.templates.manage',
            'physical-admin.numbering.view',
            'physical-admin.numbering.manage',
            'physical-admin.print-history.view',
            'physical-admin.certificates.view',
            'physical-admin.documentation.view',
            'physical-admin.documentation.manage',
            'physical-admin.archive.view',
        ];

        return match ($role) {
            UserRole::AdminLsp->value => $all,
            UserRole::AdminTuk->value => [
                'physical-admin.dashboard.view',
                'physical-admin.activities.view',
                'physical-admin.documents.view',
                'physical-admin.documents.create',
                'physical-admin.documents.edit',
                'physical-admin.documents.print',
                'physical-admin.packages.view',
                'physical-admin.packages.manage',
                'physical-admin.checklists.view',
                'physical-admin.checklists.manage',
                'physical-admin.print-history.view',
                'physical-admin.certificates.view',
                'physical-admin.documentation.view',
                'physical-admin.documentation.manage',
                'physical-admin.archive.view',
            ],
            default => [],
        };
    }

    /**
     * @return list<string>
     */
    public static function forRole(string $role): array
    {
        return self::all()[$role] ?? [];
    }

    /**
     * @return list<string>
     */
    public static function coreRoles(): array
    {
        return UserRole::values();
    }
}
