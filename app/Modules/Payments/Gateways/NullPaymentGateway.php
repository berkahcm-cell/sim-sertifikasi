<?php

namespace App\Modules\Payments\Gateways;

use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\Payments\Contracts\PaymentGatewayInterface;

/**
 * Adapter default saat gateway belum dikonfigurasi. Tidak pernah menandai
 * pembayaran sebagai lunas.
 */
class NullPaymentGateway implements PaymentGatewayInterface
{
    public function provider(): string
    {
        return 'null';
    }

    public function isConfigured(): bool
    {
        return false;
    }

    public function createTransaction(Payment $payment, array $options = []): array
    {
        throw new \RuntimeException('Payment gateway belum dikonfigurasi.');
    }

    public function verifySignature(string $payload, ?string $signature): bool
    {
        return false;
    }

    public function parseWebhook(string $payload): array
    {
        throw new \RuntimeException('Payment gateway belum dikonfigurasi.');
    }
}
