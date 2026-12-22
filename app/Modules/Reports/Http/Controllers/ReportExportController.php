<?php

namespace App\Modules\Reports\Http\Controllers;

use App\Models\User;
use App\Modules\Reports\Exports\CsvExporter;
use App\Modules\Reports\Exports\PdfExporter;
use App\Modules\Reports\Exports\XlsxExporter;
use App\Modules\Reports\Filters\ReportFilterService;
use App\Modules\Reports\Policies\ReportPolicy;
use App\Modules\Reports\Services\ReportAuditService;
use App\Modules\Reports\Services\ReportRequestResolver;
use App\Modules\Reports\Services\ReportService;
use App\Modules\Reports\Support\ReportCatalog;
use App\Modules\Reports\Support\ReportFormatter;
use App\Modules\Reports\Support\ReportPermissions;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Ekspor laporan terautentikasi dan privat. Filter, periode, scope, kolom,
 * dan format divalidasi sama seperti halaman laporan.
 */
final class ReportExportController extends Controller
{
    public function export(
        Request $request,
        ReportFilterService $filters,
        ReportRequestResolver $resolver,
        ReportService $reports,
        ReportPolicy $policy,
        ReportAuditService $audit,
        CsvExporter $csv,
        XlsxExporter $xlsx,
        PdfExporter $pdf,
    ): SymfonyResponse {
        /** @var User $user */
        $user = $request->user();
        $routeKey = (string) $request->route('report_key');
        $reportKey = $resolver->resolve($request, $routeKey);

        $format = strtolower(trim((string) $request->query('format', '')));
        if (! in_array($format, ReportPermissions::EXPORT_FORMATS, true)) {
            throw ValidationException::withMessages([
                'format' => 'Format ekspor harus salah satu dari pdf, xlsx, atau csv.',
            ]);
        }

        abort_unless($policy->exportReport($user, $reportKey, $format), 403);

        $catalog = ReportCatalog::get($reportKey);
        $filter = $filters->fromRequest($request, $reportKey, $user);
        $selectedColumns = $filters->exportColumns($request, $reportKey);

        $data = $reports->exportData($user, $reportKey, $filter, $catalog, $selectedColumns);
        $data['generated_at'] = ReportFormatter::now();
        $data['generated_by'] = $user->name;

        /** @var Response $response */
        $response = match ($format) {
            'csv' => $csv->export($data),
            'xlsx' => $xlsx->export($data),
            default => $pdf->export($data),
        };

        $audit->logExport(
            $user,
            $reportKey,
            $filter,
            $format,
            array_keys($data['columns']),
            (int) $data['row_count'],
            (bool) $data['truncated'],
            $request,
        );

        return $response;
    }
}
