<?php

namespace App\Modules\Reports\Http\Controllers;

use App\Models\User;
use App\Modules\Reports\Filters\ReportFilterService;
use App\Modules\Reports\Policies\ReportPolicy;
use App\Modules\Reports\Services\ReportAuditService;
use App\Modules\Reports\Services\ReportOptionService;
use App\Modules\Reports\Services\ReportRequestResolver;
use App\Modules\Reports\Services\ReportService;
use App\Modules\Reports\Support\ReportCatalog;
use App\Modules\Reports\Support\ReportFormatter;
use App\Modules\Reports\Support\ReportPermissions;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

/**
 * Halaman laporan baca-saja: filter global tervalidasi, scope DataScope,
 * statistik nyata, tabel terpaginasi, tautan ekspor sesuai izin, dan audit buka.
 */
final class ReportPageController extends Controller
{
    public function show(
        Request $request,
        ReportFilterService $filters,
        ReportRequestResolver $resolver,
        ReportService $reports,
        ReportPolicy $policy,
        ReportOptionService $options,
        ReportAuditService $audit,
    ): View {
        /** @var User $user */
        $user = $request->user();
        $routeKey = (string) $request->route('report_key');
        $reportKey = $resolver->resolve($request, $routeKey);

        abort_unless($policy->viewReport($user, $reportKey), 403);

        $catalog = ReportCatalog::get($reportKey);
        $filter = $filters->fromRequest($request, $reportKey, $user);
        $rows = $reports->paginate($user, $reportKey, $filter);
        $stats = $reports->stats($user, $reportKey, $filter);
        $totals = $reports->totals($reportKey, $rows->getCollection(), $catalog);
        $visibleFilters = $options->visibleFilters($user, $reportKey);

        $schemes = $options->schemes($user);
        $mitras = $options->mitras($user);
        $tuks = $options->tuks($user);
        $assessors = $options->assessors($user);

        $exportLinks = [];
        foreach (ReportPermissions::EXPORT_FORMATS as $format) {
            if (! $policy->exportReport($user, $reportKey, $format)) {
                continue;
            }

            $exportLinks[$format] = [
                'label' => ReportPermissions::formatLabel($format),
                'url' => route(
                    ReportCatalog::routeName($reportKey, 'export'),
                    array_merge($filter->exportQuery(), ['format' => $format]),
                ),
            ];
        }

        $exportQuery = $filter->exportQuery();
        unset($exportQuery['report_type']);

        $financeTabs = null;
        if (in_array($reportKey, ReportCatalog::financeTabs(), true)) {
            $baseTabQuery = [];
            foreach ([
                'date_from', 'date_to', 'year', 'month',
                'scheme_id', 'mitra_id', 'tuk_id', 'assessor_id', 'search',
            ] as $key) {
                if (array_key_exists($key, $exportQuery)) {
                    $baseTabQuery[$key] = $exportQuery[$key];
                }
            }

            $financeTabs = [];
            foreach ([
                'finance' => 'Rekapitulasi',
                'finance_invoices' => 'Invoice',
                'finance_payments' => 'Pembayaran',
            ] as $tabKey => $tabLabel) {
                $financeTabs[] = [
                    'key' => $tabKey,
                    'label' => $tabLabel,
                    'active' => $tabKey === $reportKey,
                    'url' => route(ReportCatalog::routeName($tabKey, 'index'), $baseTabQuery),
                ];
            }
        }

        $audit->logOpen($user, $reportKey, $filter, $request);

        return view('reports.show', [
            'reportKey' => $reportKey,
            'catalog' => $catalog,
            'filter' => $filter,
            'rows' => $rows,
            'stats' => $stats,
            'totals' => $totals,
            'visibleFilters' => $visibleFilters,
            'schemes' => $schemes,
            'mitras' => $mitras,
            'tuks' => $tuks,
            'assessors' => $assessors,
            'exportLinks' => $exportLinks,
            'exportQuery' => $exportQuery,
            'financeTabs' => $financeTabs,
            'generatedAtLabel' => ReportFormatter::datetime(ReportFormatter::now()),
        ]);
    }
}
