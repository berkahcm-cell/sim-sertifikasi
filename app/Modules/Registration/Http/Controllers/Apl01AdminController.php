<?php

namespace App\Modules\Registration\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Enums\FormStatus;
use App\Models\User;
use App\Modules\Registration\Http\Requests\TransitionApl01Request;
use App\Modules\Registration\Http\Requests\VerifyApl01DocumentRequest;
use App\Modules\Registration\Models\Apl01Document;
use App\Modules\Registration\Models\Apl01Form;
use App\Modules\Registration\Services\Apl01PdfService;
use App\Modules\Registration\Services\Apl01Service;
use App\Modules\Registration\Services\DocumentVerificationService;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Support\Rbac\DataScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Apl01AdminController extends Controller
{
    public function __construct(
        private readonly Apl01Service $forms,
        private readonly Apl01PdfService $pdf,
        private readonly DocumentVerificationService $documents,
        private readonly DataScope $scope,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Apl01Form::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(FormStatus::values())],
            'scheme_id' => ['nullable', 'integer', 'exists:schemes,id'],
            'mitra_id' => ['nullable', 'integer', 'exists:mitras,id'],
            'tuk_id' => ['nullable', 'integer', 'exists:tuks,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $forms = $this->scope->apl01Forms($request->user())
            ->with([
                'registration:id,registration_number,applicant_id,scheme_id,mitra_id,tuk_id,status',
                'registration.applicant:id,name,nik',
                'registration.scheme:id,name,code',
                'registration.mitra:id,name',
                'registration.tuk:id,name',
            ])
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['scheme_id'] ?? null, fn ($query, $id) => $query->whereHas('registration', fn ($q) => $q->where('scheme_id', $id)))
            ->when($filters['mitra_id'] ?? null, fn ($query, $id) => $query->whereHas('registration', fn ($q) => $q->where('mitra_id', $id)))
            ->when($filters['tuk_id'] ?? null, fn ($query, $id) => $query->whereHas('registration', fn ($q) => $q->where('tuk_id', $id)))
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('submitted_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('submitted_at', '<=', $date))
            ->latest('submitted_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('apl01.admin.index', [
            'forms' => $forms,
            'filters' => $filters,
            'statuses' => FormStatus::workflowOptions(),
            'schemes' => Scheme::query()->orderBy('name')->get(['id', 'name', 'code']),
            'mitras' => $this->scope->mitras($request->user())->orderBy('name')->get(['id', 'name']),
            'tuks' => $this->scope->tuks($request->user())->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Apl01Form $apl01Form): View
    {
        Gate::authorize('view', $apl01Form);

        $apl01Form->load([
            'registration.applicant',
            'registration.scheme',
            'registration.mitra',
            'registration.tuk',
            'registration.statusHistories.changedBy',
            'documents.requirement',
            'documents.uploader',
            'documents.latestVerification.verifier',
            'verifications.reviewer',
            'creator',
            'updater',
            'reviewer',
        ]);

        return view('apl01.admin.show', [
            'form' => $apl01Form,
            'documents' => $apl01Form->documents()->with(['requirement', 'latestVerification.verifier'])->latest('id')->get(),
            'currentDocuments' => $apl01Form->currentDocuments()->with('latestVerification.verifier')->get()->keyBy('apl01_requirement_id'),
            'allowedTransitions' => array_values(array_filter(
                $apl01Form->status->allowedTransitions(),
                fn (FormStatus $status): bool => $status !== FormStatus::Submitted,
            )),
        ]);
    }

    public function transition(TransitionApl01Request $request, Apl01Form $apl01Form): RedirectResponse
    {
        $target = $request->targetStatus();

        match ($target) {
            FormStatus::Revision => Gate::authorize('requestRevision', $apl01Form),
            FormStatus::Rejected => Gate::authorize('reject', $apl01Form),
            default => Gate::authorize('verify', $apl01Form),
        };

        /** @var User $actor */
        $actor = $request->user();

        $this->forms->transition(
            $apl01Form,
            $target,
            $request->validated('notes'),
            $actor,
            $request,
        );

        return redirect()->route('apl01.show', $apl01Form)
            ->with('success', 'Status formulir APL-01 berhasil diperbarui.');
    }

    public function verifyDocument(
        VerifyApl01DocumentRequest $request,
        Apl01Form $apl01Form,
        int $document,
    ): RedirectResponse {
        Gate::authorize('verifyDocument', $apl01Form);

        $target = $request->targetStatus();

        if (
            in_array($target, [DocumentStatus::Invalid, DocumentStatus::NeedsRevision], true)
            && in_array($apl01Form->status, [FormStatus::Submitted, FormStatus::UnderReview], true)
        ) {
            Gate::authorize('requestRevision', $apl01Form);
        }

        /** @var User $actor */
        $actor = $request->user();
        $file = $this->documentFor($apl01Form, $document);

        $this->documents->verify(
            $apl01Form,
            $file,
            $target,
            $request->validated('notes'),
            $actor,
            $request,
        );

        return redirect()->route('apl01.show', $apl01Form)
            ->with('success', 'Verifikasi dokumen berhasil disimpan.');
    }

    public function pdf(Request $request, Apl01Form $apl01Form): Response
    {
        Gate::authorize('print', $apl01Form);

        return response($this->pdf->output($apl01Form), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$this->pdf->filename($apl01Form).'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function previewDocument(Request $request, Apl01Form $apl01Form, int $document): StreamedResponse
    {
        Gate::authorize('view', $apl01Form);

        $file = $this->documentFor($apl01Form, $document);
        $disk = Storage::disk('local');

        abort_unless($disk->exists($file->file_path), 404);

        return $disk->response($file->file_path, $file->original_name, [
            'Content-Type' => $file->mime_type,
            'Content-Disposition' => 'inline; filename="'.$file->original_name.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadDocument(Request $request, Apl01Form $apl01Form, int $document): StreamedResponse
    {
        Gate::authorize('download', $apl01Form);

        $file = $this->documentFor($apl01Form, $document);
        $disk = Storage::disk('local');

        abort_unless($disk->exists($file->file_path), 404);

        return $disk->download($file->file_path, $file->original_name, [
            'Content-Type' => $file->mime_type,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function documentFor(Apl01Form $form, int $document): Apl01Document
    {
        return $form->documents()->whereKey($document)->firstOrFail();
    }
}
