<?php

namespace App\Modules\Reports\Queries;

use App\Models\User;
use App\Modules\Reports\Filters\ReportFilter;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Kontrak kueri laporan. Implementasi harus selalu menerapkan scoping,
 * periode, filter, dan presentasi baris yang konsisten antara halaman,
 * statistik, dan ekspor.
 */
interface ReportQueryContract
{
    /**
     * @return LengthAwarePaginator<int, array{display: array<string, string>, raw: array<string, mixed>, tone: array<string, string>}>
     */
    public function paginate(User $user, ReportFilter $filter): LengthAwarePaginator;

    /**
     * @return Collection<int, array{display: array<string, string>, raw: array<string, mixed>, tone: array<string, string>}>
     */
    public function exportRows(User $user, ReportFilter $filter, int $limit): Collection;

    /**
     * @return list<array{label: string, value: string, icon: string, tone: string}>
     */
    public function stats(User $user, ReportFilter $filter): array;

    /**
     * @param  Collection<int, array{display: array<string, string>, raw: array<string, mixed>, tone: array<string, string>}>  $rows
     * @param  array<string, mixed>  $catalog
     * @return array<string, float>
     */
    public function totals(Collection $rows, array $catalog): array;
}
