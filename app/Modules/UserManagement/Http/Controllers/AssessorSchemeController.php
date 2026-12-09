<?php

namespace App\Modules\UserManagement\Http\Controllers;

use App\Models\User;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\UserManagement\Http\Requests\StoreAssessorSchemeRequest;
use App\Modules\UserManagement\Http\Requests\UpdateAssessorSchemeRequest;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Models\AssessorScheme;
use App\Modules\UserManagement\Services\AssessorManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AssessorSchemeController extends Controller
{
    public function __construct(
        private readonly AssessorManagementService $assessors,
    ) {}

    public function index(Request $request, Assessor $assessor): View
    {
        Gate::authorize('view', $assessor);

        return view('assessors.schemes', [
            'assessor' => $assessor,
            'authorizations' => $assessor->assessorSchemes()->with('scheme')->orderByDesc('assigned_at')->get(),
            'schemeOptions' => Scheme::query()
                ->orderBy('name')
                ->get(['id', 'code', 'name', 'is_active']),
            'canManage' => $request->user()?->can('manageSchemes', $assessor) ?? false,
        ]);
    }

    public function store(StoreAssessorSchemeRequest $request, Assessor $assessor): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $authorization = $this->assessors->authorizeScheme($assessor, $request->validated(), $actor, $request);

        return redirect()->route('assessors.schemes.index', $assessor)
            ->with('success', "Kewenangan skema {$authorization->scheme?->name} berhasil diberikan.");
    }

    public function update(UpdateAssessorSchemeRequest $request, Assessor $assessor, int $scheme): RedirectResponse
    {
        $target = $this->resolveAuthorization($assessor, $scheme);

        /** @var User $actor */
        $actor = $request->user();

        $this->assessors->updateScheme($assessor, $target, $request->validated(), $actor, $request);

        return redirect()->route('assessors.schemes.index', $assessor)
            ->with('success', 'Kewenangan skema berhasil diperbarui.');
    }

    /**
     * Kewenangan skema tidak dihapus fisik. Aksi ini menonaktifkan
     * kewenangan agar riwayat penugasan historis tetap dapat ditelusuri.
     */
    public function destroy(Request $request, Assessor $assessor, int $scheme): RedirectResponse
    {
        Gate::authorize('manageSchemes', $assessor);

        $target = $this->resolveAuthorization($assessor, $scheme);

        /** @var User $actor */
        $actor = $request->user();

        $this->assessors->deactivateScheme($assessor, $target, $actor, $request);

        return redirect()->route('assessors.schemes.index', $assessor)
            ->with('success', 'Kewenangan skema berhasil dinonaktifkan.');
    }

    private function resolveAuthorization(Assessor $assessor, int $authorizationId): AssessorScheme
    {
        return $assessor->assessorSchemes()->whereKey($authorizationId)->firstOrFail();
    }
}
