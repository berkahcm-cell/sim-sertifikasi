<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\AsesiDashboardService;
use App\Services\Dashboard\DateRange;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AsesiDashboardController extends Controller
{
    public function __invoke(Request $request, AsesiDashboardService $service): View
    {
        $range = DateRange::fromRequest($request);

        return view('dashboards.asesi', $service->data($request->user(), $range));
    }
}
