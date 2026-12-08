<?php

namespace App\Modules\PartnerManagement\Http\Controllers;

use App\Enums\MitraStatus;
use App\Models\User;
use App\Modules\Certification\Models\Certificate;
use App\Modules\PartnerManagement\Http\Requests\ChangeMitraStatusRequest;
use App\Modules\PartnerManagement\Http\Requests\StoreMitraRequest;
use App\Modules\PartnerManagement\Http\Requests\UpdateMitraRequest;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\PartnerManagement\Services\MitraManagementService;
use App\Support\Rbac\DataScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MitraController extends Controller
{
    public function __construct(
        private readonly MitraManagementService $mitras,
        private readonly DataScope $scope,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Mitra::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(MitraStatus::values())],
            'institution_type' => ['nullable', Rule::in(array_keys(config('sim_serti.mitra_institution_types', [])))],
            'sort' => ['nullable', Rule::in(['name', 'code', 'status', 'cooperation_ended_at', 'created_at'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);

        $sort = $filters['sort'] ?? 'name';
        $direction = $filters['direction'] ?? 'asc';

        $mitras = $this->scope->mitras($request->user())
            ->with(['tuk'])
            ->withCount(['registrations', 'users', 'documents'])
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['institution_type'] ?? null, fn ($query, $type) => $query->where('institution_type', $type))
            ->orderBy($sort, $direction)
            ->paginate(15)
            ->withQueryString();

        return view('mitras.index', [
            'mitras' => $mitras,
            'filters' => $filters,
            'statuses' => MitraStatus::options(),
            'institutionTypes' => config('sim_serti.mitra_institution_types', []),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Mitra::class);

        return view('mitras.create', $this->formData());
    }

    public function store(StoreMitraRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $mitra = $this->mitras->create($request->validated(), $actor, $request);

        return redirect()->route('mitras.show', $mitra)
            ->with('success', 'Mitra berhasil dibuat sebagai draft. Lengkapi data lalu ajukan verifikasi.');
    }

    public function show(Mitra $mitra): View
    {
        Gate::authorize('view', $mitra);

        $mitra->load(['tuk', 'documents.uploader', 'adminUsers']);

        $registrationQuery = $mitra->registrations();

        return view('mitras.show', [
            'mitra' => $mitra,
            'registrationCount' => (clone $registrationQuery)->count(),
            'participantCount' => (clone $registrationQuery)->distinct('applicant_id')->count('applicant_id'),
            'certificateCount' => Certificate::query()
                ->whereHas('registration', fn ($query) => $query->where('mitra_id', $mitra->getKey()))
                ->count(),
            'documents' => $mitra->documents()->with('uploader')->latest()->get(),
            'adminUsers' => $mitra->adminUsers()->orderBy('name')->get(),
            'activities' => $mitra->auditLogs()->latest('created_at')->limit(10)->get(),
            'allowedTransitions' => $mitra->status->allowedTransitions(),
        ]);
    }

    public function edit(Mitra $mitra): View
    {
        Gate::authorize('update', $mitra);

        return view('mitras.edit', array_merge($this->formData(), ['mitra' => $mitra]));
    }

    public function update(UpdateMitraRequest $request, Mitra $mitra): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $this->mitras->update($mitra, $request->validated(), $actor, $request);

        return redirect()->route('mitras.show', $mitra)
            ->with('success', 'Data mitra berhasil diperbarui.');
    }

    public function updateStatus(ChangeMitraStatusRequest $request, Mitra $mitra): RedirectResponse
    {
        $target = MitraStatus::from($request->validated('status'));

        Gate::authorize('transition', [$mitra, $target]);

        /** @var User $actor */
        $actor = $request->user();

        $this->mitras->changeStatus($mitra, $target, $request->validated('reason'), $actor, $request);

        return back()->with('success', "Status mitra berhasil diubah menjadi {$target->label()}.");
    }

    public function activity(Mitra $mitra): View
    {
        Gate::authorize('view', $mitra);

        return view('mitras.activity', [
            'mitra' => $mitra,
            'activities' => $mitra->auditLogs()->latest('created_at')->paginate(25),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        return [
            'institutionTypes' => config('sim_serti.mitra_institution_types', []),
        ];
    }
}
