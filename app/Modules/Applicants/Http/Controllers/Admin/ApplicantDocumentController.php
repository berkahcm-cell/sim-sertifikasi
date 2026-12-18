<?php

namespace App\Modules\Applicants\Http\Controllers\Admin;

use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Applicants\Http\Requests\StoreApplicantDocumentRequest;
use App\Modules\Applicants\Http\Requests\VerifyApplicantDocumentRequest;
use App\Modules\Applicants\Services\ApplicantDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicantDocumentController extends Controller
{
    public function __construct(private readonly ApplicantDocumentService $documents) {}

    public function store(StoreApplicantDocumentRequest $request, Applicant $applicant): RedirectResponse
    {
        Gate::authorize('manageDocumentsAsAdmin', $applicant);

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
            ->route('applicants.show', ['applicant' => $applicant, 'tab' => 'dokumen'])
            ->with('success', 'Dokumen berhasil diunggah ke penyimpanan privat.');
    }

    public function download(Request $request, Applicant $applicant, int $document): StreamedResponse
    {
        $attachment = $this->findDocument($applicant, $document);

        Gate::authorize('downloadDocument', $applicant);

        /** @var User $actor */
        $actor = $request->user();
        $this->documents->recordDownload($applicant, $attachment, $actor, $request);

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }

    public function archive(Request $request, Applicant $applicant, int $document): RedirectResponse
    {
        $attachment = $this->findDocument($applicant, $document);

        Gate::authorize('manageDocumentsAsAdmin', $applicant);

        /** @var User $actor */
        $actor = $request->user();
        $this->documents->archive($applicant, $attachment, $actor, $request);

        return redirect()
            ->route('applicants.show', ['applicant' => $applicant, 'tab' => 'dokumen'])
            ->with('success', 'Dokumen diarsipkan; berkas lama tetap tersimpan.');
    }

    public function verify(VerifyApplicantDocumentRequest $request, Applicant $applicant, int $document): RedirectResponse
    {
        $attachment = $this->findDocument($applicant, $document);

        Gate::authorize('manageDocumentsAsAdmin', $applicant);

        /** @var User $actor */
        $actor = $request->user();
        $this->documents->verify(
            $applicant,
            $attachment,
            (string) $request->validated('verification_status'),
            $request->validated('notes'),
            $actor,
            $request,
        );

        return redirect()
            ->route('applicants.show', ['applicant' => $applicant, 'tab' => 'dokumen'])
            ->with('success', 'Status verifikasi dokumen diperbarui.');
    }

    private function findDocument(Applicant $applicant, int $documentId): FileAttachment
    {
        return $applicant->documents()->whereKey($documentId)->firstOrFail();
    }
}
