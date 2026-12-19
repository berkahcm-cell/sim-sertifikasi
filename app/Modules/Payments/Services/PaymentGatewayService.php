<?php

namespace App\Modules\Payments\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Models\User;
use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\Payments\Contracts\PaymentGatewayInterface;
use App\Modules\Payments\Gateways\HmacPaymentGateway;
use App\Modules\Payments\Gateways\NullPaymentGateway;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Models\PaymentGatewayTransaction;
use App\Modules\Payments\Models\PaymentHistory;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Orkestrasi payment gateway opsional dan webhook idempoten.
 *
 * Tidak ada provider yang dikarang: adapter dipilih dari konfigurasi. Browser
 * redirect tidak pernah menandai pembayaran lunas; hanya webhook dengan tanda
 * tangan valid yang dapat memverifikasi pembayaran.
 */
class PaymentGatewayService
{
    public function __construct(
        private readonly PaymentNumberGenerator $numbers,
        private readonly PaymentVerificationService $verification,
        private readonly AuditLogService $audit,
    ) {}

    public function gateway(): PaymentGatewayInterface
    {
        return (string) config('sim_serti.payment_gateway_driver', 'null') === 'configured'
            ? new HmacPaymentGateway
            : new NullPaymentGateway;
    }

    public function isConfigured(): bool
    {
        return $this->gateway()->isConfigured();
    }

