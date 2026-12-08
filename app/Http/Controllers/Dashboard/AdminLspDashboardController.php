<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Services\Dashboard\AdminLspDashboardService;
use App\Services\Dashboard\DateRange;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminLspDashboardController extends Controller
{
    public function __invoke(Request $request, AdminLspDashboardService $service): View
    {
        $range = DateRange::fromRequest($request);

        return view('dashboards.admin-lsp', $service->data($request->user(), $range));
    }
}
