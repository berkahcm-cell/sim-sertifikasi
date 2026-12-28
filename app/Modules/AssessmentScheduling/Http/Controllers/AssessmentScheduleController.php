<?php

namespace App\Modules\AssessmentScheduling\Http\Controllers;

use App\Enums\ScheduleStatus;
use App\Models\User;
use App\Modules\AssessmentScheduling\Http\Requests\CancelAssessmentScheduleRequest;
use App\Modules\AssessmentScheduling\Http\Requests\RescheduleAssessmentScheduleRequest;
use App\Modules\AssessmentScheduling\Http\Requests\StoreAssessmentScheduleRequest;
use App\Modules\AssessmentScheduling\Http\Requests\UpdateAssessmentScheduleRequest;
use App\Modules\AssessmentScheduling\Services\AssessmentScheduleService;
use App\Modules\PublicPortal\Http\Requests\SchedulePublicationRequest;
use App\Modules\PublicPortal\Services\PublicPublicationService;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\SchemeManagement\Models\SchemeVersion;
use App\Modules\TUKManagement\Models\Tuk;
use App\Support\Rbac\DataScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssessmentScheduleController extends Controller
{
    public function __construct(
        private readonly AssessmentScheduleService $schedules,
        private readonly DataScope $scope,
        private readonly PublicPublicationService $publications,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', AssessmentSchedule::class);

        $filters = $this->filters($request);
        $query = $this->filteredQuery($request, $filters);

        $sort = in_array($filters['sort'] ?? '', ['schedule_number', 'title', 'assessment_date', 'status', 'participant_capacity', 'participant_count'], true)
            ? $filters['sort']
            : 'assessment_date';
        $direction = ($filters['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $schedules = $query->clone()
            ->with(['scheme:id,name,code', 'mitra:id,name', 'tuk:id,name', 'schemeVersion:id,version'])
            ->orderBy($sort, $direction)
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('assessment-schedules.admin.index', [
            'schedules' => $schedules,
            'filters' => $filters,
            'stats' => $this->stats($query->clone()),
            'statuses' => ScheduleStatus::options(),
            'schemes' => Scheme::query()->orderBy('name')->get(['id', 'name', 'code']),
            'mitras' => $this->scope->mitras($request->user())->orderBy('name')->get(['id', 'name']),
            'tuks' => $this->scope->tuks($request->user())->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', AssessmentSchedule::class);

        return view('assessment-schedules.admin.create', [
            ...$this->formOptions($request),
            'schedule' => new AssessmentSchedule,
        ]);
    }

    public function store(StoreAssessmentScheduleRequest $request): RedirectResponse
    {
        Gate::authorize('create', AssessmentSchedule::class);

        /** @var User $actor */
        $actor = $request->user();

        $schedule = $this->schedules->create($request->validated(), $actor, $request);

        return redirect()->route('assessment-schedules.show', $schedule)
            ->with('success', 'Jadwal asesmen '.$schedule->displayNumber().' berhasil dibuat sebagai draf.');
    }

    public function show(Request $request, AssessmentSchedule $schedule): View
    {
        Gate::authorize('view', $schedule);

        $schedule->load([
            'scheme.currentVersion',
            'schemeVersion',
            'mitra',
            'tuk',
            'creator',
            'updater',
            'histories.actor',
            'scheduleApplicants.registration.applicant',
            'scheduleApplicants.transferredToSchedule',
        ]);

        return view('assessment-schedules.admin.show', [
            'schedule' => $schedule,
            'histories' => $schedule->histories,
            'participants' => $schedule->scheduleApplicants->sortByDesc('id'),
            'canManageParticipants' => Gate::allows('manageParticipants', $schedule),
            'canUpdate' => Gate::allows('update', $schedule),
            'canPublish' => Gate::allows('publish', $schedule),
            'canConfirm' => Gate::allows('confirm', $schedule),
            'canCancel' => Gate::allows('cancel', $schedule),
            'canReschedule' => Gate::allows('reschedule', $schedule),
            'canPublishPublic' => Gate::allows('publishPublicly', $schedule),
            'availableTargets' => $this->scope->schedules($request->user())
                ->whereKeyNot($schedule->getKey())
                ->whereIn('status', [ScheduleStatus::Open->value, ScheduleStatus::Full->value, ScheduleStatus::Scheduled->value])
                ->orderBy('assessment_date')
                ->get(['id', 'schedule_number', 'assessment_date', 'start_time', 'participant_capacity', 'participant_count']),
        ]);
    }

    public function edit(Request $request, AssessmentSchedule $schedule): View
    {
        Gate::authorize('update', $schedule);

        return view('assessment-schedules.admin.edit', [
            ...$this->formOptions($request),
            'schedule' => $schedule,
        ]);
    }

    public function update(UpdateAssessmentScheduleRequest $request, AssessmentSchedule $schedule): RedirectResponse
    {
        Gate::authorize('update', $schedule);

        /** @var User $actor */
        $actor = $request->user();

        $this->schedules->update($schedule, $request->validated(), $actor, $request);

        return redirect()->route('assessment-schedules.show', $schedule)
            ->with('success', 'Jadwal asesmen berhasil diperbarui.');
    }

    public function publish(Request $request, AssessmentSchedule $schedule): RedirectResponse
    {
        Gate::authorize('publish', $schedule);

        /** @var User $actor */
        $actor = $request->user();

        $this->schedules->publish($schedule, $actor, $request);

        return redirect()->route('assessment-schedules.show', $schedule)
            ->with('success', 'Jadwal asesmen dibuka untuk pendaftaran peserta.');
    }

    public function confirm(Request $request, AssessmentSchedule $schedule): RedirectResponse
    {
        Gate::authorize('confirm', $schedule);

        /** @var User $actor */
        $actor = $request->user();

        $this->schedules->confirm($schedule, $actor, $request);

        return redirect()->route('assessment-schedules.show', $schedule)
            ->with('success', 'Jadwal asesmen dikonfirmasi.');
    }

    public function start(Request $request, AssessmentSchedule $schedule): RedirectResponse
    {
        Gate::authorize('confirm', $schedule);

        /** @var User $actor */
        $actor = $request->user();

        $this->schedules->start($schedule, $actor, $request);

        return redirect()->route('assessment-schedules.show', $schedule)
            ->with('success', 'Jadwal asesmen ditandai berlangsung.');
    }

    public function complete(Request $request, AssessmentSchedule $schedule): RedirectResponse
    {
        Gate::authorize('confirm', $schedule);

        /** @var User $actor */
        $actor = $request->user();

        $this->schedules->complete($schedule, $actor, $request);

        return redirect()->route('assessment-schedules.show', $schedule)
            ->with('success', 'Jadwal asesmen ditandai selesai.');
    }

    public function cancel(CancelAssessmentScheduleRequest $request, AssessmentSchedule $schedule): RedirectResponse
    {
        Gate::authorize('cancel', $schedule);

        /** @var User $actor */
        $actor = $request->user();

        $this->schedules->cancel($schedule, (string) $request->validated('reason'), $actor, $request);

        return redirect()->route('assessment-schedules.show', $schedule)
            ->with('success', 'Jadwal asesmen dibatalkan dengan alasan tercatat.');
    }

    public function reschedule(RescheduleAssessmentScheduleRequest $request, AssessmentSchedule $schedule): RedirectResponse
    {
        Gate::authorize('reschedule', $schedule);

        /** @var User $actor */
        $actor = $request->user();

        $new = $this->schedules->reschedule($schedule, $request->validated(), $actor, $request);

        return redirect()->route('assessment-schedules.show', $new)
            ->with('success', 'Jadwal dijadwalkan ulang. Jadwal lama tetap tersimpan sebagai riwayat.');
    }

    public function updatePublication(SchedulePublicationRequest $request, AssessmentSchedule $schedule): RedirectResponse
    {
        Gate::authorize('publishPublicly', $schedule);

        /** @var User $actor */
        $actor = $request->user();

        $this->publications->updateSchedulePublication($schedule, $request->validated(), $actor, $request);

        return redirect()->route('assessment-schedules.show', $schedule)
            ->with('success', 'Pengaturan publikasi jadwal pada portal publik berhasil disimpan.');
    }

    public function destroyDraft(Request $request, AssessmentSchedule $schedule): RedirectResponse
    {
        Gate::authorize('deleteDraft', $schedule);

        /** @var User $actor */
        $actor = $request->user();

        $this->schedules->deleteDraft($schedule, $actor, $request);

        return redirect()->route('assessment-schedules.index')
            ->with('success', 'Jadwal draf berhasil dihapus.');
    }

    public function calendar(Request $request): View
    {
        Gate::authorize('viewCalendar', AssessmentSchedule::class);

        return view('assessment-schedules.admin.calendar', [
            'statuses' => ScheduleStatus::options(),
            'schemes' => Scheme::query()->orderBy('name')->get(['id', 'name', 'code']),
            'mitras' => $this->scope->mitras($request->user())->orderBy('name')->get(['id', 'name']),
            'tuks' => $this->scope->tuks($request->user())->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function calendarEvents(Request $request): JsonResponse
    {
        Gate::authorize('viewCalendar', AssessmentSchedule::class);

        $data = $request->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after_or_equal:start'],
            'scheme_id' => ['nullable', 'integer'],
            'mitra_id' => ['nullable', 'integer'],
            'tuk_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(ScheduleStatus::values())],
        ]);

        $events = $this->scope->schedules($request->user())
            ->with(['scheme:id,name', 'tuk:id,name'])
            ->betweenDates($data['start'], $data['end'])
            ->when($data['scheme_id'] ?? null, fn ($query, $id) => $query->where('scheme_id', $id))
            ->when($data['mitra_id'] ?? null, fn ($query, $id) => $query->where('mitra_id', $id))
            ->when($data['tuk_id'] ?? null, fn ($query, $id) => $query->where('tuk_id', $id))
            ->when($data['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderBy('assessment_date')
            ->orderBy('start_time')
            ->get();

        return response()->json([
            'events' => $events->map(fn (AssessmentSchedule $schedule): array => [
                'id' => $schedule->getKey(),
                'title' => $schedule->displayTitle(),
                'start' => $schedule->assessment_date?->toDateString().'T'.substr((string) $schedule->start_time, 0, 5),
                'end' => $schedule->assessment_date?->toDateString().'T'.substr((string) $schedule->end_time, 0, 5),
                'url' => route('assessment-schedules.show', $schedule),
                'color' => $this->statusColor($schedule->status),
                'extendedProps' => [
                    'number' => $schedule->schedule_number,
                    'status' => $schedule->status->label(),
                    'scheme' => $schedule->scheme?->name,
                    'tuk' => $schedule->tuk?->name,
                    'capacity' => $schedule->participant_count.' / '.$schedule->participant_capacity,
                ],
            ])->values(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', AssessmentSchedule::class);

        $filters = $this->filters($request);
        $schedules = $this->filteredQuery($request, $filters)
            ->with(['scheme:id,name', 'mitra:id,name', 'tuk:id,name'])
            ->orderBy('assessment_date')
            ->orderBy('start_time')
            ->get();

        return response()->streamDownload(function () use ($schedules): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Nomor', 'Judul', 'Skema', 'Mitra', 'TUK', 'Tanggal', 'Mulai', 'Selesai', 'Kapasitas', 'Peserta', 'Status']);

            foreach ($schedules as $schedule) {
                fputcsv($handle, [
                    $schedule->schedule_number,
                    $schedule->title,
                    $schedule->scheme?->name,
                    $schedule->mitra?->name,
                    $schedule->tuk?->name,
                    $schedule->assessment_date?->format('Y-m-d'),
                    substr((string) $schedule->start_time, 0, 5),
                    substr((string) $schedule->end_time, 0, 5),
                    $schedule->participant_capacity,
                    $schedule->participant_count,
                    $schedule->status->label(),
                ]);
            }

            fclose($handle);
        }, 'jadwal-asesmen-'.now()->format('Ymd_His').'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(ScheduleStatus::values())],
            'scheme_id' => ['nullable', 'integer', 'exists:schemes,id'],
            'mitra_id' => ['nullable', 'integer', 'exists:mitras,id'],
            'tuk_id' => ['nullable', 'integer', 'exists:tuks,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'sort' => ['nullable', 'string', 'max:40'],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filteredQuery(Request $request, array $filters)
    {
        return $this->scope->schedules($request->user())
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['scheme_id'] ?? null, fn ($query, $id) => $query->where('scheme_id', $id))
            ->when($filters['mitra_id'] ?? null, fn ($query, $id) => $query->where('mitra_id', $id))
            ->when($filters['tuk_id'] ?? null, fn ($query, $id) => $query->where('tuk_id', $id))
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('assessment_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('assessment_date', '<=', $date));
    }

    /**
     * @return array<string, int>
     */
    private function stats($query): array
    {
        $countBy = fn (array $statuses): int => (clone $query)->whereIn('status', $statuses)->count();

        return [
            'total' => (clone $query)->count(),
            'draft' => $countBy([ScheduleStatus::Draft->value, ScheduleStatus::Unscheduled->value]),
            'open' => $countBy([ScheduleStatus::Open->value, ScheduleStatus::Scheduled->value]),
            'full' => $countBy([ScheduleStatus::Full->value]),
            'confirmed' => $countBy([ScheduleStatus::Confirmed->value]),
            'in_progress' => $countBy([ScheduleStatus::InProgress->value]),
            'completed' => $countBy([ScheduleStatus::Completed->value]),
            'cancelled' => $countBy([ScheduleStatus::Cancelled->value]),
            'rescheduled' => $countBy([ScheduleStatus::Rescheduled->value]),
            'participants' => (int) (clone $query)->sum('participant_count'),
            'upcoming' => (clone $query)->whereDate('assessment_date', '>=', now()->toDateString())
                ->whereIn('status', ScheduleStatus::activeValues())
                ->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(Request $request): array
    {
        $mitras = $this->scope->mitras($request->user())
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        return [
            'schemes' => Scheme::query()->published()->orderBy('name')->get(['id', 'name', 'code', 'version']),
            'mitras' => $mitras,
            'tuks' => Tuk::query()
                ->whereIn('mitra_id', $mitras->pluck('id'))
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'mitra_id', 'name', 'code', 'address']),
            'schemeVersions' => SchemeVersion::query()
                ->whereIn('scheme_id', Scheme::query()->published()->select('id'))
                ->orderByDesc('is_current')
                ->orderByDesc('id')
                ->get(['id', 'scheme_id', 'version', 'is_current']),
        ];
    }

    private function statusColor(ScheduleStatus $status): string
    {
        return match ($status) {
            ScheduleStatus::Draft, ScheduleStatus::Unscheduled => '#6c757d',
            ScheduleStatus::Open, ScheduleStatus::Scheduled => '#0dcaf0',
            ScheduleStatus::Full => '#ffc107',
            ScheduleStatus::Confirmed, ScheduleStatus::InProgress => '#0d6efd',
            ScheduleStatus::Completed => '#198754',
            ScheduleStatus::Rescheduled => '#fd7e14',
            ScheduleStatus::Cancelled => '#dc3545',
        };
    }
}
