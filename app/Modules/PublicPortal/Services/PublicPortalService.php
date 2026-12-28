<?php

namespace App\Modules\PublicPortal\Services;

use App\Enums\CompetencyUnitStatus;
use App\Enums\ScheduleStatus;
use App\Models\SystemSetting;
use App\Modules\PublicPortal\Models\PublicAnnouncement;
use App\Modules\PublicPortal\Models\PublicBanner;
use App\Modules\PublicPortal\Models\PublicFaq;
use App\Modules\PublicPortal\Models\PublicGuide;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Seluruh data portal publik diambil dari modul internal yang sudah ada
 * (skema, penjadwalan, sertifikat, pengaturan aplikasi) dan konten portal.
 * Tidak ada angka statistik palsu maupun master data duplikat.
 */
class PublicPortalService
{
    public function __construct(
        private readonly PublicPortalIdentityService $identityService,
    ) {}

    /** @return array<string, mixed> */
    public function identity(): array
    {
        return $this->identityService->identity();
    }

    /** @return array<string, bool> */
    public function settings(): array
    {
        $values = $this->settingValues();

        return [
            'ongoing_publication' => $this->toBool($values['public_portal_ongoing_publication'] ?? null, true),
            'registration_enabled' => $this->toBool($values['public_portal_registration_enabled'] ?? null, true),
        ];
    }

    public function registrationEnabled(): bool
    {
        return $this->settings()['registration_enabled'];
    }

    public function ongoingEnabled(): bool
    {
        return $this->settings()['ongoing_publication'];
    }

    /** @return array<string, mixed> */
    public function homeData(): array
    {
        $today = now('Asia/Jakarta')->toDateString();
        $banners = PublicBanner::query()
            ->publiclyVisible()
            ->active()
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $featuredSchemes = Scheme::query()
            ->published()
            ->withCount(['competencyUnits' => fn (Builder $query) => $query
                ->where('status', CompetencyUnitStatus::Active->value)
                ->where('is_active', true)])
            ->orderByDesc('published_at')
            ->orderBy('name')
            ->limit(6)
            ->get();

        $upcomingSchedules = $this->publicScheduleQuery()
            ->with(['scheme:id,name,code', 'tuk:id,name,city'])
            ->whereDate('assessment_date', '>=', $today)
            ->whereNotIn('status', [ScheduleStatus::Cancelled->value])
            ->orderBy('assessment_date')
            ->orderBy('start_time')
            ->limit(5)
            ->get()
            ->map(fn (AssessmentSchedule $schedule): array => $this->presentScheduleCard($schedule))
            ->values();

        $ongoing = $this->ongoingData();

        $announcements = PublicAnnouncement::query()
            ->publiclyVisible()
            ->active()
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        return [
            'identity' => $this->identity(),
            'banners' => $banners,
            'stats' => [
                'active_schemes' => Scheme::query()->published()->count(),
                'published_schedules' => $this->publicScheduleQuery()
                    ->whereDate('assessment_date', '>=', $today)
                    ->whereNotIn('status', [ScheduleStatus::Cancelled->value])
                    ->count(),
                'ongoing_assessments' => $ongoing['summary']['Sedang berlangsung'] ?? 0,
            ],
            'featuredSchemes' => $featuredSchemes,
            'upcomingSchedules' => $upcomingSchedules,
            'announcements' => $announcements,
            'guides' => PublicGuide::query()->publiclyVisible()->orderBy('sort_order')->limit(4)->get(),
            'settings' => $this->settings(),
        ];
    }

