<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\AdminMitraDashboardService;
use App\Services\Dashboard\DateRange;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminMitraDashboardController extends Controller
{
    public function __invoke(Request $request, AdminMitraDashboardService $service): View
    {
        $range = DateRange::fromRequest($request);

        return view('dashboards.admin-mitra', $service->data($request->user(), $range));
    }
}
