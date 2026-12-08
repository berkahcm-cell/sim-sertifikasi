<?php

namespace App\Http\Controllers\Dashboard;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Entry point for the legacy /dashboard URL.
 *
 * The authenticated user is dispatched to the dashboard matching their
 * preferred role. Role-specific URLs are also protected by role middleware so
 * a user can never open another role's dashboard directly.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $role = $request->user()?->preferredRole();

        return match ($role) {
            UserRole::Superadmin => app()->call(SuperadminDashboardController::class),
            UserRole::AdminLsp => app()->call(AdminLspDashboardController::class),
            UserRole::Direktur => app()->call(DirekturDashboardController::class),
            UserRole::AdminMitra => app()->call(AdminMitraDashboardController::class),
            UserRole::AdminTuk => app()->call(AdminTukDashboardController::class),
            UserRole::Asesor => app()->call(AsesorDashboardController::class),
            UserRole::Asesi => app()->call(AsesiDashboardController::class),
            default => abort(403, 'Dashboard tidak tersedia untuk role akun ini.'),
        };
    }
}
