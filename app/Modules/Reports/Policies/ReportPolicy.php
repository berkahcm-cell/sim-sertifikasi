<?php

namespace App\Modules\Reports\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Reports\Support\ReportCatalog;
use App\Modules\Reports\Support\ReportPermissions;

/**
 * Policy laporan Sprint 22.
 *
 * Setiap laporan memerlukan permission spesifiknya. Ekspor memerlukan
 * permission laporan ditambah permission format ekspor. Riwayat ekspor hanya
 * untuk peran pengawas LSP (Superadmin, Admin LSP, Direktur).
 */
final class ReportPolicy
{
    public function viewDashboard(User $user): bool
    {
        return $user->can(ReportPermissions::DASHBOARD_VIEW);
    }

    public function viewReport(User $user, string $reportKey): bool
    {
        $catalog = ReportCatalog::all();

        if (! isset($catalog[$reportKey])) {
            return false;
        }

        return $user->can($catalog[$reportKey]['permission']);
    }

    public function exportReport(User $user, string $reportKey, string $format): bool
    {
        if (! in_array($format, ReportPermissions::EXPORT_FORMATS, true)) {
            return false;
        }

        return $this->viewReport($user, $reportKey)
            && $user->can('reports.export.'.$format);
    }

    public function viewExportHistory(User $user): bool
    {
        return $user->hasAnyRole([
            UserRole::Superadmin->value,
            UserRole::AdminLsp->value,
            UserRole::Direktur->value,
        ]) && $user->can(ReportPermissions::DASHBOARD_VIEW);
    }
}
