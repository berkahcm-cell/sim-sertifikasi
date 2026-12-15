<?php

namespace App\Modules\AssessmentScheduling\Http\Controllers;

use App\Enums\ScheduleStatus;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Support\Rbac\DataScope;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AsesiScheduleController extends Controller
{
    public function __construct(private readonly DataScope $scope) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', AssessmentSchedule::class);

        $filters = $request->validate([
            'status' => ['nullable', 'string', 'max:30'],
        ]);

        $visibleStatuses = array_values(array_map(
            fn (ScheduleStatus $status): string => $status->value,
            array_filter(ScheduleStatus::cases(), fn (ScheduleStatus $status): bool => $status->isVisibleToApplicant()),
        ));

        $schedules = $this->scope->schedules($request->user())
            ->whereIn('status', $visibleStatuses)
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->with(['scheme:id,name,code', 'tuk:id,name,address', 'schemeVersion:id,version'])
            ->orderBy('assessment_date')
            ->orderBy('start_time')
            ->paginate(10)
            ->withQueryString();

        return view('assessment-schedules.my.index', [
            'schedules' => $schedules,
            'filters' => $filters,
            'statuses' => collect(ScheduleStatus::options())
                ->only($visibleStatuses)
                ->all(),
            'nextSchedule' => $this->scope->schedules($request->user())
                ->whereIn('status', [
                    ScheduleStatus::Open->value,
                    ScheduleStatus::Full->value,
                    ScheduleStatus::Confirmed->value,
                    ScheduleStatus::Scheduled->value,
                ])
                ->whereDate('assessment_date', '>=', now()->toDateString())
                ->orderBy('assessment_date')
                ->orderBy('start_time')
                ->first(),
        ]);
    }

    public function show(Request $request, AssessmentSchedule $schedule): View
    {
        // Jadwal milik Asesi lain tidak boleh membocorkan keberadaannya.
        abort_unless(
            $this->scope->schedules($request->user())->whereKey($schedule->getKey())->exists(),
            404,
        );

        Gate::authorize('view', $schedule);

        abort_unless($schedule->isVisibleToApplicant(), 404);

        $schedule->load([
            'scheme:id,name,code,description',
            'schemeVersion:id,version',
            'mitra:id,name',
            'tuk:id,name,address',
            'scheduleApplicants.registration.applicant',
        ]);

        $registration = $schedule->scheduleApplicants
            ->map(fn ($participant) => $participant->registration)
            ->first(fn ($item) => $item && (int) $item->applicant?->user_id === (int) request()->user()?->getKey());

        return view('assessment-schedules.my.show', [
            'schedule' => $schedule,
            'registration' => $registration,
        ]);
    }
}
