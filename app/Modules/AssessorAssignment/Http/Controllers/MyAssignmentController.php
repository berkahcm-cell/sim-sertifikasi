<?php

namespace App\Modules\AssessorAssignment\Http\Controllers;

use App\Enums\AssessorAssignmentStatus;
use App\Models\User;
use App\Modules\AssessorAssignment\Http\Requests\RejectAssessorAssignmentRequest;
use App\Modules\AssessorAssignment\Services\AssessorAssignmentService;
use App\Modules\Scheduling\Models\ScheduleAssessor;
use App\Support\Rbac\DataScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MyAssignmentController extends Controller
{
    public function __construct(
        private readonly AssessorAssignmentService $assignments,
        private readonly DataScope $scope,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ScheduleAssessor::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(AssessorAssignmentStatus::values())],
            'upcoming' => ['nullable', 'boolean'],
        ]);

        $assignments = $this->scope->scheduleAssignments($request->user())
            ->with([
                'schedule.scheme:id,name,code',
                'schedule.mitra:id,name',
                'schedule.tuk:id,name',
                'assessor',
            ])
            ->when($filters['status'] ?? null, fn ($q, $value) => $q->where('status', $value))
            ->when($filters['upcoming'] ?? false, fn ($q) => $q->whereHas(
                'schedule',
                fn ($s) => $s->whereDate('assessment_date', '>=', now()->toDateString())
            ))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('assessor-assignments.my.index', [
            'assignments' => $assignments,
            'filters' => $filters,
            'statuses' => AssessorAssignmentStatus::options(),
        ]);
    }

    public function show(ScheduleAssessor $assignment): View
    {
        Gate::authorize('view', $assignment);

        $assignment->load([
            'schedule.scheme',
            'schedule.schemeVersion',
            'schedule.mitra',
            'schedule.tuk',
            'schedule.scheduleApplicants.registration.applicant',
            'assessor.user',
            'histories.actor',
        ]);

        return view('assessor-assignments.my.show', [
            'assignment' => $assignment,
            'canRespond' => Gate::allows('respond', $assignment),
        ]);
    }

    public function accept(Request $request, ScheduleAssessor $assignment): RedirectResponse
    {
        Gate::authorize('respond', $assignment);

        /** @var User $actor */
        $actor = $request->user();

        $this->assignments->accept($assignment, $actor, $request);

        return redirect()->route('assessor-assignments.my.show', $assignment)
            ->with('success', 'Penugasan berhasil diterima. Admin LSP akan mengonfirmasi penugasan Anda.');
    }

    public function reject(RejectAssessorAssignmentRequest $request, ScheduleAssessor $assignment): RedirectResponse
    {
        Gate::authorize('respond', $assignment);

        /** @var User $actor */
        $actor = $request->user();

        $this->assignments->reject($assignment, (string) $request->validated('rejection_reason'), $actor, $request);

        return redirect()->route('assessor-assignments.my.show', $assignment)
            ->with('success', 'Penolakan penugasan tersimpan beserta alasannya.');
    }
}
