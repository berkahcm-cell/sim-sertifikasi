<?php

namespace App\Modules\AssessmentScheduling\Http\Controllers;

use App\Enums\Apl02Status;
use App\Enums\FormStatus;
use App\Enums\RegistrationStatus;
use App\Enums\ScheduleApplicantStatus;
use App\Enums\ScheduleStatus;
use App\Models\User;
use App\Modules\AssessmentScheduling\Http\Requests\BulkScheduleParticipantRequest;
use App\Modules\AssessmentScheduling\Http\Requests\CancelAssessmentScheduleRequest;
use App\Modules\AssessmentScheduling\Http\Requests\StoreScheduleParticipantRequest;
use App\Modules\AssessmentScheduling\Http\Requests\TransferScheduleParticipantRequest;
use App\Modules\AssessmentScheduling\Services\AssessmentScheduleService;
use App\Modules\Registration\Models\Registration;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\Scheduling\Models\ScheduleApplicant;
use App\Support\Rbac\DataScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ScheduleParticipantController extends Controller
{
    public function __construct(
        private readonly AssessmentScheduleService $schedules,
        private readonly DataScope $scope,
    ) {}

    public function index(Request $request, AssessmentSchedule $schedule): View
    {
        Gate::authorize('manageParticipants', $schedule);

        $schedule->load(['scheme:id,name,code', 'tuk:id,name', 'scheduleApplicants.registration.applicant']);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'scheme_id' => ['nullable', 'integer'],
            'mitra_id' => ['nullable', 'integer'],
        ]);

        $ready = $this->scope->registrations($request->user())
            ->where('status', RegistrationStatus::Verified->value)
            ->where('scheme_id', $schedule->scheme_id)
            ->when($schedule->mitra_id, fn ($query, $mitraId) => $query->where('mitra_id', $mitraId))
            ->whereHas('apl01Form', fn ($query) => $query->where('status', FormStatus::Verified->value))
            ->whereHas('apl02Form', fn ($query) => $query->where('status', Apl02Status::Accepted->value))
            ->whereNotIn('id', ScheduleApplicant::query()
                ->select('registration_id')
                ->whereIn('status', ScheduleApplicantStatus::occupyingValues())
                ->whereHas('schedule', fn ($query) => $query->whereIn('status', ScheduleStatus::activeValues())))
            ->search($filters['search'] ?? null)
            ->when($filters['scheme_id'] ?? null, fn ($query, $id) => $query->where('scheme_id', $id))
            ->when($filters['mitra_id'] ?? null, fn ($query, $id) => $query->where('mitra_id', $id))
            ->with(['applicant:id,name,email', 'scheme:id,name,code', 'mitra:id,name'])
            ->orderBy('registration_number')
            ->paginate(20)
            ->withQueryString();

        return view('assessment-schedules.admin.participants', [
            'schedule' => $schedule,
            'participants' => $schedule->scheduleApplicants->sortByDesc('id'),
            'readyRegistrations' => $ready,
            'filters' => $filters,
            'canAdd' => $schedule->status->allowsParticipantChanges(),
            'availableTargets' => $this->scope->schedules($request->user())
                ->whereKeyNot($schedule->getKey())
                ->whereIn('status', [ScheduleStatus::Open->value, ScheduleStatus::Full->value, ScheduleStatus::Scheduled->value])
                ->orderBy('assessment_date')
                ->get(['id', 'schedule_number', 'assessment_date', 'start_time', 'participant_capacity', 'participant_count']),
        ]);
    }

    public function store(StoreScheduleParticipantRequest $request, AssessmentSchedule $schedule): RedirectResponse
    {
        Gate::authorize('manageParticipants', $schedule);

        /** @var User $actor */
        $actor = $request->user();
        $registration = Registration::query()->findOrFail($request->validated('registration_id'));

        $this->schedules->addParticipant($schedule, $registration, $actor, $request, $request->validated('notes'));

        return redirect()->route('assessment-schedules.participants.index', $schedule)
            ->with('success', 'Peserta '.$registration->displayNumber().' berhasil ditambahkan.');
    }

    public function bulk(BulkScheduleParticipantRequest $request, AssessmentSchedule $schedule): RedirectResponse
    {
        Gate::authorize('manageParticipants', $schedule);

        /** @var User $actor */
        $actor = $request->user();

        $results = $this->schedules->bulkAddParticipants(
            $schedule,
            $request->validated('registration_ids'),
            $actor,
            $request,
        );

        $success = collect($results)->where('success', true)->count();
        $failed = count($results) - $success;

        return redirect()->route('assessment-schedules.participants.index', $schedule)
            ->with('bulk_results', $results)
            ->with($success > 0 ? 'success' : 'error', "{$success} peserta berhasil ditambahkan, {$failed} gagal. Lihat rincian per peserta.");
    }

    public function confirm(Request $request, AssessmentSchedule $schedule, ScheduleApplicant $participant): RedirectResponse
    {
        Gate::authorize('manageParticipants', $schedule);
        $this->assertBelongsTo($schedule, $participant);

        /** @var User $actor */
        $actor = $request->user();

        $this->schedules->confirmParticipant($participant, $actor, $request);

        return redirect()->route('assessment-schedules.participants.index', $schedule)
            ->with('success', 'Keikutsertaan peserta dikonfirmasi.');
    }

    public function cancel(
        CancelAssessmentScheduleRequest $request,
        AssessmentSchedule $schedule,
        ScheduleApplicant $participant,
    ): RedirectResponse {
        Gate::authorize('manageParticipants', $schedule);
        $this->assertBelongsTo($schedule, $participant);

        /** @var User $actor */
        $actor = $request->user();

        $this->schedules->cancelParticipant($participant, (string) $request->validated('reason'), $actor, $request);

        return redirect()->route('assessment-schedules.participants.index', $schedule)
            ->with('success', 'Keikutsertaan peserta dibatalkan dengan alasan tercatat.');
    }

    public function transfer(
        TransferScheduleParticipantRequest $request,
        AssessmentSchedule $schedule,
        ScheduleApplicant $participant,
    ): RedirectResponse {
        Gate::authorize('manageParticipants', $schedule);
        $this->assertBelongsTo($schedule, $participant);

        /** @var User $actor */
        $actor = $request->user();

        $target = AssessmentSchedule::query()->findOrFail($request->validated('target_schedule_id'));
        Gate::authorize('manageParticipants', $target);

        $this->schedules->transferParticipant(
            $participant,
            $target,
            (string) $request->validated('reason'),
            $actor,
            $request,
        );

        return redirect()->route('assessment-schedules.participants.index', $schedule)
            ->with('success', 'Peserta dipindahkan ke jadwal '.$target->displayNumber().'.');
    }

    private function assertBelongsTo(AssessmentSchedule $schedule, ScheduleApplicant $participant): void
    {
        if ((int) $participant->assessment_schedule_id !== (int) $schedule->getKey()) {
            throw ValidationException::withMessages(['participant' => 'Peserta bukan bagian dari jadwal ini.']);
        }
    }
}
