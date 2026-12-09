<?php

namespace App\Modules\TUKManagement\Http\Controllers;

use App\Enums\TukFacilityStatus;
use App\Models\User;
use App\Modules\TUKManagement\Http\Requests\StoreTukFacilityRequest;
use App\Modules\TUKManagement\Http\Requests\UpdateTukFacilityRequest;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\TUKManagement\Models\TukFacility;
use App\Modules\TUKManagement\Services\TukManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TukFacilityController extends Controller
{
    public function __construct(
        private readonly TukManagementService $tuks,
    ) {}

    public function index(Request $request, Tuk $tuk): View
    {
        Gate::authorize('view', $tuk);

        return view('tuks.facilities', [
            'tuk' => $tuk,
            'facilities' => $tuk->facilityItems()->orderBy('category')->orderBy('name')->get(),
            'categories' => config('sim_serti.tuk_facility_categories', []),
            'conditions' => TukFacilityStatus::options(),
            'canManage' => $request->user()?->can('manageFacilities', $tuk) ?? false,
        ]);
    }

    public function store(StoreTukFacilityRequest $request, Tuk $tuk): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $facility = $this->tuks->createFacility($tuk, $request->validated(), $actor, $request);

        return redirect()->route('tuks.facilities.index', $tuk)
            ->with('success', "Fasilitas {$facility->name} berhasil ditambahkan.");
    }

    public function update(UpdateTukFacilityRequest $request, Tuk $tuk, int $facility): RedirectResponse
    {
        $target = $this->resolveFacility($tuk, $facility);

        /** @var User $actor */
        $actor = $request->user();

        $this->tuks->updateFacility($tuk, $target, $request->validated(), $actor, $request);

        return redirect()->route('tuks.facilities.index', $tuk)
            ->with('success', "Fasilitas {$target->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, Tuk $tuk, int $facility): RedirectResponse
    {
        Gate::authorize('manageFacilities', $tuk);

        $target = $this->resolveFacility($tuk, $facility);

        /** @var User $actor */
        $actor = $request->user();

        $this->tuks->deleteFacility($tuk, $target, $actor, $request);

        return redirect()->route('tuks.facilities.index', $tuk)
            ->with('success', "Fasilitas {$target->name} berhasil dihapus.");
    }

    private function resolveFacility(Tuk $tuk, int $facilityId): TukFacility
    {
        return $tuk->facilityItems()->whereKey($facilityId)->firstOrFail();
    }
}
