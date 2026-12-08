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
                'assessors.view', 'assessors.create', 'assessors.update',
                'schemes.view', 'schemes.create', 'schemes.update',
                'applicants.view', 'applicants.create', 'applicants.update',
                'registrations.view', 'registrations.create', 'registrations.update', 'registrations.verify',
                'schedules.view', 'schedules.create', 'schedules.update',
                'assessments.view', 'assessments.manage',
                'assessment_results.view',
                'certification_decisions.view', 'certification_decisions.manage',
                'certificates.view', 'certificates.issue', 'certificates.revoke',
                'reports.view', 'reports.export',
                'audit_logs.view',
            ],
            UserRole::Direktur->value => [
                'dashboard.view',
                'mitras.view', 'tuks.view', 'assessors.view', 'schemes.view',
                'applicants.view',
                'registrations.view', 'schedules.view',
                'assessments.view', 'assessment_results.view',
                'certification_decisions.view',
                'certificates.view',
                'reports.view', 'reports.export',
            ],
            UserRole::AdminMitra->value => [
                'dashboard.view',
                'mitras.view',
                'applicants.view', 'applicants.create', 'applicants.update',
                'registrations.view', 'registrations.create', 'registrations.update',
                'schedules.view', 'assessments.view', 'assessment_results.view',
                'certificates.view',
                'reports.view',
            ],
            UserRole::AdminTuk->value => [
                'dashboard.view',
                'tuks.view', 'tuks.update',
                'assessors.view',
                'applicants.view',
                'registrations.view',
                'schedules.view',
                'assessments.view',
                'assessment_results.view',
                'certificates.view',
                'reports.view',
            ],
            UserRole::Asesor->value => [
                'dashboard.view',
                'assessors.view',
                'schemes.view',
                'applicants.view',
                'registrations.view',
                'schedules.view',
                'assessments.view', 'assessments.manage',
                'assessment_results.view', 'assessment_results.submit',
            ],
            UserRole::Asesi->value => [
                'dashboard.view',
                'schemes.view',
                'applicants.view', 'applicants.update',
                'registrations.view', 'registrations.create', 'registrations.update',
                'schedules.view',
                'assessments.view', 'assessment_results.view',
                'certification_decisions.view',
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
