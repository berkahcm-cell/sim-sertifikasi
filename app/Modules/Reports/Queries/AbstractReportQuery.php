<?php

namespace App\Modules\Reports\Queries;

use App\Models\User;
use App\Modules\Reports\Filters\ReportFilter;
use App\Modules\Reports\Support\ReportFormatter;
use App\Support\Rbac\DataScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Basis kueri laporan: paginasi, ekspor baris, total kolom, dan helper
 * periode/urutan. Setiap kueri turunan bertanggung jawab atas scoping,
 * filter, dan presentasi barisnya sendiri.
 */
abstract class AbstractReportQuery implements ReportQueryContract
{
    public function __construct(protected readonly DataScope $scope) {}

    abstract protected function query(User $user, ReportFilter $filter): Builder;

    /**
     * @return array{display: array<string, string>, raw: array<string, mixed>, tone: array<string, string>}
     */
    abstract protected function present(Model $row, User $user, ReportFilter $filter): array;

    /**
     * @return list<array{label: string, value: string, icon: string, tone: string}>
     */
    abstract protected function statCards(User $user, ReportFilter $filter): array;

    /**
     * @return LengthAwarePaginator<int, array{display: array<string, string>, raw: array<string, mixed>, tone: array<string, string>}>
     */
    public function paginate(User $user, ReportFilter $filter): LengthAwarePaginator
    {
        return $this->query($user, $filter)
            ->paginate($filter->perPage, ['*'], 'page', $filter->page)
            ->withQueryString()
            ->through(fn (Model $row): array => $this->present($row, $user, $filter));
    }

    /**
     * @return Collection<int, array{display: array<string, string>, raw: array<string, mixed>, tone: array<string, string>}>
     */
    public function exportRows(User $user, ReportFilter $filter, int $limit): Collection
    {
        return $this->query($user, $filter)
            ->limit(max(1, $limit))
            ->get()
            ->map(fn (Model $row): array => $this->present($row, $user, $filter))
            ->values()
            ->toBase();
    }

    /**
     * @return list<array{label: string, value: string, icon: string, tone: string}>
     */
    public function stats(User $user, ReportFilter $filter): array
    {
        return $this->statCards($user, $filter);
    }

    /**
     * Total kolom numerik (bertanda `total` di katalog) dari baris yang tampil.
     *
     * @param  Collection<int, array{display: array<string, string>, raw: array<string, mixed>, tone: array<string, string>}>  $rows
     * @param  array<string, mixed>  $catalog
     * @return array<string, float>
     */
    public function totals(Collection $rows, array $catalog): array
    {
        $totals = [];

        foreach ((array) ($catalog['columns'] ?? []) as $column => $definition) {
            if (! ($definition['total'] ?? false)) {
                continue;
            }

            $totals[$column] = round((float) $rows->sum(
                static fn (array $row): float => (float) ($row['raw'][$column] ?? 0),
            ), 2);
        }

        return $totals;
    }

    protected function applyDatePeriod(Builder $query, string $expression, ReportFilter $filter): Builder
    {
        return $query->whereRaw(
            "{$expression} BETWEEN ? AND ?",
            [$filter->fromDate(), $filter->toDate()],
        );
    }

    protected function applyTimestampPeriod(Builder $query, string $expression, ReportFilter $filter): Builder
    {
        return $query->whereRaw(
            "{$expression} BETWEEN ? AND ?",
            [$filter->fromStart()->format('Y-m-d H:i:s'), $filter->toEnd()->format('Y-m-d H:i:s')],
        );
    }

    protected function applyOrder(Builder $query, string $expression, ReportFilter $filter, string $idColumn = 'id'): Builder
    {
        $direction = strtolower($filter->direction) === 'asc' ? 'asc' : 'desc';

        return $query
            ->orderByRaw("{$expression} {$direction}")
            ->orderBy($idColumn, $direction);
    }

    /**
     * @param  list<string>  $statuses
     */
    protected function countWhereIn(Builder $query, string $column, array $statuses): int
    {
        return (int) (clone $query)->reorder()->whereIn($column, $statuses)->count();
    }

    protected function card(string $label, string $value, string $icon, string $tone = 'primary'): array
    {
        return compact('label', 'value', 'icon', 'tone');
    }

    protected function moneyCard(string $label, float $amount, string $icon, string $tone = 'primary'): array
    {
        return $this->card($label, ReportFormatter::money($amount), $icon, $tone);
    }

    protected function maskNik(?string $nik): string
    {
        if (blank($nik)) {
            return '-';
        }

        $nik = (string) $nik;

        return str_repeat('*', max(strlen($nik) - 4, 0)).substr($nik, -4);
    }

    protected function nullableLabel(?string $value): string
    {
        return blank($value) ? '-' : (string) $value;
    }

    /**
     * @return array{display: string, raw: mixed, tone: string}
     */
    protected function statusCell(mixed $status, ?string $fallback = null): array
    {
        if ($status instanceof \BackedEnum) {
            return [
                'display' => method_exists($status, 'label') ? (string) $status->label() : (string) $status->value,
                'raw' => (string) $status->value,
                'tone' => method_exists($status, 'badgeClass') ? (string) $status->badgeClass() : 'secondary',
            ];
        }

        if ($status instanceof \UnitEnum) {
            return [
                'display' => method_exists($status, 'label') ? (string) $status->label() : (string) $status->name,
                'raw' => $status->name,
                'tone' => method_exists($status, 'badgeClass') ? (string) $status->badgeClass() : 'secondary',
            ];
        }

        $value = $status !== null && $status !== '' ? (string) $status : null;
        $display = $fallback ?: $value;

        return [
            'display' => $display !== null && $display !== '' ? $display : '-',
            'raw' => $value ?? $fallback,
            'tone' => 'secondary',
        ];
    }
}
