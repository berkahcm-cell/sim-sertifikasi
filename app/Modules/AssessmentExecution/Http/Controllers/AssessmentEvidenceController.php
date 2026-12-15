<?php

namespace App\Modules\AssessmentExecution\Http\Controllers;

use App\Enums\AssessmentEvidenceVerificationStatus;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Assessment\Models\AssessmentEvidence;
use App\Modules\AssessmentExecution\Http\Requests\StoreAssessmentEvidenceRequest;
use App\Modules\AssessmentExecution\Http\Requests\UpdateAssessmentEvidenceRequest;
use App\Modules\AssessmentExecution\Http\Requests\VerifyAssessmentEvidenceRequest;
use App\Modules\AssessmentExecution\Services\AssessmentEvidenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssessmentEvidenceController extends Controller
{
    public function __construct(private readonly AssessmentEvidenceService $evidences) {}

    public function store(StoreAssessmentEvidenceRequest $request, Assessment $execution): RedirectResponse
    {
        Gate::authorize('createEvidence', $execution);

        /** @var User $actor */
        $actor = $request->user();
        $this->evidences->create($execution, $request->validated(), $request->file('file'), $actor, $request);

        return redirect()->route('assessment-executions.show', $execution)
            ->with('success', 'Bukti asesmen ditambahkan.');
    }

    public function update(UpdateAssessmentEvidenceRequest $request, AssessmentEvidence $evidence): RedirectResponse
    {
        $execution = $evidence->assessment;

        abort_unless($execution, 404);
        abort_unless((int) $evidence->assessment_id === (int) $execution->getKey(), 404);

        Gate::authorize('updateEvidence', $execution);

        /** @var User $actor */
        $actor = $request->user();
        $this->evidences->update($evidence, $request->validated(), $actor, $request);

        return redirect()->route('assessment-executions.show', $execution)
            ->with('success', 'Bukti asesmen diperbarui.');
    }

    public function verify(VerifyAssessmentEvidenceRequest $request, AssessmentEvidence $evidence): RedirectResponse
    {
        $execution = $evidence->assessment;

        abort_unless($execution, 404);

        Gate::authorize('verifyEvidence', $execution);

        /** @var User $actor */
        $actor = $request->user();
        $status = AssessmentEvidenceVerificationStatus::from((string) $request->validated('verification_status'));
        $this->evidences->verify($evidence, $status, $actor, $request);

        return redirect()->route('assessment-executions.show', $execution)
            ->with('success', 'Status pemeriksaan bukti diperbarui.');
    }

    public function destroy(Request $request, AssessmentEvidence $evidence): RedirectResponse
    {
        $execution = $evidence->assessment;

        abort_unless($execution, 404);

        Gate::authorize('updateEvidence', $execution);

        /** @var User $actor */
        $actor = $request->user();
        $this->evidences->delete($evidence, $actor, $request);

        return redirect()->route('assessment-executions.show', $execution)
            ->with('success', 'Bukti asesmen dihapus.');
    }

    public function download(Request $request, AssessmentEvidence $evidence): StreamedResponse
    {
        $execution = $evidence->assessment;

        abort_unless($execution, 404);

        Gate::authorize('downloadEvidence', $execution);

        abort_unless($evidence->file_path && Storage::disk('local')->exists($evidence->file_path), 404);

        return Storage::disk('local')->download($evidence->file_path, $evidence->original_name, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
