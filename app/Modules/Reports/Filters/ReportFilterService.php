<?php

namespace App\Modules\Reports\Filters;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\Reports\Support\ReportCatalog;
use App\Modules\Reports\Support\ReportFormatter;
use App\Support\Rbac\DataScope;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Validasi filter global di server dan penegakan scope.
 *
 * ID filter di luar scope pengguna selalu berakhir 403 sehingga parameter
 * permintaan tidak dapat dipakai untuk memperluas data yang terlihat.
 */
final class ReportFilterService
{
    public function __construct(private readonly DataScope $scope) {}

    public function fromRequest(Request $request, string $reportKey, User $user): ReportFilter
    {
        return $this->build($request, $reportKey, ReportCatalog::get($reportKey), $user, false);
    }

    /**
     * Filter dashboard memakai aturan periode dan scope yang sama, tetapi
     * tidak mengikat status/ekstra/sort milik satu laporan tertentu.
     */
    public function forDashboard(Request $request, User $user): ReportFilter
    {
        return $this->build($request, 'applicants', ReportCatalog::get('applicants'), $user, true);
    }

    /**
     * Kolom ekspor terpilih (urutan mengikuti katalog). Kosong berarti semua.
     *
     * @return list<string>
     */
    public function exportColumns(Request $request, string $reportKey): array
    {
        $catalog = ReportCatalog::get($reportKey);
        $allowed = array_keys($catalog['columns']);
        $raw = $request->query('columns');

        if ($raw === null || $raw === '' || $raw === []) {
            return $allowed;
        }

        $requested = is_array($raw) ? $raw : explode(',', (string) $raw);
        $requested = array_values(array_filter(array_map(
            static fn (mixed $column): string => trim((string) $column),
            $requested,
        ), static fn (string $column): bool => $column !== ''));

        if ($requested === []) {
            return $allowed;
        }

        $invalid = array_values(array_diff($requested, $allowed));

        if ($invalid !== []) {
            throw ValidationException::withMessages([
                'columns' => 'Kolom ekspor tidak valid: '.implode(', ', $invalid).'.',
            ]);
        }

        return array_values(array_intersect($allowed, $requested));
    }

