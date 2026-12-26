<?php

namespace App\Modules\CertificationAdministration\Http\Controllers;

use App\Models\User;
use App\Modules\CertificationAdministration\Services\AssessmentAdminDashboardService;
use App\Modules\CertificationAdministration\Services\AssessmentAdminScopeService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function index(Request $request, AssessmentAdminScopeService $scope, AssessmentAdminDashboardService $dashboard): View
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $scope->filters($user, $request->query());
        $data = $dashboard->data($user, $filters);

        return view('certification-administration.dashboard', [
            'filters' => $filters,
            'options' => $scope->options($user),
            'data' => $data,
            'isLspWide' => $scope->isLspWide($user),
            'periodLabel' => $data['periodLabel'],
        ]);
    }
}
