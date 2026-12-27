<?php

namespace App\Modules\Applicants\Http\Controllers\Public;

use App\Modules\Applicants\Http\Requests\RegisterApplicantRequest;
use App\Modules\Applicants\Models\ApplicantRegistrationRequest;
use App\Modules\Applicants\Services\ApplicantSelfRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ApplicantRegistrationController extends Controller
{
    public function __construct(
        private readonly ApplicantSelfRegistrationService $registrations,
    ) {}

    public function show(): View
    {
        return view('applicants.public.register');
    }

    public function store(RegisterApplicantRequest $request): RedirectResponse
    {
        /** @var array<string, mixed> $data */
        $data = $request->safe()->except(['website']);

        $registration = $this->registrations->register($data, $request);

        return redirect()
            ->route('register.asesi.status', ['registration' => $registration->uuid])
            ->with('status', 'Pendaftaran diterima. Silakan periksa email Anda dan klik tautan verifikasi untuk mengaktifkan akun.');
    }

    public function showVerify(Request $request, string $registration): View
    {
        $registration = $this->findRegistration($registration);

        return view('applicants.public.verify', [
            'registration' => $registration,
            'verifyUrl' => $request->fullUrl(),
        ]);
    }

    public function verify(Request $request, string $registration): RedirectResponse
    {
        $registration = $this->findRegistration($registration);

        try {
            $result = $this->registrations->verify($registration, $request);
        } catch (ValidationException $exception) {
            return redirect()
                ->route('register.asesi.status', ['registration' => $registration->uuid])
                ->withErrors($exception->errors());
        }

        return redirect()
            ->route('register.asesi.status', ['registration' => $registration->uuid])
            ->with('success', 'Email berhasil diverifikasi. Akun Asesi Anda sudah aktif dan dapat digunakan untuk masuk.');
    }

    public function status(Request $request, ?string $registration = null): View
    {
        $record = null;

        if ($registration !== null && $registration !== '') {
            $record = ApplicantRegistrationRequest::query()->where('uuid', $registration)->firstOrFail();
        } elseif ($request->filled('email')) {
            $email = strtolower(trim((string) $request->query('email')));
            $record = ApplicantRegistrationRequest::query()
                ->whereRaw('lower(email) = ?', [$email])
                ->latest('id')
                ->first();
        }

        return view('applicants.public.status', [
            'registration' => $record,
            'lookupEmail' => old('email', $request->query('email')),
        ]);
    }

    private function findRegistration(string $uuid): ApplicantRegistrationRequest
    {
        return ApplicantRegistrationRequest::query()->where('uuid', $uuid)->firstOrFail();
    }
}
