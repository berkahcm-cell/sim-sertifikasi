<?php

namespace App\Modules\AssessmentExecution\Http\Controllers;

use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\AssessmentExecution\Http\Requests\StoreAssessmentObservationRequest;
use App\Modules\AssessmentExecution\Http\Requests\UpdateAssessmentObservationRequest;
use App\Modules\AssessmentExecution\Models\AssessmentObservation;
use App\Modules\AssessmentExecution\Services\AssessmentObservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;

class AssessmentObservationController extends Controller
{
    public function __construct(private readonly AssessmentObservationService $observations) {}

    public function store(StoreAssessmentObservationRequest $request, Assessment $execution): RedirectResponse
    {
        Gate::authorize('createObservation', $execution);

        /** @var User $actor */
        $actor = $request->user();
        $this->observations->create($execution, $request->validated(), $actor, $request);

        return redirect()->route('assessment-executions.show', $execution)
            ->with('success', 'Catatan observasi ditambahkan.');
    }

    public function update(
        UpdateAssessmentObservationRequest $request,
        Assessment $execution,
        AssessmentObservation $observation,
    ): RedirectResponse {
        abort_unless((int) $observation->assessment_execution_id === (int) $execution->getKey(), 404);

        Gate::authorize('updateObservation', $execution);

        /** @var User $actor */
        $actor = $request->user();
        $this->observations->update($observation, $request->validated(), $actor, $request);

        return redirect()->route('assessment-executions.show', $execution)
            ->with('success', 'Catatan observasi diperbarui.');
    }

    public function destroy(Request $request, Assessment $execution, AssessmentObservation $observation): RedirectResponse
    {
        abort_unless((int) $observation->assessment_execution_id === (int) $execution->getKey(), 404);

        Gate::authorize('updateObservation', $execution);

        /** @var User $actor */
        $actor = $request->user();
        $this->observations->delete($observation, $actor, $request);

        return redirect()->route('assessment-executions.show', $execution)
            ->with('success', 'Catatan observasi dihapus.');
    }
}