    private function build(Request $request, string $reportKey, array $catalog, User $user, bool $dashboardMode): ReportFilter
    {
        $source = $request->query();
        $rules = [
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'scheme_id' => ['nullable', 'integer', 'min:1'],
            'mitra_id' => ['nullable', 'integer', 'min:1'],
            'tuk_id' => ['nullable', 'integer', 'min:1'],
            'assessor_id' => ['nullable', 'integer', 'min:1'],
            'report_type' => ['nullable', 'string', Rule::in(ReportCatalog::keys())],
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:60'],
            'sort' => ['nullable', 'string', 'max:60'],
            'direction' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'between:5,100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];

        if ($dashboardMode) {
            // Dashboard hanya memakai periode dan scope bersama; parameter
            // khusus laporan diabaikan agar tidak mengubah statistik kartu.
            $rules = array_intersect_key($rules, array_flip([
                'date_from', 'date_to', 'year', 'month',
                'scheme_id', 'mitra_id', 'tuk_id', 'assessor_id',
            ]));
        }

        if (! $dashboardMode) {
            $statusOptions = (array) ($catalog['status_options'] ?? []);
            if ($statusOptions !== []) {
                $rules['status'][] = Rule::in(array_keys($statusOptions));
            }
            $extraDefinitions = (array) ($catalog['extra_filters'] ?? []);
            foreach ($extraDefinitions as $extraKey => $definition) {
                $rules[$extraKey] = ($definition['type'] ?? 'text') === 'select'
                    ? ['nullable', 'string', Rule::in(array_keys((array) $definition['options']))]
                    : ['nullable', 'string', 'max:100'];
            }
            $sortOptions = (array) ($catalog['sort_options'] ?? []);
            if ($sortOptions !== []) {
                $rules['sort'][] = Rule::in(array_merge(['id'], array_keys($sortOptions)));
            } elseif (isset($source['sort']) && $source['sort'] !== '' && $source['sort'] !== 'id') {
                $rules['sort'][] = Rule::in(['id']);
            }
        }

        $validator = Validator::make($source, $rules);
        $data = $validator->validate();

        if (! $dashboardMode) {
            $statusOptions = (array) ($catalog['status_options'] ?? []);
            if (! empty($data['status']) && $statusOptions === []) {
                throw ValidationException::withMessages([
                    'status' => 'Laporan ini tidak mendukung filter status.',
                ]);
            }
        }

        $this->assertScope($user, $data);

        $timezone = ReportFormatter::timezone();
        $now = CarbonImmutable::now($timezone);
        $dateFromInput = isset($data['date_from']) && $data['date_from'] !== '' ? (string) $data['date_from'] : null;
        $dateToInput = isset($data['date_to']) && $data['date_to'] !== '' ? (string) $data['date_to'] : null;
        $year = isset($data['year']) && $data['year'] !== '' ? (int) $data['year'] : null;
        $month = isset($data['month']) && $data['month'] !== '' ? (int) $data['month'] : null;

        if ($dateFromInput !== null || $dateToInput !== null) {
            $to = $dateToInput !== null
                ? CarbonImmutable::parse($dateToInput, $timezone)->startOfDay()
                : $now->startOfDay();
            $from = $dateFromInput !== null
                ? CarbonImmutable::parse($dateFromInput, $timezone)->startOfDay()
                : $to->startOfYear();
            $storedYear = null;
            $storedMonth = null;
        } else {
            $effectiveYear = $year ?? $now->year;

            if ($month !== null) {
                $from = CarbonImmutable::create($effectiveYear, $month, 1, 0, 0, 0, $timezone);
                $to = $from->endOfMonth()->startOfDay();
            } else {
                $from = CarbonImmutable::create($effectiveYear, 1, 1, 0, 0, 0, $timezone);
                $to = CarbonImmutable::create($effectiveYear, 12, 31, 0, 0, 0, $timezone);
            }

            $storedYear = $year;
            $storedMonth = $month;
        }

        if ($from->greaterThan($to)) {
            throw ValidationException::withMessages([
                'date_to' => 'Tanggal akhir harus sama dengan atau setelah tanggal mulai.',
            ]);
        }

        $maxRangeDays = max(1, (int) config('sim_serti.reports.max_range_days', 366));
        $rangeDays = (int) $from->diffInDays($to) + 1;

        if ($rangeDays > $maxRangeDays) {
            throw ValidationException::withMessages([
                'date_to' => "Rentang laporan maksimal {$maxRangeDays} hari.",
            ]);
        }

        $extra = [];
        if (! $dashboardMode) {
            foreach ((array) ($catalog['extra_filters'] ?? []) as $extraKey => $definition) {
                if (isset($data[$extraKey]) && $data[$extraKey] !== '') {
                    $extra[$extraKey] = (string) $data[$extraKey];
                }
            }
        }

        $defaultSort = (string) ($catalog['default_sort'] ?? 'id');
        $sort = (! $dashboardMode && ! empty($data['sort'])) ? (string) $data['sort'] : $defaultSort;
        $defaultDirection = (string) ($catalog['default_direction'] ?? 'desc');
        $direction = ! empty($data['direction']) ? (string) $data['direction'] : $defaultDirection;
        $perPage = isset($data['per_page']) ? (int) $data['per_page'] : max(5, (int) config('sim_serti.reports.per_page', 20));
        $page = isset($data['page']) ? max(1, (int) $data['page']) : 1;

        return new ReportFilter(
            reportType: $reportKey,
            from: $from,
            to: $to,
            dateFromInput: $dateFromInput,
            dateToInput: $dateToInput,
            year: $storedYear,
            month: $storedMonth,
            schemeId: isset($data['scheme_id']) && $data['scheme_id'] !== '' ? (int) $data['scheme_id'] : null,
            mitraId: isset($data['mitra_id']) && $data['mitra_id'] !== '' ? (int) $data['mitra_id'] : null,
            tukId: isset($data['tuk_id']) && $data['tuk_id'] !== '' ? (int) $data['tuk_id'] : null,
            assessorId: isset($data['assessor_id']) && $data['assessor_id'] !== '' ? (int) $data['assessor_id'] : null,
            status: isset($data['status']) && $data['status'] !== '' ? (string) $data['status'] : null,
            reportTypeFilter: isset($data['report_type']) && $data['report_type'] !== '' ? (string) $data['report_type'] : null,
            search: isset($data['search']) && trim((string) $data['search']) !== '' ? trim((string) $data['search']) : null,
            extra: $extra,
            sort: $sort,
            direction: $direction,
            perPage: $perPage,
            page: $page,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertScope(User $user, array $data): void
    {
        if (! empty($data['scheme_id']) && ! $this->schemeInScope($user, (int) $data['scheme_id'])) {
            abort(403, 'Filter skema berada di luar lingkup akses Anda.');
        }

        if (! empty($data['mitra_id']) && ! $this->scope->mitras($user)->whereKey((int) $data['mitra_id'])->exists()) {
            abort(403, 'Filter mitra berada di luar lingkup akses Anda.');
        }

        if (! empty($data['tuk_id']) && ! $this->scope->tuks($user)->whereKey((int) $data['tuk_id'])->exists()) {
            abort(403, 'Filter TUK berada di luar lingkup akses Anda.');
        }

        if (! empty($data['assessor_id']) && ! $this->scope->assessors($user)->whereKey((int) $data['assessor_id'])->exists()) {
            abort(403, 'Filter asesor berada di luar lingkup akses Anda.');
        }
    }

    /**
     * Admin Mitra/TUK tidak memiliki master skema, sehingga skema yang sah
     * bagi mereka adalah skema yang pernah dipakai pendaftaran dalam scope.
     */
    private function schemeInScope(User $user, int $schemeId): bool
    {
        if ($this->scope->schemes($user)->whereKey($schemeId)->exists()) {
            return true;
        }

        if ($user->hasAnyRole([UserRole::AdminMitra->value, UserRole::AdminTuk->value])) {
            return $this->scope->registrations($user)->where('scheme_id', $schemeId)->exists();
        }

        return false;
    }
}
