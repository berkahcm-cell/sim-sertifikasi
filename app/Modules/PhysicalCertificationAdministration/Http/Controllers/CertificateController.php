<?php

namespace App\Modules\PhysicalCertificationAdministration\Http\Controllers;

use App\Models\User;
use App\Modules\Certification\Models\Certificate;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalAdminScopeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class CertificateController extends Controller
{
    public function index(Request $request, PhysicalAdminScopeService $scope): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($scope->isAllowed($user), 403);
        $filters = $scope->filters($user, $request->query());

        $scheduleIds = $scope->applyScheduleFilters($scope->schedules($user), $filters)->pluck('id')->all();
        $registrationIds = \App\Modules\Scheduling\Models\ScheduleApplicant::query()
            ->whereIn('assessment_schedule_id', $scheduleIds)
            ->pluck('registration_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $certificates = Certificate::query()
            ->with(['applicant', 'scheme', 'decision'])
            ->where(function (Builder $q) use ($registrationIds): void {
                if ($registrationIds === []) {
                    $q->whereRaw('1 = 0');
                } else {
                    $q->whereIn('registration_id', $registrationIds);
                }
            })
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->paginate((int) config('sim_serti.physical_admin.per_page', 20))
            ->withQueryString();

        return view('physical-certification-administration.certificates', [
            'certificates' => $certificates,
            'filters' => $filters,
            'options' => $scope->options($user),
        ]);
    }
}
