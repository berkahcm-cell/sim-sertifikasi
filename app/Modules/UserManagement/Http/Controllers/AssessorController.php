<?php

namespace App\Modules\UserManagement\Http\Controllers;

use App\Enums\AssessorStatus;
use App\Models\User;
use App\Modules\UserManagement\Http\Requests\ChangeAssessorStatusRequest;
use App\Modules\UserManagement\Http\Requests\StoreAssessorRequest;
use App\Modules\UserManagement\Http\Requests\UpdateAssessorRequest;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Services\AssessorManagementService;
use App\Support\Rbac\DataScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssessorController extends Controller
{
    public function __construct(
        private readonly AssessorManagementService $assessors,
        private readonly DataScope $scope,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Assessor::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(AssessorStatus::values())],
            'mitra_id' => ['nullable', 'integer', 'exists:mitras,id'],
            'tuk_id' => ['nullable', 'integer', 'exists:tuks,id'],
            'sort' => ['nullable', Rule::in(['name', 'registration_number', 'status', 'certificate_expires_at', 'created_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $sort = $filters['sort'] ?? 'name';
        $direction = $filters['direction'] ?? 'asc';

        $assessors = $this->scope->assessors($request->user())
            ->with(['user', 'mitra', 'tuk'])
            ->withCount(['qualifications', 'assessorSchemes', 'documents'])
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['mitra_id'] ?? null, fn ($query, $mitraId) => $query->where('mitra_id', $mitraId))
            ->when($filters['tuk_id'] ?? null, fn ($query, $tukId) => $query->where('tuk_id', $tukId))
            ->orderBy($sort, $direction)
            ->paginate(15)
            ->withQueryString();

        return view('assessors.index', [
            'assessors' => $assessors,
            'filters' => $filters,
            'statuses' => AssessorStatus::options(),
            'mitraOptions' => $this->scope->mitras($request->user())->orderBy('name')->get(['id', 'name', 'code']),
            'tukOptions' => $this->scope->tuks($request->user())->orderBy('name')->get(['id', 'name', 'code']),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Assessor::class);

        return view('assessors.create', $this->formData($request));
    }

    public function store(StoreAssessorRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $assessor = $this->assessors->create($request->validated(), $actor, $request);

        return redirect()->route('assessors.show', $assessor)
            ->with('success', 'Data asesor berhasil dibuat. Lengkapi kualifikasi, kewenangan skema, dan dokumen.');
    }

    public function show(Assessor $assessor): View
    {
        Gate::authorize('view', $assessor);

        $assessor->load(['user', 'mitra', 'tuk']);

        return view('assessors.show', [
            'assessor' => $assessor,
            'qualifications' => $assessor->qualifications()->orderByDesc('issued_at')->orderBy('name')->get(),
            'schemeAuthorizations' => $assessor->assessorSchemes()->with('scheme')->orderByDesc('assigned_at')->get(),
            'documents' => $assessor->documents()->with('uploader')->latest()->get(),
            'activities' => $assessor->auditLogs()->latest('created_at')->limit(10)->get(),
            'allowedTransitions' => $assessor->status->allowedTransitions(),
        ]);
    }

    public function edit(Request $request, Assessor $assessor): View
    {
        Gate::authorize('update', $assessor);

        return view('assessors.edit', array_merge($this->formData($request), ['assessor' => $assessor]));
    }

    public function update(UpdateAssessorRequest $request, Assessor $assessor): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $this->assessors->update($assessor, $request->validated(), $actor, $request);

        return redirect()->route('assessors.show', $assessor)
            ->with('success', 'Data asesor berhasil diperbarui.');
    }

    public function updateStatus(ChangeAssessorStatusRequest $request, Assessor $assessor): RedirectResponse
    {
        $target = AssessorStatus::from($request->validated('status'));

        Gate::authorize('transition', [$assessor, $target]);

        /** @var User $actor */
        $actor = $request->user();

        $this->assessors->changeStatus($assessor, $target, $request->validated('reason'), $actor, $request);

        return back()->with('success', "Status asesor berhasil diubah menjadi {$target->label()}.");
    }

    public function activity(Assessor $assessor): View
    {
        Gate::authorize('view', $assessor);

        return view('assessors.activity', [
            'assessor' => $assessor,
            'activities' => $assessor->auditLogs()->latest('created_at')->paginate(25),
        ]);
    }

    public function destroy(Request $request, Assessor $assessor): RedirectResponse
    {
        Gate::authorize('delete', $assessor);

        /** @var User $actor */
        $actor = $request->user();
        $name = $assessor->name;

        $this->assessors->archive($assessor, $actor, $request);

        return redirect()->route('assessors.index')
            ->with('success', "Asesor {$name} berhasil diarsipkan (soft delete).");
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Request $request): array
    {
        $currentUserId = $request->routeIs('assessors.edit')
            ? $request->route('assessor')?->user_id
            : null;

        $userOptions = User::query()
            ->with('roles')
            ->where(function ($query) use ($currentUserId): void {
                $query->whereDoesntHave('assessor');

                if ($currentUserId) {
                    $query->orWhereKey($currentUserId);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'username']);

        return [
            'userOptions' => $userOptions,
            'mitraOptions' => $this->scope->mitras($request->user())->orderBy('name')->get(['id', 'name', 'code']),
            'tukOptions' => $this->scope->tuks($request->user())->with('mitra:id,name,code')->orderBy('name')->get(['id', 'name', 'code', 'mitra_id']),
            'statuses' => AssessorStatus::options(),
        ];
    }
}
