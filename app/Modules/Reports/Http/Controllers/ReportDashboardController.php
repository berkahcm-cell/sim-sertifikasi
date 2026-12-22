<?php

namespace App\Modules\Reports\Http\Controllers;

use App\Models\User;
use App\Modules\Reports\Filters\ReportFilterService;
use App\Modules\Reports\Policies\ReportPolicy;
use App\Modules\Reports\Services\DashboardReportService;
use App\Modules\Reports\Services\ReportOptionService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

/**
 * Dashboard laporan dan rekapitulasi. Setiap kartu hanya muncul bila
 * pengguna berwenang dan angkanya dihitung dari data PostgreSQL nyata.
 */
final class ReportDashboardController extends Controller
{
    public function index(
        Request $request,
        ReportFilterService $filters,
        DashboardReportService $dashboard,
        ReportPolicy $policy,
        ReportOptionService $options,
    ): View {
        /** @var User $user */
        $user = $request->user();

        abort_unless($policy->viewDashboard($user), 403);

        $filter = $filters->forDashboard($request, $user);
        $cards = $dashboard->cards($user, $filter);

        $canViewAssessorFilter = $policy->viewReport($user, 'assessors');

        return view('reports.dashboard', [
            'filter' => $filter,
            'cards' => $cards,
            'schemes' => $options->schemes($user),
            'mitras' => $options->mitras($user),
            'tuks' => $options->tuks($user),
            'assessors' => $canViewAssessorFilter ? $options->assessors($user) : collect(),
            'showAssessorFilter' => $canViewAssessorFilter,
            'can' => [
                'export_history' => $policy->viewExportHistory($user),
            ],
        ]);
    }
}
