<?php

namespace App\Modules\PhysicalCertificationAdministration\Http\Controllers;

use App\Models\User;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentRecord;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalAdminScopeService;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalDocumentWorkflowService;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalPrintService;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentStatus;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final class DocumentController extends Controller
{
    public function __construct(
        private readonly PhysicalAdminScopeService $scope,
        private readonly PhysicalDocumentWorkflowService $workflow,
        private readonly PhysicalPrintService $printer,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        Gate::authorize('viewAny', PhysicalDocumentRecord::class);

        $typeValue = (string) ($request->route('type') ?: $request->query('type'));
        $type = DocumentType::tryFrom($typeValue);
        abort_if($type === null, 404);

        $filters = $this->scope->filters($user, $request->query());
        $status = $request->query('document_status');
        if (! is_string($status) || ! array_key_exists($status, DocumentStatus::options())) {
            $status = null;
        }

        $documents = $this->scope->documents($user)
            ->forType($type->value)
            ->whereHas('schedule', fn (Builder $q) => $this->scope->applyScheduleFilters($q, $filters))
            ->when($status, fn (Builder $q, $s) => $q->where('status', $s))
            ->with(['schedule', 'tuk', 'scheme', 'creator', 'finalizer'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate((int) config('sim_serti.physical_admin.per_page', 20))
            ->withQueryString();

        $activities = $this->scope->applyScheduleFilters($this->scope->schedules($user), $filters)
            ->with(['scheme', 'tuk'])
            ->orderByDesc('assessment_date')
            ->limit(100)
            ->get();

        $existingBySchedule = $this->scope->documents($user)
            ->where('document_type', $type->value)
            ->whereIn('assessment_schedule_id', $activities->pluck('id'))
            ->get()
            ->keyBy('assessment_schedule_id');

        return view('physical-certification-administration.documents.index', [
            'type' => $type,
            'documents' => $documents,
            'activities' => $activities,
            'existingBySchedule' => $existingBySchedule,
            'filters' => $filters,
            'options' => $this->scope->options($user),
            'statusOptions' => DocumentStatus::options(),
            'isLspWide' => $this->scope->isLspWide($user),
        ]);
    }

    public function show(Request $request, int $document): View
    {
        /** @var User $user */
        $user = $request->user();
        $record = $this->scope->document($user, $document);
        Gate::authorize('view', $record);
        $record->load([
            'schedule.tuk', 'schedule.scheme', 'schedule.mitra', 'tuk', 'scheme', 'mitra',
            'template', 'creator', 'reviewer', 'approver', 'finalizer',
            'signatories', 'versions.creator', 'printLogs.printer',
        ]);

        return view('physical-certification-administration.documents.show', [
            'document' => $record,
            'type' => $record->typeEnum(),
            'isLspWide' => $this->scope->isLspWide($user),
        ]);
    }

    public function create(Request $request, int $schedule): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        Gate::authorize('create', PhysicalDocumentRecord::class);

        $validated = $request->validate([
            'document_type' => ['required', Rule::in(DocumentType::values())],
        ]);

        $scheduleModel = $this->scope->schedule($user, $schedule);
        $type = DocumentType::from($validated['document_type']);
        $record = $this->workflow->ensureDraft($user, $scheduleModel, $type, $request);

        return redirect()
            ->route('admin.physical-admin.documents.show', $record->id)
            ->with('status', 'Draft dokumen '.$type->shortLabel().' siap diperbarui.');
    }

    public function update(Request $request, int $document): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $record = $this->scope->document($user, $document);
        Gate::authorize('update', $record);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:4000'],
            'statement' => ['nullable', 'string', 'max:2000'],
            'manual_rows' => ['nullable', 'string', 'max:4000'],
            'signatories' => ['nullable', 'array', 'max:6'],
            'signatories.*.role_label' => ['required_with:signatories.*', 'string', 'max:120'],
            'signatories.*.position' => ['nullable', 'string', 'max:160'],
            'signatories.*.name' => ['nullable', 'string', 'max:180'],
            'signatories.*.organization' => ['nullable', 'string', 'max:180'],
            'signatories.*.authorization_note' => ['nullable', 'string', 'max:300'],
        ]);

        if (array_key_exists('manual_rows', $validated)) {
            $validated['manual_rows'] = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $validated['manual_rows']) ?: [])));
        }
        if (array_key_exists('statement', $validated) && blank($validated['statement'])) {
            unset($validated['statement']);
        }

        $this->workflow->updateDraft($record, $validated, $user, $request);

        return back()->with('status', 'Draft dokumen berhasil diperbarui.');
    }

    public function refresh(Request $request, int $document): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $record = $this->scope->document($user, $document);
        Gate::authorize('update', $record);
        $this->workflow->refreshDraft($record, $user, $request);

        return back()->with('status', 'Data sumber draft berhasil disegarkan.');
    }

    public function submit(Request $request, int $document): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $record = $this->scope->document($user, $document);
        Gate::authorize('submit', $record);
        $this->workflow->submitForReview($record, $user, $request);

        return back()->with('status', 'Dokumen diajukan untuk pemeriksaan.');
    }

    public function approve(Request $request, int $document): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $record = $this->scope->document($user, $document);
        Gate::authorize('approve', $record);
        $validated = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);
        $this->workflow->approve($record, $user, $validated['note'] ?? null, $request);

        return back()->with('status', 'Dokumen disetujui.');
    }

    public function revision(Request $request, int $document): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $record = $this->scope->document($user, $document);
        Gate::authorize('review', $record);
        $validated = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        $this->workflow->requestRevision($record, $user, $validated['reason'], $request);

        return back()->with('status', 'Permintaan revisi dicatat.');
    }

    public function finalize(Request $request, int $document): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $record = $this->scope->document($user, $document);
        Gate::authorize('finalize', $record);
        $this->workflow->finalize($record, $user, $request);

        return back()->with('status', 'Dokumen difinalisasi dan nomor dokumen diterbitkan.');
    }

    public function cancel(Request $request, int $document): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $record = $this->scope->document($user, $document);
        Gate::authorize('cancel', $record);
        $validated = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        $this->workflow->cancel($record, $user, $validated['reason'], $request);

        return back()->with('status', 'Dokumen dibatalkan; nomor yang terlanjur dibuat tetap dipertahankan.');
    }

    public function correct(Request $request, int $document): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $record = $this->scope->document($user, $document);
        Gate::authorize('correct', $record);
        $validated = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        $this->workflow->correct($record, $user, $validated['reason'], $request);

        return back()->with('status', 'Versi koreksi dibuat. Versi final sebelumnya tetap tersimpan pada riwayat versi.');
    }

    public function archive(Request $request, int $document): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $record = $this->scope->document($user, $document);
        Gate::authorize('archive', $record);
        $this->workflow->archive($record, $user, $request);

        return back()->with('status', 'Dokumen diarsipkan.');
    }

    public function preview(Request $request, int $document): View
    {
        /** @var User $user */
        $user = $request->user();
        $record = $this->scope->document($user, $document);
        Gate::authorize('print', $record);
        $this->workflow->logPrint($record, $user, 'html', 'preview', [], $request);

        return $this->printer->preview($record->refresh());
    }

    public function printHtml(Request $request, int $document): View
    {
        /** @var User $user */
        $user = $request->user();
        $record = $this->scope->document($user, $document);
        Gate::authorize('print', $record);
        $this->workflow->logPrint($record, $user, 'html', 'print', [], $request);

        return $this->printer->preview($record->refresh());
    }

    public function pdf(Request $request, int $document): Response
    {
        /** @var User $user */
        $user = $request->user();
        $record = $this->scope->document($user, $document);
        Gate::authorize('print', $record);
        $this->workflow->logPrint($record, $user, 'pdf', 'print', [], $request);

        return $this->printer->pdf($record->refresh(), $record->typeEnum()?->menuSlug().'-'.$record->id.'.pdf');
    }
}
