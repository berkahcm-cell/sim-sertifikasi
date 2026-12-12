<?php

namespace App\Modules\ApplicantManagement\Http\Controllers;

use App\Enums\EntityStatus;
use App\Modules\ApplicantManagement\Http\Requests\UpdateApplicantProfileRequest;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\ApplicantManagement\Services\ApplicantProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ApplicantProfileController extends Controller
{
    public function __construct(private readonly ApplicantProfileService $profiles) {}

    public function edit(Request $request): View
    {
        $applicant = $this->applicantFor($request);

        Gate::authorize('update', $applicant);

        return view('applicants.profile', [
            'applicant' => $applicant,
            'educationLevels' => config('sim_serti.applicant_education_levels', []),
            'missingFields' => $applicant->missingProfileFields(),
        ]);
    }

    public function update(UpdateApplicantProfileRequest $request): RedirectResponse
    {
        $applicant = $this->applicantFor($request);

        Gate::authorize('update', $applicant);

        $this->profiles->updateProfile($applicant, $request->validated(), $request->user(), $request);

        return redirect()->route('applicant.profile.edit')
            ->with('success', 'Profil Asesi berhasil diperbarui.');
    }

    private function applicantFor(Request $request): Applicant
    {
        $user = $request->user();

        return Applicant::query()->firstOrCreate(
            ['user_id' => $user->getKey()],
            [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'status' => EntityStatus::Active,
                'is_active' => true,
            ],
        );
    }
}
