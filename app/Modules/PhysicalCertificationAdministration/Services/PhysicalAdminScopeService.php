<?php

namespace App\Modules\PhysicalCertificationAdministration\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentChecklist;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentRecord;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalReportPackage;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Scoping terpusat modul administrasi dan pelaporan fisik.
 * Hanya superadmin, admin_lsp, dan admin_tuk. Admin TUK dibatasi ke tuk_id
 * miliknya; role lain selalu ditolak (query kosong).
 */
final class PhysicalAdminScopeService
{
    /** @var list<string> */
    public const ALLOWED_ROLES = ['superadmin', 'admin_lsp', 'admin_tuk'];

    public function isAllowed(User $user): bool
    {
        return in_array($user->preferredRole()?->value, self::ALLOWED_ROLES, true);
    }

    public function isLspWide(User $user): bool
    {
        return in_array($user->preferredRole()?->value, ['superadmin', 'admin_lsp'], true);
    }

    public function isTukAdmin(User $user): bool
    {
        return $user->preferredRole()?->value === 'admin_tuk';
    }

    public function schedules(User $user): Builder
    {
        $query = AssessmentSchedule::query();

        if ($this->isTukAdmin($user)) {
            if (! $user->tuk_id) {
                return $query->whereRaw('1 = 0');
            }

            return $query->where('tuk_id', $user->tuk_id);
        }

        if (! $this->isLspWide($user)) {
            return $query->whereRaw('1 = 0');
        }

        return $query;
    }

    public function schedule(User $user, int $id): AssessmentSchedule
    {
        return $this->schedules($user)->with(['tuk', 'mitra', 'scheme', 'schemeVersion', 'creator'])->findOrFail($id);
    }

    public function documents(User $user): Builder
    {
        $query = PhysicalDocumentRecord::query();

        if ($this->isTukAdmin($user)) {
            if (! $user->tuk_id) {
                return $query->whereRaw('1 = 0');
            }

            return $query->where('tuk_id', $user->tuk_id);
        }

        if (! $this->isLspWide($user)) {
            return $query->whereRaw('1 = 0');
        }

        return $query;
    }

    public function document(User $user, int $id): PhysicalDocumentRecord
    {
        return $this->documents($user)->findOrFail($id);
    }

    public function packages(User $user): Builder
    {
        $query = PhysicalReportPackage::query();

        if ($this->isTukAdmin($user)) {
            if (! $user->tuk_id) {
                return $query->whereRaw('1 = 0');
            }

            return $query->where('tuk_id', $user->tuk_id);
        }

        if (! $this->isLspWide($user)) {
            return $query->whereRaw('1 = 0');
        }

        return $query;
    }

    public function package(User $user, int $id): PhysicalReportPackage
    {
        return $this->packages($user)->findOrFail($id);
    }

    public function checklists(User $user): Builder
    {
        $query = PhysicalDocumentChecklist::query();

        if ($this->isTukAdmin($user)) {
            if (! $user->tuk_id) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereHas('schedule', fn (Builder $q) => $q->where('tuk_id', $user->tuk_id));
        }

        if (! $this->isLspWide($user)) {
            return $query->whereRaw('1 = 0');
        }

        return $query;
    }

    public function checklist(User $user, int $id): PhysicalDocumentChecklist
    {
        return $this->checklists($user)->findOrFail($id);
    }

