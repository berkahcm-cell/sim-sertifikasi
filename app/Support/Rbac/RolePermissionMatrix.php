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
                'reports.view', 'reports.export',
                'audit_logs.view',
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
                'certificates.view',
                'reports.view', 'reports.export',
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
                'certificates.view',
                'reports.view',
            ],
            UserRole::AdminTuk->value => [
                'dashboard.view',
                'tuks.view', 'tuks.update',
                'tuks.manage_facilities', 'tuks.manage_documents',
                'assessors.view',
                'assessor-assignment.view',
                'applicants.view', 'applicants.view_history',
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
                'certificates.view',
                'reports.view',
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
                'certificates.view',
            ],
        ];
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
