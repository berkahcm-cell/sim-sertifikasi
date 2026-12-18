<?php

namespace App\Modules\Applicants\Http\Controllers\Portal;

use App\Enums\ApplicantIdentityChangeStatus;
use App\Enums\EntityStatus;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Applicants\Http\Requests\StoreApplicantDocumentRequest;
use App\Modules\Applicants\Http\Requests\SubmitIdentityChangeRequest;
use App\Modules\Applicants\Http\Requests\UpdateApplicantProfileRequest;
use App\Modules\Applicants\Services\ApplicantDocumentService;
use App\Modules\Applicants\Services\ApplicantHistoryService;
use App\Modules\Applicants\Services\ApplicantIdentityChangeService;
use App\Modules\Applicants\Services\ApplicantProfileManagementService;
use App\Modules\Applicants\Services\ApplicantProfileStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicantPortalController extends Controller
{
    public function __construct(
        private readonly ApplicantProfileManagementService $profiles,
        private readonly ApplicantIdentityChangeService $identity,
        private readonly ApplicantDocumentService $documents,
        private readonly ApplicantHistoryService $history,
        private readonly ApplicantProfileStatusService $statuses,
    ) {}

    public function edit(Request $request): View
    {
        $applicant = $this->applicantFor($request);

        Gate::authorize('update', $applicant);

        $applicant->load([
            'documents.uploader',
            'identityChangeRequests.reviewer',
            'identityChangeHistories.actor',
        ]);

        return view('applicants.profile', [
            'applicant' => $applicant,
            'educationLevels' => (array) config('sim_serti.applicant_education_levels', []),
            'employmentStatuses' => (array) config('sim_serti.applicant_employment_statuses', []),
            'citizenships' => (array) config('sim_serti.applicant_citizenships', []),
            'religions' => (array) config('sim_serti.applicant_religions', []),
            'maritalStatuses' => (array) config('sim_serti.applicant_marital_statuses', []),
            'missingFields' => $applicant->missingProfileFields(),
            'documentTypes' => $this->documents->types(),
            'allowedExtensions' => $this->documents->allowedExtensions(),
            'history' => $this->history->for($applicant),
            'pendingIdentityRequest' => $applicant->identityChangeRequests
                ->first(fn ($item) => $item->status === ApplicantIdentityChangeStatus::Pending),
        ]);
    }

    public function update(UpdateApplicantProfileRequest $request): RedirectResponse
    {
        $applicant = $this->applicantFor($request);

        Gate::authorize('update', $applicant);

        /** @var User $actor */
        $actor = $request->user();
        $result = $this->profiles->updateOwnProfile($applicant, $request->validated(), $actor, $request);

        $message = $result['identity_request'] !== null
            ? 'Data non-sensitif diperbarui. Perubahan data identitas diajukan untuk review Admin LSP.'
            : 'Profil Asesi berhasil diperbarui.';

        return redirect()
            ->route('applicant.profile.edit')
            ->with('success', $message);
    }

    public function submitIdentityChange(SubmitIdentityChangeRequest $request): RedirectResponse
    {
        $applicant = $this->applicantFor($request);

        Gate::authorize('update', $applicant);

        /** @var User $actor */
        $actor = $request->user();
        $changeRequest = $this->identity->submit($applicant, $request->validated(), $actor, $request);

        if ($changeRequest === null) {
            return redirect()
                ->route('applicant.profile.edit')
                ->with('success', 'Tidak ada perubahan identitas yang diajukan.');
        }

        return redirect()
            ->route('applicant.profile.edit')
            ->with('success', 'Permintaan perubahan identitas berhasil diajukan dan menunggu review Admin LSP.');
    }

    public function uploadDocument(StoreApplicantDocumentRequest $request): RedirectResponse
    {
        $applicant = $this->applicantFor($request);

        Gate::authorize('manageDocuments', $applicant);

        /** @var User $actor */
        $actor = $request->user();
        $this->documents->store(
            $applicant,
            $request->file('file'),
            (string) $request->validated('type'),
            $request->validated('notes'),
            $actor,
            $request,
        );

        return redirect()
            ->route('applicant.profile.edit')
            ->with('success', 'Dokumen berhasil diunggah ke penyimpanan privat.');
    }

    public function downloadDocument(Request $request, int $document): StreamedResponse
    {
        $applicant = $this->applicantFor($request);

        $attachment = $applicant->documents()->whereKey($document)->firstOrFail();

        Gate::authorize('downloadDocument', $applicant);

        /** @var User $actor */
        $actor = $request->user();
        $this->documents->recordDownload($applicant, $attachment, $actor, $request);

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }

    public function archiveDocument(Request $request, int $document): RedirectResponse
    {
        $applicant = $this->applicantFor($request);

        $attachment = $applicant->documents()->whereKey($document)->firstOrFail();

        Gate::authorize('manageDocuments', $applicant);

        /** @var User $actor */
        $actor = $request->user();
        $this->documents->archive($applicant, $attachment, $actor, $request);

        return redirect()
            ->route('applicant.profile.edit')
            ->with('success', 'Dokumen diarsipkan; berkas lama tetap tersimpan.');
    }

    /**
     * Profil selalu ditentukan dari akun yang login. ID asesi dari URL tidak
     * pernah dipakai sehingga IDOR tidak mungkin terjadi pada portal.
     */
    private function applicantFor(Request $request): Applicant
    {
        /** @var User $user */
        $user = $request->user();

        $applicant = Applicant::query()->firstOrCreate(
            ['user_id' => $user->getKey()],
            [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'status' => EntityStatus::Active,
                'is_active' => true,
            ],
        );

        if ($applicant->profile_status === null) {
            $this->statuses->refresh($applicant);
        }

        return $applicant;
    }
}
