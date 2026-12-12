<?php

namespace App\Modules\Registration\Http\Controllers;

use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\Registration\Http\Requests\SaveApl02AnswersRequest;
use App\Modules\Registration\Http\Requests\SubmitApl02Request;
use App\Modules\Registration\Http\Requests\UploadApl02EvidenceRequest;
use App\Modules\Registration\Models\Apl02Answer;
use App\Modules\Registration\Models\Apl02Form;
use App\Modules\Registration\Models\Registration;
use App\Modules\Registration\Services\Apl02PdfService;
use App\Modules\Registration\Services\Apl02Service;
use App\Support\Rbac\DataScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AsesiApl02Controller extends Controller
{
    public function __construct(
        private readonly Apl02Service $forms,
        private readonly Apl02PdfService $pdf,
        private readonly DataScope $scope,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Apl02Form::class);

        $forms = $this->scope->apl02Forms($request->user())
            ->with(['registration.scheme:id,name,code', 'registration.mitra:id,name', 'registration.tuk:id,name', 'applicant:id,name,nik'])
            ->withCount('answers')
            ->latest('updated_at')
            ->paginate(10);

        return view('apl02.my.index', [
            'forms' => $forms,
        ]);
    }

    public function show(Request $request, Registration $registration): View
    {
        Gate::authorize('view', $registration);

        $registration->loadMissing(['scheme', 'mitra', 'tuk', 'applicant', 'schemeVersion']);
        $form = $registration->apl02Form()->with(['reviewer', 'answers'])->first();

        return view('apl02.my.show', [
            'registration' => $registration,
            'form' => $form,
            'progress' => $form ? $this->forms->progress($form) : null,
            'missing' => $form ? $this->forms->missingAnswers($form) : [],
        ]);
    }

    public function store(Request $request, Registration $registration): RedirectResponse
    {
        Gate::authorize('view', $registration);
        Gate::authorize('create', Apl02Form::class);

        /** @var User $actor */
        $actor = $request->user();

        $form = $this->forms->create($registration, $actor, $request);

        return redirect()->route('apl02.my.edit', ['registration' => $registration])
            ->with('success', 'Formulir '.$form->displayNumber().' berhasil dibuat. Simpan jawaban secara bertahap.');
    }

    public function edit(Request $request, Registration $registration): View|RedirectResponse
    {
        Gate::authorize('view', $registration);

        $form = $this->formFor($registration);
        Gate::authorize('update', $form);

        if (! $form->isEditableByApplicant()) {
            return redirect()->route('apl02.my.show', ['registration' => $registration])
                ->with('warning', 'Formulir berstatus '.$form->status->label().' dan jawaban tidak dapat diubah.');
        }

        $answers = $form->answers()->with('attachments')->get()->keyBy('performance_criteria_id');

        return view('apl02.my.form', [
            'registration' => $registration,
            'form' => $form,
            'units' => $this->forms->units($form),
            'answers' => $answers,
            'progress' => $this->forms->progress($form),
            'missing' => $this->forms->missingAnswers($form),
            'options' => $form->selfAssessmentOptions(),
            'statement' => $form->statementText(),
            'evidenceCategories' => (array) config('sim_serti.apl02_evidence_categories', []),
            'evidenceMimes' => (string) config('sim_serti.apl02_evidence_mimes', 'pdf,jpg,jpeg,png,doc,docx'),
            'evidenceMaxKb' => (int) config('sim_serti.apl02_evidence_max_kb', 5120),
        ]);
    }

    public function update(SaveApl02AnswersRequest $request, Registration $registration): RedirectResponse
    {
        $form = $this->formFor($registration);
        Gate::authorize('update', $form);

        /** @var User $actor */
        $actor = $request->user();

        $this->forms->saveAnswers($form, (array) $request->validated('answers'), $actor, $request);

        return redirect()->route('apl02.my.edit', ['registration' => $registration])
            ->with('success', 'Jawaban asesmen mandiri berhasil disimpan.');
    }

    public function submit(SubmitApl02Request $request, Registration $registration): RedirectResponse
    {
        $form = $this->formFor($registration);
        Gate::authorize('submit', $form);

        /** @var User $actor */
        $actor = $request->user();

        $this->forms->submit($form, $actor, $request);

        return redirect()->route('apl02.my.show', ['registration' => $registration])
            ->with('success', 'Formulir APL-02 berhasil diajukan. Jawaban terkunci sampai ada permintaan revisi resmi.');
    }

    public function preview(Request $request, Registration $registration): View
    {
        $form = $this->formFor($registration);
        Gate::authorize('view', $form);

        $form->loadMissing(['registration.applicant', 'registration.scheme', 'registration.mitra', 'registration.tuk', 'applicant']);

        return view('apl02.my.preview', [
            'registration' => $registration,
            'form' => $form,
            'units' => $this->forms->units($form),
            'answers' => $form->answers()->with('attachments')->get()->keyBy('performance_criteria_id'),
            'progress' => $this->forms->progress($form),
            'missing' => $this->forms->missingAnswers($form),
            'statement' => $form->statementText(),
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

    public function storeEvidence(UploadApl02EvidenceRequest $request, Registration $registration, int $answer): RedirectResponse
    {
        $form = $this->formFor($registration);
        Gate::authorize('update', $form);

        $apl02Answer = $this->answerFor($form, $answer);

        /** @var User $actor */
        $actor = $request->user();

        $this->forms->storeEvidence($form, $apl02Answer, $request->file('evidence'), $actor, $request);

        return redirect()->route('apl02.my.edit', ['registration' => $registration])
            ->with('success', 'Bukti pendukung berhasil diunggah ke penyimpanan privat.');
    }

    public function destroyEvidence(Request $request, Registration $registration, int $answer, int $attachment): RedirectResponse
    {
        $form = $this->formFor($registration);
        Gate::authorize('update', $form);

        $this->answerFor($form, $answer);
        $file = $this->attachmentFor($form, $attachment);

        /** @var User $actor */
        $actor = $request->user();

        $this->forms->deleteEvidence($form, $file, $actor, $request);

        return redirect()->route('apl02.my.edit', ['registration' => $registration])
            ->with('success', 'Bukti pendukung dihapus dari draf formulir.');
    }

    public function previewEvidence(Request $request, Registration $registration, int $attachment): StreamedResponse
    {
        $form = $this->formFor($registration);
        Gate::authorize('view', $form);

        $file = $this->attachmentFor($form, $attachment);
        $disk = Storage::disk($file->disk ?: 'local');

        abort_unless($disk->exists($file->path), 404);

        return $disk->response($file->path, $file->original_name, [
            'Content-Type' => $file->mime_type,
            'Content-Disposition' => 'inline; filename="'.$file->original_name.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadEvidence(Request $request, Registration $registration, int $attachment): StreamedResponse
    {
        $form = $this->formFor($registration);
        Gate::authorize('download', $form);

        $file = $this->attachmentFor($form, $attachment);
        $disk = Storage::disk($file->disk ?: 'local');

        abort_unless($disk->exists($file->path), 404);

        return $disk->download($file->path, $file->original_name, [
            'Content-Type' => $file->mime_type,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function formFor(Registration $registration): Apl02Form
    {
        return $registration->apl02Form()->firstOrFail();
    }

    private function answerFor(Apl02Form $form, int $answer): Apl02Answer
    {
        return $form->answers()->whereKey($answer)->firstOrFail();
    }

    private function attachmentFor(Apl02Form $form, int $attachment): FileAttachment
    {
        $file = FileAttachment::query()
            ->where('attachable_type', (new Apl02Answer)->getMorphClass())
            ->whereKey($attachment)
            ->firstOrFail();

        $answer = $file->attachable;

        abort_unless($answer instanceof Apl02Answer && (int) $answer->apl02_form_id === (int) $form->getKey(), 404);

        return $file;
    }
}
