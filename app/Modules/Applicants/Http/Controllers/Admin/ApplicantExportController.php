<?php

namespace App\Modules\Applicants\Http\Controllers\Admin;

use App\Enums\ApplicantProfileStatus;
use App\Enums\EntityStatus;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\Applicants\Services\ApplicantImportService;
use App\Support\Rbac\DataScope;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicantExportController extends Controller
{
    public function __construct(
        private readonly ApplicantImportService $imports,
        private readonly DataScope $scope,
    ) {}

    public function __invoke(Request $request): StreamedResponse
    {
        Gate::authorize('export', Applicant::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'profile_status' => ['nullable', Rule::in(array_keys(ApplicantProfileStatus::options()))],
            'status' => ['nullable', Rule::in(EntityStatus::values())],
            'is_active' => ['nullable', 'boolean'],
            'scheme_id' => ['nullable', 'integer', 'exists:schemes,id'],
            'mitra_id' => ['nullable', 'integer', 'exists:mitras,id'],
            'education_level' => ['nullable', Rule::in(array_keys((array) config('sim_serti.applicant_education_levels', [])))],
            'employment_status' => ['nullable', Rule::in(array_keys((array) config('sim_serti.applicant_employment_statuses', [])))],
            'registered_from' => ['nullable', 'date'],
            'registered_to' => ['nullable', 'date'],
        ]);

        $query = $this->scope->applicants($request->user())
            ->search($filters['search'] ?? null)
            ->when($filters['profile_status'] ?? null, fn ($q, $v) => $q->where('profile_status', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when(array_key_exists('is_active', $filters) && $filters['is_active'] !== null, fn ($q) => $q->where('is_active', (bool) $filters['is_active']))
            ->when($filters['scheme_id'] ?? null, fn ($q, $v) => $q->whereHas('registrations', fn ($r) => $r->where('scheme_id', $v)))
            ->when($filters['mitra_id'] ?? null, fn ($q, $v) => $q->whereHas('registrations', fn ($r) => $r->where('mitra_id', $v)))
            ->when($filters['education_level'] ?? null, fn ($q, $v) => $q->where('education_level', $v))
            ->when($filters['employment_status'] ?? null, fn ($q, $v) => $q->where('employment_status', $v))
            ->when($filters['registered_from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($filters['registered_to'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v));

        /** @var User $actor */
        $actor = $request->user();

        return $this->imports->export($query, $actor, $request);
    }
}
