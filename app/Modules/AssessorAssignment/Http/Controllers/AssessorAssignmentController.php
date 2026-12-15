<?php

namespace App\Modules\AssessorAssignment\Http\Controllers;

use App\Enums\AssessorAssignmentRole;
use App\Enums\AssessorAssignmentStatus;
use App\Enums\AssessorAvailabilityStatus;
use App\Enums\ScheduleStatus;
use App\Models\User;
use App\Modules\AssessorAssignment\Http\Requests\CancelAssessorAssignmentRequest;
use App\Modules\AssessorAssignment\Http\Requests\ReplaceAssessorAssignmentRequest;
use App\Modules\AssessorAssignment\Http\Requests\StoreAssessorAssignmentRequest;
use App\Modules\AssessorAssignment\Http\Requests\StoreAssessorAvailabilityRequest;
use App\Modules\AssessorAssignment\Http\Requests\UpdateAssignmentRequirementRequest;
use App\Modules\AssessorAssignment\Models\AssessorAvailability;
use App\Modules\AssessorAssignment\Services\AssessorAssignmentService;
use App\Modules\AssessorAssignment\Services\AssessorEligibilityService;
use App\Modules\AssessorAssignment\Services\AssignmentReadinessService;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Support\Rbac\DataScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssessorAssignmentController extends Controller
{
    public function __construct(
        private readonly AssessorAssignmentService $assignments,
        private readonly AssessorEligibilityService $eligibility,
        private readonly AssignmentReadinessService $readiness,
        private readonly DataScope $scope,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ScheduleAssessor::class);

        $filters = $this->filters($request);
        $query = $this->filteredQuery($request, $filters);

        $assignments = $query->clone()
            ->with([
                'schedule.scheme:id,name,code',
                'schedule.mitra:id,name',
                'schedule.tuk:id,name',
                'assessor.user:id,name,is_active',
                'assigner:id,name',
            ])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('assessor-assignments.admin.index', [
            'assignments' => $assignments,
            'filters' => $filters,
            'stats' => $this->stats($query->clone()),
            'scheduleStats' => $this->scheduleStats($request),
            'statuses' => AssessorAssignmentStatus::options(),
            'schemes' => Scheme::query()->orderBy('name')->get(['id', 'name', 'code']),
            'mitras' => $this->scope->mitras($request->user())->orderBy('name')->get(['id', 'name']),
            'tuks' => $this->scope->tuks($request->user())->orderBy('name')->get(['id', 'name']),
            'assessors' => $this->scope->assessors($request->user())->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function schedules(Request $request): View
    {
        Gate::authorize('viewAny', ScheduleAssessor::class);

        $filters = $request->validate([
            'missing_lead' => ['nullable', 'boolean'],
            'under_minimum' => ['nullable', 'boolean'],
            'scheme_id' => ['nullable', 'integer', 'exists:schemes,id'],
            'mitra_id' => ['nullable', 'integer', 'exists:mitras,id'],
            'tuk_id' => ['nullable', 'integer', 'exists:tuks,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $query = $this->scope->schedules($request->user())
            ->whereIn('status', ScheduleStatus::activeValues())
            ->when($filters['scheme_id'] ?? null, fn ($q, $value) => $q->where('scheme_id', $value))
            ->when($filters['mitra_id'] ?? null, fn ($q, $value) => $q->where('mitra_id', $value))
            ->when($filters['tuk_id'] ?? null, fn ($q, $value) => $q->where('tuk_id', $value))
            ->when($filters['date_from'] ?? null, fn ($q, $value) => $q->whereDate('assessment_date', '>=', $value))
            ->when($filters['date_to'] ?? null, fn ($q, $value) => $q->whereDate('assessment_date', '<=', $value))
            ->when($filters['missing_lead'] ?? false, fn ($q) => $q->whereDoesntHave(
                'scheduleAssessors',
                fn ($a) => $a
                    ->where('role', AssessorAssignmentRole::LeadAssessor->value)
                    ->whereIn('status', AssessorAssignmentStatus::activeValues())
            ))
            ->when($filters['under_minimum'] ?? false, fn ($q) => $this->applyUnderMinimumFilter($q));

        $schedules = $query
            ->with(['scheme:id,name,code', 'mitra:id,name', 'tuk:id,name', 'assignmentRequirement'])
            ->withCount([
                'scheduleAssessors as active_assignments_count' => fn ($q) => $q->whereIn('status', AssessorAssignmentStatus::activeValues()),
                'scheduleAssessors as lead_assignments_count' => fn ($q) => $q
                    ->where('role', AssessorAssignmentRole::LeadAssessor->value)
                    ->whereIn('status', AssessorAssignmentStatus::activeValues()),
            ])
            ->orderBy('assessment_date')
            ->orderBy('start_time')
            ->paginate(15)
            ->withQueryString();

        $schedules->getCollection()->transform(function (AssessmentSchedule $schedule): AssessmentSchedule {
            $schedule->readiness_snapshot = $this->readiness->snapshot($schedule);

            return $schedule;
        });

        return view('assessor-assignments.admin.schedules', [
            'schedules' => $schedules,
            'filters' => $filters,
            'schemes' => Scheme::query()->orderBy('name')->get(['id', 'name', 'code']),
            'mitras' => $this->scope->mitras($request->user())->orderBy('name')->get(['id', 'name']),
            'tuks' => $this->scope->tuks($request->user())->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Request $request, AssessmentSchedule $schedule): View
    {
        Gate::authorize('view', $schedule);

        $schedule->load([
            'scheme.currentVersion',
            'schemeVersion',
            'mitra',
            'tuk',
            'scheduleApplicants.registration.applicant',
            'scheduleAssessors.assessor.user',
            'scheduleAssessors.assessor.mitra',
            'scheduleAssessors.assessor.tuk',
            'scheduleAssessors.assessor.qualifications',
            'scheduleAssessors.assessor.assessorSchemes',
            'scheduleAssessors.assigner',
            'scheduleAssessors.histories.actor',
            'scheduleAssessors.replacedBy',
            'assignmentRequirement',
        ]);

        return view('assessor-assignments.admin.show', [
            'schedule' => $schedule,
            'assignments' => $schedule->scheduleAssessors->sortByDesc('id'),
            'readiness' => $this->readiness->snapshot($schedule),
            'canCreate' => Gate::allows('create', ScheduleAssessor::class),
            'canManageRequirements' => Gate::allows('manageRequirements', ScheduleAssessor::class),
            'roles' => AssessorAssignmentRole::options(),
            'assessors' => $this->scope->assessors($request->user())->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(Request $request, AssessmentSchedule $schedule): View
    {
        Gate::authorize('create', ScheduleAssessor::class);
        Gate::authorize('view', $schedule);

        $filters = $request->validate([
            'role' => ['nullable', Rule::in(array_keys(AssessorAssignmentRole::options()))],
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $role = AssessorAssignmentRole::tryFrom((string) ($filters['role'] ?? '')) ?? AssessorAssignmentRole::MemberAssessor;

        $candidates = $this->eligibility->evaluateCandidates($schedule, $role)
            ->when($filters['search'] ?? null, fn (Collection $items, string $term) => $items->filter(
                fn (array $item): bool => str_contains(
                    mb_strtolower($item['assessor']->name.' '.$item['assessor']->registration_number),
                    mb_strtolower($term),
                )
            ));

        return view('assessor-assignments.admin.create', [
            'schedule' => $schedule->load(['scheme', 'mitra', 'tuk']),
            'candidates' => $candidates,
            'role' => $role,
            'roles' => AssessorAssignmentRole::options(),
            'readiness' => $this->readiness->snapshot($schedule),
            'filters' => $filters,
        ]);
    }

    public function store(StoreAssessorAssignmentRequest $request, AssessmentSchedule $schedule): RedirectResponse
    {
        Gate::authorize('create', ScheduleAssessor::class);
        Gate::authorize('view', $schedule);

        /** @var User $actor */
        $actor = $request->user();

        $assignment = $this->assignments->offer($schedule, $request->validated(), $actor, $request);

        return redirect()->route('assessor-assignments.show', $schedule)
            ->with('success', 'Penawaran penugasan '.$assignment->displayNumber().' berhasil dikirim.');
    }

    public function confirm(Request $request, ScheduleAssessor $assignment): RedirectResponse
    {
        Gate::authorize('confirm', $assignment);

        /** @var User $actor */
        $actor = $request->user();

        $this->assignments->confirm($assignment, $actor, $request);

        return redirect()->route('assessor-assignments.show', $assignment->assessment_schedule_id)
            ->with('success', 'Penugasan asesor berhasil dikonfirmasi.');
    }

    public function replace(ReplaceAssessorAssignmentRequest $request, ScheduleAssessor $assignment): RedirectResponse
    {
        Gate::authorize('replace', $assignment);

        /** @var User $actor */
        $actor = $request->user();

        $new = $this->assignments->replace($assignment, $request->validated(), $actor, $request);

        return redirect()->route('assessor-assignments.show', $assignment->assessment_schedule_id)
            ->with('success', 'Asesor diganti. Penugasan baru '.$new->displayNumber().' telah ditawarkan.');
    }

    public function cancel(CancelAssessorAssignmentRequest $request, ScheduleAssessor $assignment): RedirectResponse
    {
        Gate::authorize('cancel', $assignment);

        /** @var User $actor */
        $actor = $request->user();

        $this->assignments->cancel($assignment, (string) $request->validated('reason'), $actor, $request);

        return redirect()->route('assessor-assignments.show', $assignment->assessment_schedule_id)
            ->with('success', 'Penugasan asesor dibatalkan dengan alasan tercatat.');
    }

    public function updateRequirement(UpdateAssignmentRequirementRequest $request, AssessmentSchedule $schedule): RedirectResponse
    {
        Gate::authorize('manageRequirements', ScheduleAssessor::class);
        Gate::authorize('view', $schedule);

        /** @var User $actor */
        $actor = $request->user();

        $this->assignments->updateRequirement($schedule, $request->validated(), $actor, $request);

        return redirect()->route('assessor-assignments.show', $schedule)
            ->with('success', 'Ketentuan jumlah asesor berhasil diperbarui.');
    }

    public function availability(Request $request): View
    {
        Gate::authorize('manageAvailability', ScheduleAssessor::class);

        $filters = $request->validate([
            'assessor_id' => ['nullable', 'integer', 'exists:assessors,id'],
            'status' => ['nullable', Rule::in(AssessorAvailabilityStatus::values())],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $entries = AssessorAvailability::query()
            ->with('assessor')
            ->when($filters['assessor_id'] ?? null, fn ($q, $value) => $q->where('assessor_id', $value))
            ->when($filters['status'] ?? null, fn ($q, $value) => $q->where('status', $value))
            ->when($filters['date_from'] ?? null, fn ($q, $value) => $q->whereDate('availability_date', '>=', $value))
            ->when($filters['date_to'] ?? null, fn ($q, $value) => $q->whereDate('availability_date', '<=', $value))
            ->orderByDesc('availability_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('assessor-assignments.admin.availability', [
            'entries' => $entries,
            'filters' => $filters,
            'statuses' => AssessorAvailabilityStatus::options(),
            'assessors' => $this->scope->assessors($request->user())->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function storeAvailability(StoreAssessorAvailabilityRequest $request): RedirectResponse
    {
        Gate::authorize('manageAvailability', ScheduleAssessor::class);

        AssessorAvailability::create($request->validated());

        return redirect()->route('assessor-assignments.availability')
            ->with('success', 'Ketersediaan asesor berhasil dicatat.');
    }

    public function destroyAvailability(AssessorAvailability $availability): RedirectResponse
    {
        Gate::authorize('manageAvailability', ScheduleAssessor::class);

        $availability->delete();

        return redirect()->route('assessor-assignments.availability')
            ->with('success', 'Catatan ketersediaan asesor dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(AssessorAssignmentStatus::values())],
            'role' => ['nullable', Rule::in(AssessorAssignmentRole::values())],
            'scheme_id' => ['nullable', 'integer', 'exists:schemes,id'],
            'mitra_id' => ['nullable', 'integer', 'exists:mitras,id'],
            'tuk_id' => ['nullable', 'integer', 'exists:tuks,id'],
            'assessor_id' => ['nullable', 'integer', 'exists:assessors,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filteredQuery(Request $request, array $filters)
    {
        return $this->scope->scheduleAssignments($request->user())
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($q, $value) => $q->where('status', $value))
            ->when($filters['role'] ?? null, fn ($q, $value) => $q->where('role', $value))
            ->when($filters['assessor_id'] ?? null, fn ($q, $value) => $q->where('assessor_id', $value))
            ->when($filters['scheme_id'] ?? null, fn ($q, $value) => $q->whereHas('schedule', fn ($s) => $s->where('scheme_id', $value)))
            ->when($filters['mitra_id'] ?? null, fn ($q, $value) => $q->whereHas('schedule', fn ($s) => $s->where('mitra_id', $value)))
            ->when($filters['tuk_id'] ?? null, fn ($q, $value) => $q->whereHas('schedule', fn ($s) => $s->where('tuk_id', $value)))
            ->when($filters['date_from'] ?? null, fn ($q, $value) => $q->whereHas('schedule', fn ($s) => $s->whereDate('assessment_date', '>=', $value)))
            ->when($filters['date_to'] ?? null, fn ($q, $value) => $q->whereHas('schedule', fn ($s) => $s->whereDate('assessment_date', '<=', $value)));
    }

    /**
     * @return array<string, int>
     */
    private function stats($query): array
    {
        $countBy = fn (array $statuses): int => (clone $query)->whereIn('status', $statuses)->count();

        return [
            'total' => (clone $query)->count(),
            'awaiting' => $countBy([AssessorAssignmentStatus::Pending->value, AssessorAssignmentStatus::Offered->value]),
            'accepted' => $countBy([AssessorAssignmentStatus::Accepted->value]),
            'rejected' => $countBy([AssessorAssignmentStatus::Rejected->value]),
            'confirmed' => $countBy([AssessorAssignmentStatus::Confirmed->value]),
            'replaced' => $countBy([AssessorAssignmentStatus::Replaced->value]),
            'cancelled' => $countBy([AssessorAssignmentStatus::Cancelled->value]),
            'completed' => $countBy([AssessorAssignmentStatus::Completed->value]),
        ];
    }

    /**
     * @return array{missing_lead: int, under_minimum: int}
     */
    private function scheduleStats(Request $request): array
    {
        $schedules = $this->scope->schedules($request->user())
            ->whereIn('status', ScheduleStatus::activeValues())
            ->with(['assignmentRequirement'])
            ->withCount([
                'scheduleAssessors as active_assignments_count' => fn ($q) => $q->whereIn('status', AssessorAssignmentStatus::activeValues()),
                'scheduleAssessors as lead_assignments_count' => fn ($q) => $q
                    ->where('role', AssessorAssignmentRole::LeadAssessor->value)
                    ->whereIn('status', AssessorAssignmentStatus::activeValues()),
            ])
            ->get();

        $missingLead = $schedules->filter(fn (AssessmentSchedule $schedule): bool => (int) $schedule->lead_assignments_count === 0)->count();

        $underMinimum = $schedules->filter(function (AssessmentSchedule $schedule): bool {
            $minimum = max(1, (int) ($schedule->assignmentRequirement?->minimum_assessor_count ?? 1));

            return (int) $schedule->active_assignments_count < $minimum;
        })->count();

        return [
            'missing_lead' => $missingLead,
            'under_minimum' => $underMinimum,
        ];
    }

    private function applyUnderMinimumFilter($query)
    {
        $active = implode("','", AssessorAssignmentStatus::activeValues());

        return $query->whereRaw(
            "(SELECT COUNT(*) FROM schedule_assessors sa WHERE sa.assessment_schedule_id = assessment_schedules.id AND sa.status IN ('{$active}')) < COALESCE((SELECT ar.minimum_assessor_count FROM assignment_requirements ar WHERE ar.assessment_schedule_id = assessment_schedules.id), 1)"
        );
    }
}
