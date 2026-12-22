<?php

namespace App\Modules\Reports\Services;

use App\Models\User;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Reports\Filters\ReportFilter;
use App\Modules\Reports\Queries\Apl01ReportQuery;
use App\Modules\Reports\Queries\Apl02ReportQuery;
use App\Modules\Reports\Queries\ApplicantReportQuery;
use App\Modules\Reports\Queries\AssessmentReportQuery;
use App\Modules\Reports\Queries\AssessorReportQuery;
use App\Modules\Reports\Queries\CertificateReportQuery;
use App\Modules\Reports\Queries\DecisionReportQuery;
use App\Modules\Reports\Queries\FinanceInvoiceReportQuery;
use App\Modules\Reports\Queries\FinancePaymentReportQuery;
use App\Modules\Reports\Queries\FinanceRecapReportQuery;
use App\Modules\Reports\Queries\MitraReportQuery;
use App\Modules\Reports\Queries\RegistrationReportQuery;
use App\Modules\Reports\Queries\ReportQueryContract;
use App\Modules\Reports\Queries\TukReportQuery;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Models\Assessor;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Orkestrasi kueri laporan: satu pintu untuk halaman, statistik, total, dan
 * data ekspor agar filter dan scoping selalu sama di semua jalur.
 */
final class ReportService
{
    /** @var array<string, class-string<ReportQueryContract>> */
    private const QUERIES = [
        'applicants' => ApplicantReportQuery::class,
        'registrations' => RegistrationReportQuery::class,
        'apl01' => Apl01ReportQuery::class,
        'apl02' => Apl02ReportQuery::class,
        'mitras' => MitraReportQuery::class,
        'tuks' => TukReportQuery::class,
        'assessors' => AssessorReportQuery::class,
        'assessments' => AssessmentReportQuery::class,
        'decisions' => DecisionReportQuery::class,
        'certificates' => CertificateReportQuery::class,
        'finance' => FinanceRecapReportQuery::class,
        'finance_invoices' => FinanceInvoiceReportQuery::class,
        'finance_payments' => FinancePaymentReportQuery::class,
    ];

    public function query(string $reportKey): ReportQueryContract
    {
        $class = self::QUERIES[$reportKey] ?? null;

        abort_if($class === null, 404);

        return app($class);
    }

    public function paginate(User $user, string $reportKey, ReportFilter $filter): LengthAwarePaginator
    {
        return $this->query($reportKey)->paginate($user, $filter);
    }

    /**
     * @return list<array{label: string, value: string, icon: string, tone: string}>
     */
    public function stats(User $user, string $reportKey, ReportFilter $filter): array
    {
        return $this->query($reportKey)->stats($user, $filter);
    }

    /**
     * @param  Collection<int, array{display: array<string, string>, raw: array<string, mixed>, tone: array<string, string>}>  $rows
     * @param  array<string, mixed>  $catalog
     * @return array<string, float>
     */
    public function totals(string $reportKey, Collection $rows, array $catalog): array
    {
        return $this->query($reportKey)->totals($rows, $catalog);
    }

    /**
     * Data ekspor terpilih dengan batas baris aman. Kolom mengikuti urutan
     * katalog dan total dihitung dari baris yang benar-benar diekspor.
     *
     * @param  list<string>  $selectedColumns
     * @param  array<string, mixed>  $catalog
     * @return array<string, mixed>
     */
    public function exportData(
        User $user,
        string $reportKey,
        ReportFilter $filter,
        array $catalog,
        array $selectedColumns,
    ): array {
        $maxRows = max(1, (int) config('sim_serti.reports.export_max_rows', 5000));
        $query = $this->query($reportKey);
        $fetched = $query->exportRows($user, $filter, $maxRows + 1);
        $truncated = $fetched->count() > $maxRows;
        $rows = $truncated ? $fetched->take($maxRows)->values() : $fetched->values();

        $selected = [];
        foreach (array_keys($catalog['columns']) as $column) {
            if (in_array($column, $selectedColumns, true)) {
                $selected[$column] = $catalog['columns'][$column];
            }
        }

        $totals = $query->totals($rows, $catalog);
        $totals = array_intersect_key($totals, $selected);

        $projected = $rows->map(static function (array $row) use ($selected): array {
            $display = [];
            $raw = [];
            $tone = [];

            foreach (array_keys($selected) as $column) {
                $display[$column] = (string) ($row['display'][$column] ?? '-');
                $raw[$column] = $row['raw'][$column] ?? null;
                if (isset($row['tone'][$column])) {
                    $tone[$column] = (string) $row['tone'][$column];
                }
            }

            return ['display' => $display, 'raw' => $raw, 'tone' => $tone];
        });

        return [
            'report_key' => $reportKey,
            'catalog' => $catalog,
            'filter' => $filter,
            'columns' => $selected,
            'all_columns' => $catalog['columns'],
            'rows' => $projected,
            'totals' => $totals,
            'row_count' => $projected->count(),
            'truncated' => $truncated,
            'export_max_rows' => $maxRows,
            'filter_summary' => $this->filterSummary($filter, $catalog),
        ];
    }

    /**
     * Ringkasan filter yang aman ditampilkan di dokumen/ekspor. Istilah
     * pencarian tidak pernah dimasukkan ke metadata audit atau ringkasan.
     *
     * @param  array<string, mixed>  $catalog
     * @return list<array{label: string, value: string}>
     */
    public function filterSummary(ReportFilter $filter, array $catalog): array
    {
        $items = [
            ['label' => 'Periode', 'value' => $filter->periodLabel()],
        ];

        if ($filter->schemeId !== null) {
            $name = Scheme::query()->whereKey($filter->schemeId)->value('name');
            $items[] = ['label' => 'Skema', 'value' => $name !== null ? (string) $name : '#'.$filter->schemeId];
        }

        if ($filter->mitraId !== null) {
            $name = Mitra::query()->whereKey($filter->mitraId)->value('name');
            $items[] = ['label' => 'Mitra', 'value' => $name !== null ? (string) $name : '#'.$filter->mitraId];
        }

        if ($filter->tukId !== null) {
            $name = Tuk::query()->whereKey($filter->tukId)->value('name');
            $items[] = ['label' => 'TUK', 'value' => $name !== null ? (string) $name : '#'.$filter->tukId];
        }

        if ($filter->assessorId !== null) {
            $name = Assessor::query()->whereKey($filter->assessorId)->value('name');
            $items[] = ['label' => 'Asesor', 'value' => $name !== null ? (string) $name : '#'.$filter->assessorId];
        }

        if ($filter->status !== null) {
            $label = (string) ($catalog['status_label'] ?? 'Status');
            $options = (array) ($catalog['status_options'] ?? []);
            $items[] = ['label' => $label, 'value' => (string) ($options[$filter->status] ?? $filter->status)];
        }

        foreach ((array) ($catalog['extra_filters'] ?? []) as $extraKey => $definition) {
            $value = $filter->extraValue($extraKey);
            if ($value === null) {
                continue;
            }

            $options = (array) ($definition['options'] ?? []);
            $items[] = [
                'label' => (string) ($definition['label'] ?? $extraKey),
                'value' => (string) ($options[$value] ?? $value),
            ];
        }

        if ($filter->search !== null) {
            $items[] = ['label' => 'Pencarian', 'value' => 'Aktif (kata kunci tidak ditampilkan)'];
        }

        return $items;
    }
}
