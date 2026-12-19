<?php

namespace App\Modules\Payments\Services;

use App\Modules\Payments\Models\Invoice;
use Dompdf\Dompdf;
use Dompdf\Options;

class InvoicePdfService
{
    public function html(Invoice $invoice): string
    {
        $invoice->loadMissing([
            'registration.applicant',
            'applicant',
            'scheme',
            'mitra',
            'tuk',
            'items.fee',
            'creator',
        ]);

        return view('payments.invoices.pdf', [
            'invoice' => $invoice,
            'settings' => app(PaymentSettingService::class)->current(),
            'generatedAt' => now('Asia/Jakarta'),
        ])->render();
    }

    public function pdf(Invoice $invoice): string
    {
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($this->html($invoice));
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    public function filename(Invoice $invoice): string
    {
        $safe = preg_replace('/[^A-Za-z0-9\-]/', '_', (string) $invoice->invoice_number);

        return 'invoice-'.$safe.'.pdf';
    }
}
