<?php

namespace App\Modules\PublicPortal\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\PublicPortal\Http\Requests\SchedulePublicationRequest;
use App\Modules\PublicPortal\Services\PublicPublicationService;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\SchemeManagement\Models\Scheme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PublicationController extends Controller
{
    public function __construct(private readonly PublicPublicationService $publications) {}

    public function index(Request $request): View
    {
        $this->authorizePublication($request);

        return view('public-portal.admin.publications.index', [
            'schemes' => Scheme::query()
                ->withCount('publicCertificationFees')
                ->orderBy('name')
                ->paginate(10, ['*'], 'schemes_page')
                ->withQueryString(),
            'schedules' => AssessmentSchedule::query()
                ->with(['scheme:id,name', 'tuk:id,name', 'mitra:id,name'])
                ->orderByDesc('assessment_date')
                ->orderByDesc('id')
                ->paginate(10, ['*'], 'schedules_page')
                ->withQueryString(),
        ]);
    }

    public function publishScheme(Request $request, Scheme $scheme): RedirectResponse
    {
        $this->authorizePublication($request);
        /** @var User $actor */
        $actor = $request->user();

        $this->publications->publishScheme($scheme, $actor, $request);

        return back()->with('success', 'Skema berhasil dipublikasikan ke portal publik.');
    }

    public function unpublishScheme(Request $request, Scheme $scheme): RedirectResponse
    {
        $this->authorizePublication($request);
        /** @var User $actor */
        $actor = $request->user();

        $this->publications->unpublishScheme($scheme, $actor, $request);

        return back()->with('success', 'Publikasi skema berhasil ditarik dari portal publik.');
    }

    public function updateSchedule(SchedulePublicationRequest $request, AssessmentSchedule $schedule): RedirectResponse
    {
        Gate::authorize('publishPublicly', $schedule);
        /** @var User $actor */
        $actor = $request->user();

        $this->publications->updateSchedulePublication($schedule, $request->validated(), $actor, $request);

        return back()->with('success', 'Pengaturan publikasi jadwal berhasil disimpan.');
    }

    private function authorizePublication(Request $request): void
    {
        abort_unless($request->user()?->can('public_portal.manage-publications'), 403);
    }
}
