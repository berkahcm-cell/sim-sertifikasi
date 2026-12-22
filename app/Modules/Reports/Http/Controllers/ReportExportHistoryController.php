<?php

namespace App\Modules\Reports\Http\Controllers;

use App\Models\User;
use App\Modules\Reports\Policies\ReportPolicy;
use App\Modules\Reports\Services\ReportAuditService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

/**
 * Riwayat ekspor laporan (metadata audit tanpa PII) untuk Superadmin,
 * Admin LSP, dan Direktur.
 */
final class ReportExportHistoryController extends Controller
{
    public function index(
        Request $request,
        ReportPolicy $policy,
        ReportAuditService $audit,
    ): View {
        /** @var User $user */
        $user = $request->user();

        abort_unless($policy->viewExportHistory($user), 403);

        $perPage = (int) $request->query('per_page', 20);
        $perPage = max(5, min(100, $perPage));
        $logs = $audit->exportHistory($perPage);

        return view('reports.export-history', [
            'logs' => $logs,
            'perPage' => $perPage,
        ]);
    }
}
