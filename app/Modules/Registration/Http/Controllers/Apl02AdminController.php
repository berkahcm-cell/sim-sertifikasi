<?php

namespace App\Modules\Registration\Http\Controllers;

use App\Enums\Apl02Status;
use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\Registration\Http\Requests\TransitionApl02Request;
use App\Modules\Registration\Models\Apl02Answer;
use App\Modules\Registration\Models\Apl02Form;
use App\Modules\Registration\Services\Apl02PdfService;
use App\Modules\Registration\Services\Apl02Service;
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

class Apl02AdminController extends Controller
{
    public function __construct(
        private readonly Apl02Service $forms,
        private readonly Apl02PdfService $pdf,
        private readonly DataScope $scope,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Apl02Form::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(Apl02Status::values())],
            'scheme_id' => ['nullable', 'integer', 'exists:schemes,id'],
            'mitra_id' => ['nullable', 'integer', 'exists:mitras,id'],
            'tuk_id' => ['nullable', 'integer', 'exists:tuks,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $forms = $this->scope->apl02Forms($request->user())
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

        return view('apl02.admin.index', [
            'forms' => $forms,
            'filters' => $filters,
            'statuses' => Apl02Status::workflowOptions(),
            'schemes' => Scheme::query()->orderBy('name')->get(['id', 'name', 'code']),
            'mitras' => $this->scope->mitras($request->user())->orderBy('name')->get(['id', 'name']),
            'tuks' => $this->scope->tuks($request->user())->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Apl02Form $apl02Form): View
    {
        Gate::authorize('view', $apl02Form);

        $apl02Form->load([
            'registration.applicant',
            'registration.scheme',
            'registration.mitra',
            'registration.tuk',
            'registration.statusHistories.changedBy',
            'applicant',
            'schemeVersion',
            'reviewer',
            'creator',
            'updater',
            'answers.performanceCriterion.element.unit',
            'answers.attachments',
        ]);

        $allowedTransitions = array_values(array_filter(
            $apl02Form->status->allowedTransitions(),
            fn (Apl02Status $status): bool => ! in_array($status, [Apl02Status::Submitted, Apl02Status::Resubmitted], true),
        ));

        return view('apl02.admin.show', [
            'form' => $apl02Form,
            'units' => $this->forms->units($apl02Form),
            'answers' => $apl02Form->answers->keyBy('performance_criteria_id'),
            'progress' => $this->forms->progress($apl02Form),
            'missing' => $this->forms->missingAnswers($apl02Form),
            'allowedTransitions' => $allowedTransitions,
        ]);
    }

    public function transition(TransitionApl02Request $request, Apl02Form $apl02Form): RedirectResponse
    {
        $target = $request->targetStatus();

        match ($target) {
            Apl02Status::Revision => Gate::authorize('requestRevision', $apl02Form),
            Apl02Status::Accepted => Gate::authorize('accept', $apl02Form),
            Apl02Status::Rejected => Gate::authorize('reject', $apl02Form),
            default => Gate::authorize('review', $apl02Form),
        };

        /** @var User $actor */
        $actor = $request->user();

        $this->forms->transition($apl02Form, $target, $request->validated('notes'), $actor, $request);

        return redirect()->route('apl02.show', $apl02Form)
            ->with('success', 'Status formulir APL-02 berhasil diperbarui.');
    }

    public function pdf(Request $request, Apl02Form $apl02Form): Response
    {
        Gate::authorize('print', $apl02Form);

        return response($this->pdf->output($apl02Form), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$this->pdf->filename($apl02Form).'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function previewEvidence(Request $request, Apl02Form $apl02Form, int $attachment): StreamedResponse
    {
        Gate::authorize('view', $apl02Form);

        $file = $this->attachmentFor($apl02Form, $attachment);
        $disk = Storage::disk($file->disk ?: 'local');

        abort_unless($disk->exists($file->path), 404);

        return $disk->response($file->path, $file->original_name, [
            'Content-Type' => $file->mime_type,
            'Content-Disposition' => 'inline; filename="'.$file->original_name.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadEvidence(Request $request, Apl02Form $apl02Form, int $attachment): StreamedResponse
    {
        Gate::authorize('download', $apl02Form);

        $file = $this->attachmentFor($apl02Form, $attachment);
        $disk = Storage::disk($file->disk ?: 'local');

        abort_unless($disk->exists($file->path), 404);

        return $disk->download($file->path, $file->original_name, [
            'Content-Type' => $file->mime_type,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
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
