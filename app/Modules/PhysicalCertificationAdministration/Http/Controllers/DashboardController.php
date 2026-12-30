<?php

namespace App\Modules\PhysicalCertificationAdministration\Http\Controllers;

use App\Models\User;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalAdminScopeService;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalDashboardService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function index(Request $request, PhysicalAdminScopeService $scope, PhysicalDashboardService $dashboard): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($scope->isAllowed($user), 403);

        $filters = $scope->filters($user, $request->query());
        $data = $dashboard->data($user, $filters);

        return view('physical-certification-administration.dashboard', [
            'filters' => $filters,
            'options' => $scope->options($user),
            'data' => $data,
            'isLspWide' => $scope->isLspWide($user),
            'documentTypes' => \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::options(),
            'documentStatuses' => \App\Modules\PhysicalCertificationAdministration\Support\DocumentStatus::options(),
            'scheduleStatuses' => \App\Enums\ScheduleStatus::options(),
        ]);
    }
}
