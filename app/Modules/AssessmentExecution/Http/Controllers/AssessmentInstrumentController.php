<?php

namespace App\Modules\AssessmentExecution\Http\Controllers;

use App\Enums\AssessmentInstrumentStatus;
use App\Enums\AssessmentInstrumentType;
use App\Enums\AssessmentResponseType;
use App\Models\User;
use App\Modules\AssessmentExecution\Http\Requests\StoreAssessmentInstrumentRequest;
use App\Modules\AssessmentExecution\Http\Requests\UpdateAssessmentInstrumentRequest;
use App\Modules\AssessmentExecution\Services\AssessmentInstrumentService;
use App\Modules\SchemeManagement\Models\AssessmentInstrument;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\SchemeManagement\Models\SchemeVersion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssessmentInstrumentController extends Controller
{
    public function __construct(private readonly AssessmentInstrumentService $instruments) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('assessment-instrument.view'), 403);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'scheme_id' => ['nullable', 'integer', 'exists:schemes,id'],
            'instrument_type' => ['nullable', Rule::in(AssessmentInstrumentType::values())],
            'status' => ['nullable', Rule::in(AssessmentInstrumentStatus::values())],
        ]);

        $instruments = AssessmentInstrument::query()
            ->with(['scheme:id,name,code', 'schemeVersion:id,version', 'creator:id,name'])
            ->withCount('sections')
            ->when($filters['search'] ?? null, fn ($q, $term) => $q->where(function ($inner) use ($term): void {
                $inner->where('code', 'like', '%'.$term.'%')->orWhere('title', 'like', '%'.$term.'%');
            }))
            ->when($filters['scheme_id'] ?? null, fn ($q, $value) => $q->where('scheme_id', $value))
            ->when($filters['instrument_type'] ?? null, fn ($q, $value) => $q->where('instrument_type', $value))
            ->when($filters['status'] ?? null, fn ($q, $value) => $q->where('status', $value))
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        return view('assessment-executions.instruments.index', [
            'instruments' => $instruments,
            'filters' => $filters,
            'schemes' => Scheme::query()->orderBy('name')->get(['id', 'name', 'code']),
            'types' => AssessmentInstrumentType::options(),
            'statuses' => AssessmentInstrumentStatus::options(),
            'canManage' => $request->user()->can('assessment-instrument.manage'),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('manageInstrument', AssessmentInstrument::class);

        return view('assessment-executions.instruments.form', [
            'instrument' => new AssessmentInstrument(['version' => '1.0', 'status' => AssessmentInstrumentStatus::Draft]),
            'schemes' => Scheme::query()->orderBy('name')->get(['id', 'name', 'code']),
            'schemeVersions' => SchemeVersion::query()->orderBy('version')->get(['id', 'scheme_id', 'version']),
            'types' => AssessmentInstrumentType::options(),
            'statuses' => AssessmentInstrumentStatus::options(),
            'responseTypes' => AssessmentResponseType::options(),
            'action' => route('assessment-instruments.store'),
            'method' => 'POST',
        ]);
    }

    public function store(StoreAssessmentInstrumentRequest $request): RedirectResponse
    {
        Gate::authorize('manageInstrument', AssessmentInstrument::class);

        /** @var User $actor */
        $actor = $request->user();
        $instrument = $this->instruments->create($request->validated(), $actor, $request);

        return redirect()->route('assessment-instruments.show', $instrument)
            ->with('success', 'Instrumen asesmen berhasil dibuat.');
    }

    public function show(Request $request, AssessmentInstrument $instrument): View
    {
        abort_unless($request->user()->can('assessment-instrument.view'), 403);

        $instrument->load(['scheme', 'schemeVersion', 'sections.items.unit', 'sections.items.element', 'sections.items.performanceCriterion']);

        return view('assessment-executions.instruments.show', [
            'instrument' => $instrument,
            'canManage' => $request->user()->can('assessment-instrument.manage'),
        ]);
    }

    public function edit(Request $request, AssessmentInstrument $instrument): View
    {
        Gate::authorize('manageInstrument', AssessmentInstrument::class);

        $instrument->load('sections.items');

        return view('assessment-executions.instruments.form', [
            'instrument' => $instrument,
            'schemes' => Scheme::query()->orderBy('name')->get(['id', 'name', 'code']),
            'schemeVersions' => SchemeVersion::query()->orderBy('version')->get(['id', 'scheme_id', 'version']),
            'types' => AssessmentInstrumentType::options(),
            'statuses' => AssessmentInstrumentStatus::options(),
            'responseTypes' => AssessmentResponseType::options(),
            'action' => route('assessment-instruments.update', $instrument),
            'method' => 'PUT',
        ]);
    }

    public function update(UpdateAssessmentInstrumentRequest $request, AssessmentInstrument $instrument): RedirectResponse
    {
        Gate::authorize('manageInstrument', AssessmentInstrument::class);

        /** @var User $actor */
        $actor = $request->user();
        $this->instruments->update($instrument, $request->validated(), $actor, $request);

        return redirect()->route('assessment-instruments.show', $instrument)
            ->with('success', 'Instrumen asesmen diperbarui.');
    }

    public function archive(Request $request, AssessmentInstrument $instrument): RedirectResponse
    {
        Gate::authorize('manageInstrument', AssessmentInstrument::class);

        /** @var User $actor */
        $actor = $request->user();
        $this->instruments->archive($instrument, $actor, $request);

        return redirect()->route('assessment-instruments.index')
            ->with('success', 'Instrumen asesmen diarsipkan.');
    }
}
