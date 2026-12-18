<?php

namespace App\Modules\Applicants\Http\Controllers\Admin;

use App\Enums\ApplicantIdentityChangeStatus;
use App\Enums\ApplicantProfileStatus;
use App\Enums\EntityStatus;
use App\Models\AuditLog;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Applicants\Http\Requests\RejectApplicantRevisionRequest;
use App\Modules\Applicants\Http\Requests\StoreApplicantRequest;
use App\Modules\Applicants\Http\Requests\UpdateApplicantRequest;
use App\Modules\Applicants\Services\ApplicantHistoryService;
use App\Modules\Applicants\Services\ApplicantProfileManagementService;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Support\Rbac\DataScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ApplicantController extends Controller
{
    public function __construct(
        private readonly ApplicantProfileManagementService $profiles,
        private readonly ApplicantHistoryService $history,
        private readonly DataScope $scope,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Applicant::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'profile_status' => ['nullable', Rule::in(ApplicantProfileStatus::values())],
            'status' => ['nullable', Rule::in(EntityStatus::values())],
            'is_active' => ['nullable', 'boolean'],
            'scheme_id' => ['nullable', 'integer', 'exists:schemes,id'],
            'mitra_id' => ['nullable', 'integer', 'exists:mitras,id'],
            'sort' => ['nullable', Rule::in(['applicant_number', 'name', 'profile_status', 'created_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'education_level' => ['nullable', Rule::in(array_keys((array) config('sim_serti.applicant_education_levels', [])))],
            'employment_status' => ['nullable', Rule::in(array_keys((array) config('sim_serti.applicant_employment_statuses', [])))],
            'registered_from' => ['nullable', 'date'],
            'registered_to' => ['nullable', 'date'],
        ]);

        $sort = $filters['sort'] ?? 'created_at';
        $direction = $filters['direction'] ?? 'desc';

        $applicants = $this->scope->applicants($request->user())
            ->with(['user:id,name,email,is_active', 'verifier:id,name'])
            ->withCount(['registrations', 'identityChangeRequests', 'documents'])
            ->search($filters['search'] ?? null)
            ->when($filters['profile_status'] ?? null, fn ($q, $v) => $q->where('profile_status', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when(array_key_exists('is_active', $filters) && $filters['is_active'] !== null, fn ($q) => $q->where('is_active', (bool) $filters['is_active']))
            ->when($filters['scheme_id'] ?? null, fn ($q, $v) => $q->whereHas('registrations', fn ($r) => $r->where('scheme_id', $v)))
            ->when($filters['mitra_id'] ?? null, fn ($q, $v) => $q->whereHas('registrations', fn ($r) => $r->where('mitra_id', $v)))
            ->when($filters['education_level'] ?? null, fn ($q, $v) => $q->where('education_level', $v))
            ->when($filters['employment_status'] ?? null, fn ($q, $v) => $q->where('employment_status', $v))
            ->when($filters['registered_from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['registered_to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->orderBy($sort, $direction)
            ->paginate(15)
            ->withQueryString();

        return view('applicants.admin.index', [
            'applicants' => $applicants,
            'filters' => $filters,
            'profileStatuses' => ApplicantProfileStatus::options(),
            'statuses' => collect(EntityStatus::cases())->mapWithKeys(fn (EntityStatus $status) => [$status->value => $status->label()])->all(),
            'educationLevels' => (array) config('sim_serti.applicant_education_levels', []),
            'employmentStatuses' => (array) config('sim_serti.applicant_employment_statuses', []),
            'schemes' => Scheme::query()->orderBy('name')->get(['id', 'name']),
            'mitras' => Mitra::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Applicant::class);

        return view('applicants.admin.create', array_merge($this->formData(), [
            'linkableUsers' => User::query()
                ->whereDoesntHave('applicant')
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
        ]));
    }

    public function store(StoreApplicantRequest $request): RedirectResponse
    {
        Gate::authorize('create', Applicant::class);

        /** @var User $actor */
        $actor = $request->user();
        $result = $this->profiles->create($request->validated(), $actor, $request);

        return redirect()
            ->route('applicants.show', $result['applicant'])
            ->with('success', "Data asesi {$result['applicant']->name} ({$result['applicant']->applicant_number}) berhasil dibuat.");
    }

    public function show(Applicant $applicant): View
    {
        Gate::authorize('view', $applicant);

        $applicant->load([
            'user',
            'verifier',
            'documents.uploader',
            'identityChangeRequests.requester',
            'identityChangeRequests.reviewer',
            'identityChangeHistories.actor',
        ]);

        $auditLogs = AuditLog::query()
            ->where('entity_type', Applicant::class)
            ->where('entity_id', $applicant->getKey())
            ->latest('created_at')
            ->limit(50)
            ->get();

        return view('applicants.admin.show', [
            'applicant' => $applicant,
            'history' => $this->history->for($applicant),
            'auditLogs' => $auditLogs,
            'pendingIdentityRequest' => $applicant->identityChangeRequests
                ->first(fn ($item) => $item->status === ApplicantIdentityChangeStatus::Pending),
            'documentTypes' => (array) config('sim_serti.applicant_document_types', []),
            'documentStatuses' => ['pending' => 'Menunggu', 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak'],
            'canUpdateIdentity' => auth()->user()?->can('applicants.update_identity') ?? false,
        ]);
    }

    public function edit(Applicant $applicant): View
    {
        Gate::authorize('update', $applicant);

        return view('applicants.admin.edit', array_merge($this->formData(), [
            'applicant' => $applicant->load('user'),
        ]));
    }

    public function update(UpdateApplicantRequest $request, Applicant $applicant): RedirectResponse
    {
        Gate::authorize('update', $applicant);

        /** @var User $actor */
        $actor = $request->user();

        $this->profiles->updateByAdmin($applicant, $request->validated(), $actor, $request);

        return redirect()
            ->route('applicants.show', $applicant)
            ->with('success', 'Data asesi berhasil diperbarui.');
    }

    public function verify(Request $request, Applicant $applicant): RedirectResponse
    {
        Gate::authorize('verify', $applicant);

        /** @var User $actor */
        $actor = $request->user();
        $this->profiles->verify($applicant, $actor, $request);

        return redirect()
            ->route('applicants.show', ['applicant' => $applicant, 'tab' => 'verifikasi'])
            ->with('success', 'Profil asesi berhasil diverifikasi.');
    }

    public function rejectRevision(RejectApplicantRevisionRequest $request, Applicant $applicant): RedirectResponse
    {
        Gate::authorize('rejectRevision', $applicant);

        /** @var User $actor */
        $actor = $request->user();
        $this->profiles->rejectRevision($applicant, (string) $request->validated('reason'), $actor, $request);

        return redirect()
            ->route('applicants.show', ['applicant' => $applicant, 'tab' => 'verifikasi'])
            ->with('success', 'Profil asesi dikembalikan untuk revisi.');
    }

    public function toggleActive(Request $request, Applicant $applicant): RedirectResponse
    {
        Gate::authorize('update', $applicant);

        /** @var User $actor */
        $actor = $request->user();
        $updated = $this->profiles->toggleActive($applicant, $actor, $request);

        return redirect()
            ->route('applicants.show', $applicant)
            ->with('success', $updated->is_active ? 'Asesi diaktifkan.' : 'Asesi dinonaktifkan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        return [
            'educationLevels' => (array) config('sim_serti.applicant_education_levels', []),
            'employmentStatuses' => (array) config('sim_serti.applicant_employment_statuses', []),
            'citizenships' => (array) config('sim_serti.applicant_citizenships', []),
            'religions' => (array) config('sim_serti.applicant_religions', []),
            'maritalStatuses' => (array) config('sim_serti.applicant_marital_statuses', []),
        ];
    }
}
