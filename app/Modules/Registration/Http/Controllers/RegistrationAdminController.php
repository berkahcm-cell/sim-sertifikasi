<?php

namespace App\Modules\Registration\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Models\User;
use App\Modules\Registration\Http\Requests\TransitionRegistrationRequest;
use App\Modules\Registration\Http\Requests\VerifyRegistrationAdministrationRequest;
use App\Modules\Registration\Models\Registration;
use App\Modules\Registration\Services\AdministrativeVerificationService;
use App\Modules\Registration\Services\RegistrationService;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Support\Rbac\DataScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegistrationAdminController extends Controller
{
    public function __construct(
        private readonly RegistrationService $registrations,
        private readonly AdministrativeVerificationService $administration,
        private readonly DataScope $scope,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Registration::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(RegistrationStatus::values())],
            'scheme_id' => ['nullable', 'integer', 'exists:schemes,id'],
            'mitra_id' => ['nullable', 'integer', 'exists:mitras,id'],
            'tuk_id' => ['nullable', 'integer', 'exists:tuks,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $registrations = $this->scope->registrations($request->user())
            ->with(['applicant:id,name,nik,email', 'scheme:id,name,code', 'mitra:id,name', 'tuk:id,name'])
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['scheme_id'] ?? null, fn ($query, $id) => $query->where('scheme_id', $id))
            ->when($filters['mitra_id'] ?? null, fn ($query, $id) => $query->where('mitra_id', $id))
            ->when($filters['tuk_id'] ?? null, fn ($query, $id) => $query->where('tuk_id', $id))
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('registered_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('registered_at', '<=', $date))
            ->latest('registered_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('registrations.admin.index', [
            'registrations' => $registrations,
            'filters' => $filters,
            'statuses' => RegistrationStatus::options(),
            'schemes' => Scheme::query()->orderBy('name')->get(['id', 'name', 'code']),
            'mitras' => $this->scope->mitras($request->user())->orderBy('name')->get(['id', 'name']),
            'tuks' => $this->scope->tuks($request->user())->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Registration $registration): View
    {
        Gate::authorize('view', $registration);

        $registration->load([
            'applicant.user',
            'scheme.currentVersion',
            'schemeVersion',
            'mitra',
            'tuk',
            'creator',
            'updater',
            'verifier',
            'statusHistories.changedBy',
        ]);

        $certificationProgress = null;

        if (auth()->user()?->can('whatsapp.view')) {
            $certificationProgress = app(\App\Modules\WhatsAppNotification\Services\CertificationProgressService::class)
                ->evaluate($registration);
        }

        return view('registrations.admin.show', [
            'registration' => $registration,
            'allowedTransitions' => $registration->status->allowedTransitions(),
            'administrativeChecklist' => $this->administration->checklist($registration),
            'certificationProgress' => $certificationProgress,
        ]);
    }

    public function transition(
        TransitionRegistrationRequest $request,
        Registration $registration,
    ): RedirectResponse {
        Gate::authorize('verify', $registration);

        /** @var User $actor */
        $actor = $request->user();

        $this->registrations->transition(
            $registration,
            $request->targetStatus(),
            $request->validated(),
            $actor,
            $request,
        );

        return redirect()->route('registrations.show', $registration)
            ->with('success', 'Status pendaftaran berhasil diperbarui.');
    }

    public function verifyAdministration(
        VerifyRegistrationAdministrationRequest $request,
        Registration $registration,
    ): RedirectResponse {
        Gate::authorize('verify', $registration);

        /** @var User $actor */
        $actor = $request->user();

        $this->administration->decide(
            $registration,
            $request->decision(),
            $request->validated('notes'),
            $actor,
            $request,
        );

        $message = match ($request->decision()) {
            AdministrativeVerificationService::DECISION_APPROVE => 'Kelengkapan administrasi disetujui.',
            AdministrativeVerificationService::DECISION_REVISION => 'Pendaftaran dikembalikan untuk perbaikan.',
            AdministrativeVerificationService::DECISION_REJECT => 'Pendaftaran ditolak dengan alasan terdokumentasi.',
        };

        return redirect()->route('registrations.show', $registration)
            ->with('success', $message);
    }
}