    /** @param array<string, mixed> $filters */
    public function paginateSchemes(array $filters, int $perPage = 9): LengthAwarePaginator
    {
        return Scheme::query()
            ->published()
            ->withCount(['competencyUnits' => fn (Builder $query) => $query
                ->where('status', CompetencyUnitStatus::Active->value)
                ->where('is_active', true)])
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->search($search))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type))
            ->orderByDesc('published_at')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array<string, string> */
    public function schemeTypeOptions(): array
    {
        $types = Scheme::query()->published()->whereNotNull('type')->distinct()->pluck('type')->all();
        $labels = (array) config('sim_serti.scheme_types', []);
        $options = [];

        foreach ($types as $type) {
            if ($type !== '') {
                $options[$type] = $labels[$type] ?? ucfirst((string) $type);
            }
        }

        return $options;
    }

    /** @return array<string, mixed> */
    public function schemeDetail(int $schemeId): array
    {
        $scheme = Scheme::query()->published()->whereKey($schemeId)->firstOrFail();

        $units = CompetencyUnit::query()
            ->where('scheme_id', $scheme->getKey())
            ->where('status', CompetencyUnitStatus::Active->value)
            ->where('is_active', true)
            ->with(['elements.performanceCriteria'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $requirements = $scheme->apl01Requirements()->active()->get();
        $fees = $scheme->publicCertificationFees()->get();
        $schedules = $this->publicScheduleQuery()
            ->where('scheme_id', $scheme->getKey())
            ->with(['tuk:id,name,city,province', 'mitra:id,name'])
            ->orderBy('assessment_date')
            ->get();

        $tuks = $schedules->pluck('tuk')->filter()->unique('id')
            ->map(fn (Tuk $tuk): array => ['name' => $tuk->name, 'city' => $tuk->city, 'province' => $tuk->province])
            ->values();
        $mitras = $schedules->filter(fn (AssessmentSchedule $schedule): bool => (bool) $schedule->show_mitra_public)
            ->pluck('mitra')->filter()->unique('id')
            ->map(fn ($mitra): array => ['name' => $mitra->name])
            ->values();

        $publicSchedules = $schedules->map(fn (AssessmentSchedule $schedule): array => $this->presentScheduleCard($schedule))->values();

        return [
            'scheme' => $scheme,
            'units' => $units,
            'requirements' => $requirements,
            'fees' => $fees,
            'tuks' => $tuks,
            'mitras' => $mitras,
            'publicSchedules' => $publicSchedules,
            'registrationEnabled' => $this->registrationEnabled(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateSchedules(array $filters, int $perPage = 10): LengthAwarePaginator
    {
        return $this->filteredScheduleQuery($filters)
            ->with(['scheme:id,name,code', 'tuk:id,name,city', 'mitra:id,name'])
            ->orderBy('assessment_date')
            ->orderBy('start_time')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn (AssessmentSchedule $schedule): array => [
                'id' => $schedule->getKey(),
                ...$this->presentScheduleCard($schedule),
            ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function calendar(array $filters): array
    {
        $month = $this->normalizeMonth($filters['month'] ?? null);
        $monthStart = Carbon::createFromFormat('Y-m', $month, 'Asia/Jakarta')->startOfMonth();
        $gridStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $gridStart->copy()->addDays(41);

        $schedules = $this->filteredScheduleQuery([
            ...$filters,
            'month' => $month,
            'date' => null,
        ])
            ->with(['scheme:id,name,code', 'tuk:id,name,city', 'mitra:id,name'])
            ->orderBy('assessment_date')
            ->orderBy('start_time')
            ->get()
            ->groupBy(fn (AssessmentSchedule $schedule): string => $schedule->assessment_date?->toDateString() ?? '');

        $weeks = [];
        $cursor = $gridStart->copy();

        for ($week = 0; $week < 6; $week++) {
            $days = [];
            for ($day = 0; $day < 7; $day++) {
                $dateKey = $cursor->toDateString();
                $days[] = [
                    'date' => $cursor->copy(),
                    'inMonth' => $cursor->month === $monthStart->month,
                    'isToday' => $dateKey === now('Asia/Jakarta')->toDateString(),
                    'events' => ($schedules[$dateKey] ?? collect())
                        ->map(fn (AssessmentSchedule $schedule): array => [
                            'id' => $schedule->getKey(),
                            'title' => $schedule->scheme?->name ?? $schedule->scheme_name_snapshot ?? 'Jadwal Asesmen',
                            'start_time' => substr((string) $schedule->start_time, 0, 5),
                            'status' => $schedule->publicRegistrationStatus(),
                            'url' => route('public.schedules.show', $schedule->getKey()),
                        ])->values()->all(),
                ];
                $cursor->addDay();
            }
            $weeks[] = $days;
        }

        return [
            'month' => $month,
            'monthLabel' => $monthStart->locale('id')->translatedFormat('F Y'),
            'previousMonth' => $monthStart->copy()->subMonth()->format('Y-m'),
            'nextMonth' => $monthStart->copy()->addMonth()->format('Y-m'),
            'weeks' => $weeks,
            'totalEvents' => $schedules->flatten(1)->count(),
        ];
    }

    /** @param array<string, mixed> $filters @return array<string, mixed> */
    public function filteredScheduleQuery(array $filters): Builder
    {
        $query = $this->publicScheduleQuery();

        if (! empty($filters['scheme_id'])) {
            $query->where('scheme_id', (int) $filters['scheme_id']);
        }

        if (! empty($filters['tuk_id'])) {
            $query->where('tuk_id', (int) $filters['tuk_id']);
        }

        if (! empty($filters['date'])) {
            $query->whereDate('assessment_date', (string) $filters['date']);
        }

        if (! empty($filters['month'])) {
            $start = Carbon::createFromFormat('Y-m', $this->normalizeMonth((string) $filters['month']), 'Asia/Jakarta')->startOfMonth();
            $query->whereBetween('assessment_date', [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()]);
        }

        return $query;
    }

    /** @return array{schemes: Collection, tuks: Collection} */
    public function scheduleFilterOptions(): array
    {
        $schemes = Scheme::query()->published()->orderBy('name')->get(['id', 'name', 'code']);
        $tukIds = $this->publicScheduleQuery()->whereNotNull('tuk_id')->distinct()->pluck('tuk_id');
        $tuks = Tuk::query()->whereIn('id', $tukIds)->orderBy('name')->get(['id', 'name', 'city']);

        return ['schemes' => $schemes, 'tuks' => $tuks];
    }

    /** @return array<string, mixed> */
    public function scheduleDetail(int $scheduleId): array
    {
        $schedule = $this->publicScheduleQuery()
            ->with(['scheme:id,name,code,description,type', 'tuk:id,name,city,province,address', 'mitra:id,name'])
            ->whereKey($scheduleId)
            ->firstOrFail();

        return [
            ...$this->presentScheduleCard($schedule),
            'scheme_description' => $schedule->scheme?->description,
            'tuk_address' => $schedule->address_snapshot ?: $schedule->tuk?->address,
            'room_name' => $schedule->room_name,
            'location_name' => $schedule->location_name,
            'participant_capacity' => (int) $schedule->participant_capacity,
            'remaining_quota' => max(0, (int) $schedule->participant_capacity - (int) $schedule->participant_count),
            'registration_deadline' => $schedule->registration_deadline?->format('Y-m-d'),
            'registration_status' => $schedule->publicRegistrationStatus(),
            'registration_open' => $schedule->registrationIsOpen() && $this->registrationEnabled(),
            'registrationEnabled' => $this->registrationEnabled(),
        ];
    }

    /** @return array<string, mixed> */
    public function ongoingData(): array
    {
        $labels = ['Belum dimulai', 'Sedang berlangsung', 'Selesai', 'Ditunda', 'Dibatalkan'];
        $summary = array_fill_keys($labels, 0);

        if (! $this->ongoingEnabled()) {
            return [
                'enabled' => false,
                'items' => collect(),
                'summary' => $summary,
                'labels' => $labels,
            ];
        }

        $today = now('Asia/Jakarta')->toDateString();
        $items = $this->publicScheduleQuery()
            ->with(['scheme:id,name,code', 'tuk:id,name,city', 'mitra:id,name', 'scheduleAssessors.assessor:id,name'])
            ->where(function (Builder $query) use ($today): void {
                $query->whereDate('assessment_date', $today)
                    ->orWhere('status', ScheduleStatus::InProgress->value);
            })
            ->orderBy('assessment_date')
            ->orderBy('start_time')
            ->get()
            ->map(function (AssessmentSchedule $schedule) use (&$summary): array {
                $status = $schedule->ongoingStatus();
                $summary[$status] = ($summary[$status] ?? 0) + 1;

                return $this->presentOngoing($schedule, $status);
            })
            ->values();

        return [
            'enabled' => true,
            'items' => $items,
            'summary' => $summary,
            'labels' => $labels,
            'updated_at' => now('Asia/Jakarta'),
        ];
    }

    /** @param array<string, mixed> $filters */
    public function guides(array $filters): Collection
    {
        return PublicGuide::query()
            ->publiclyVisible()
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $inner) use ($search): void {
                    $inner->where('title', 'ilike', '%'.$search.'%')
                        ->orWhere('summary', 'ilike', '%'.$search.'%')
                        ->orWhere('content', 'ilike', '%'.$search.'%');
                });
            })
            ->when($filters['category'] ?? null, fn (Builder $query, string $category) => $query->where('category', $category))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }

    /** @return Collection<int, string> */
    public function guideCategories(): Collection
    {
        return PublicGuide::query()->publiclyVisible()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category');
    }

    /** @return array<string, mixed> */
    public function guideDetail(string $slug, ?string $search = null): array
    {
        $guide = PublicGuide::query()->publiclyVisible()->where('slug', $slug)->firstOrFail();
        $all = $this->guides([]);
        $faqs = $this->faqs();

        if ($search !== null && trim($search) !== '') {
            $faqs = $faqs->filter(fn (PublicFaq $faq): bool => str_contains(mb_strtolower($faq->question.' '.$faq->answer), mb_strtolower(trim($search))));
        }

        $index = $all->search(fn (PublicGuide $item): bool => $item->getKey() === $guide->getKey());
        $previous = $index !== false && $index > 0 ? $all[$index - 1] : null;
        $next = $index !== false && $index < $all->count() - 1 ? $all[$index + 1] : null;

        return [
            'guide' => $guide,
            'guides' => $all,
            'faqs' => $faqs,
            'previous' => $previous,
            'next' => $next,
            'search' => $search,
        ];
    }

    public function faqs(): Collection
    {
        return PublicFaq::query()->publiclyVisible()->orderBy('sort_order')->orderBy('id')->get();
    }

    public function announcements(): Collection
    {
        return PublicAnnouncement::query()
            ->publiclyVisible()
            ->active()
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();
    }

    public function announcementDetail(string $slug): PublicAnnouncement
    {
        return PublicAnnouncement::query()->publiclyVisible()->active()->where('slug', $slug)->firstOrFail();
    }

    /** @return array<string, mixed> */
    public function presentScheduleCard(AssessmentSchedule $schedule): array
    {
        $tuk = $schedule->tuk;

        return [
            'id' => $schedule->getKey(),
            'schedule_number' => $schedule->show_schedule_number_public ? $schedule->schedule_number : null,
            'title' => $schedule->title,
            'scheme_id' => $schedule->scheme_id,
            'scheme_name' => $schedule->scheme?->name ?? $schedule->scheme_name_snapshot,
            'scheme_code' => $schedule->scheme?->code,
            'assessment_date' => $schedule->assessment_date?->toDateString(),
            'start_time' => substr((string) $schedule->start_time, 0, 5),
            'end_time' => substr((string) $schedule->end_time, 0, 5),
            'tuk_name' => $tuk?->name ?? $schedule->tuk_name_snapshot,
            'tuk_city' => $tuk?->city,
            'mitra_name' => $schedule->show_mitra_public ? $schedule->mitra?->name : null,
            'remaining_quota' => max(0, (int) $schedule->participant_capacity - (int) $schedule->participant_count),
            'participant_capacity' => (int) $schedule->participant_capacity,
            'status' => $schedule->publicRegistrationStatus(),
            'registration_deadline' => $schedule->registration_deadline?->toDateString(),
        ];
    }

    /** @return array<string, mixed> */
    private function presentOngoing(AssessmentSchedule $schedule, string $status): array
    {
        return [
            'id' => $schedule->getKey(),
            'schedule_number' => $schedule->show_schedule_number_public ? $schedule->schedule_number : null,
            'scheme_name' => $schedule->scheme?->name ?? $schedule->scheme_name_snapshot,
            'scheme_code' => $schedule->scheme?->code,
            'tuk_name' => $schedule->tuk?->name ?? $schedule->tuk_name_snapshot,
            'tuk_city' => $schedule->tuk?->city,
            'mitra_name' => $schedule->show_mitra_public ? $schedule->mitra?->name : null,
            'assessment_date' => $schedule->assessment_date?->toDateString(),
            'start_time' => substr((string) $schedule->start_time, 0, 5),
            'end_time' => substr((string) $schedule->end_time, 0, 5),
            'status' => $status,
            'assessor_names' => $schedule->show_assessor_public
                ? $schedule->scheduleAssessors
                    ->map(fn ($assignment): ?string => $assignment->assessor?->name)
                    ->filter()->unique()->values()->all()
                : [],
        ];
    }

    private function publicScheduleQuery(): Builder
    {
        return AssessmentSchedule::query()
            ->publiclyVisible()
            ->whereHas('scheme', fn (Builder $query) => $query->published());
    }

    private function normalizeMonth(?string $month): string
    {
        if (is_string($month) && preg_match('/^\d{4}-\d{2}$/', $month) === 1) {
            try {
                return Carbon::createFromFormat('Y-m', $month, 'Asia/Jakarta')->format('Y-m');
            } catch (\Throwable) {
                // fallback ke bulan berjalan
            }
        }

        return now('Asia/Jakarta')->format('Y-m');
    }

    /** @return array<string, mixed> */
    private function settingValues(): array
    {
        try {
            return SystemSetting::query()
                ->whereIn('key', ['public_portal_ongoing_publication', 'public_portal_registration_enabled'])
                ->pluck('value', 'key')
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    private function toBool(mixed $value, bool $default): bool
    {
        if ($value === null || $value === '') {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
