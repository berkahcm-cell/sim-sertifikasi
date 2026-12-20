<?php

namespace App\Modules\Certificates\Http\Controllers;

use App\Enums\CertificateStatus;
use App\Enums\RegistrationStatus;
use App\Models\User;
use App\Modules\Certificates\Http\Requests\IssueCertificateRequest;
use App\Modules\Certificates\Http\Requests\RevokeCertificateRequest;
use App\Modules\Certificates\Http\Requests\SuspendCertificateRequest;
use App\Modules\Certificates\Services\CertificateEligibilityService;
use App\Modules\Certificates\Services\CertificateIssuanceService;
use App\Modules\Certificates\Services\CertificateStatusService;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificateTemplate;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Support\Rbac\DataScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pengelolaan daftar dan siklus hidup sertifikat digital (Sprint 20).
 *
 * Seluruh query dan aksi melewati policy + DataScope sehingga peran mitra/TUK
 * dan asesi hanya menjangkau sertifikat dalam kewenangannya (anti-IDOR).
 */
class CertificateController extends Controller
{
    public function __construct(
        private readonly DataScope $scope,
        private readonly CertificateEligibilityService $eligibility,
        private readonly CertificateIssuanceService $issuance,
        private readonly CertificateStatusService $statuses,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Certificate::class);

        $filters = $this->validateFilters($request, withSearch: true);

        $query = $this->filteredQuery($request->user(), $filters);
        $stats = $this->stats($query);

