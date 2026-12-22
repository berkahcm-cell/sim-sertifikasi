<?php

namespace App\Modules\Reports\Services;

use App\Models\AuditLog;
use App\Models\User;
use App\Modules\Reports\Filters\ReportFilter;
use App\Modules\Reports\Support\ReportCatalog;
use App\Modules\Reports\Support\ReportFormatter;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Audit buka/ekspor laporan memakai tabel `audit_logs` append-only tanpa
 * menyimpan data pribadi (NIK, nama asesi, kata kunci pencarian, atau isi
 * dokumen). Riwayat ekspor hanya menampilkan metadata aman tersebut.
 */
final class ReportAuditService
{
    public function __construct(private readonly AuditLogService $auditLogs) {}

    public function logOpen(User $user, string $reportKey, ReportFilter $filter, ?Request $request = null): void
    {
        $catalog = ReportCatalog::get($reportKey);

        $this->auditLogs->recordEvent(
            $user,
            'report.open',
            'report',
            null,
            null,
            $this->metadata($reportKey, $catalog, $filter),
            'Membuka '.$catalog['title'].'.',
            $request,
        );
    }

    /**
     * @param  list<string>  $columns
     */
    public function logExport(
        User $user,
        string $reportKey,
        ReportFilter $filter,
        string $format,
        array $columns,
        int $rowCount,
        bool $truncated,
        ?Request $request = null,
    ): void {
        $catalog = ReportCatalog::get($reportKey);
        $metadata = $this->metadata($reportKey, $catalog, $filter);
        $metadata['format'] = $format;
        $metadata['columns'] = array_values($columns);
        $metadata['row_count'] = $rowCount;
        $metadata['truncated'] = $truncated;

        $this->auditLogs->recordEvent(
            $user,
            'report.export',
            'report',
            null,
            null,
            $metadata,
            'Mengekspor '.$catalog['title'].' format '.strtoupper($format).'.',
            $request,
        );
    }

    /**
     * @param  array<string, mixed>  $catalog
     * @return array<string, mixed>
     */
    private function metadata(string $reportKey, array $catalog, ReportFilter $filter): array
    {
        return [
            'report_key' => $reportKey,
            'report_slug' => (string) ($catalog['slug'] ?? $reportKey),
            'from' => $filter->fromDate(),
            'to' => $filter->toDate(),
            'year' => $filter->year,
            'month' => $filter->month,
            'filters' => [
                'scheme_id' => $filter->schemeId,
                'mitra_id' => $filter->mitraId,
                'tuk_id' => $filter->tukId,
                'assessor_id' => $filter->assessorId,
                'status' => $filter->status,
                'report_type' => $filter->reportTypeFilter,
                'extra' => $filter->extra,
                'search_applied' => $filter->search !== null,
                'sort' => $filter->sort,
                'direction' => $filter->direction,
                'page' => $filter->page,
                'per_page' => $filter->perPage,
            ],
        ];
    }

    /**
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    public function exportHistory(int $perPage = 20): LengthAwarePaginator
    {
        return AuditLog::query()
            ->where('action', 'report.export')
            ->where('entity_type', 'report')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(max(5, min(100, $perPage)))
            ->withQueryString()
            ->through(fn (AuditLog $log): array => $this->historyRow($log));
    }

    /**
     * @return array<string, mixed>
     */
    private function historyRow(AuditLog $log): array
    {
        $meta = is_array($log->new_values) ? $log->new_values : [];
        $reportKey = (string) ($meta['report_key'] ?? '');
        $catalog = $reportKey !== '' ? (ReportCatalog::all()[$reportKey] ?? null) : null;
        $filters = is_array($meta['filters'] ?? null) ? $meta['filters'] : [];

        return [
            'id' => $log->getKey(),
            'created_at' => $log->created_at,
            'created_at_label' => ReportFormatter::datetime($log->created_at),
            'actor_name' => $log->actor_name ?: 'Sistem',
            'report_key' => $reportKey,
            'report_title' => $catalog['title'] ?? ($reportKey !== '' ? $reportKey : '-'),
            'report_slug' => (string) ($meta['report_slug'] ?? ''),
            'format' => strtoupper((string) ($meta['format'] ?? '')),
            'from' => isset($meta['from']) ? ReportFormatter::date($meta['from']) : '-',
            'to' => isset($meta['to']) ? ReportFormatter::date($meta['to']) : '-',
            'row_count' => (int) ($meta['row_count'] ?? 0),
            'truncated' => (bool) ($meta['truncated'] ?? false),
            'columns' => is_array($meta['columns'] ?? null) ? $meta['columns'] : [],
            'scheme_id' => $filters['scheme_id'] ?? null,
            'mitra_id' => $filters['mitra_id'] ?? null,
            'tuk_id' => $filters['tuk_id'] ?? null,
            'assessor_id' => $filters['assessor_id'] ?? null,
            'status' => $filters['status'] ?? null,
            'search_applied' => (bool) ($filters['search_applied'] ?? false),
        ];
    }
}
