<?php

namespace App\Modules\SchemeManagement\Http\Controllers;

use App\Models\User;
use App\Modules\SchemeManagement\Http\Requests\StoreCompetencyElementRequest;
use App\Modules\SchemeManagement\Http\Requests\UpdateCompetencyElementRequest;
use App\Modules\SchemeManagement\Models\CompetencyElement;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Services\CompetencyUnitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;

class CompetencyElementController extends Controller
{
    public function __construct(
        private readonly CompetencyUnitService $units,
    ) {}

    public function store(StoreCompetencyElementRequest $request, CompetencyUnit $unit): RedirectResponse
    {
        Gate::authorize('manageElements', $unit);

        /** @var User $actor */
        $actor = $request->user();

        $this->units->createElement($unit, $request->validated(), $actor, $request);

        return redirect()->route('competency-units.show', $unit)
            ->with('success', 'Elemen kompetensi berhasil ditambahkan.');
    }

    public function update(
        UpdateCompetencyElementRequest $request,
        CompetencyUnit $unit,
        CompetencyElement $element,
    ): RedirectResponse {
        // Pastikan elemen benar-benar milik unit pada URL (pencegahan IDOR).
        abort_unless((int) $element->competency_unit_id === (int) $unit->getKey(), 404);

        Gate::authorize('manageElements', $unit);

        /** @var User $actor */
        $actor = $request->user();

        $this->units->updateElement($element, $request->validated(), $actor, $request);

        return redirect()->route('competency-units.show', $unit)
            ->with('success', 'Elemen kompetensi berhasil diperbarui.');
    }

    public function destroy(CompetencyUnit $unit, CompetencyElement $element): RedirectResponse
    {
        abort_unless((int) $element->competency_unit_id === (int) $unit->getKey(), 404);

        Gate::authorize('manageElements', $unit);

        /** @var User $actor */
        $actor = request()->user();

        $this->units->archiveElement($element, $actor, request());

        return redirect()->route('competency-units.show', $unit)
            ->with('success', 'Elemen kompetensi berhasil diarsipkan.');
    }
}
