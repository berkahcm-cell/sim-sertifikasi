<?php

namespace App\Modules\UserManagement\Http\Controllers\Public;

use App\Modules\UserManagement\Http\Requests\RegisterAssessorRequest;
use App\Modules\UserManagement\Models\AssessorRegistrationRequest;
use App\Modules\UserManagement\Services\AssessorSelfRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AssessorRegistrationController extends Controller
{
    public function __construct(
        private readonly AssessorSelfRegistrationService $registrations,
    ) {}

    public function show(): View
    {
        return view('assessors.public.register');
    }

    public function store(RegisterAssessorRequest $request): RedirectResponse
    {
        /** @var array<string, mixed> $data */
        $data = $request->safe()->except(['website']);

        $registration = $this->registrations->register($data, $request);

        return redirect()
            ->route('register.asesor.status', ['registration' => $registration->uuid])
            ->with('status', 'Pendaftaran diterima. Silakan periksa email Anda dan klik tautan verifikasi untuk mengaktifkan akun Asesor.');
    }

    public function showVerify(Request $request, string $registration): View
    {
        $registration = $this->findRegistration($registration);

        return view('assessors.public.verify', [
            'registration' => $registration,
            'verifyUrl' => $request->fullUrl(),
        ]);
    }

    public function verify(Request $request, string $registration): RedirectResponse
    {
        $registration = $this->findRegistration($registration);

        try {
            $this->registrations->verify($registration, $request);
        } catch (ValidationException $exception) {
            return redirect()
                ->route('register.asesor.status', ['registration' => $registration->uuid])
                ->withErrors($exception->errors());
        }

        return redirect()
            ->route('register.asesor.status', ['registration' => $registration->uuid])
            ->with('success', 'Email berhasil diverifikasi. Akun Asesor Anda sudah aktif dan dapat digunakan untuk masuk.');
    }

    public function status(Request $request, ?string $registration = null): View
    {
        $record = null;

        if ($registration !== null && $registration !== '') {
            $record = AssessorRegistrationRequest::query()->where('uuid', $registration)->firstOrFail();
        } elseif ($request->filled('email')) {
            $email = strtolower(trim((string) $request->query('email')));
            $record = AssessorRegistrationRequest::query()
                ->whereRaw('lower(email) = ?', [$email])
                ->latest('id')
                ->first();
        }

        return view('assessors.public.status', [
            'registration' => $record,
            'lookupEmail' => old('email', $request->query('email')),
        ]);
    }

    private function findRegistration(string $uuid): AssessorRegistrationRequest
    {
        return AssessorRegistrationRequest::query()->where('uuid', $uuid)->firstOrFail();
    }
}
