<?php

namespace App\Modules\AssessmentResults\Http\Controllers;

use App\Enums\AssessmentResultStatus;
use App\Enums\AssessorRecommendationStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\AssessmentResults\Http\Requests\LinkAssessmentResultEvidenceRequest;
use App\Modules\AssessmentResults\Http\Requests\ReturnAssessmentResultRequest;
use App\Modules\AssessmentResults\Http\Requests\ReviewAssessmentResultRequest;
use App\Modules\AssessmentResults\Http\Requests\SaveAssessmentResultDetailsRequest;
use App\Modules\AssessmentResults\Http\Requests\SubmitAssessorRecommendationRequest;
use App\Modules\AssessmentResults\Services\AssessmentResultService;
use App\Modules\AssessmentResults\Services\ResultCompletenessService;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use App\Support\Rbac\DataScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssessmentResultController extends Controller
{
    public function __construct(
        private readonly AssessmentResultService $results,
        private readonly ResultCompletenessService $completeness,
        private readonly DataScope $scope,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', AssessmentResult::class);

        $user = $request->user();

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(AssessmentResultStatus::values())],
            'recommendation' => ['nullable', Rule::in(AssessorRecommendationStatus::values())],
            'scheme_id' => ['nullable', 'integer', 'exists:schemes,id'],
            'tuk_id' => ['nullable', 'integer', 'exists:tuks,id'],
            'assessor_id' => ['nullable', 'integer', 'exists:assessors,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $query = $this->scope->assessmentResults($user)
            ->when($filters['search'] ?? null, fn (Builder $q, string $term) => $q->where(function (Builder $inner) use ($term): void {
                $inner->where('result_number', 'like', '%'.$term.'%')
                    ->orWhereHas('execution', fn (Builder $e) => $e->where('execution_number', 'like', '%'.$term.'%'))
                    ->orWhereHas('registration', fn (Builder $r) => $r->where('registration_number', 'like', '%'.$term.'%'))
                    ->orWhereHas('registration.applicant', fn (Builder $a) => $a->where('name', 'like', '%'.$term.'%'));
            }))
            ->when($filters['status'] ?? null, fn (Builder $q, string $value) => $q->where('result_status', $value))
            ->when($filters['recommendation'] ?? null, fn (Builder $q, string $value) => $q->where('assessor_recommendation', $value))
            ->when($filters['scheme_id'] ?? null, fn (Builder $q, int $value) => $q->where('scheme_id', $value))
            ->when($filters['assessor_id'] ?? null, fn (Builder $q, int $value) => $q->where('lead_assessor_id', $value))
            ->when($filters['tuk_id'] ?? null, fn (Builder $q, int $value) => $q->whereHas('registration', fn (Builder $r) => $r->where('tuk_id', $value)))
            ->when($filters['date_from'] ?? null, fn (Builder $q, string $value) => $q->whereHas('execution.schedule', fn (Builder $s) => $s->whereDate('assessment_date', '>=', $value)))
            ->when($filters['date_to'] ?? null, fn (Builder $q, string $value) => $q->whereHas('execution.schedule', fn (Builder $s) => $s->whereDate('assessment_date', '<=', $value)));

        $results = $query
            ->with([
                'execution:id,execution_number,assessment_schedule_id,registration_id,applicant_id',
                'execution.schedule:id,assessment_date,tuk_id',
                'execution.schedule.tuk:id,name',
                'registration:id,registration_number,applicant_id,mitra_id,tuk_id',
                'registration.applicant:id,name',
                'scheme:id,name,code',
                'leadAssessor.user:id,name',
            ])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('assessment-results.admin.index', [
            'results' => $results,
            'filters' => $filters,
            'statuses' => AssessmentResultStatus::options(),
            'recommendations' => AssessorRecommendationStatus::options(),
            'schemes' => Scheme::query()->orderBy('name')->get(['id', 'name', 'code']),
            'tuks' => Tuk::query()->orderBy('name')->get(['id', 'name']),
            'assessors' => Assessor::query()->orderBy('name')->get(['id', 'name']),
            'stats' => $this->stats($query->clone()),
        ]);
    }

    public function myIndex(Request $request): View
    {
        $user = $request->user();
        $assessorId = $user->assessor?->getKey();

        abort_unless($assessorId, 403, 'Akun ini tidak terhubung dengan data asesor.');

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(AssessmentResultStatus::values())],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $query = $this->scope->assessments($user)
            ->where(function (Builder $q) use ($assessorId): void {
                $q->where('assessor_id', $assessorId)
                    ->orWhere('lead_assessor_id', $assessorId)
                    ->orWhereHas('executionAssessors', fn (Builder $inner) => $inner->where('assessor_id', $assessorId))
                    ->orWhereHas('schedule.scheduleAssessors', fn (Builder $inner) => $inner->where('assessor_id', $assessorId));
            })
            ->when($filters['status'] ?? null, fn (Builder $q, string $value) => $q->whereHas('resultRecord', fn (Builder $r) => $r->where('result_status', $value)))
            ->when($filters['date_from'] ?? null, fn (Builder $q, string $value) => $q->whereHas('schedule', fn (Builder $s) => $s->whereDate('assessment_date', '>=', $value)))
            ->when($filters['date_to'] ?? null, fn (Builder $q, string $value) => $q->whereHas('schedule', fn (Builder $s) => $s->whereDate('assessment_date', '<=', $value)));

        $executions = $query
            ->with([
                'applicant:id,name',
                'registration:id,registration_number',
                'scheme:id,name,code',
                'schedule:id,assessment_date,tuk_id',
                'schedule.tuk:id,name',
                'resultRecord',
            ])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $resultBase = $this->scope->assessmentResults($user);
        $statusCounts = fn (array $statuses): int => (clone $resultBase)->whereIn('result_status', $statuses)->count();

        return view('assessment-results.my.index', [
            'executions' => $executions,
            'filters' => $filters,
            'statuses' => AssessmentResultStatus::options(),
            'stats' => [
                'total' => (clone $resultBase)->count(),
                'in_progress' => $statusCounts([AssessmentResultStatus::Draft->value, AssessmentResultStatus::InProgress->value]),
                'not_submitted' => (clone $resultBase)->whereIn('result_status', [AssessmentResultStatus::Draft->value, AssessmentResultStatus::InProgress->value])->count(),
                'returned' => $statusCounts([AssessmentResultStatus::Returned->value]),
                'submitted' => $statusCounts([
                    AssessmentResultStatus::Submitted->value,
                    AssessmentResultStatus::Resubmitted->value,
                    AssessmentResultStatus::UnderReview->value,
                    AssessmentResultStatus::Reviewed->value,
                    AssessmentResultStatus::Closed->value,
                ]),
            ],
        ]);
    }

    /**
     * Membuka atau membuat laporan hasil untuk pelaksanaan asesmen tertentu.
     */
    public function open(Request $request, Assessment $execution): RedirectResponse
    {
        abort_unless(
            $this->scope->assessments($request->user())->whereKey($execution->getKey())->exists(),
            403,
        );

        /** @var User $actor */
        $actor = $request->user();
        $result = $this->results->ensureFor($execution, $actor, $request);

        Gate::authorize('view', $result);

        return redirect()->route('assessment-results.show', $result);
    }

    public function show(Request $request, AssessmentResult $result): View
    {
        Gate::authorize('view', $result);

        $result->load([
            'execution.applicant',
            'execution.registration.applicant',
            'execution.schedule.mitra',
            'execution.schedule.tuk',
            'execution.leadAssessor.user',
            'execution.evidences.unit',
            'execution.evidences.performanceCriterion',
            'registration.applicant',
            'registration.mitra',
            'registration.tuk',
            'registration.schemeVersion',
            'scheme',
            'schemeVersion',
            'leadAssessor.user',
            'details.unit',
            'details.element',
            'details.performanceCriterion',
            'details.assessor',
            'details.evidences.evidence',
            'histories.actor',
            'reviews.reviewer',
        ]);

        $user = $request->user();
        $isAsesi = $user->hasRole(UserRole::Asesi->value);

        return view('assessment-results.show', [
            'result' => $result,
            'completeness' => $this->completeness->evaluate($result),
            // Asesi tidak menerima daftar bukti internal asesor pada halaman ini.
            'evidenceOptions' => $isAsesi ? collect() : ($result->execution?->evidences ?? collect()),
            'can' => [
                'update' => Gate::allows('update', $result),
                'submit' => Gate::allows('submit', $result),
                'linkEvidence' => Gate::allows('linkEvidence', $result),
                'review' => Gate::allows('review', $result),
                'return' => Gate::allows('returnResult', $result),
                'close' => Gate::allows('close', $result),
                'print' => Gate::allows('print', $result),
                'history' => Gate::allows('viewHistory', $result),
                'internalNotes' => Gate::allows('viewInternalNotes', $result),
            ],
            'statuses' => AssessmentResultStatus::options(),
            'recommendations' => AssessorRecommendationStatus::options(),
            'isAsesi' => $isAsesi,
        ]);
    }

    public function saveDetails(SaveAssessmentResultDetailsRequest $request, AssessmentResult $result): RedirectResponse
    {
        Gate::authorize('update', $result);

        /** @var User $actor */
        $actor = $request->user();
        $this->results->saveDetails($result, $request->validated('details'), $actor, $request);

        return redirect()->route('assessment-results.show', $result)
            ->with('success', 'Penilaian K/BK berhasil disimpan sebagai draf.');
    }

    public function linkEvidence(LinkAssessmentResultEvidenceRequest $request, AssessmentResult $result): RedirectResponse
    {
        Gate::authorize('linkEvidence', $result);

        /** @var User $actor */
        $actor = $request->user();
        $this->results->linkEvidence(
            $result,
            array_map('intval', $request->validated('detail_ids')),
            (int) $request->validated('assessment_evidence_id'),
            $request->validated('relevance_notes'),
            $actor,
            $request,
        );

        return redirect()->route('assessment-results.show', $result)
            ->with('success', 'Bukti asesmen berhasil dikaitkan dengan penilaian KUK.');
    }

    public function unlinkEvidence(Request $request, AssessmentResult $result, int $detail, int $evidence): RedirectResponse
    {
        Gate::authorize('linkEvidence', $result);

        /** @var User $actor */
        $actor = $request->user();
        $this->results->unlinkEvidence($result, $detail, $evidence, $actor, $request);

        return redirect()->route('assessment-results.show', $result)
            ->with('success', 'Kaitan bukti asesmen dilepas.');
    }

    public function submit(SubmitAssessorRecommendationRequest $request, AssessmentResult $result): RedirectResponse
    {
        Gate::authorize('submit', $result);

        /** @var User $actor */
        $actor = $request->user();
        $this->results->submitRecommendation($result, $request->validated(), $actor, $request);

        return redirect()->route('assessment-results.show', $result)
            ->with('success', 'Laporan hasil asesmen berhasil diajukan untuk pemeriksaan.');
    }

    public function accept(ReviewAssessmentResultRequest $request, AssessmentResult $result): RedirectResponse
    {
        Gate::authorize('review', $result);

        /** @var User $actor */
        $actor = $request->user();
        $this->results->acceptReview($result, $request->validated(), $actor, $request);

        return redirect()->route('assessment-results.show', $result)
            ->with('success', 'Laporan hasil asesmen diterima secara administratif.');
    }

    public function returnResult(ReturnAssessmentResultRequest $request, AssessmentResult $result): RedirectResponse
    {
        Gate::authorize('returnResult', $result);

        /** @var User $actor */
        $actor = $request->user();
        $this->results->returnForRevision($result, (string) $request->validated('reason'), $actor, $request);

        return redirect()->route('assessment-results.show', $result)
            ->with('success', 'Laporan hasil asesmen dikembalikan untuk perbaikan.');
    }

    public function close(ReviewAssessmentResultRequest $request, AssessmentResult $result): RedirectResponse
    {
        Gate::authorize('close', $result);

        /** @var User $actor */
        $actor = $request->user();
        $this->results->close($result, $request->validated(), $actor, $request);

        return redirect()->route('assessment-results.show', $result)
            ->with('success', 'Laporan hasil asesmen ditutup.');
    }

    /**
     * @return array<string, int>
     */
    private function stats(Builder $query): array
    {
        return [
            'total' => (clone $query)->count(),
            'awaiting_review' => (clone $query)->whereIn('result_status', [
                AssessmentResultStatus::Submitted->value,
                AssessmentResultStatus::Resubmitted->value,
                AssessmentResultStatus::UnderReview->value,
            ])->count(),
            'returned' => (clone $query)->where('result_status', AssessmentResultStatus::Returned->value)->count(),
            'reviewed' => (clone $query)->whereIn('result_status', [
                AssessmentResultStatus::Reviewed->value,
                AssessmentResultStatus::Closed->value,
            ])->count(),
            'competent' => (clone $query)->where('assessor_recommendation', AssessorRecommendationStatus::Competent->value)->count(),
            'not_yet_competent' => (clone $query)->where('assessor_recommendation', AssessorRecommendationStatus::NotYetCompetent->value)->count(),
        ];
    }
}
