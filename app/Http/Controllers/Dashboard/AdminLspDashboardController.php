<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\DashboardOverviewService;
use App\Services\Dashboard\DateRange;
use App\Services\Dashboard\AdminLspDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminLspDashboardController extends Controller
{
    public function __invoke(
        Request $request,
        AdminLspDashboardService $service,
        DashboardOverviewService $overviewService,
    ): View {
        $range = DateRange::fromRequest($request);

        return view('dashboards.admin-lsp', array_merge(
            $service->data($request->user(), $range),
            ['overview' => $overviewService->for($request->user())],
        ));
    }
}
