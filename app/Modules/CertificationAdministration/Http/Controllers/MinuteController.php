<?php

namespace App\Modules\CertificationAdministration\Http\Controllers;

use App\Models\User;
use App\Modules\CertificationAdministration\Models\AssessmentAdminMinute;
use App\Modules\CertificationAdministration\Services\AssessmentAdminScopeService;
use App\Modules\CertificationAdministration\Services\AssessmentMinuteService;
use App\Modules\CertificationAdministration\Services\DocumentRegistryService;
use App\Modules\CertificationAdministration\Services\PrintDocumentService;
use App\Modules\CertificationAdministration\Support\MinuteStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class MinuteController extends Controller
{
    public function index(Request $request, AssessmentAdminScopeService $scope): View
    {
        /** @var User $user */
        $user = $request->user();
        $filters = $scope->filters($user, $request->query());
        $extra = $request->validate([
            'minute_status' => ['nullable', 'string', 'in:'.implode(',', array_map(fn (MinuteStatus $s): string => $s->value, MinuteStatus::cases()))],
        ]);

        $minutes = $scope->minutes($user)
            ->whereHas('schedule', fn (Builder $q) => $scope->applyScheduleFilters($q, $filters))
            ->when($extra['minute_status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->with(['schedule.tuk', 'schedule.scheme', 'preparer', 'reviewer', 'finalizer'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate((int) config('sim_serti.assessment_admin.per_page', 20))
            ->withQueryString();

        return view('certification-administration.minutes.index', [
            'filters' => $filters,
            'extra' => $extra,
            'options' => $scope->options($user),
            'minutes' => $minutes,
            'statusOptions' => MinuteStatus::options(),
        ]);
    }

    public function create(Request $request, AssessmentAdminScopeService $scope): View
    {
        /** @var User $user */
        $user = $request->user();
        $schedules = $scope->schedules($user)
            ->with(['scheme', 'tuk', 'mitra'])
            ->orderByDesc('assessment_date')
            ->orderByDesc('id')
            ->limit(100)
            ->get();

        return view('certification-administration.minutes.create', [
            'schedules' => $schedules,
            'selectedScheduleId' => (int) $request->query('schedule_id', 0),
        ]);
    }

    public function store(Request $request, AssessmentAdminScopeService $scope, AssessmentMinuteService $minutes): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validate([
            'schedule_id' => ['required', 'integer', 'min:1'],
            'summary' => ['nullable', 'string', 'max:4000'],
            'obstacles' => ['nullable', 'string', 'max:4000'],
            'special_notes' => ['nullable', 'string', 'max:4000'],
        ]);

        $schedule = $scope->schedule($user, (int) $data['schedule_id']);
        $minute = $minutes->create($user, $schedule, $data, $request);

        return redirect()->route('admin.assessment-admin.minutes.show', $minute->getKey())
            ->with('status', 'Draf berita acara asesmen berhasil dibuat dari data jadwal.');
    }

    public function show(Request $request, AssessmentAdminScopeService $scope, DocumentRegistryService $registry, int $minute): View
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->findMinute($user, $scope, $minute);
        Gate::authorize('view', $model);
        $model->load(['schedule.tuk', 'schedule.scheme', 'preparer', 'reviewer', 'finalizer', 'revisionOf', 'revisions']);
        $document = $registry->ensureForMinute($model, $user);
        $document->load(['histories.actor', 'printLogs.printer']);

        return view('certification-administration.minutes.show', [
            'minute' => $model,
            'document' => $document,
            'canReview' => $user->can('assessment-admin.minutes.review'),
            'canFinalize' => $user->can('assessment-admin.minutes.finalize'),
            'canPrint' => $user->can('assessment-admin.minutes.print'),
        ]);
    }

    public function preview(Request $request, AssessmentAdminScopeService $scope, AssessmentMinuteService $minutes, DocumentRegistryService $registry, PrintDocumentService $print, int $minute): View
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->findMinute($user, $scope, $minute);
        Gate::authorize('view', $model);
        $document = $registry->ensureForMinute($model, $user);

        return $print->view([
            ...$minutes->presentData($model, $document),
            'preview' => true,
        ]);
    }

    public function review(Request $request, AssessmentAdminScopeService $scope, AssessmentMinuteService $minutes, int $minute): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->findMinute($user, $scope, $minute);
        Gate::authorize('review', $model);
        $data = $request->validate(['review_notes' => ['nullable', 'string', 'max:2000']]);
        $minutes->review($model, $user, $data, $request);

        return redirect()->route('admin.assessment-admin.minutes.show', $model->getKey())
            ->with('status', 'Berita acara telah direview.');
    }

    public function finalize(Request $request, AssessmentAdminScopeService $scope, AssessmentMinuteService $minutes, int $minute): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->findMinute($user, $scope, $minute);
        Gate::authorize('finalize', $model);
        $finalized = $minutes->finalize($model, $user, $request);

        return redirect()->route('admin.assessment-admin.minutes.show', $finalized->getKey())
            ->with('status', 'Berita acara telah final dan bernomor.');
    }

    public function revise(Request $request, AssessmentAdminScopeService $scope, AssessmentMinuteService $minutes, int $minute): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->findMinute($user, $scope, $minute);
        Gate::authorize('revise', $model);
        $data = $request->validate(['revision_reason' => ['required', 'string', 'max:2000']]);
        $revision = $minutes->revise($model, $user, (string) $data['revision_reason'], $request);

        return redirect()->route('admin.assessment-admin.minutes.show', $revision->getKey())
            ->with('status', 'Revisi berita acara dibuat sebagai draf beralasan. Versi lama tetap berlaku sampai revisi difinalisasi.');
    }

    public function archive(Request $request, AssessmentAdminScopeService $scope, AssessmentMinuteService $minutes, int $minute): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->findMinute($user, $scope, $minute);
        Gate::authorize('archive', $model);
        $minutes->archive($model, $user, $request);

        return redirect()->route('admin.assessment-admin.minutes.show', $model->getKey())
            ->with('status', 'Berita acara final telah diarsipkan.');
    }

    public function print(Request $request, AssessmentAdminScopeService $scope, AssessmentMinuteService $minutes, PrintDocumentService $print, int $minute): View
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->findMinute($user, $scope, $minute);
        Gate::authorize('print', $model);
        $document = $minutes->recordPrint($model, $user, $request, 'html');

        return $print->view([
            ...$minutes->presentData($model, $document),
            'autoPrint' => true,
        ]);
    }

    public function pdf(Request $request, AssessmentAdminScopeService $scope, AssessmentMinuteService $minutes, PrintDocumentService $print, int $minute): Response
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->findMinute($user, $scope, $minute);
        Gate::authorize('print', $model);
        $document = $minutes->recordPrint($model, $user, $request, 'pdf');
        $data = $minutes->presentData($model, $document);

        return $print->pdf($data, $data['filename']);
    }

    public function docx(Request $request, AssessmentAdminScopeService $scope, AssessmentMinuteService $minutes, PrintDocumentService $print, int $minute): Response
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->findMinute($user, $scope, $minute);
        Gate::authorize('print', $model);
        $document = $minutes->recordPrint($model, $user, $request, 'docx');
        $data = $minutes->presentData($model, $document);

        return $print->docx($data, $data['filename']);
    }

    private function findMinute(User $user, AssessmentAdminScopeService $scope, int $minuteId): AssessmentAdminMinute
    {
        $minute = $scope->minutes($user)->whereKey($minuteId)->first();
        abort_if($minute === null, 404);

        return $minute;
    }
}
