<?php

namespace App\Modules\Registration\Http\Controllers;

use App\Enums\MitraStatus;
use App\Enums\RegistrationStatus;
use App\Enums\TukStatus;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Http\Requests\StoreRegistrationRequest;
use App\Modules\Registration\Http\Requests\WithdrawRegistrationRequest;
use App\Modules\Registration\Models\Registration;
use App\Modules\Registration\Services\RegistrationService;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Support\Rbac\DataScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MyRegistrationController extends Controller
{
    public function __construct(
        private readonly RegistrationService $registrations,
        private readonly DataScope $scope,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Registration::class);

        $registrations = $this->scope->registrations($request->user())
            ->with(['scheme:id,name,code', 'mitra:id,name', 'tuk:id,name'])
            ->latest('registered_at')
            ->latest('id')
            ->paginate(10);

        return view('registrations.my.index', [
            'registrations' => $registrations,
        ]);
    }

    public function create(Request $request): View|RedirectResponse
    {
        Gate::authorize('create', Registration::class);

        $applicant = $request->user()->applicant;

        if (! $applicant) {
            return redirect()->route('applicant.profile.edit')
                ->with('warning', 'Lengkapi profil Asesi terlebih dahulu sebelum mendaftar.');
        }

        return view('registrations.my.create', $this->formData($applicant));
    }

    public function store(StoreRegistrationRequest $request): RedirectResponse
    {
        Gate::authorize('create', Registration::class);

        /** @var User $actor */
        $actor = $request->user();
        $registration = $this->registrations->createDraft($actor, $request->validated(), $request);

        return redirect()->route('registrations.my.show', $registration)
            ->with('success', 'Draf pendaftaran berhasil disimpan. Periksa ringkasan lalu kirim untuk verifikasi.');
    }

    public function show(Request $request, Registration $registration): View
    {
        Gate::authorize('view', $registration);

        $registration->load([
            'applicant',
            'scheme.currentVersion',
            'scheme.competencyUnits:id,scheme_id,code,title',
            'schemeVersion',
            'mitra',
            'tuk',
            'statusHistories.changedBy',
        ]);

        return view('registrations.my.show', [
            'registration' => $registration,
            'allowedTransitions' => $this->applicantTransitions($registration),
        ]);
    }

    public function edit(Request $request, Registration $registration): View|RedirectResponse
    {
        Gate::authorize('update', $registration);

        if (! $registration->isEditableByApplicant()) {
            return redirect()->route('registrations.my.show', $registration)
                ->with('warning', 'Pendaftaran dengan status '.$registration->status->label().' tidak dapat diubah.');
        }

        return view('registrations.my.edit', $this->formData($request->user()->applicant, $registration));
    }

    public function update(StoreRegistrationRequest $request, Registration $registration): RedirectResponse
    {
        Gate::authorize('update', $registration);

        $this->registrations->saveDraft($registration, $request->validated(), $request->user(), $request);

        return redirect()->route('registrations.my.show', $registration)
            ->with('success', 'Draf pendaftaran berhasil diperbarui.');
    }

    public function submit(Request $request, Registration $registration): RedirectResponse
    {
        Gate::authorize('update', $registration);

        $request->validate([
            'agreement' => ['accepted'],
        ], [], [
            'agreement' => 'pernyataan kebenaran data',
        ]);

        $this->registrations->submit($registration, $request->user(), $request);

        return redirect()->route('registrations.my.show', $registration)
            ->with('success', 'Pendaftaran berhasil dikirim. Nomor pendaftaran Anda: '.$registration->fresh()->registration_number.'.');
    }

    public function withdraw(WithdrawRegistrationRequest $request, Registration $registration): RedirectResponse
    {
        Gate::authorize('update', $registration);

        $this->registrations->withdraw($registration, $request->validated('reason'), $request->user(), $request);

        return redirect()->route('registrations.my.show', $registration)
            ->with('success', 'Pendaftaran berhasil ditarik.');
    }

    public function proof(Request $request, Registration $registration): View|RedirectResponse
    {
        Gate::authorize('view', $registration);

        if (! $registration->registration_number) {
            return redirect()->route('registrations.my.show', $registration)
                ->with('warning', 'Bukti pendaftaran tersedia setelah pendaftaran dikirim.');
        }

        $registration->load(['applicant', 'scheme', 'schemeVersion', 'mitra', 'tuk']);

        return view('registrations.my.proof', [
            'registration' => $registration,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(?Applicant $applicant, ?Registration $registration = null): array
    {
        $schemes = Scheme::query()
            ->published()
            ->withCount('competencyUnits')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'description', 'requirements']);

        $mitras = Mitra::query()
            ->where('status', MitraStatus::Active)
            ->where('is_active', true)
            ->whereHas('tuk', fn ($query) => $query
                ->where('status', TukStatus::Active)
                ->where('is_active', true))
            ->with(['tuk' => fn ($query) => $query
                ->where('status', TukStatus::Active)
                ->where('is_active', true)
                ->select(['id', 'mitra_id', 'code', 'name', 'city', 'province'])])
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'city', 'province']);

        return [
            'applicant' => $applicant,
            'registration' => $registration,
            'schemes' => $schemes,
            'mitras' => $mitras,
            'missingFields' => $applicant?->missingProfileFields() ?? [],
        ];
    }

    /**
     * @return list<RegistrationStatus>
     */
    private function applicantTransitions(Registration $registration): array
    {
        return array_values(array_filter(
            $registration->status->allowedTransitions(),
            fn (RegistrationStatus $status): bool => in_array($status, [RegistrationStatus::Submitted, RegistrationStatus::Withdrawn], true),
        ));
    }
}
