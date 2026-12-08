<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\AdminTukDashboardService;
use App\Services\Dashboard\DateRange;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminTukDashboardController extends Controller
{
    public function __invoke(Request $request, AdminTukDashboardService $service): View
    {
        $range = DateRange::fromRequest($request);

        return view('dashboards.admin-tuk', $service->data($request->user(), $range));
    }
}
