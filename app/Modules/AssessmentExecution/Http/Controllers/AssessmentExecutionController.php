<?php

namespace App\Modules\AssessmentExecution\Http\Controllers;

use App\Enums\AssessmentCriterionStatus;
use App\Enums\AssessmentDocumentationStatus;
use App\Enums\AssessmentObservationMethod;
use App\Enums\AssessmentStatus;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\AssessmentExecution\Http\Requests\FillAssessmentInstrumentRequest;
use App\Modules\AssessmentExecution\Http\Requests\ReturnAssessmentDocumentationRequest;
use App\Modules\AssessmentExecution\Http\Requests\SaveAssessmentPlanRequest;
use App\Modules\AssessmentExecution\Http\Requests\UpdateAssessmentCriterionRequest;
use App\Modules\AssessmentExecution\Http\Requests\UpdateExecutionNotesRequest;
use App\Modules\AssessmentExecution\Models\AssessmentExecutionCriterion;
use App\Modules\AssessmentExecution\Models\AssessmentExecutionInstrument;
use App\Modules\AssessmentExecution\Services\AssessmentExecutionService;
use App\Modules\AssessmentExecution\Services\DocumentationCompletenessService;
use App\Modules\AssessmentExecution\Services\InstrumentSnapshotService;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Support\Rbac\DataScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssessmentExecutionController extends Controller
{
    public function __construct(
        private readonly AssessmentExecutionService $executions,
        private readonly DocumentationCompletenessService $completeness,
        private readonly InstrumentSnapshotService $instruments,
        private readonly DataScope $scope,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Assessment::class);

        abort_unless(
            $request->user()->can('assessment-execution.view')
            || $request->user()->can('assessment-execution.view-all'),
            403,
        );

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(AssessmentStatus::values())],
            'documentation_status' => ['nullable', Rule::in(AssessmentDocumentationStatus::values())],
            'scheme_id' => ['nullable', 'integer', 'exists:schemes,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $query = $this->scope->assessments($request->user())
            ->when($filters['search'] ?? null, fn ($q, $term) => $q->where(function ($inner) use ($term): void {
                $inner->where('execution_number', 'like', '%'.$term.'%')
                    ->orWhereHas('applicant', fn ($a) => $a->where('name', 'like', '%'.$term.'%'))
                    ->orWhereHas('registration', fn ($r) => $r->where('registration_number', 'like', '%'.$term.'%'));
            }))
            ->when($filters['status'] ?? null, fn ($q, $value) => $q->where('status', $value))
            ->when($filters['documentation_status'] ?? null, fn ($q, $value) => $q->where('documentation_status', $value))
            ->when($filters['scheme_id'] ?? null, fn ($q, $value) => $q->where('scheme_id', $value))
            ->when($filters['date_from'] ?? null, fn ($q, $value) => $q->whereHas('schedule', fn ($s) => $s->whereDate('assessment_date', '>=', $value)))
            ->when($filters['date_to'] ?? null, fn ($q, $value) => $q->whereHas('schedule', fn ($s) => $s->whereDate('assessment_date', '<=', $value)));

        $executions = $query
            ->with([
                'applicant:id,name',
                'registration:id,registration_number',
                'scheme:id,name,code',
                'schedule:id,schedule_number,assessment_date,start_time,end_time,tuk_id',
                'schedule.tuk:id,name',
                'leadAssessor.user:id,name',
            ])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('assessment-executions.admin.index', [
            'executions' => $executions,
            'filters' => $filters,
            'statuses' => AssessmentStatus::options(),
            'documentationStatuses' => AssessmentDocumentationStatus::options(),
            'schemes' => Scheme::query()->orderBy('name')->get(['id', 'name', 'code']),
            'stats' => $this->stats($query->clone()),
        ]);
    }

    public function myIndex(Request $request): View
    {
        $user = $request->user();
        $assessorId = $user->assessor?->getKey();

        abort_unless($assessorId, 403, 'Akun ini tidak terhubung dengan data asesor.');

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(AssessmentStatus::values())],
            'documentation_status' => ['nullable', Rule::in(AssessmentDocumentationStatus::values())],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $query = Assessment::query()
            ->where(function ($q) use ($assessorId): void {
                $q->where('assessor_id', $assessorId)
                    ->orWhere('lead_assessor_id', $assessorId)
                    ->orWhereHas('executionAssessors', fn ($inner) => $inner->where('assessor_id', $assessorId))
                    ->orWhereHas('schedule.scheduleAssessors', fn ($inner) => $inner->where('assessor_id', $assessorId));
            })
            ->when($filters['status'] ?? null, fn ($q, $value) => $q->where('status', $value))
            ->when($filters['documentation_status'] ?? null, fn ($q, $value) => $q->where('documentation_status', $value))
            ->when($filters['date_from'] ?? null, fn ($q, $value) => $q->whereHas('schedule', fn ($s) => $s->whereDate('assessment_date', '>=', $value)))
            ->when($filters['date_to'] ?? null, fn ($q, $value) => $q->whereHas('schedule', fn ($s) => $s->whereDate('assessment_date', '<=', $value)));

        $executions = $query
            ->with([
                'applicant:id,name',
                'registration:id,registration_number',
                'scheme:id,name,code',
                'schedule:id,schedule_number,assessment_date,start_time,end_time,tuk_id',
                'schedule.tuk:id,name',
            ])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('assessment-executions.my.index', [
            'executions' => $executions,
            'filters' => $filters,
            'statuses' => AssessmentStatus::options(),
            'documentationStatuses' => AssessmentDocumentationStatus::options(),
            'stats' => [
                'total' => $query->count(),
                'in_progress' => (clone $query)->whereIn('status', [
                    AssessmentStatus::Preparation->value,
                    AssessmentStatus::InProgress->value,
                    AssessmentStatus::Documentation->value,
                ])->count(),
                'submitted' => (clone $query)->where('status', AssessmentStatus::Submitted->value)->count(),
                'returned' => (clone $query)->where('status', AssessmentStatus::ReturnedForCorrection->value)->count(),
            ],
        ]);
    }

    public function show(Request $request, Assessment $execution): View
    {
        Gate::authorize('viewExecution', $execution);

        $execution->load([
            'applicant',
            'registration.applicant',
            'registration.apl01Form.documents',
            'registration.apl02Form.answers.performanceCriterion',
            'scheme',
            'schemeVersion',
            'schedule.scheme',
            'schedule.mitra',
            'schedule.tuk',
            'schedule.scheduleAssessors.assessor.user',
            'leadAssessor.user',
            'executionAssessors.assessor.user',
            'plan.preparer',
            'executionInstruments.instrument',
            'executionInstruments.responses',
            'criteria.unit',
            'criteria.element',
            'criteria.performanceCriterion',
            'evidences.unit',
            'evidences.element',
            'evidences.performanceCriterion',
            'evidences.uploader',
            'observations.performanceCriterion',
            'observations.creator',
            'histories.actor',
        ]);

        return view('assessment-executions.show', [
            'execution' => $execution,
            'completeness' => $this->completeness->evaluate($execution),
            'can' => [
                'start' => Gate::allows('startExecution', $execution),
                'update' => Gate::allows('updateExecution', $execution),
                'submit' => Gate::allows('submitDocumentation', $execution),
                'review' => Gate::allows('reviewDocumentation', $execution),
                'return' => Gate::allows('returnDocumentation', $execution),
                'history' => Gate::allows('viewHistory', $execution),
                'fillInstrument' => Gate::allows('fillInstrument', $execution),
                'createEvidence' => Gate::allows('createEvidence', $execution),
                'createObservation' => Gate::allows('createObservation', $execution),
                'downloadEvidence' => Gate::allows('downloadEvidence', $execution),
            ],
            'criterionStatuses' => AssessmentCriterionStatus::options(),
            'methods' => AssessmentObservationMethod::options(),
        ]);
    }

    public function start(Request $request, Assessment $execution): RedirectResponse
    {
        Gate::authorize('startExecution', $execution);

        /** @var User $actor */
        $actor = $request->user();
        $this->executions->start($execution, $actor, $request);

        return redirect()->route('assessment-executions.show', $execution)
            ->with('success', 'Pelaksanaan asesmen dimulai.');
    }

    public function savePlan(SaveAssessmentPlanRequest $request, Assessment $execution): RedirectResponse
    {
        Gate::authorize('updateExecution', $execution);

        /** @var User $actor */
        $actor = $request->user();
        $this->executions->savePlan($execution, $request->validated(), $actor, $request);

        return redirect()->route('assessment-executions.show', $execution)
            ->with('success', 'Rencana asesmen disimpan.');
    }

    public function updateNotes(UpdateExecutionNotesRequest $request, Assessment $execution): RedirectResponse
    {
        Gate::authorize('updateExecution', $execution);

        /** @var User $actor */
        $actor = $request->user();
        $this->executions->updateNotes($execution, (string) $request->validated('execution_notes'), $actor, $request);

        return redirect()->route('assessment-executions.show', $execution)
            ->with('success', 'Catatan pelaksanaan disimpan.');
    }

    public function fillInstrument(
        FillAssessmentInstrumentRequest $request,
        Assessment $execution,
        AssessmentExecutionInstrument $executionInstrument,
    ): RedirectResponse {
        abort_unless((int) $executionInstrument->assessment_execution_id === (int) $execution->getKey(), 404);

        Gate::authorize('fillInstrument', $execution);

        /** @var User $actor */
        $actor = $request->user();
        $this->executions->saveInstrumentResponses($executionInstrument, $request->validated('responses'), $actor, $request);

        return redirect()->route('assessment-executions.show', $execution)
            ->with('success', 'Instrumen asesmen disimpan sebagai draf.');
    }

    public function updateCriterion(
        UpdateAssessmentCriterionRequest $request,
        Assessment $execution,
        AssessmentExecutionCriterion $criterion,
    ): RedirectResponse {
        abort_unless((int) $criterion->assessment_execution_id === (int) $execution->getKey(), 404);

        Gate::authorize('updateExecution', $execution);

        /** @var User $actor */
        $actor = $request->user();
        $this->executions->updateCriterion($criterion, $request->validated(), $actor, $request);

        return redirect()->route('assessment-executions.show', $execution)
            ->with('success', 'Catatan KUK diperbarui.');
    }

    public function submit(Request $request, Assessment $execution): RedirectResponse
    {
        Gate::authorize('submitDocumentation', $execution);

        /** @var User $actor */
        $actor = $request->user();
        $this->executions->submit($execution, $actor, $request);

        return redirect()->route('assessment-executions.show', $execution)
            ->with('success', 'Dokumentasi pelaksanaan diserahkan.');
    }

    public function accept(Request $request, Assessment $execution): RedirectResponse
    {
        Gate::authorize('reviewDocumentation', $execution);

        /** @var User $actor */
        $actor = $request->user();
        $this->executions->acceptDocumentation($execution, $actor, $request);

        return redirect()->route('assessment-executions.show', $execution)
            ->with('success', 'Dokumentasi pelaksanaan diterima secara administratif.');
    }

    public function returnDocumentation(ReturnAssessmentDocumentationRequest $request, Assessment $execution): RedirectResponse
    {
        Gate::authorize('returnDocumentation', $execution);

        /** @var User $actor */
        $actor = $request->user();
        $this->executions->returnDocumentation($execution, (string) $request->validated('reason'), $actor, $request);

        return redirect()->route('assessment-executions.show', $execution)
            ->with('success', 'Dokumentasi dikembalikan untuk perbaikan.');
    }

    /**
     * Membuka atau membuat catatan pelaksanaan untuk jadwal dan pendaftaran
     * tertentu. Dipakai dari tautan jadwal milik asesor.
     */
    public function ensure(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'assessment_schedule_id' => ['required', 'integer', 'exists:assessment_schedules,id'],
            'registration_id' => ['required', 'integer', 'exists:registrations,id'],
        ]);

        $schedule = AssessmentSchedule::query()->findOrFail($data['assessment_schedule_id']);
        $registration = Registration::query()->findOrFail($data['registration_id']);

        $user = $request->user();

        abort_unless(
            $this->scope->schedules($user)->whereKey($schedule->getKey())->exists(),
            403,
        );

        $existing = Assessment::query()
            ->where('assessment_schedule_id', $schedule->getKey())
            ->where('registration_id', $registration->getKey())
            ->first();

        $execution = $existing ?? $this->executions->ensureFor($schedule, $registration, $user, $request);

        Gate::authorize('viewExecution', $execution);

        return redirect()->route('assessment-executions.show', $execution);
    }

    /**
     * @return array<string, int>
     */
    private function stats($query): array
    {
        return [
            'total' => (clone $query)->count(),
            'not_started' => (clone $query)->where('status', AssessmentStatus::NotStarted->value)->count(),
            'in_progress' => (clone $query)->whereIn('status', [
                AssessmentStatus::Preparation->value,
                AssessmentStatus::InProgress->value,
                AssessmentStatus::Documentation->value,
            ])->count(),
            'submitted' => (clone $query)->where('status', AssessmentStatus::Submitted->value)->count(),
            'returned' => (clone $query)->where('status', AssessmentStatus::ReturnedForCorrection->value)->count(),
            'completed' => (clone $query)->where('status', AssessmentStatus::Completed->value)->count(),
        ];
    }
}
