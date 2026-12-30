<?php

namespace App\Modules\UserManagement\Http\Controllers;

use App\Models\User;
use App\Modules\UserManagement\Models\AssessorRegistrationRequest;
use App\Modules\UserManagement\Services\AssessorSelfRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AssessorRegistrationVerificationController extends Controller
{
    public function __construct(
        private readonly AssessorSelfRegistrationService $registrations,
    ) {}

    public function index(Request $request): View
    {
        $this->authorizePermission($request, 'assessor_registrations.view');

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(['pending_verification', 'verified', 'expired', 'rejected'])],
        ]);

        $query = AssessorRegistrationRequest::query()
            ->with(['verifier:id,name', 'rejecter:id,name'])
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, function ($builder, string $status): void {
                if ($status === 'expired') {
                    $builder->where(function ($q): void {
                        $q->where('status', 'expired')
                            ->orWhere(function ($pending): void {
                                $pending->where('status', 'pending_verification')
                                    ->where('expires_at', '<=', now());
                            });
                    });

                    return;
                }

                $builder->where('status', $status);
            })
            ->latest('id');

        $base = AssessorRegistrationRequest::query();

        return view('assessors.admin.registration-verifications.index', [
            'registrations' => $query->paginate(15)->withQueryString(),
            'filters' => $filters,
            'stats' => [
                'pending' => (clone $base)->where('status', 'pending_verification')->where('expires_at', '>', now())->count(),
                'verified' => (clone $base)->where('status', 'verified')->count(),
                'expired' => (clone $base)->where(function ($q): void {
                    $q->where('status', 'expired')
                        ->orWhere(function ($pending): void {
                            $pending->where('status', 'pending_verification')->where('expires_at', '<=', now());
                        });
                })->count(),
                'rejected' => (clone $base)->where('status', 'rejected')->count(),
            ],
        ]);
    }

    public function show(Request $request, AssessorRegistrationRequest $registration): View
    {
        $this->authorizePermission($request, 'assessor_registrations.view');

        $registration->load([
            'verifier:id,name,email',
            'rejecter:id,name,email',
            'user:id,name,email,is_active',
            'assessor:id,registration_number,name,email,user_id',
        ]);

        return view('assessors.admin.registration-verifications.show', [
            'registration' => $registration,
            'canVerify' => $request->user()->can('assessor_registrations.verify'),
            'canResend' => $request->user()->can('assessor_registrations.resend'),
            'canReject' => $request->user()->can('assessor_registrations.reject'),
        ]);
    }

    public function verify(Request $request, AssessorRegistrationRequest $registration): RedirectResponse
    {
        $this->authorizePermission($request, 'assessor_registrations.verify');

        /** @var User $actor */
        $actor = $request->user();

        try {
            $result = $this->registrations->verifyByAdmin($registration, $actor, $request);
        } catch (ValidationException $exception) {
            return redirect()
                ->route('assessor-registrations.show', $registration)
                ->withErrors($exception->errors());
        }

        return redirect()
            ->route('assessor-registrations.show', $registration)
            ->with('success', "Akun asesor {$result['user']->name} berhasil diverifikasi dan diaktifkan.");
    }

    public function resend(Request $request, AssessorRegistrationRequest $registration): RedirectResponse
    {
        $this->authorizePermission($request, 'assessor_registrations.resend');

        /** @var User $actor */
        $actor = $request->user();

        try {
            $sent = $this->registrations->resendVerification($registration, $actor, $request);
        } catch (ValidationException $exception) {
            return redirect()
                ->route('assessor-registrations.show', $registration)
                ->withErrors($exception->errors());
        }

        return redirect()
            ->route('assessor-registrations.show', $registration)
            ->with($sent ? 'success' : 'warning', $sent
                ? 'Email verifikasi berhasil dikirim ulang.'
                : 'Permintaan kirim ulang dicatat, tetapi email gagal dikirim. Periksa pengaturan SMTP dan log aplikasi.');
    }

    public function reject(Request $request, AssessorRegistrationRequest $registration): RedirectResponse
    {
        $this->authorizePermission($request, 'assessor_registrations.reject');

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->registrations->reject($registration, $actor, (string) $validated['reason'], $request);
        } catch (ValidationException $exception) {
            return redirect()
                ->route('assessor-registrations.show', $registration)
                ->withErrors($exception->errors());
        }

        return redirect()
            ->route('assessor-registrations.show', $registration)
            ->with('success', 'Pendaftaran akun asesor berhasil ditolak.');
    }

    private function authorizePermission(Request $request, string $permission): void
    {
        abort_unless($request->user()?->can($permission), 403);
    }
}
