<?php

namespace App\Modules\CertificationDecisions\Http\Controllers;

use App\Enums\AssessorRecommendationStatus;
use App\Enums\CertificationDecisionStatus;
use App\Enums\UserRole;
use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\Assessment\Models\AssessmentResult;
use App\Modules\Certification\Models\CertificationDecision;
use App\Modules\CertificationDecisions\Http\Requests\AssignCertificationDecisionRequest;
use App\Modules\CertificationDecisions\Http\Requests\CancelCertificationDecisionRequest;
use App\Modules\CertificationDecisions\Http\Requests\CorrectCertificationDecisionRequest;
use App\Modules\CertificationDecisions\Http\Requests\DecideCertificationDecisionRequest;
use App\Modules\CertificationDecisions\Http\Requests\DeferCertificationDecisionRequest;
use App\Modules\CertificationDecisions\Http\Requests\ReturnCertificationDecisionRequest;
use App\Modules\CertificationDecisions\Http\Requests\ReviewCertificationDecisionRequest;
use App\Modules\CertificationDecisions\Http\Requests\StoreCertificationDecisionAttachmentRequest;
use App\Modules\CertificationDecisions\Http\Requests\StoreCertificationDecisionRequest;
use App\Modules\CertificationDecisions\Services\CertificationDecisionService;
use App\Modules\CertificationDecisions\Services\DecisionEligibilityService;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Support\Rbac\DataScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CertificationDecisionController extends Controller
{
    public function __construct(
        private readonly CertificationDecisionService $decisions,
        private readonly DecisionEligibilityService $eligibility,
        private readonly DataScope $scope,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', CertificationDecision::class);

        $user = $request->user();

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(CertificationDecisionStatus::values())],
            'recommendation' => ['nullable', Rule::in(AssessorRecommendationStatus::values())],
            'scheme_id' => ['nullable', 'integer', 'exists:schemes,id'],
            'tuk_id' => ['nullable', 'integer', 'exists:tuks,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $query = $this->filteredQuery($user, $filters);

        $decisions = (clone $query)
            ->with([
                'registration:id,registration_number,applicant_id,mitra_id,tuk_id',
                'registration.applicant:id,name',
                'scheme:id,name,code',
                'schemeVersion:id,scheme_id,version',
                'mitra:id,name',
                'tuk:id,name',
                'assignedDecider:id,name',
                'decider:id,name',
                'assessmentResult:id,result_number,result_status,assessor_recommendation',
            ])
            ->orderByDesc('is_current')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('certification-decisions.index', [
            'decisions' => $decisions,
            'filters' => $filters,
            'statuses' => CertificationDecisionStatus::options(),
            'recommendations' => AssessorRecommendationStatus::options(),
            'schemes' => Scheme::query()->orderBy('name')->get(['id', 'name', 'code']),
            'tuks' => Tuk::query()->orderBy('name')->get(['id', 'name']),
            'stats' => $this->stats(clone $query),
            'can' => [
                'create' => Gate::allows('create', CertificationDecision::class),
                'export' => Gate::allows('export', CertificationDecision::class),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('export', CertificationDecision::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(CertificationDecisionStatus::values())],
            'recommendation' => ['nullable', Rule::in(AssessorRecommendationStatus::values())],
            'scheme_id' => ['nullable', 'integer', 'exists:schemes,id'],
            'tuk_id' => ['nullable', 'integer', 'exists:tuks,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $rows = $this->filteredQuery($request->user(), $filters)
            ->with([
                'registration:id,registration_number,applicant_id',
                'registration.applicant:id,name',
                'scheme:id,name,code',
                'schemeVersion:id,version',
                'tuk:id,name',
                'decider:id,name',
                'assignedDecider:id,name',
            ])
            ->orderByDesc('id')
            ->limit(5000)
            ->get();

        $filename = 'keputusan-sertifikasi-'.now('Asia/Jakarta')->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'Nomor Keputusan', 'Versi', 'Status', 'Nomor Pendaftaran', 'Asesi', 'Skema',
                'Versi Skema', 'TUK', 'Rekomendasi Asesor', 'Pengambil Keputusan', 'Tanggal Keputusan',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->decision_number,
                    $row->version_number,
                    $row->decision_status?->label(),
                    $row->registration?->registration_number,
                    $row->registration?->applicant?->name,
                    $row->scheme?->name,
                    $row->schemeVersion?->version,
                    $row->tuk?->name,
                    $row->assessor_recommendation?->label(),
                    $row->decider?->name ?? $row->assignedDecider?->name,
                    $row->decided_at?->format('Y-m-d H:i'),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', CertificationDecision::class);

        $user = $request->user();
        $selectedResult = null;
        $selectedEligibility = null;
        $selectedId = $request->integer('assessment_result_id') ?: null;

        if ($selectedId) {
            $selectedResult = $this->candidateQuery($user)->whereKey($selectedId)->first();

            if ($selectedResult) {
                $selectedEligibility = $this->eligibility->forResult($selectedResult);
            }
        }

        $candidates = $this->candidateQuery($user)
            ->with([
                'registration.applicant',
                'scheme',
                'schemeVersion',
                'execution',
            ])
            ->orderByDesc('id')
            ->limit(40)
            ->get()
            ->map(fn (AssessmentResult $result): array => [
                'result' => $result,
                'eligibility' => $this->eligibility->forResult($result),
            ])
            ->filter(fn (array $row): bool => $row['eligibility']['eligible'])
            ->values();

        return view('certification-decisions.create', [
            'candidates' => $candidates,
            'selectedResult' => $selectedResult,
            'selectedEligibility' => $selectedEligibility,
        ]);
    }

    public function store(StoreCertificationDecisionRequest $request): RedirectResponse
    {
        Gate::authorize('create', CertificationDecision::class);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        // Hasil asesmen harus berada dalam cakupan data pengguna (anti-IDOR).
        $result = $this->scope->assessmentResults($actor)
            ->whereKey($data['assessment_result_id'])
            ->first();

        abort_unless($result instanceof AssessmentResult, 403);

        $decision = $this->decisions->createDraft($data, $actor, $request);

        return redirect()->route('certification-decisions.show', $decision)
            ->with('success', 'Draf keputusan sertifikasi berhasil dibuat.');
    }

    public function show(Request $request, CertificationDecision $decision): View
    {
        Gate::authorize('view', $decision);

        $user = $request->user();
        $isAsesi = $user->hasRole(UserRole::Asesi->value);

        $decision->load([
            'registration.applicant',
            'registration.mitra',
            'registration.tuk',
            'registration.schemeVersion',
            'registration.apl01Form',
            'registration.apl02Form',
            'registration.documents.latestVerification',
            'scheme',
            'schemeVersion',
            'mitra',
            'tuk',
            'applicant',
            'assessmentResult.execution',
            'assessmentResult.details.unit',
            'assessmentResult.details.element',
            'assessmentResult.details.performanceCriterion',
            'assessmentResult.details.evidences.evidence',
            'decider',
            'assignedDecider',
            'assigner',
            'approver',
            'creator',
            'updater',
            'supersedes',
            'supersededBy',
            'reviews.reviewer',
            'histories.actor',
            'approvals.approver',
            'attachments.uploader',
        ]);

        $can = [
            'assign' => Gate::allows('assign', $decision),
            'startReview' => Gate::allows('startReview', $decision),
            'approve' => Gate::allows('approve', $decision),
            'decide' => Gate::allows('decide', $decision),
            'return' => Gate::allows('returnDecision', $decision),
            'defer' => Gate::allows('defer', $decision),
            'cancel' => Gate::allows('cancel', $decision),
            'correct' => Gate::allows('correct', $decision),
            'print' => Gate::allows('print', $decision),
            'history' => Gate::allows('viewHistory', $decision),
            'internalNotes' => Gate::allows('viewInternalNotes', $decision),
            'manageDocuments' => Gate::allows('manageDocuments', $decision),
            'downloadAttachment' => Gate::allows('downloadAttachment', $decision),
        ];

        $deciderRoles = (array) config('sim_serti.certification_decision_decider_roles', ['direktur']);
        $deciderOptions = Gate::allows('assign', $decision)
            ? User::query()
                ->where('is_active', true)
                ->whereHas('roles', fn (Builder $query) => $query->whereIn('name', $deciderRoles))
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();

        $eligibility = $this->eligibility->forDecision($decision, $decision->is_current ? $decision->getKey() : null);

        return view('certification-decisions.show', [
            'decision' => $decision,
            'eligibility' => $eligibility,
            'can' => $can,
            'isAsesi' => $isAsesi,
            'deciderOptions' => $deciderOptions,
            'statuses' => CertificationDecisionStatus::options(),
            'finalStatuses' => CertificationDecisionStatus::finalOptions(),
            'requireSecondApproval' => (bool) config('sim_serti.certification_decision_require_second_approval', false),
            'hasApproval' => $decision->approvals->contains(
                fn ($approval): bool => $approval->approval_status?->value === 'approved'
            ),
        ]);
    }

    public function assign(AssignCertificationDecisionRequest $request, CertificationDecision $decision): RedirectResponse
    {
        Gate::authorize('assign', $decision);

        /** @var User $actor */
        $actor = $request->user();
        /** @var User $decider */
        $decider = User::query()->findOrFail($request->validated('decider_id'));

        $this->decisions->assignDecider($decision, $decider, $actor, $request, $request->validated('notes'));

        return redirect()->route('certification-decisions.show', $decision)
            ->with('success', 'Pengambil keputusan berhasil ditugaskan.');
    }

    public function startReview(ReviewCertificationDecisionRequest $request, CertificationDecision $decision): RedirectResponse
    {
        Gate::authorize('startReview', $decision);

        /** @var User $actor */
        $actor = $request->user();
        $this->decisions->startReview($decision, $actor, $request, $request->validated('notes'));

        return redirect()->route('certification-decisions.show', $decision)
            ->with('success', 'Review keputusan sertifikasi dimulai.');
    }

    public function approve(ReviewCertificationDecisionRequest $request, CertificationDecision $decision): RedirectResponse
    {
        Gate::authorize('approve', $decision);

        /** @var User $actor */
        $actor = $request->user();
        $this->decisions->approve($decision, $actor, $actor, $request, $request->validated('notes'));

        return redirect()->route('certification-decisions.show', $decision)
            ->with('success', 'Persetujuan keputusan sertifikasi tercatat.');
    }

    public function decide(DecideCertificationDecisionRequest $request, CertificationDecision $decision): RedirectResponse
    {
        Gate::authorize('decide', $decision);

        /** @var User $actor */
        $actor = $request->user();
        $this->decisions->decide($decision, $request->validated(), $actor, $request);

        return redirect()->route('certification-decisions.show', $decision)
            ->with('success', 'Keputusan sertifikasi final berhasil ditetapkan. Sertifikat tetap diterbitkan melalui modul terpisah.');
    }

    public function returnDecision(ReturnCertificationDecisionRequest $request, CertificationDecision $decision): RedirectResponse
    {
        Gate::authorize('returnDecision', $decision);

        /** @var User $actor */
        $actor = $request->user();
        $this->decisions->returnDecision($decision, (string) $request->validated('reason'), $actor, $request);

        return redirect()->route('certification-decisions.show', $decision)
            ->with('success', 'Keputusan sertifikasi dikembalikan untuk perbaikan.');
    }

    public function defer(DeferCertificationDecisionRequest $request, CertificationDecision $decision): RedirectResponse
    {
        Gate::authorize('defer', $decision);

        /** @var User $actor */
        $actor = $request->user();
        $this->decisions->defer($decision, (string) $request->validated('reason'), $actor, $request);

        return redirect()->route('certification-decisions.show', $decision)
            ->with('success', 'Keputusan sertifikasi ditunda.');
    }

    public function cancel(CancelCertificationDecisionRequest $request, CertificationDecision $decision): RedirectResponse
    {
        Gate::authorize('cancel', $decision);

        /** @var User $actor */
        $actor = $request->user();
        $this->decisions->cancel($decision, $request->validated('reason'), $actor, $request);

        return redirect()->route('certification-decisions.show', $decision)
            ->with('success', 'Keputusan sertifikasi dibatalkan.');
    }

    public function correct(CorrectCertificationDecisionRequest $request, CertificationDecision $decision): RedirectResponse
    {
        Gate::authorize('correct', $decision);

        /** @var User $actor */
        $actor = $request->user();
        $replacement = $this->decisions->correctDecision($decision, $request->validated(), $actor, $request);

        return redirect()->route('certification-decisions.show', $replacement)
            ->with('success', 'Versi koreksi draf berhasil dibuat. Versi sebelumnya tetap tersimpan sebagai riwayat.');
    }

    public function uploadAttachment(StoreCertificationDecisionAttachmentRequest $request, CertificationDecision $decision): RedirectResponse
    {
        Gate::authorize('manageDocuments', $decision);

        /** @var User $actor */
        $actor = $request->user();
        $this->decisions->storeAttachment(
            $decision,
            $request->file('file'),
            $actor,
            $request,
            $request->safe()->only(['title', 'notes']),
        );

        return redirect()->route('certification-decisions.show', $decision)
            ->with('success', 'Lampiran pendukung berhasil diunggah.');
    }

    public function deleteAttachment(Request $request, CertificationDecision $decision, FileAttachment $attachment): RedirectResponse
    {
        Gate::authorize('manageDocuments', $decision);

        /** @var User $actor */
        $actor = $request->user();
        $this->decisions->deleteAttachment($decision, $attachment, $actor, $request);

        return redirect()->route('certification-decisions.show', $decision)
            ->with('success', 'Lampiran pendukung berhasil dihapus.');
    }

    public function downloadAttachment(Request $request, CertificationDecision $decision, FileAttachment $attachment)
    {
        Gate::authorize('downloadAttachment', $decision);

        abort_unless(
            (int) $attachment->attachable_id === (int) $decision->getKey()
                && $attachment->attachable_type === $decision->getMorphClass(),
            404,
        );

        $disk = Storage::disk($attachment->disk ?: 'local');

        abort_unless($disk->exists($attachment->path), 404);

        return $disk->download($attachment->path, $attachment->original_name);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filteredQuery(User $user, array $filters): Builder
    {
        return $this->scope->certificationDecisions($user)
            ->when($filters['search'] ?? null, fn (Builder $q, string $term) => $q->where(function (Builder $inner) use ($term): void {
                $inner->where('decision_number', 'ilike', '%'.$term.'%')
                    ->orWhereHas('registration', fn (Builder $r) => $r->where('registration_number', 'ilike', '%'.$term.'%'))
                    ->orWhereHas('registration.applicant', fn (Builder $a) => $a->where('name', 'ilike', '%'.$term.'%'));
            }))
            ->when($filters['status'] ?? null, fn (Builder $q, string $value) => $q->where('decision_status', $value))
            ->when($filters['recommendation'] ?? null, fn (Builder $q, string $value) => $q->where('assessor_recommendation', $value))
            ->when($filters['scheme_id'] ?? null, fn (Builder $q, int $value) => $q->where('scheme_id', $value))
            ->when($filters['tuk_id'] ?? null, fn (Builder $q, int $value) => $q->where('tuk_id', $value))
            ->when($filters['date_from'] ?? null, fn (Builder $q, string $value) => $q->whereDate('created_at', '>=', $value))
            ->when($filters['date_to'] ?? null, fn (Builder $q, string $value) => $q->whereDate('created_at', '<=', $value));
    }

    private function candidateQuery(User $user): Builder
    {
        return $this->scope->assessmentResults($user)
            ->whereIn('result_status', [
                'submitted',
                'resubmitted',
                'under_review',
                'reviewed',
                'closed',
            ]);
    }

    /**
     * @return array<string, int>
     */
    private function stats(Builder $query): array
    {
        return [
            'total' => (clone $query)->count(),
            'draft' => (clone $query)->where('decision_status', CertificationDecisionStatus::Draft->value)->count(),
            'in_review' => (clone $query)->whereIn('decision_status', [
                CertificationDecisionStatus::PendingReview->value,
                CertificationDecisionStatus::UnderReview->value,
            ])->count(),
            'returned' => (clone $query)->whereIn('decision_status', [
                CertificationDecisionStatus::Returned->value,
                CertificationDecisionStatus::Deferred->value,
            ])->count(),
            'competent' => (clone $query)->where('decision_status', CertificationDecisionStatus::Competent->value)->count(),
            'not_yet_competent' => (clone $query)->where('decision_status', CertificationDecisionStatus::NotYetCompetent->value)->count(),
            'cancelled' => (clone $query)->where('decision_status', CertificationDecisionStatus::Cancelled->value)->count(),
        ];
    }
}
