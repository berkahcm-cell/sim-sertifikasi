<?php

namespace App\Modules\Reports\Services;

use App\Modules\Reports\Support\ReportCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Menentukan laporan efektif dari route dan parameter `report_type`.
 *
 * Halaman induk keuangan dapat berpindah tab rekap/invoice/pembayaran lewat
 * `report_type`, sedangkan laporan non-keuangan menolak `report_type` yang
 * tidak sesuai agar tidak dapat dipakai untuk melewati validasi laporan lain.
 */
final class ReportRequestResolver
{
    public function resolve(Request $request, string $routeKey): string
    {
        abort_if(! array_key_exists($routeKey, ReportCatalog::all()), 404);

        $raw = $request->query('report_type');
        if ($raw === null || $raw === '') {
            return $routeKey;
        }

        $reportType = (string) $raw;
        $financeTabs = ReportCatalog::financeTabs();

        if (in_array($routeKey, $financeTabs, true)) {
            if (! in_array($reportType, $financeTabs, true)) {
                throw ValidationException::withMessages([
                    'report_type' => 'Jenis laporan keuangan tidak valid.',
                ]);
            }

            return $reportType;
        }

        if ($reportType !== $routeKey) {
            throw ValidationException::withMessages([
                'report_type' => 'Filter jenis laporan tidak sesuai dengan halaman laporan ini.',
            ]);
        }

        return $routeKey;
    }
}
