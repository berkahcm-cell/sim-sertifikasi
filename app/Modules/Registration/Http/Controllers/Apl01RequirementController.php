<?php

namespace App\Modules\Registration\Http\Controllers;

use App\Models\User;
use App\Modules\Registration\Http\Requests\StoreApl01RequirementRequest;
use App\Modules\Registration\Http\Requests\UpdateApl01RequirementRequest;
use App\Modules\Registration\Models\Apl01Requirement;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class Apl01RequirementController extends Controller
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Apl01Requirement::class);

        $filters = $request->validate([
            'scheme_id' => ['nullable', 'integer', 'exists:schemes,id'],
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $requirements = Apl01Requirement::query()
            ->with('scheme:id,name,code')
            ->when($filters['scheme_id'] ?? null, fn ($query, $id) => $query->where('scheme_id', $id))
            ->when($filters['search'] ?? null, fn ($query, $term) => $query->where(function ($q) use ($term): void {
                $q->where('name', 'ilike', "%{$term}%")->orWhere('code', 'ilike', "%{$term}%");
            }))
            ->orderBy('scheme_id')
            ->orderBy('sequence_number')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('apl01.admin.requirements', [
            'requirements' => $requirements,
            'filters' => $filters,
            'schemes' => Scheme::query()->orderBy('name')->get(['id', 'name', 'code']),
        ]);
    }

    public function store(StoreApl01RequirementRequest $request): RedirectResponse
    {
        Gate::authorize('create', Apl01Requirement::class);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();
        $data['is_required'] = $request->boolean('is_required');
        $data['is_active'] = $request->boolean('is_active', true);
        $data['sequence_number'] = $data['sequence_number'] ?? 0;

        $requirement = Apl01Requirement::create($data);

        $this->audit->record(
            $actor,
            'apl01.requirement_created',
            $requirement,
            null,
            ['code' => $requirement->code, 'scheme_id' => $requirement->scheme_id, 'name' => $requirement->name],
            "Persyaratan APL-01 {$requirement->name} ditambahkan.",
            $request,
        );

        return redirect()->route('apl01.requirements.index', ['scheme_id' => $requirement->scheme_id])
            ->with('success', 'Persyaratan APL-01 berhasil ditambahkan.');
    }

    public function update(UpdateApl01RequirementRequest $request, Apl01Requirement $requirement): RedirectResponse
    {
        Gate::authorize('update', $requirement);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();
        $data['is_required'] = $request->boolean('is_required');
        $data['is_active'] = $request->boolean('is_active');
        $data['sequence_number'] = $data['sequence_number'] ?? 0;

        $old = ['code' => $requirement->code, 'name' => $requirement->name, 'is_active' => $requirement->is_active];
        $requirement->update($data);

        $this->audit->record(
            $actor,
            'apl01.requirement_updated',
            $requirement,
            $old,
            ['code' => $requirement->code, 'name' => $requirement->name, 'is_active' => $requirement->is_active],
            "Persyaratan APL-01 {$requirement->name} diperbarui.",
            $request,
        );

        return redirect()->route('apl01.requirements.index', ['scheme_id' => $requirement->scheme_id])
            ->with('success', 'Persyaratan APL-01 berhasil diperbarui.');
    }

    public function destroy(Request $request, Apl01Requirement $requirement): RedirectResponse
    {
        Gate::authorize('delete', $requirement);

        /** @var User $actor */
        $actor = $request->user();
        $schemeId = $requirement->scheme_id;
        $snapshot = ['code' => $requirement->code, 'name' => $requirement->name];

        $requirement->delete();

        $this->audit->record(
            $actor,
            'apl01.requirement_deleted',
            $requirement,
            $snapshot,
            null,
            "Persyaratan APL-01 {$snapshot['name']} dihapus.",
            $request,
        );

        return redirect()->route('apl01.requirements.index', ['scheme_id' => $schemeId])
            ->with('success', 'Persyaratan APL-01 berhasil dihapus.');
    }
}