    public function canAccessDocument(User $user, PhysicalDocumentRecord $document): bool
    {
        if (! $this->isAllowed($user)) {
            return false;
        }

        if ($this->isTukAdmin($user)) {
            return (int) $user->tuk_id > 0 && (int) $document->tuk_id === (int) $user->tuk_id;
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function filters(User $user, array $input): array
    {
        $validator = Validator::make($input, [
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'month' => ['nullable', 'integer', 'min:1', 'max:12'],
            'scheme_id' => ['nullable', 'integer', 'min:1'],
            'mitra_id' => ['nullable', 'integer', 'min:1'],
            'tuk_id' => ['nullable', 'integer', 'min:1'],
            'period_from' => ['nullable', 'date'],
            'period_to' => ['nullable', 'date'],
            'document_status' => ['nullable', 'string', 'max:40'],
            'schedule_status' => ['nullable', 'string', 'max:40'],
            'activity_type' => ['nullable', 'string', 'max:60'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $filters = $validator->validated();

        if (empty($filters['year']) && empty($filters['period_from']) && empty($filters['period_to']) && empty($filters['month'])) {
            $filters['year'] = (int) now(config('sim_serti.physical_admin.timezone', 'Asia/Jakarta'))->format('Y');
        }

        if ($this->isTukAdmin($user)) {
            $filters['tuk_id'] = $user->tuk_id;
        }

        foreach (['scheme_id', 'mitra_id', 'tuk_id', 'year', 'month'] as $key) {
            if (isset($filters[$key])) {
                $filters[$key] = (int) $filters[$key];
            }
        }

        return $filters;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function applyScheduleFilters(Builder $query, array $filters): Builder
    {
        $timezone = config('sim_serti.physical_admin.timezone', 'Asia/Jakarta');

        if (! empty($filters['year'])) {
            $start = CarbonImmutable::create((int) $filters['year'], ! empty($filters['month']) ? (int) $filters['month'] : 1, 1, 0, 0, 0, $timezone);
            $end = ! empty($filters['month']) ? $start->endOfMonth() : $start->endOfYear();
            $query->whereBetween('assessment_date', [$start->toDateString(), $end->toDateString()]);
        }

        if (! empty($filters['period_from'])) {
            $query->whereDate('assessment_date', '>=', $filters['period_from']);
        }

        if (! empty($filters['period_to'])) {
            $query->whereDate('assessment_date', '<=', $filters['period_to']);
        }

        return $query
            ->when($filters['scheme_id'] ?? null, fn (Builder $q, $id) => $q->where('scheme_id', $id))
            ->when($filters['mitra_id'] ?? null, fn (Builder $q, $id) => $q->where('mitra_id', $id))
            ->when($filters['tuk_id'] ?? null, fn (Builder $q, $id) => $q->where('tuk_id', $id))
            ->when($filters['schedule_status'] ?? null, fn (Builder $q, $status) => $q->where('status', $status))
            ->when($filters['q'] ?? null, fn (Builder $q, $term) => $q->where(function (Builder $sub) use ($term): void {
                $sub->where('schedule_number', 'ilike', "%{$term}%")
                    ->orWhere('title', 'ilike', "%{$term}%")
                    ->orWhere('scheme_name_snapshot', 'ilike', "%{$term}%")
                    ->orWhere('tuk_name_snapshot', 'ilike', "%{$term}%");
            }));
    }

    /**
     * @return array{schemes: array<int, string>, mitras: array<int, string>, tuks: array<int, string>, assessors: array<int, string>}
     */
    public function options(User $user): array
    {
        $scheduleQuery = $this->schedules($user);
        $schemeIds = (clone $scheduleQuery)->pluck('scheme_id')->filter()->unique()->values();
        $mitraIds = (clone $scheduleQuery)->pluck('mitra_id')->filter()->unique()->values();
        $tukIds = (clone $scheduleQuery)->pluck('tuk_id')->filter()->unique()->values();

        $schemes = $this->isTukAdmin($user)
            ? Scheme::query()->whereIn('id', $schemeIds)->orderBy('name')->pluck('name', 'id')->all()
            : Scheme::query()->orderBy('name')->pluck('name', 'id')->all();
        $mitras = $this->isTukAdmin($user)
            ? Mitra::query()->whereIn('id', $mitraIds)->orderBy('name')->pluck('name', 'id')->all()
            : Mitra::query()->orderBy('name')->pluck('name', 'id')->all();
        $tuks = $this->isTukAdmin($user)
            ? Tuk::query()->where('id', $user->tuk_id)->pluck('name', 'id')->all()
            : Tuk::query()->orderBy('name')->pluck('name', 'id')->all();

        return [
            'schemes' => $schemes,
            'mitras' => $mitras,
            'tuks' => $tuks,
            'assessors' => [],
        ];
    }
}
