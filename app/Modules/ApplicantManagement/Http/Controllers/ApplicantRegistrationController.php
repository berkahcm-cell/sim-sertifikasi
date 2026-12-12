<?php

namespace App\Modules\ApplicantManagement\Http\Controllers;

use App\Modules\ApplicantManagement\Http\Requests\StoreApplicantAccountRequest;
use App\Modules\ApplicantManagement\Services\ApplicantProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ApplicantRegistrationController extends Controller
{
    public function __construct(private readonly ApplicantProfileService $profiles) {}

    public function create(): View
    {
        return view('applicants.register', [
            'educationLevels' => config('sim_serti.applicant_education_levels', []),
        ]);
    }

    public function store(StoreApplicantAccountRequest $request): RedirectResponse
    {
        $result = $this->profiles->registerAccount($request->validated(), $request);

        Auth::login($result['user']);
        $request->session()->regenerate();

        return redirect()->route('applicant.profile.edit')
            ->with('success', 'Akun berhasil dibuat. Lengkapi profil Anda, lalu mulai pendaftaran sertifikasi.');
    }
}