    /**
     * @return array{payment: Payment, transaction: PaymentGatewayTransaction, gateway: array<string, mixed>}
     */
    public function initiate(Invoice $invoice, User $actor, ?Request $request = null): array
    {
        $gateway = $this->gateway();

        if (! $gateway->isConfigured()) {
            throw ValidationException::withMessages([
                'payment_gateway' => 'Payment gateway belum dikonfigurasi oleh Admin LSP.',
            ]);
        }

        return DB::transaction(function () use ($invoice, $actor, $request, $gateway): array {
            /** @var Invoice $locked */
            $locked = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->invoice_status, [InvoiceStatus::Issued, InvoiceStatus::PartiallyPaid, InvoiceStatus::Overdue], true)) {
                throw ValidationException::withMessages([
                    'invoice' => 'Invoice dengan status '.($locked->invoice_status?->label() ?? '-').' tidak dapat dibayar melalui gateway.',
                ]);
            }

            $verified = round((float) $locked->payments()->where('payment_status', PaymentRecordStatus::Verified->value)->sum('amount'), 2);
            $reserved = round((float) $locked->payments()->whereIn('payment_status', [
                PaymentRecordStatus::Pending->value,
                PaymentRecordStatus::Submitted->value,
                PaymentRecordStatus::UnderReview->value,
            ])->sum('amount'), 2);
            $available = round((float) $locked->total_amount - $verified - $reserved, 2);

            if ($available <= 0.009) {
                throw ValidationException::withMessages(['invoice' => 'Tidak ada sisa tagihan yang dapat dibayar melalui gateway.']);
            }

            $payment = Payment::create([
                'payment_number' => $this->numbers->generate(),
                'registration_id' => $locked->registration_id,
                'invoice_id' => $locked->getKey(),
                'applicant_id' => $locked->applicant_id,
                'invoice_number' => $locked->invoice_number,
                'amount' => $available,
                'currency' => 'IDR',
                'method' => PaymentMethod::PaymentGateway->value,
                'payment_method' => PaymentMethod::PaymentGateway,
                'payment_date' => now('Asia/Jakarta')->toDateString(),
                'status' => PaymentStatus::Pending,
                'payment_status' => PaymentRecordStatus::Pending,
                'due_date' => $locked->due_date,
                'created_by' => $actor->getKey(),
                'updated_by' => $actor->getKey(),
                'metadata' => ['source' => 'payment_gateway'],
            ]);

            $result = $gateway->createTransaction($payment);

            $transaction = PaymentGatewayTransaction::create([
                'payment_id' => $payment->getKey(),
                'provider' => (string) ($result['provider'] ?? $gateway->provider()),
                'provider_transaction_id' => (string) ($result['provider_transaction_id'] ?? $payment->payment_number),
                'provider_reference' => $result['provider_reference'] ?? $payment->payment_number,
                'provider_status' => $result['provider_status'] ?? 'pending',
                'amount' => $payment->amount,
                'currency' => 'IDR',
                'request_payload' => ['payment_number' => $payment->payment_number],
            ]);

            PaymentHistory::create([
                'payment_id' => $payment->getKey(),
                'action' => 'gateway_initiated',
                'previous_status' => null,
                'new_status' => PaymentRecordStatus::Pending->value,
                'notes' => 'Transaksi payment gateway dibuat.',
                'performed_by' => $actor->getKey(),
                'performed_at' => now(),
            ]);

            $this->audit->record(
                $actor,
                'payment.gateway_initiated',
                $payment,
                null,
                ['payment_number' => $payment->payment_number, 'provider' => $transaction->provider],
                'Memulai transaksi payment gateway.',
                $request,
            );

            return ['payment' => $payment->refresh(), 'transaction' => $transaction, 'gateway' => $result];
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function handleWebhook(
        string $payload,
        ?string $signature,
        ?string $provider = null,
        ?Request $request = null,
    ): array {
        $gateway = $this->gateway();

        if (! $gateway->isConfigured()) {
            throw new HttpException(503, 'Payment gateway belum dikonfigurasi.');
        }

        if (! $gateway->verifySignature($payload, $signature)) {
            throw new HttpException(401, 'Tanda tangan webhook tidak valid.');
        }

        try {
            $data = $gateway->parseWebhook($payload);
        } catch (\InvalidArgumentException $exception) {
            throw new HttpException(422, $exception->getMessage());
        }

        $provider = $provider ?: (string) ($data['provider'] ?? $gateway->provider());
        $transactionId = (string) ($data['provider_transaction_id']
            ?? $data['transaction_id']
            ?? $data['id']
            ?? $data['reference']
            ?? hash('sha256', $payload));
        $paymentNumber = $data['payment_number'] ?? $data['order_id'] ?? $data['merchant_ref'] ?? null;
        $paymentId = $data['payment_id'] ?? null;
        $providerStatus = strtolower((string) ($data['status'] ?? $data['transaction_status'] ?? 'unknown'));
        $paid = in_array($providerStatus, ['paid', 'settled', 'success', 'succeeded', 'captured', 'verified', 'completed'], true);
        $amount = isset($data['amount']) ? round((float) $data['amount'], 2) : null;
        $providerReference = $data['provider_reference'] ?? $data['reference'] ?? $paymentNumber;

        return DB::transaction(function () use (
            $provider, $transactionId, $paymentNumber, $paymentId, $providerStatus, $paid,
            $amount, $providerReference, $data, $request,
        ): array {
            $paymentQuery = Payment::query();

            if ($paymentId) {
                $paymentQuery->whereKey($paymentId);
            } elseif ($paymentNumber) {
                $paymentQuery->where('payment_number', $paymentNumber);
            } else {
                throw new HttpException(422, 'Webhook tidak memuat payment_number atau payment_id.');
            }

            /** @var Payment|null $payment */
            $payment = $paymentQuery->lockForUpdate()->first();

            if (! $payment) {
                throw new HttpException(404, 'Pembayaran untuk webhook tidak ditemukan.');
            }

            $existing = PaymentGatewayTransaction::query()
                ->where('provider', $provider)
                ->where('provider_transaction_id', $transactionId)
                ->first();

            if ($existing && $existing->processed_at !== null) {
                return [
                    'status' => 'ok',
                    'duplicate' => true,
                    'payment_status' => $payment->payment_status?->value,
                    'payment_number' => $payment->payment_number,
                ];
            }

            if ($existing && (int) $existing->payment_id !== (int) $payment->getKey()) {
                throw new HttpException(409, 'Transaksi gateway sudah terhubung ke pembayaran lain.');
            }

            $transaction = $existing ?? new PaymentGatewayTransaction([
                'provider' => $provider,
                'provider_transaction_id' => $transactionId,
            ]);

            $transaction->fill([
                'payment_id' => $payment->getKey(),
                'provider_reference' => is_scalar($providerReference) ? (string) $providerReference : null,
                'provider_status' => $providerStatus,
                'amount' => $amount ?? $payment->amount,
                'currency' => (string) ($data['currency'] ?? $payment->currency ?? 'IDR'),
                'request_payload' => collect($data)->except(['signature', 'secret', 'token'])->all(),
            ]);

            if ($paid) {
                if ($amount !== null && abs($amount - (float) $payment->amount) > 0.009) {
                    $transaction->provider_status = 'amount_mismatch';
                    $transaction->save();

                    throw new HttpException(422, 'Nominal webhook tidak sesuai dengan nominal pembayaran.');
                }

                if (in_array($payment->payment_status, [
                    PaymentRecordStatus::Verified,
                    PaymentRecordStatus::Refunded,
                    PaymentRecordStatus::Cancelled,
                ], true)) {
                    $transaction->processed_at = now();
                    $transaction->save();

                    return [
                        'status' => 'ok',
                        'duplicate' => true,
                        'payment_status' => $payment->payment_status?->value,
                        'payment_number' => $payment->payment_number,
                    ];
                }

                $payment->forceFill([
                    'payment_status' => PaymentRecordStatus::Submitted,
                    'status' => PaymentStatus::Pending,
                ])->save();

                $transaction->processed_at = now();
                $transaction->paid_at = now();
                $transaction->save();

                $this->verification->verify($payment, null, 'Pembayaran gateway terverifikasi melalui webhook.', $request);

                $payment->refresh();

                return [
                    'status' => 'ok',
                    'duplicate' => false,
                    'payment_status' => $payment->payment_status?->value,
                    'payment_number' => $payment->payment_number,
                ];
            }

            $transaction->save();

            return [
                'status' => 'ok',
                'duplicate' => false,
                'payment_status' => $payment->payment_status?->value,
                'payment_number' => $payment->payment_number,
            ];
        });
    }
}
