<?php

namespace App\Services\Dashboard;

use App\Models\User;
use App\Support\Rbac\DataScope;
use BackedEnum;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * Shared query helpers for all role dashboards.
 *
 * Statistics are aggregated in PostgreSQL and rendered by Blade components;
 * no dashboard view issues its own query.
 */
abstract class DashboardService
{
    public function __construct(
        protected DataScope $dataScope,
        protected DashboardCache $cache,
    ) {}

    /**
     * @return array<string, mixed>
     */
    abstract public function data(User $user, DateRange $range): array;

    /**
     * @param  Closure(): array<string, mixed>  $callback
     * @return array<string, mixed>
     */
    protected function remember(User $user, string $role, DateRange $range, Closure $callback): array
    {
        return $this->cache->remember(
            $this->scopeKey($user, $role),
            $range,
            $role,
            $callback,
        );
    }

    protected function scopeKey(User $user, string $role): string
    {
        return match ($role) {
            'admin_mitra' => 'mitra:'.($user->mitra_id ?: 'none'),
            'admin_tuk' => 'tuk:'.($user->tuk_id ?: 'none'),
            'asesor' => 'assessor:'.($user->assessor?->getKey() ?: 'none'),
            'asesi' => 'asesi:'.$user->getKey(),
            default => 'global',
        };
    }

    protected function countBetween(Builder $query, string $column, DateRange $range): int
    {
        return (int) $query
            ->whereBetween($column, [$range->from, $range->to])
            ->count();
    }

    /**
     * Count rows per month using PostgreSQL aggregation, then fill months that
     * do not contain data with an explicit zero.
     *
     * @return array{labels: list<string>, data: list<int>}
     */
    protected function monthlySeries(Builder $query, string $column, DateRange $range): array
    {
        $rows = $query
            ->whereBetween($column, [$range->from, $range->to])
            ->selectRaw("TO_CHAR({$column}, 'YYYY-MM') AS period, COUNT(*) AS aggregate")
            ->groupBy('period')
            ->orderBy('period')
            ->pluck('aggregate', 'period');

        $months = $range->months();

        return [
            'labels' => array_values($months),
            'data' => array_map(
                static fn (string $period): int => (int) ($rows[$period] ?? 0),
                array_keys($months),
            ),
        ];
    }

