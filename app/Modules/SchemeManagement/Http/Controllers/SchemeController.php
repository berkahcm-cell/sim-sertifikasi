<?php

namespace App\Modules\SchemeManagement\Http\Controllers;

use App\Enums\SchemeDocumentType;
use App\Enums\SchemeStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\SchemeManagement\Http\Requests\ChangeSchemeStatusRequest;
use App\Modules\SchemeManagement\Http\Requests\StoreSchemeRequest;
use App\Modules\SchemeManagement\Http\Requests\UpdateSchemeRequest;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\SchemeManagement\Services\SchemeManagementService;
use App\Support\Rbac\DataScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SchemeController extends Controller
{
    public function __construct(
        private readonly SchemeManagementService $schemes,
        private readonly DataScope $scope,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Scheme::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(SchemeStatus::values())],
            'type' => ['nullable', Rule::in(array_keys(config('sim_serti.scheme_types', [])))],
            'sort' => ['nullable', Rule::in(['code', 'name', 'status', 'effective_from', 'effective_until', 'created_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $sort = $filters['sort'] ?? 'name';
        $direction = $filters['direction'] ?? 'asc';

        $schemes = $this->scope->schemes($request->user())
            ->withCount(['documents', 'versions', 'registrations', 'assessmentSchedules', 'assessorSchemes', 'competencyUnits'])
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->orderBy($sort, $direction)
            ->paginate(15)
            ->withQueryString();

        return view('schemes.index', [
            'schemes' => $schemes,
            'filters' => $filters,
            'statuses' => SchemeStatus::options(),
            'types' => config('sim_serti.scheme_types', []),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Scheme::class);

        return view('schemes.create', $this->formData());
    }

    public function store(StoreSchemeRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $scheme = $this->schemes->create($request->validated(), $actor, $request);

        return redirect()->route('schemes.show', $scheme)
            ->with('success', 'Skema berhasil dibuat sebagai draft. Lengkapi data, dokumen, lalu ajukan verifikasi.');
    }

    public function show(Request $request, Scheme $scheme): View
    {
        Gate::authorize('view', $scheme);

        $scheme->load(['verifier']);

        $superadminBypass = $request->user()?->hasRole(UserRole::Superadmin->value) ?? false;

        return view('schemes.show', [
            'scheme' => $scheme,
            'versions' => $scheme->versions()->with('creator')->get(),
            'currentVersion' => $scheme->currentVersion()->first(),
            'documents' => $scheme->documents()->with('uploader')->latest()->get(),
            'assessorAuthorizations' => $scheme->assessorSchemes()->with('assessor')->orderByDesc('assigned_at')->get(),
            'competencyUnits' => $scheme->competencyUnits()->withCount('elements')->orderBy('sort_order')->orderBy('code')->get(),
            'activities' => $scheme->auditLogs()->latest('created_at')->limit(10)->get(),
            'allowedTransitions' => $scheme->status->allowedTransitions($superadminBypass),
            'documentTypes' => SchemeDocumentType::options(),
        ]);
    }

    public function edit(Scheme $scheme): View
    {
        Gate::authorize('update', $scheme);

        return view('schemes.edit', array_merge($this->formData(), ['scheme' => $scheme]));
    }

    public function update(UpdateSchemeRequest $request, Scheme $scheme): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $this->schemes->update($scheme, $request->validated(), $actor, $request);

        return redirect()->route('schemes.show', $scheme)
            ->with('success', 'Data skema berhasil diperbarui.');
    }

    public function updateStatus(ChangeSchemeStatusRequest $request, Scheme $scheme): RedirectResponse
    {
        $target = SchemeStatus::from($request->validated('status'));

        Gate::authorize('transition', [$scheme, $target]);

        /** @var User $actor */
        $actor = $request->user();

        $this->schemes->changeStatus($scheme, $target, $request->validated('reason'), $actor, $request);

        return back()->with('success', "Status skema berhasil diubah menjadi {$target->label()}.");
    }

    public function activity(Scheme $scheme): View
    {
        Gate::authorize('view', $scheme);

        return view('schemes.activity', [
            'scheme' => $scheme,
            'activities' => $scheme->auditLogs()->latest('created_at')->paginate(25),
        ]);
    }

    public function destroy(Request $request, Scheme $scheme): RedirectResponse
    {
        Gate::authorize('delete', $scheme);

        /** @var User $actor */
        $actor = $request->user();
        $name = $scheme->name;

        $this->schemes->archive($scheme, $actor, $request);

        return redirect()->route('schemes.index')
            ->with('success', "Skema {$name} berhasil diarsipkan (soft delete).");
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        return [
            'types' => config('sim_serti.scheme_types', []),
        ];
    }
}
