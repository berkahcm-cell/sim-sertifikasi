<?php

namespace App\Modules\Payments\Gateways;

use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\Payments\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Str;

/**
 * Adapter gateway generik berbasis HMAC.
 *
 * Tidak mengarang endpoint atau provider tertentu. Bila LSP telah memilih
 * penyedia resmi, adapter khusus dapat dibuat dan diikatkan pada konfigurasi
 * `payment_gateway_driver`. Adapter ini hanya menangani kontrak transaksi dan
 * verifikasi tanda tangan webhook.
 */
class HmacPaymentGateway implements PaymentGatewayInterface
{
    public function provider(): string
    {
        return (string) config('sim_serti.payment_gateway_provider', 'configured');
    }

    public function isConfigured(): bool
    {
        return filled(config('sim_serti.payment_webhook_secret'));
    }

    public function createTransaction(Payment $payment, array $options = []): array
    {
        return [
            'provider' => $this->provider(),
            'provider_transaction_id' => 'SIM-'.$payment->payment_number.'-'.Str::lower(Str::random(8)),
            'provider_reference' => $payment->payment_number,
            'provider_status' => 'pending',
            'redirect_url' => null,
            'configured' => $this->isConfigured(),
        ];
    }

    public function verifySignature(string $payload, ?string $signature): bool
    {
        $secret = (string) config('sim_serti.payment_webhook_secret');

        if ($secret === '' || ! is_string($signature) || trim($signature) === '') {
            return false;
        }

        $signature = trim($signature);

        if (str_starts_with($signature, 'sha256=')) {
            $signature = substr($signature, 7);
        }

        $expected = hash_hmac('sha256', $payload, $secret);

        return hash_equals($expected, $signature);
    }

    public function parseWebhook(string $payload): array
    {
        $data = json_decode($payload, true);

        if (! is_array($data)) {
            throw new \InvalidArgumentException('Payload webhook bukan JSON yang valid.');
        }

        return $data;
    }
}
