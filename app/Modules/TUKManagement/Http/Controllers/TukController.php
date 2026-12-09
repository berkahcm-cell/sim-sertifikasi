<?php

namespace App\Modules\TUKManagement\Http\Controllers;

use App\Enums\TukStatus;
use App\Models\User;
use App\Modules\TUKManagement\Http\Requests\ChangeTukStatusRequest;
use App\Modules\TUKManagement\Http\Requests\StoreTukRequest;
use App\Modules\TUKManagement\Http\Requests\UpdateTukRequest;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\TUKManagement\Services\TukManagementService;
use App\Support\Rbac\DataScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TukController extends Controller
{
    public function __construct(
        private readonly TukManagementService $tuks,
        private readonly DataScope $scope,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Tuk::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(TukStatus::values())],
            'mitra_id' => ['nullable', 'integer', 'exists:mitras,id'],
            'type' => ['nullable', Rule::in(array_keys(config('sim_serti.tuk_types', [])))],
            'sort' => ['nullable', Rule::in(['name', 'code', 'status', 'valid_until', 'created_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $sort = $filters['sort'] ?? 'name';
        $direction = $filters['direction'] ?? 'asc';

        $tuks = $this->scope->tuks($request->user())
            ->with(['mitra'])
            ->withCount(['facilityItems', 'documents', 'assessmentSchedules'])
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['mitra_id'] ?? null, fn ($query, $mitraId) => $query->where('mitra_id', $mitraId))
            ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->orderBy($sort, $direction)
            ->paginate(15)
            ->withQueryString();

        return view('tuks.index', [
            'tuks' => $tuks,
            'filters' => $filters,
            'statuses' => TukStatus::options(),
            'types' => config('sim_serti.tuk_types', []),
            'mitraOptions' => $this->scope->mitras($request->user())
                ->orderBy('name')
                ->get(['id', 'name', 'code']),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Tuk::class);

        return view('tuks.create', $this->formData($request));
    }

    public function store(StoreTukRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $tuk = $this->tuks->create($request->validated(), $actor, $request);

        return redirect()->route('tuks.show', $tuk)
            ->with('success', 'TUK berhasil dibuat sebagai draft. Lengkapi data lalu ajukan verifikasi.');
    }

    public function show(Tuk $tuk): View
    {
        Gate::authorize('view', $tuk);

        $tuk->load(['mitra', 'verifier', 'facilityItems', 'documents.uploader']);

        $scheduleQuery = $tuk->assessmentSchedules();

        return view('tuks.show', [
            'tuk' => $tuk,
            'facilities' => $tuk->facilityItems()->orderBy('category')->orderBy('name')->get(),
            'documents' => $tuk->documents()->with('uploader')->latest()->get(),
            'schedules' => (clone $scheduleQuery)->with('scheme')->latest('assessment_date')->limit(5)->get(),
            'scheduleCount' => (clone $scheduleQuery)->count(),
            'registrationCount' => $tuk->registrations()->count(),
            'activities' => $tuk->auditLogs()->latest('created_at')->limit(10)->get(),
            'allowedTransitions' => $tuk->status->allowedTransitions(),
        ]);
    }

    public function edit(Request $request, Tuk $tuk): View
    {
        Gate::authorize('update', $tuk);

        return view('tuks.edit', array_merge($this->formData($request), ['tuk' => $tuk]));
    }

    public function update(UpdateTukRequest $request, Tuk $tuk): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $this->tuks->update($tuk, $request->validated(), $actor, $request);

        return redirect()->route('tuks.show', $tuk)
            ->with('success', 'Data TUK berhasil diperbarui.');
    }

    public function updateStatus(ChangeTukStatusRequest $request, Tuk $tuk): RedirectResponse
    {
        $target = TukStatus::from($request->validated('status'));

        Gate::authorize('transition', [$tuk, $target]);

        /** @var User $actor */
        $actor = $request->user();

        $this->tuks->changeStatus($tuk, $target, $request->validated('reason'), $actor, $request);

        return back()->with('success', "Status TUK berhasil diubah menjadi {$target->label()}.");
    }

    public function activity(Tuk $tuk): View
    {
        Gate::authorize('view', $tuk);

        return view('tuks.activity', [
            'tuk' => $tuk,
            'activities' => $tuk->auditLogs()->latest('created_at')->paginate(25),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Request $request): array
    {
        $query = $this->scope->mitras($request->user())->orderBy('name');

        if (! $request->routeIs('tuks.edit')) {
            $query->doesntHave('tuk');
        }

        return [
            'types' => config('sim_serti.tuk_types', []),
            'mitraOptions' => $query->get(['id', 'name', 'code']),
        ];
    }
}
