<?php

namespace App\Modules\UserManagement\Http\Controllers;

use App\Models\User;
use App\Modules\UserManagement\Http\Requests\StoreAssessorQualificationRequest;
use App\Modules\UserManagement\Http\Requests\UpdateAssessorQualificationRequest;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Models\AssessorQualification;
use App\Modules\UserManagement\Services\AssessorManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AssessorQualificationController extends Controller
{
    public function __construct(
        private readonly AssessorManagementService $assessors,
    ) {}

    public function index(Request $request, Assessor $assessor): View
    {
        Gate::authorize('view', $assessor);

        return view('assessors.qualifications', [
            'assessor' => $assessor,
            'qualifications' => $assessor->qualifications()->orderByDesc('issued_at')->orderBy('name')->get(),
            'types' => config('sim_serti.assessor_qualification_types', []),
            'canManage' => $request->user()?->can('manageQualifications', $assessor) ?? false,
        ]);
    }

    public function store(StoreAssessorQualificationRequest $request, Assessor $assessor): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $qualification = $this->assessors->createQualification($assessor, $request->validated(), $actor, $request);

        return redirect()->route('assessors.qualifications.index', $assessor)
            ->with('success', "Kualifikasi {$qualification->name} berhasil ditambahkan.");
    }

    public function update(UpdateAssessorQualificationRequest $request, Assessor $assessor, int $qualification): RedirectResponse
    {
        $target = $this->resolveQualification($assessor, $qualification);

        /** @var User $actor */
        $actor = $request->user();

        $this->assessors->updateQualification($assessor, $target, $request->validated(), $actor, $request);

        return redirect()->route('assessors.qualifications.index', $assessor)
            ->with('success', "Kualifikasi {$target->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, Assessor $assessor, int $qualification): RedirectResponse
    {
        Gate::authorize('manageQualifications', $assessor);

        $target = $this->resolveQualification($assessor, $qualification);

        /** @var User $actor */
        $actor = $request->user();

        $this->assessors->deleteQualification($assessor, $target, $actor, $request);

        return redirect()->route('assessors.qualifications.index', $assessor)
            ->with('success', "Kualifikasi {$target->name} berhasil dihapus.");
    }

    private function resolveQualification(Assessor $assessor, int $qualificationId): AssessorQualification
    {
        return $assessor->qualifications()->whereKey($qualificationId)->firstOrFail();
    }
}