    /**
     * @param  list<BackedEnum>  $cases
     * @return array{labels: list<string>, data: list<int>}
     */
    protected function enumDistribution(Builder $query, string $column, array $cases): array
    {
        $counts = $query
            ->select($column, DB::raw('COUNT(*) AS aggregate'))
            ->groupBy($column)
            ->pluck('aggregate', $column);

        $labels = [];
        $data = [];

        foreach ($cases as $case) {
            $labels[] = method_exists($case, 'label') ? $case->label() : (string) $case->value;
            $data[] = (int) ($counts[$case->value] ?? 0);
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /**
     * @param  Builder  $query
     * @param  array<string, mixed>  $extra
     * @return array{label: string, value: int|string, icon: string, variant: string, hint?: string}
     */
    protected function kpi(
        string $label,
        int|string $value,
        string $icon,
        string $variant = 'primary',
        ?string $hint = null,
    ): array {
        return array_filter([
            'label' => $label,
            'value' => $value,
            'icon' => $icon,
            'variant' => $variant,
            'hint' => $hint,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /**
     * @param  list<string>  $labels
     * @param  list<array{label: string, data: list<int|float>, color?: string, fill?: bool}>  $datasets
     * @return array<string, mixed>
     */
    protected function chart(
        string $title,
        string $type,
        array $labels,
        array $datasets,
        ?string $subtitle = null,
        string $emptyMessage = 'Data belum tersedia untuk periode ini.',
    ): array {
        $total = 0;

        foreach ($datasets as $dataset) {
            $total += array_sum($dataset['data']);
        }

        return [
            'title' => $title,
            'subtitle' => $subtitle,
            'type' => $type,
            'labels' => $labels,
            'datasets' => $datasets,
            'empty' => $total === 0,
            'empty_message' => $emptyMessage,
        ];
    }

    /**
     * @param  array<string, string>  $columns
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    protected function table(
        string $title,
        array $columns,
        array $rows,
        ?string $emptyMessage = null,
        ?string $subtitle = null,
    ): array {
        return [
            'title' => $title,
            'subtitle' => $subtitle,
            'columns' => $columns,
            'rows' => $rows,
            'empty' => $rows === [],
            'empty_message' => $emptyMessage ?? 'Data belum tersedia.',
        ];
    }

    /**
     * @return array{text: string, variant: string}
     */
    protected function badge(BackedEnum|string|null $status, ?string $label = null): array
    {
        $value = $status instanceof BackedEnum ? (string) $status->value : (string) $status;

        if ($label === null && $status instanceof BackedEnum && method_exists($status, 'label')) {
            $label = $status->label();
        }

        $variant = match ($value) {
            'verified', 'competent', 'issued', 'active', 'approved', 'completed',
            'closed', 'present', 'success', 'valid', 'complete' => 'success',
            'submitted', 'under_review', 'scheduled', 'rescheduled', 'in_progress',
            'reviewed', 'sent', 'paid' => 'info',
            'pending', 'draft', 'not_started', 'unscheduled', 'late', 'incomplete' => 'warning',
            'revision', 'needs_revision', 'returned_for_correction', 'not_yet_competent',
            'deferred', 'excused' => 'warning',
            'rejected', 'invalid', 'cancelled', 'revoked', 'failed', 'absent',
            'terminated', 'expired', 'withdrawn' => 'danger',
            default => 'secondary',
        };

        return [
            'text' => $label ?? ($value === '' ? 'Belum tersedia' : ucfirst(str_replace('_', ' ', $value))),
            'variant' => $variant,
        ];
    }

    /**
     * @param  list<array{text: string, variant?: string}>  $items
     * @return list<array{text: string, variant: string}>
     */
    protected function statusList(array $items): array
    {
        return array_map(
            fn (mixed $item): array => $this->badge(is_array($item) ? ($item['text'] ?? '') : $item),
            $items,
        );
    }

    protected function date(?object $value): string
    {
        if ($value === null) {
            return '-';
        }

        return Carbon::parse($value)->timezone((string) config('app.timezone', 'Asia/Jakarta'))->format('d-m-Y');
    }

    protected function dateTime(?object $value): string
    {
        if ($value === null) {
            return '-';
        }

        return Carbon::parse($value)->timezone((string) config('app.timezone', 'Asia/Jakarta'))->format('d-m-Y H:i');
    }

    /**
     * @param  array<string, mixed>  $routeParameters
     * @return array{label: string, icon: string, url: string|null, disabled: bool, permission: string|null}
     */
    protected function shortcut(
        string $label,
        string $icon,
        ?string $routeName,
        ?string $permission = null,
        array $routeParameters = [],
    ): array {
        $url = null;

        if ($routeName !== null && Route::has($routeName)) {
            try {
                $url = route($routeName, $routeParameters);
            } catch (\Throwable) {
                // Route membutuhkan parameter yang belum tersedia pada konteks pengguna.
                $url = null;
            }
        }

        return [
            'label' => $label,
            'icon' => $icon,
            'url' => $url,
            'disabled' => $url === null,
            'permission' => $permission,
        ];
    }

    /**
     * @param  iterable<int, object{label: string, aggregate: int|string}>  $rows
     * @return array<string, mixed>
     */
    protected function groupedChart(
        string $title,
        string $type,
        iterable $rows,
        string $datasetLabel,
        ?string $subtitle = null,
        string $emptyMessage = 'Data belum tersedia untuk periode ini.',
    ): array {
        $labels = [];
        $data = [];

        foreach ($rows as $row) {
            $labels[] = (string) $row->label;
            $data[] = (int) $row->aggregate;
        }

        return $this->chart($title, $type, $labels, [[
            'label' => $datasetLabel,
            'data' => $data,
        ]], $subtitle, $emptyMessage);
    }

    /**
     * @param  list<array<string, mixed>>  $activities
     */
    protected function activities(array $activities): array
    {
        return [
            'title' => 'Aktivitas Terbaru',
            'items' => $activities,
            'empty' => $activities === [],
            'empty_message' => 'Belum ada aktivitas yang tercatat.',
        ];
    }
}
