<?php

namespace App\Modules\Reports\Exports;

use App\Modules\Reports\Support\ReportFormatter;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;

/**
 * Ekspor PDF A4 landscape berisi kop organisasi (logo lokal opsional),
 * judul, periode, waktu unduh, pembuat, tabel, total, label dokumen internal,
 * serta nomor halaman.
 */
final class PdfExporter
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function export(array $data): Response
    {
        $html = view('reports.pdf', array_merge($data, [
            'generatedAtLabel' => ReportFormatter::datetime($data['generated_at'] ?? ReportFormatter::now()),
            'generatedByLabel' => (string) ($data['generated_by'] ?? '-'),
            'organization' => ReportExportSupport::organization(),
            'logoDataUri' => ReportExportSupport::logoDataUri(),
            'internalLabel' => ReportExportSupport::internalLabel(),
        ]))->render();

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('defaultPaperSize', 'A4');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $output = $dompdf->output();

        if ($output === '' || $output === null) {
            throw new \RuntimeException('Dompdf tidak menghasilkan keluaran PDF.');
        }

        return ReportExportSupport::response($output, $data, 'pdf', 'application/pdf');
    }
}
