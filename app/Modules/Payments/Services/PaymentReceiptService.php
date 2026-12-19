<?php

namespace App\Modules\Payments\Services;

use App\Modules\PaymentManagement\Models\Payment;
use Dompdf\Dompdf;
use Dompdf\Options;

class PaymentReceiptService
{
    public function html(Payment $payment): string
    {
        $payment->loadMissing([
            'invoice.items',
            'applicant',
            'registration.applicant',
            'invoice.scheme',
            'verifier',
        ]);

        return view('payments.receipt', [
            'payment' => $payment,
            'settings' => app(PaymentSettingService::class)->current(),
            'generatedAt' => now('Asia/Jakarta'),
        ])->render();
    }

    public function pdf(Payment $payment): string
    {
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($this->html($payment));
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    public function filename(Payment $payment): string
    {
        $safe = preg_replace('/[^A-Za-z0-9\-]/', '_', (string) $payment->payment_number);

        return 'bukti-pembayaran-'.$safe.'.pdf';
    }
}
