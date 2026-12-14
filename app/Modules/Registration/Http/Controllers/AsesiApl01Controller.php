<?php

namespace App\Modules\Registration\Http\Controllers;

use App\Models\User;
use App\Modules\Registration\Http\Requests\SaveApl01DraftRequest;
use App\Modules\Registration\Http\Requests\SubmitApl01Request;
use App\Modules\Registration\Http\Requests\UploadApl01DocumentRequest;
use App\Modules\Registration\Models\Apl01Document;
use App\Modules\Registration\Models\Apl01Form;
use App\Modules\Registration\Models\Apl01Requirement;
use App\Modules\Registration\Models\Registration;
use App\Modules\Registration\Services\Apl01PdfService;
use App\Modules\Registration\Services\Apl01Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AsesiApl01Controller extends Controller
{
    public function __construct(
        private readonly Apl01Service $forms,
        private readonly Apl01PdfService $pdf,
    ) {}

    public function show(Request $request, Registration $registration): View
    {
        Gate::authorize('view', $registration);

        $registration->loadMissing(['scheme', 'mitra', 'tuk', 'applicant']);
        $form = $registration->apl01Form()->with([
            'currentDocuments.requirement',
            'currentDocuments.latestVerification.verifier',
            'verifications.reviewer',
        ])->first();

        return view('apl01.my.show', [
            'registration' => $registration,
            'form' => $form,
            'missingFields' => $form ? $this->forms->missingFields($form) : [],
            'requirements' => $this->forms->requirements($registration),
            'documents' => $form?->currentDocuments->keyBy('apl01_requirement_id') ?? collect(),
        ]);
    }

    public function store(Request $request, Registration $registration): RedirectResponse
    {
        Gate::authorize('view', $registration);
        Gate::authorize('create', Apl01Form::class);

        /** @var User $actor */
        $actor = $request->user();

        $form = $this->forms->create($registration, $actor, $request);

        return redirect()->route('apl01.my.edit', ['registration' => $registration])
            ->with('success', 'Formulir '.$form->displayNumber().' berhasil dibuat. Lengkapi data lalu simpan draf.');
    }

    public function edit(Request $request, Registration $registration): View|RedirectResponse
    {
        Gate::authorize('view', $registration);

        $form = $this->formFor($registration);

        Gate::authorize('update', $form);

        if (! $form->isEditableByApplicant()) {
            return redirect()->route('apl01.my.show', ['registration' => $registration])
                ->with('warning', 'Formulir berstatus '.$form->status->label().' dan tidak dapat diubah.');
        }

        return view('apl01.my.form', [
            'registration' => $registration,
            'form' => $form,
            'requirements' => $this->forms->requirements($registration),
            'documents' => $form->currentDocuments()->with('latestVerification.verifier')->get()->keyBy('apl01_requirement_id'),
            'purposes' => (array) config('sim_serti.apl01_purposes', []),
            'employmentStatuses' => (array) config('sim_serti.apl01_employment_statuses', []),
            'statement' => (string) config('sim_serti.apl01_statement'),
            'missingFields' => $this->forms->missingFields($form),
        ]);
    }

    public function update(SaveApl01DraftRequest $request, Registration $registration): RedirectResponse
    {
        $form = $this->formFor($registration);

        Gate::authorize('update', $form);

        /** @var User $actor */
        $actor = $request->user();

        $this->forms->saveDraft($form, $request->validated(), $actor, $request);

        return redirect()->route('apl01.my.edit', ['registration' => $registration])
            ->with('success', 'Draf formulir APL-01 berhasil disimpan.');
    }

    public function submit(SubmitApl01Request $request, Registration $registration): RedirectResponse
    {
        $form = $this->formFor($registration);

        Gate::authorize('submit', $form);

        /** @var User $actor */
        $actor = $request->user();

        $this->forms->submit($form, $actor, $request);

        return redirect()->route('apl01.my.show', ['registration' => $registration])
            ->with('success', 'Formulir APL-01 berhasil diajukan. Formulir kini terkunci sampai ada permintaan revisi.');
    }

    public function preview(Request $request, Registration $registration): View
    {
        $form = $this->formFor($registration);

        Gate::authorize('view', $form);

        $form->loadMissing([
            'registration.applicant',
            'registration.scheme',
            'registration.mitra',
            'registration.tuk',
            'currentDocuments.requirement',
            'verifications.reviewer',
        ]);

        return view('apl01.my.preview', [
            'registration' => $registration,
            'form' => $form,
            'statement' => (string) config('sim_serti.apl01_statement'),
            'missingFields' => $this->forms->missingFields($form),
        ]);
    }

    public function pdf(Request $request, Registration $registration): Response
    {
        $form = $this->formFor($registration);

        Gate::authorize('print', $form);

        return response($this->pdf->output($form), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$this->pdf->filename($form).'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function storeDocument(UploadApl01DocumentRequest $request, Registration $registration): RedirectResponse
    {
        $form = $this->formFor($registration);

        Gate::authorize('update', $form);

        /** @var Apl01Requirement $requirement */
        $requirement = Apl01Requirement::query()->findOrFail($request->validated('requirement_id'));

        /** @var User $actor */
        $actor = $request->user();

        $this->forms->storeDocument($form, $requirement, $request->file('document'), $actor, $request);

        return redirect()->route('apl01.my.edit', ['registration' => $registration])
            ->with('success', 'Dokumen berhasil diunggah ke penyimpanan privat.');
    }

    public function destroyDocument(Request $request, Registration $registration, int $document): RedirectResponse
    {
        $form = $this->formFor($registration);

        Gate::authorize('update', $form);

        $file = $form->documents()->whereKey($document)->firstOrFail();

        /** @var User $actor */
        $actor = $request->user();

        $this->forms->deleteDocument($file, $form, $actor, $request);

        return redirect()->route('apl01.my.edit', ['registration' => $registration])
            ->with('success', 'Dokumen dihapus dari draf formulir.');
    }

    public function previewDocument(Request $request, Registration $registration, int $document): StreamedResponse
    {
        $form = $this->formFor($registration);

        Gate::authorize('view', $form);

        $file = $this->documentFor($form, $document);
        $disk = Storage::disk('local');

        abort_unless($disk->exists($file->file_path), 404);

        return $disk->response($file->file_path, $file->original_name, [
            'Content-Type' => $file->mime_type,
            'Content-Disposition' => 'inline; filename="'.$file->original_name.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadDocument(Request $request, Registration $registration, int $document): StreamedResponse
    {
        $form = $this->formFor($registration);

        Gate::authorize('download', $form);

        $file = $this->documentFor($form, $document);
        $disk = Storage::disk('local');

        abort_unless($disk->exists($file->file_path), 404);

        return $disk->download($file->file_path, $file->original_name, [
            'Content-Type' => $file->mime_type,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function formFor(Registration $registration): Apl01Form
    {
        return $registration->apl01Form()->firstOrFail();
    }

    private function documentFor(Apl01Form $form, int $document): Apl01Document
    {
        return $form->documents()->whereKey($document)->firstOrFail();
    }
}
