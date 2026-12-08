<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\AsesorDashboardService;
use App\Services\Dashboard\DateRange;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AsesorDashboardController extends Controller
{
    public function __invoke(Request $request, AsesorDashboardService $service): View
    {
        $range = DateRange::fromRequest($request);

        return view('dashboards.asesor', $service->data($request->user(), $range));
    }
}
