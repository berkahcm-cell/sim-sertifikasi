<?php

namespace App\Modules\PhysicalCertificationAdministration\Http\Controllers;

use App\Models\User;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentChecklist;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalAdminScopeService;
use App\Modules\PhysicalCertificationAdministration\Services\PhysicalChecklistService;
use App\Modules\PhysicalCertificationAdministration\Support\ChecklistCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class ChecklistController extends Controller
{
    public function __construct(
        private readonly PhysicalAdminScopeService $scope,
        private readonly PhysicalChecklistService $checklists,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        Gate::authorize('viewAny', PhysicalDocumentChecklist::class);
        $filters = $this->scope->filters($user, $request->query());

        $checklists = $this->scope->checklists($user)
            ->whereHas('schedule', fn (Builder $q) => $this->scope->applyScheduleFilters($q, $filters))
            ->with(['schedule', 'scheme', 'items', 'creator'])
            ->orderByDesc('id')
            ->paginate((int) config('sim_serti.physical_admin.per_page', 20))
            ->withQueryString();

        $activities = $this->scope->applyScheduleFilters($this->scope->schedules($user), $filters)
            ->with(['scheme', 'tuk'])
            ->orderByDesc('assessment_date')
            ->limit(100)
            ->get();

        $existing = $this->scope->checklists($user)->whereIn('assessment_schedule_id', $activities->pluck('id'))->get()->keyBy('assessment_schedule_id');

        return view('physical-certification-administration.checklists.index', [
            'checklists' => $checklists,
            'activities' => $activities,
            'existingBySchedule' => $existing,
            'filters' => $filters,
            'options' => $this->scope->options($user),
        ]);
    }

    public function ensure(Request $request, int $schedule): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can('physical-admin.checklists.manage'), 403);
        $scheduleModel = $this->scope->schedule($user, $schedule);
        $checklist = $this->checklists->ensureChecklist($user, $scheduleModel, 'administrasi_kegiatan', $request);

        return redirect()->route('admin.physical-admin.checklists.show', $checklist->id)->with('status', 'Checklist kelengkapan laporan siap diperbarui.');
    }

    public function show(Request $request, int $checklist): View
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->scope->checklist($user, $checklist);
        Gate::authorize('view', $model);
        $model->load(['items.completer', 'items.document', 'schedule.tuk', 'schedule.scheme', 'scheme', 'creator']);

        $documents = $this->scope->documents($user)
            ->where('assessment_schedule_id', $model->assessment_schedule_id)
            ->orderBy('document_type')
            ->get();

        return view('physical-certification-administration.checklists.show', [
            'checklist' => $model,
            'documents' => $documents,
            'categories' => ChecklistCategory::options(),
            'canManage' => $user->can('manage', $model),
        ]);
    }

    public function update(Request $request, int $checklist): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->scope->checklist($user, $checklist);
        Gate::authorize('manage', $model);

        $validated = $request->validate([
            'items' => ['required', 'array'],
            'items.*.label' => ['nullable', 'string', 'max:220'],
            'items.*.is_required' => ['nullable', 'boolean'],
            'items.*.is_completed' => ['nullable', 'boolean'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
            'new_item' => ['nullable', 'array'],
            'new_item.label' => ['nullable', 'string', 'max:220'],
            'new_item.category' => ['nullable', 'string', 'max:20'],
            'new_item.is_required' => ['nullable', 'boolean'],
        ]);

        $items = $validated['items'];
        if (! empty($validated['new_item']['label'])) {
            $items['new'] = $validated['new_item'];
        }
        $this->checklists->updateItems($model, $items, $user, $request);

        return back()->with('status', 'Checklist kelengkapan diperbarui.');
    }

    public function finalize(Request $request, int $checklist): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $model = $this->scope->checklist($user, $checklist);
        Gate::authorize('manage', $model);
        $this->checklists->finalize($model, $user, $request);

        return back()->with('status', 'Checklist kelengkapan difinalisasi.');
    }
}
