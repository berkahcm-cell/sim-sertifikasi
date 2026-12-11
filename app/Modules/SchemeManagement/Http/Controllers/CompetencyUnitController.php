<?php

namespace App\Modules\SchemeManagement\Http\Controllers;

use App\Enums\CompetencyUnitStatus;
use App\Models\User;
use App\Modules\SchemeManagement\Http\Requests\ChangeCompetencyUnitStatusRequest;
use App\Modules\SchemeManagement\Http\Requests\StoreCompetencyUnitRequest;
use App\Modules\SchemeManagement\Http\Requests\UpdateCompetencyUnitRequest;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\SchemeManagement\Services\CompetencyUnitService;
use App\Support\Rbac\DataScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CompetencyUnitController extends Controller
{
    public function __construct(
        private readonly CompetencyUnitService $units,
        private readonly DataScope $scope,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', CompetencyUnit::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(CompetencyUnitStatus::values())],
            'scheme_id' => ['nullable', 'integer'],
        ]);

        $units = $this->scope->competencyUnits($request->user())
            ->with('scheme')
            ->withCount('elements')
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['scheme_id'] ?? null, fn ($query, $schemeId) => $query->where('scheme_id', $schemeId))
            ->orderBy('scheme_id')
            ->orderBy('sort_order')
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        return view('competency-units.index', [
            'units' => $units,
            'filters' => $filters,
            'statuses' => CompetencyUnitStatus::options(),
            'schemes' => $this->schemeOptions($request->user()),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', CompetencyUnit::class);

        return view('competency-units.create', $this->formData($request->user()));
    }

    public function store(StoreCompetencyUnitRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $unit = $this->units->createUnit($request->validated(), $actor, $request);

        return redirect()->route('competency-units.show', $unit)
            ->with('success', 'Unit kompetensi berhasil dibuat. Lengkapi elemen dan KUK pada halaman detail.');
    }

    public function show(Request $request, CompetencyUnit $unit): View
    {
        Gate::authorize('view', $unit);

        $unit->load([
            'scheme',
            'creator',
            'updater',
            'elements' => fn ($query) => $query->with(['performanceCriteria']),
        ]);

        $activities = $unit->auditLogs()
            ->latest('created_at')
            ->limit(10)
            ->get();

        return view('competency-units.show', [
            'unit' => $unit,
            'activities' => $activities,
            'canManageElements' => $request->user()->can('manageElements', $unit),
            'canManageCriteria' => $request->user()->can('manageCriteria', $unit),
            'canEdit' => $request->user()->can('update', $unit),
            'canDelete' => $request->user()->can('delete', $unit),
            'statuses' => CompetencyUnitStatus::options(),
        ]);
    }

    public function edit(Request $request, CompetencyUnit $unit): View
    {
        Gate::authorize('update', $unit);

        return view('competency-units.edit', array_merge($this->formData($request->user()), ['unit' => $unit]));
    }

    public function update(UpdateCompetencyUnitRequest $request, CompetencyUnit $unit): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $this->units->updateUnit($unit, $request->validated(), $actor, $request);

        return redirect()->route('competency-units.show', $unit)
            ->with('success', 'Data unit kompetensi berhasil diperbarui.');
    }

    public function updateStatus(ChangeCompetencyUnitStatusRequest $request, CompetencyUnit $unit): RedirectResponse
    {
        $status = CompetencyUnitStatus::from($request->validated('status'));

        Gate::authorize('changeStatus', $unit);

        /** @var User $actor */
        $actor = $request->user();

        $this->units->changeStatus($unit, $status, $actor, $request);

        return back()->with('success', "Status unit kompetensi diubah menjadi {$status->label()}.");
    }

    public function destroy(Request $request, CompetencyUnit $unit): RedirectResponse
    {
        Gate::authorize('delete', $unit);

        /** @var User $actor */
        $actor = $request->user();
        $code = $unit->code;

        $this->units->archiveUnit($unit, $actor, $request);

        return redirect()->route('competency-units.index')
            ->with('success', "Unit kompetensi {$code} berhasil diarsipkan.");
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(User $user): array
    {
        return [
            'schemes' => $this->schemeOptions($user),
            'statuses' => CompetencyUnitStatus::options(),
        ];
    }

    /**
     * Daftar skema pada form selalu mengikuti DataScope agar Asesor/Asesi
     * tidak dapat memilih skema di luar kewenangannya.
     *
     * @return Collection<int, Scheme>
     */
    private function schemeOptions(User $user)
    {
        return $this->scope->schemes($user)
            ->orderBy('name')
            ->get(['id', 'code', 'name']);
    }
}
