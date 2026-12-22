<?php

namespace App\Modules\Reports\Services;

use App\Models\User;
use App\Modules\Reports\Filters\ReportFilter;
use App\Modules\Reports\Policies\ReportPolicy;
use App\Modules\Reports\Support\ReportCatalog;

/**
 * Ringkasan dashboard laporan. Setiap kartu hanya muncul bila pengguna
 * memiliki permission laporan tersebut, dan angkanya dihitung dari kueri
 * PostgreSQL nyata dengan filter/scope yang sama seperti halaman laporan.
 */
final class DashboardReportService
{
    /** Sub-laporan keuangan ditampilkan sebagai tab di halaman keuangan. */
    private const EXCLUDED = ['finance_invoices', 'finance_payments'];

    public function __construct(
        private readonly ReportService $reports,
        private readonly ReportPolicy $policy,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function cards(User $user, ReportFilter $filter): array
    {
        $cards = [];

        foreach (ReportCatalog::all() as $key => $catalog) {
            if (in_array($key, self::EXCLUDED, true)) {
                continue;
            }

            if (! $this->policy->viewReport($user, $key)) {
                continue;
            }

            $stats = $this->reports->stats($user, $key, $filter);

            $cards[] = [
                'key' => $key,
                'title' => (string) $catalog['title'],
                'description' => (string) $catalog['description'],
                'icon' => (string) $catalog['icon'],
                'note' => isset($catalog['note']) ? (string) $catalog['note'] : null,
                'url' => route(ReportCatalog::routeName($key, 'index'), $filter->exportQuery()),
                'stats' => $stats,
            ];
        }

        return $cards;
    }
}
