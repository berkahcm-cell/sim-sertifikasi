<?php

namespace App\Modules\Payments\Http\Controllers\Admin;

use App\Enums\CertificationFeeStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Payments\Models\CertificationFee;
use App\Modules\Payments\Services\CertificationFeeService;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Support\Rbac\DataScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Tarif sertifikasi per skema dengan override Mitra opsional (Sprint 21).
 *
 * Tarif yang telah dipakai invoice bersifat immutable; perubahan dilakukan
 * dengan menonaktifkan tarif lama lalu membuat tarif baru.
 */
class CertificationFeeController extends Controller
{
    public function __construct(
        private readonly CertificationFeeService $fees,
        private readonly DataScope $scope,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', CertificationFee::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(CertificationFeeStatus::values())],
            'scheme_id' => ['nullable', 'integer', 'exists:schemes,id'],
            'mitra_id' => ['nullable', 'integer', 'exists:mitras,id'],
        ]);

        $fees = $this->scope->certificationFees($request->user())
            ->with(['scheme:id,name,code', 'mitra:id,name'])
            ->when($filters['search'] ?? null, fn ($query, string $term) => $query->where('fee_name', 'ilike', '%'.$term.'%'))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['scheme_id'] ?? null, fn ($query, $value) => $query->where('scheme_id', (int) $value))
            ->when($filters['mitra_id'] ?? null, fn ($query, $value) => $query->where('mitra_id', (int) $value))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('payments.fees.index', [
            'fees' => $fees,
            'filters' => $filters,
            'statuses' => CertificationFeeStatus::options(),
            'schemes' => Scheme::query()->orderBy('name')->get(['id', 'name', 'code']),
            'mitras' => Mitra::query()->orderBy('name')->get(['id', 'name']),
            'can' => [
                'create' => Gate::allows('create', CertificationFee::class),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', CertificationFee::class);

        $schemes = Scheme::query()->orderBy('name')->get(['id', 'name', 'code']);
        $mitras = Mitra::query()->orderBy('name')->get(['id', 'name']);

        return view('payments.fees.create', [
            'schemes' => $schemes,
            'mitras' => $mitras,
            'selectedSchemeId' => $request->integer('scheme_id') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', CertificationFee::class);

        $data = $this->validated($request);

        /** @var User $actor */
        $actor = $request->user();
        $fee = $this->fees->create($data, $actor, $request);

        return redirect()
            ->route('admin.certification-fees.index')
            ->with('success', 'Tarif sertifikasi '.$fee->fee_name.' berhasil ditambahkan.');
    }

    public function edit(Request $request, CertificationFee $certificationFee): View
    {
        Gate::authorize('update', $certificationFee);
        Gate::authorize('view', $certificationFee);

        return view('payments.fees.edit', [
            'fee' => $certificationFee->load(['scheme:id,name,code', 'mitra:id,name']),
            'schemes' => Scheme::query()->orderBy('name')->get(['id', 'name', 'code']),
            'mitras' => Mitra::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, CertificationFee $certificationFee): RedirectResponse
    {
        Gate::authorize('update', $certificationFee);

        $data = $this->validated($request, $certificationFee);

        /** @var User $actor */
        $actor = $request->user();
        $this->fees->update($certificationFee, $data, $actor, $request);

        return redirect()
            ->route('admin.certification-fees.index')
            ->with('success', 'Tarif sertifikasi berhasil diperbarui.');
    }

    public function deactivate(Request $request, CertificationFee $certificationFee): RedirectResponse
    {
        Gate::authorize('deactivate', $certificationFee);

        /** @var User $actor */
        $actor = $request->user();
        $this->fees->setStatus($certificationFee, CertificationFeeStatus::Inactive, $actor, $request);

        return back()->with('success', 'Tarif sertifikasi dinonaktifkan.');
    }

    public function activate(Request $request, CertificationFee $certificationFee): RedirectResponse
    {
        Gate::authorize('deactivate', $certificationFee);

        /** @var User $actor */
        $actor = $request->user();
        $this->fees->setStatus($certificationFee, CertificationFeeStatus::Active, $actor, $request);

        return back()->with('success', 'Tarif sertifikasi diaktifkan.');
    }

    public function destroy(Request $request, CertificationFee $certificationFee): RedirectResponse
    {
        Gate::authorize('delete', $certificationFee);

        /** @var User $actor */
        $actor = $request->user();
        $this->fees->delete($certificationFee, $actor, $request);

        return redirect()
            ->route('admin.certification-fees.index')
            ->with('success', 'Tarif sertifikasi dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?CertificationFee $existing = null): array
    {
        $actor = $request->user();
        $isMitra = $actor instanceof User && $actor->hasRole(UserRole::AdminMitra->value);

        return $request->validate([
            'scheme_id' => ['required', 'integer', 'exists:schemes,id'],
            'mitra_id' => [$isMitra ? 'nullable' : 'nullable', 'integer', 'exists:mitras,id'],
            'fee_name' => ['required', 'string', 'max:150'],
            'fee_description' => ['nullable', 'string', 'max:2000'],
            'amount' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'currency' => ['nullable', 'string', 'size:3'],
            'effective_from' => ['required', 'date'],
            'effective_until' => ['nullable', 'date', 'after_or_equal:effective_from'],
        ]);
    }
}
