<?php

namespace App\Modules\Applicants\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Applicants\Http\Requests\ReviewIdentityChangeRequest;
use App\Modules\Applicants\Models\ApplicantIdentityChangeRequest;
use App\Modules\Applicants\Services\ApplicantIdentityChangeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;

class ApplicantIdentityChangeController extends Controller
{
    public function __construct(private readonly ApplicantIdentityChangeService $identity) {}

    public function update(ReviewIdentityChangeRequest $request, Applicant $applicant, ApplicantIdentityChangeRequest $changeRequest): RedirectResponse
    {
        abort_unless((int) $changeRequest->applicant_id === (int) $applicant->getKey(), 404);

        Gate::authorize('reviewIdentityChange', $changeRequest);

        /** @var User $actor */
        $actor = $request->user();
        $decision = (string) $request->validated('decision');
        $notes = $request->validated('notes');

        if ($decision === 'approve') {
            $this->identity->approve($changeRequest, $actor, $request, $notes !== null ? (string) $notes : null);
            $message = 'Permintaan perubahan identitas disetujui.';
        } else {
            $this->identity->reject($changeRequest, $actor, $request, (string) $notes);
            $message = 'Permintaan perubahan identitas ditolak.';
        }

        return redirect()
            ->route('applicants.show', ['applicant' => $applicant, 'tab' => 'perubahan-identitas'])
            ->with('success', $message);
    }
}
