<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\DashboardOverviewService;
use App\Services\Dashboard\DateRange;
use App\Services\Dashboard\AdminTukDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminTukDashboardController extends Controller
{
    public function __invoke(
        Request $request,
        AdminTukDashboardService $service,
        DashboardOverviewService $overviewService,
    ): View {
        $range = DateRange::fromRequest($request);

        return view('dashboards.admin-tuk', array_merge(
            $service->data($request->user(), $range),
            ['overview' => $overviewService->for($request->user())],
        ));
    }
}
