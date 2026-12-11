<?php

namespace App\Modules\SchemeManagement\Http\Controllers;

use App\Models\User;
use App\Modules\SchemeManagement\Http\Requests\StorePerformanceCriterionRequest;
use App\Modules\SchemeManagement\Http\Requests\UpdatePerformanceCriterionRequest;
use App\Modules\SchemeManagement\Models\CompetencyElement;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\PerformanceCriterion;
use App\Modules\SchemeManagement\Services\CompetencyUnitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;

class PerformanceCriterionController extends Controller
{
    public function __construct(
        private readonly CompetencyUnitService $units,
    ) {}

    public function store(
        StorePerformanceCriterionRequest $request,
        CompetencyUnit $unit,
        CompetencyElement $element,
    ): RedirectResponse {
        $this->ensureElementBelongsToUnit($unit, $element);

        Gate::authorize('manageCriteria', $unit);

        /** @var User $actor */
        $actor = $request->user();

        $this->units->createCriterion($element, $request->validated(), $actor, $request);

        return redirect()->route('competency-units.show', $unit)
            ->with('success', 'Kriteria Unjuk Kerja berhasil ditambahkan.');
    }

    public function update(
        UpdatePerformanceCriterionRequest $request,
        CompetencyUnit $unit,
        CompetencyElement $element,
        PerformanceCriterion $criterion,
    ): RedirectResponse {
        $this->ensureElementBelongsToUnit($unit, $element);
        abort_unless((int) $criterion->competency_element_id === (int) $element->getKey(), 404);

        Gate::authorize('manageCriteria', $unit);

        /** @var User $actor */
        $actor = $request->user();

        $this->units->updateCriterion($criterion, $request->validated(), $actor, $request);

        return redirect()->route('competency-units.show', $unit)
            ->with('success', 'Kriteria Unjuk Kerja berhasil diperbarui.');
    }

    public function destroy(
        CompetencyUnit $unit,
        CompetencyElement $element,
        PerformanceCriterion $criterion,
    ): RedirectResponse {
        $this->ensureElementBelongsToUnit($unit, $element);
        abort_unless((int) $criterion->competency_element_id === (int) $element->getKey(), 404);

        Gate::authorize('manageCriteria', $unit);

        /** @var User $actor */
        $actor = request()->user();

        $this->units->archiveCriterion($criterion, $actor, request());

        return redirect()->route('competency-units.show', $unit)
            ->with('success', 'Kriteria Unjuk Kerja berhasil diarsipkan.');
    }

    private function ensureElementBelongsToUnit(CompetencyUnit $unit, CompetencyElement $element): void
    {
        abort_unless((int) $element->competency_unit_id === (int) $unit->getKey(), 404);
    }
}
