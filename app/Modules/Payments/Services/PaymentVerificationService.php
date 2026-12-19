<?php

namespace App\Modules\Payments\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Models\User;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Models\PaymentHistory;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alur verifikasi pembayaran oleh Admin LSP.
 *
 * submitted -> under_review -> verified | rejected. Penolakan wajib memiliki
 * alasan. Hanya status verified yang disinkronkan sebagai lunas pada invoice;
 * status pending tidak pernah dihitung sebagai penerimaan.
 */
class PaymentVerificationService
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly NotificationService $notifications,
        private readonly AuditLogService $audit,
    ) {}

    public function startReview(Payment $payment, User $actor, ?Request $request = null): Payment
    {
        return DB::transaction(function () use ($payment, $actor, $request): Payment {
            /** @var Payment $locked */
            $locked = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->payment_status !== PaymentRecordStatus::Submitted) {
                throw ValidationException::withMessages([
                    'status' => 'Pembayaran hanya dapat direview dari status Diajukan.',
                ]);
            }

            $locked->forceFill([
                'payment_status' => PaymentRecordStatus::UnderReview,
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->recordHistory($locked, 'review_started', PaymentRecordStatus::Submitted, PaymentRecordStatus::UnderReview, 'Pembayaran mulai diverifikasi.', $actor);
            $this->audit->record(
                $actor,
                'payment.review_started',
                $locked,
                ['payment_status' => PaymentRecordStatus::Submitted->value],
                ['payment_status' => PaymentRecordStatus::UnderReview->value],
                'Memulai verifikasi pembayaran '.$locked->payment_number.'.',
                $request,
            );

            $this->notifications->paymentUnderReview($locked->refresh());

            return $locked->refresh();
        });
    }

    public function verify(Payment $payment, ?User $actor, ?string $notes = null, ?Request $request = null): Payment
    {
        $actorId = $actor?->getKey();

        return DB::transaction(function () use ($payment, $actor, $actorId, $notes, $request): Payment {
            /** @var Payment $locked */
            $locked = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->payment_status, [
                PaymentRecordStatus::Submitted,
                PaymentRecordStatus::UnderReview,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pembayaran dengan status '.($locked->payment_status?->label() ?? '-').' tidak dapat diverifikasi.',
                ]);
            }

            if (! $locked->invoice_id) {
                throw ValidationException::withMessages(['invoice' => 'Pembayaran tidak terhubung ke invoice.']);
            }

            /** @var Invoice $invoice */
            $invoice = $locked->invoice()->lockForUpdate()->firstOrFail();

            [$verified, $reserved] = (function () use ($invoice, $locked): array {
                $sums = $invoice->payments()
                    ->where('id', '!=', $locked->getKey())
                    ->selectRaw('COALESCE(SUM(CASE WHEN payment_status = ? THEN amount ELSE 0 END), 0) AS verified', [PaymentRecordStatus::Verified->value])
                    ->selectRaw('COALESCE(SUM(CASE WHEN payment_status IN (?, ?, ?) THEN amount ELSE 0 END), 0) AS reserved', [
                        PaymentRecordStatus::Pending->value,
                        PaymentRecordStatus::Submitted->value,
                        PaymentRecordStatus::UnderReview->value,
                    ])
                    ->first();

                return [round((float) ($sums->verified ?? 0), 2), round((float) ($sums->reserved ?? 0), 2)];
            })();

            if (round($verified + (float) $locked->amount, 2) > round((float) $invoice->total_amount, 2) + 0.009) {
                throw ValidationException::withMessages([
                    'amount' => 'Verifikasi akan melebihi total invoice. Periksa pembayaran lain terlebih dahulu.',
                ]);
            }

            $previous = $locked->payment_status;
            $locked->forceFill([
                'payment_status' => PaymentRecordStatus::Verified,
                'status' => PaymentStatus::Paid,
                'verified_by' => $actorId,
                'verified_at' => now(),
                'paid_at' => now(),
                'payment_date' => $locked->payment_date ?: now('Asia/Jakarta')->toDateString(),
                'rejection_reason' => null,
                'updated_by' => $actorId,
                'notes' => $notes ?: $locked->notes,
            ])->save();

            $this->recordHistory(
                $locked,
                'verified',
                $previous,
                PaymentRecordStatus::Verified,
                $notes ?: 'Pembayaran terverifikasi.',
                $actor,
                ['verified_by' => $actorId, 'invoice_id' => $locked->invoice_id],
            );

            $this->audit->record(
                $actor,
                'payment.verified',
                $locked,
                ['payment_status' => $previous?->value],
                ['payment_status' => PaymentRecordStatus::Verified->value, 'verified_by' => $actorId],
                'Memverifikasi pembayaran '.$locked->payment_number.'.',
                $request,
            );

            $invoice = $this->invoices->recalculateStatus($invoice, $actor, 'Pembayaran terverifikasi.');

            $this->notifications->paymentVerified($locked->refresh());

            if ($invoice->invoice_status === InvoiceStatus::Paid) {
                $this->notifications->invoicePaid($invoice);
            }

            return $locked->refresh();
        });
    }

    public function reject(Payment $payment, string $reason, User $actor, ?Request $request = null): Payment
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 5) {
            throw ValidationException::withMessages([
                'rejection_reason' => 'Alasan penolakan wajib diisi minimal 5 karakter.',
            ]);
        }

        return DB::transaction(function () use ($payment, $reason, $actor, $request): Payment {
            /** @var Payment $locked */
            $locked = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->payment_status, [
                PaymentRecordStatus::Submitted,
                PaymentRecordStatus::UnderReview,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pembayaran dengan status '.($locked->payment_status?->label() ?? '-').' tidak dapat ditolak.',
                ]);
            }

            $previous = $locked->payment_status;
            $locked->forceFill([
                'payment_status' => PaymentRecordStatus::Rejected,
                'status' => PaymentStatus::Failed,
                'rejection_reason' => $reason,
                'verified_by' => $actor->getKey(),
                'verified_at' => now(),
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->recordHistory($locked, 'rejected', $previous, PaymentRecordStatus::Rejected, $reason, $actor);
            $this->audit->record(
                $actor,
                'payment.rejected',
                $locked,
                ['payment_status' => $previous?->value],
                ['payment_status' => PaymentRecordStatus::Rejected->value, 'reason' => $reason],
                'Menolak pembayaran '.$locked->payment_number.'.',
                $request,
            );

            if ($locked->invoice) {
                $this->invoices->recalculateStatus($locked->invoice, $actor, 'Pembayaran ditolak.');
            }

            $this->notifications->paymentRejected($locked->refresh(), $reason);

            return $locked->refresh();
        });
    }

    private function recordHistory(
        Payment $payment,
        string $action,
        ?PaymentRecordStatus $previous,
        ?PaymentRecordStatus $new,
        ?string $notes,
        ?User $actor,
        array $metadata = [],
    ): PaymentHistory {
        return PaymentHistory::create([
            'payment_id' => $payment->getKey(),
            'action' => $action,
            'previous_status' => $previous?->value,
            'new_status' => $new?->value,
            'notes' => $notes,
            'performed_by' => $actor?->getKey(),
            'performed_at' => now(),
            'metadata' => $metadata === [] ? null : $metadata,
        ]);
    }
}