        $certificates = (clone $query)
            ->with([
                'applicant:id,name,nik',
                'scheme:id,name,code',
                'registration:id,registration_number',
                'decision:id,decision_number,decision_status,decided_at',
                'template:id,code,name',
            ])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('certificates.index', [
            'certificates' => $certificates,
            'filters' => $filters,
            'stats' => $stats,
            'statuses' => CertificateStatus::options(),
            'schemes' => Scheme::query()->orderBy('name')->get(['id', 'name', 'code']),
            'can' => [
                'issue' => Gate::allows('issue', Certificate::class),
                'export' => Gate::allows('export', Certificate::class),
                'templates' => Gate::allows('viewAny', CertificateTemplate::class),
                'settings' => Gate::allows('manageSettings', Certificate::class),
                'numbering' => Gate::allows('manageNumbering', Certificate::class),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('export', Certificate::class);

        $filters = $this->validateFilters($request, withSearch: true);
        $rows = $this->filteredQuery($request->user(), $filters)
            ->with([
                'applicant:id,name,nik',
                'scheme:id,name,code',
                'registration:id,registration_number',
                'decision:id,decision_number',
                'template:id,code,name',
            ])
            ->orderByDesc('id')
            ->limit(5000)
            ->get();

        $filename = 'sertifikat-'.now('Asia/Jakarta')->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Nomor Sertifikat', 'Status', 'Nama Pemegang', 'NIK', 'Skema', 'Kode Skema',
                'Nomor Pendaftaran', 'Nomor Keputusan', 'Tanggal Terbit', 'Berlaku Mulai',
                'Berlaku Sampai', 'Template', 'Versi Template',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, array_map([$this, 'csvCell'], [
                    $row->certificate_number,
                    $row->status?->label(),
                    $row->applicant?->name,
                    $row->applicant?->nik,
                    $row->scheme?->name,
                    $row->scheme?->code,
                    $row->registration?->registration_number,
                    $row->decision?->decision_number,
                    $row->issued_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i'),
                    $row->valid_from?->format('Y-m-d'),
                    $row->valid_until?->format('Y-m-d'),
                    $row->template?->name,
                    $row->template_version,
                ]));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function eligibility(Request $request): View
    {
        Gate::authorize('checkEligibility', Certificate::class);

        $validated = $request->validate([
            'registration_id' => ['nullable', 'integer', 'exists:registrations,id'],
            'template_id' => ['nullable', 'integer', 'exists:certificate_templates,id'],
        ]);

        $registrationId = isset($validated['registration_id']) ? (int) $validated['registration_id'] : null;
        $templateId = isset($validated['template_id']) ? (int) $validated['template_id'] : null;
        $registration = $registrationId
            ? Registration::query()->with(['applicant', 'scheme', 'schemeVersion', 'mitra', 'tuk'])->find($registrationId)
            : null;
        $result = $registration ? $this->eligibility->evaluate($registration, $templateId) : null;

        return view('certificates.eligibility', [
            'registrations' => $this->registrationOptions(),
            'templates' => $this->templateOptions(),
            'selectedRegistrationId' => $registrationId,
            'selectedTemplateId' => $templateId,
            'registration' => $registration,
            'result' => $result,
        ]);
    }

    public function issueForm(Request $request): View
    {
        Gate::authorize('issue', Certificate::class);

        $validated = $request->validate([
            'registration_id' => ['nullable', 'integer', 'exists:registrations,id'],
            'template_id' => ['nullable', 'integer', 'exists:certificate_templates,id'],
        ]);

        $registrationId = isset($validated['registration_id']) ? (int) $validated['registration_id'] : null;
        $templateId = isset($validated['template_id']) ? (int) $validated['template_id'] : null;
        $registration = $registrationId
            ? Registration::query()->with(['applicant', 'scheme', 'schemeVersion', 'mitra', 'tuk'])->find($registrationId)
            : null;
        $result = $registration ? $this->eligibility->evaluate($registration, $templateId) : null;

        return view('certificates.issue', [
            'registrations' => $this->registrationOptions(),
            'templates' => $this->templateOptions(),
            'selectedRegistrationId' => $registrationId,
            'selectedTemplateId' => $templateId,
            'registration' => $registration,
            'result' => $result,
        ]);
    }

    public function issue(IssueCertificateRequest $request): RedirectResponse
    {
        Gate::authorize('issue', Certificate::class);

        $validated = $request->validated();
        $templateId = $validated['template_id'] ?? $validated['certificate_template_id'] ?? null;

        /** @var User $actor */
        $actor = $request->user();
        $certificate = $this->issuance->issue(
            (int) $validated['registration_id'],
            $actor,
            $request,
            $templateId !== null ? (int) $templateId : null,
            array_filter([
                'valid_from' => $validated['valid_from'] ?? null,
                'valid_until' => $validated['valid_until'] ?? null,
                'reason' => $validated['reason'] ?? null,
            ], static fn (mixed $value): bool => $value !== null && $value !== ''),
        );

        return redirect()
            ->route('certificates.show', $certificate)
            ->with('success', 'Sertifikat digital '.$certificate->certificate_number.' berhasil diterbitkan.');
    }

    public function show(Request $request, Certificate $certificate): View
    {
        Gate::authorize('view', $certificate);

        $certificate->load([
            'applicant',
            'scheme',
            'registration.schemeVersion',
            'registration.mitra',
            'registration.tuk',
            'decision.decider',
            'decision.schemeVersion',
            'template',
            'issuer',
            'replacementOf',
            'replacements' => fn ($query) => $query->with(['requester:id,name', 'reviewer:id,name', 'replacementCertificate:id,certificate_number,status'])->orderByDesc('id'),
            'replacementsMade' => fn ($query) => $query->with(['certificate:id,certificate_number,status'])->orderByDesc('id'),
        ]);

        $canViewHistory = Gate::allows('viewHistory', $certificate);
        $canViewVerifications = Gate::allows('viewVerifications', $certificate);

        if ($canViewHistory) {
            $certificate->load(['histories' => fn ($query) => $query->with('actor:id,name')->orderByDesc('occurred_at')->orderByDesc('id')->limit(30)]);
        }

        if ($canViewVerifications) {
            $certificate->load(['verifications' => fn ($query) => $query->orderByDesc('verified_at')->orderByDesc('id')->limit(20)]);
        }

        return view('certificates.show', [
            'certificate' => $certificate,
            'can' => [
                'activate' => Gate::allows('activate', $certificate),
                'suspend' => Gate::allows('suspend', $certificate),
                'reactivate' => Gate::allows('reactivate', $certificate),
                'revoke' => Gate::allows('revoke', $certificate),
                'print' => Gate::allows('print', $certificate),
                'download' => Gate::allows('download', $certificate),
                'viewHistory' => $canViewHistory,
                'viewVerifications' => $canViewVerifications,
                'requestReplacement' => Gate::allows('requestReplacement', $certificate),
                'approveReplacement' => Gate::allows('approveReplacement', $certificate),
            ],
        ]);
    }

    public function history(Request $request, Certificate $certificate): View
    {
        Gate::authorize('viewHistory', $certificate);

        $certificate->load([
            'applicant:id,name',
            'scheme:id,name,code',
            'histories' => fn ($query) => $query->with('actor:id,name')->orderByDesc('occurred_at')->orderByDesc('id'),
        ]);

        $canViewVerifications = Gate::allows('viewVerifications', $certificate);

        if ($canViewVerifications) {
            $certificate->load(['verifications' => fn ($query) => $query->orderByDesc('verified_at')->orderByDesc('id')->limit(50)]);
        }

        return view('certificates.history', [
            'certificate' => $certificate,
            'canViewVerifications' => $canViewVerifications,
        ]);
    }

    public function activate(Request $request, Certificate $certificate): RedirectResponse
    {
        Gate::authorize('activate', $certificate);

        /** @var User $actor */
        $actor = $request->user();
        $this->statuses->activate($certificate, $actor, $request);

        return redirect()
            ->route('certificates.show', $certificate)
            ->with('success', 'Sertifikat diaktifkan.');
    }

    public function suspend(SuspendCertificateRequest $request, Certificate $certificate): RedirectResponse
    {
        Gate::authorize('suspend', $certificate);

        /** @var User $actor */
        $actor = $request->user();
        $this->statuses->suspend($certificate, $actor, $request, (string) $request->validated('reason'));

        return redirect()
            ->route('certificates.show', $certificate)
            ->with('success', 'Sertifikat ditangguhkan.');
    }

    public function reactivate(Request $request, Certificate $certificate): RedirectResponse
    {
        Gate::authorize('reactivate', $certificate);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $this->statuses->reactivate($certificate, $actor, $request, $validated['reason'] ?? null);

        return redirect()
            ->route('certificates.show', $certificate)
            ->with('success', 'Sertifikat diaktifkan kembali.');
    }

    public function revoke(RevokeCertificateRequest $request, Certificate $certificate): RedirectResponse
    {
        Gate::authorize('revoke', $certificate);

        /** @var User $actor */
        $actor = $request->user();
        $this->statuses->revoke($certificate, $actor, $request, (string) $request->validated('reason'));

        return redirect()
            ->route('certificates.show', $certificate)
            ->with('success', 'Sertifikat dicabut.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateFilters(Request $request, bool $withSearch): array
    {
        return $request->validate([
            'search' => $withSearch ? ['nullable', 'string', 'max:150'] : ['nullable'],
            'status' => ['nullable', Rule::in(CertificateStatus::values())],
            'scheme_id' => ['nullable', 'integer', 'exists:schemes,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filteredQuery(User $user, array $filters): Builder
    {
        return $this->scope->certificates($user)
            ->when($filters['search'] ?? null, function (Builder $query, string $term): void {
                $like = '%'.trim($term).'%';
                $query->where(function (Builder $inner) use ($like): void {
                    $inner->where('certificate_number', 'ilike', $like)
                        ->orWhereHas('applicant', fn (Builder $applicant) => $applicant->where('name', 'ilike', $like)->orWhere('nik', 'ilike', $like))
                        ->orWhereHas('scheme', fn (Builder $scheme) => $scheme->where('name', 'ilike', $like)->orWhere('code', 'ilike', $like))
                        ->orWhereHas('registration', fn (Builder $registration) => $registration->where('registration_number', 'ilike', $like));
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['scheme_id'] ?? null, fn (Builder $query, int|string $schemeId) => $query->where('scheme_id', (int) $schemeId))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('issued_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('issued_at', '<=', $date));
    }

    /**
     * @return array<string, int>
     */
    private function stats(Builder $query): array
    {
        return [
            'total' => (clone $query)->count(),
            'issued' => (clone $query)->where('status', CertificateStatus::Issued->value)->count(),
            'active' => (clone $query)->where('status', CertificateStatus::Active->value)->count(),
            'suspended' => (clone $query)->where('status', CertificateStatus::Suspended->value)->count(),
            'revoked' => (clone $query)->where('status', CertificateStatus::Revoked->value)->count(),
            'expired' => (clone $query)->where('status', CertificateStatus::Expired->value)->count(),
            'replaced' => (clone $query)->where('status', CertificateStatus::Replaced->value)->count(),
        ];
    }

    private function registrationOptions(): Collection
    {
        return Registration::query()
            ->where('status', RegistrationStatus::Verified->value)
            ->with(['applicant:id,name,nik', 'scheme:id,name,code', 'schemeVersion:id,version'])
            ->orderByDesc('id')
            ->limit(50)
            ->get(['id', 'registration_number', 'applicant_id', 'scheme_id', 'scheme_version_id', 'status', 'verified_at']);
    }

    private function templateOptions(): Collection
    {
        return CertificateTemplate::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'version', 'is_default', 'label']);
    }

    private function csvCell(mixed $value): string
    {
        $text = (string) ($value ?? '');

        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$text;
        }

        return $text;
    }
}
