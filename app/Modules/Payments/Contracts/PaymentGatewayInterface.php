<?php

namespace App\Modules\Payments\Contracts;

use App\Modules\PaymentManagement\Models\Payment;

interface PaymentGatewayInterface
{
    public function provider(): string;

    public function isConfigured(): bool;

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function createTransaction(Payment $payment, array $options = []): array;

    public function verifySignature(string $payload, ?string $signature): bool;

    /**
     * @return array<string, mixed>
     */
    public function parseWebhook(string $payload): array;
}
