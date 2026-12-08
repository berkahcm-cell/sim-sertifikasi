<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\DateRange;
use App\Services\Dashboard\DirekturDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DirekturDashboardController extends Controller
{
    public function __invoke(Request $request, DirekturDashboardService $service): View
    {
        $range = DateRange::fromRequest($request);

        return view('dashboards.direktur', $service->data($request->user(), $range));
    }
}
