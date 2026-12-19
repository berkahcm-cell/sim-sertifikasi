<?php

namespace App\Modules\Payments\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Models\PaymentHistory;
use App\Modules\Payments\Models\PaymentProof;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Pencatatan dan pengajuan pembayaran manual.
 *
 * Pembayaran tidak pernah mengubah keputusan kompetensi. Hanya pembayaran
 * berstatus verified yang dihitung sebagai penerimaan; status pending tetap
 * dicatat tetapi tidak melunasi invoice.
 */
class PaymentService
{
    public function __construct(
        private readonly PaymentNumberGenerator $numbers,
        private readonly PaymentSettingService $settings,
        private readonly InvoiceService $invoices,
        private readonly NotificationService $notifications,
        private readonly AuditLogService $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Invoice $invoice, array $data, User $actor, ?Request $request = null): Payment
    {
        $method = $data['payment_method'] ?? $data['method'] ?? PaymentMethod::BankTransfer->value;
        $method = $method instanceof PaymentMethod ? $method : PaymentMethod::tryFrom((string) $method);

        if (! $method) {
            throw ValidationException::withMessages(['payment_method' => 'Metode pembayaran tidak valid.']);
        }

        if ($method === PaymentMethod::PaymentGateway) {
            throw ValidationException::withMessages([
                'payment_method' => 'Pembayaran gateway harus dimulai melalui tombol gateway, bukan formulir manual.',
            ]);
        }

        if ($method === PaymentMethod::Cash) {
            if (! $this->settings->allowCash()) {
                throw ValidationException::withMessages(['payment_method' => 'Pembayaran tunai tidak diaktifkan.']);
            }

            if (! $actor->hasAnyRole([UserRole::AdminLsp->value, UserRole::Superadmin->value])) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Pembayaran tunai hanya dapat dicatat oleh Admin LSP atau Superadmin.',
                ]);
            }
        }

        $proof = $data['proof'] ?? $data['proof_file'] ?? null;

        return DB::transaction(function () use ($invoice, $data, $actor, $request, $method, $proof): Payment {
            /** @var Invoice $locked */
            $locked = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->invoice_status?->isPayable() || $locked->invoice_status === InvoiceStatus::Draft) {
                throw ValidationException::withMessages([
                    'invoice' => 'Invoice dengan status '.($locked->invoice_status?->label() ?? '-').' tidak dapat dibayar.',
                ]);
            }

            $amount = round((float) ($data['amount'] ?? 0), 2);

            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Nominal pembayaran harus lebih dari nol.']);
            }

            [$verified, $reserved] = $this->amounts($locked);
            $available = round((float) $locked->total_amount - $verified - $reserved, 2);

            if ($available <= 0.009) {
                throw ValidationException::withMessages([
                    'amount' => 'Invoice sudah lunas atau sudah memiliki pembayaran yang menunggu verifikasi.',
                ]);
            }

            if ($amount > $available + 0.009) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal melebihi sisa tagihan atau pembayaran lain yang sedang diproses (Rp'.number_format($available, 0, ',', '.').').',
                ]);
            }

            $isPartial = $amount + 0.009 < round((float) $locked->total_amount - $verified, 2);

            if ($isPartial) {
                if (! $this->settings->allowPartial()) {
                    throw ValidationException::withMessages(['amount' => 'Pembayaran sebagian tidak diaktifkan.']);
                }

                $minimum = $this->settings->partialMinimum();

                if ($minimum > 0 && $amount + 0.009 < $minimum && $available + 0.009 > $minimum) {
                    throw ValidationException::withMessages([
                        'amount' => 'Pembayaran sebagian minimal Rp'.number_format($minimum, 0, ',', '.').'.',
                    ]);
                }
            }

            $paymentNumber = $this->numbers->generate();
            $status = $proof instanceof UploadedFile || $method === PaymentMethod::Cash
                ? PaymentRecordStatus::Submitted
                : PaymentRecordStatus::Pending;

            $payment = Payment::create([
                'payment_number' => $paymentNumber,
                'registration_id' => $locked->registration_id,
                'invoice_id' => $locked->getKey(),
                'applicant_id' => $locked->applicant_id,
                'invoice_number' => $locked->invoice_number,
                'amount' => $amount,
                'currency' => 'IDR',
                'method' => $method->value,
                'payment_method' => $method,
                'payment_channel' => $data['payment_channel'] ?? null,
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'payment_date' => $data['payment_date'] ?? now('Asia/Jakarta')->toDateString(),
                'status' => PaymentStatus::Pending,
                'payment_status' => $status,
                'due_date' => $locked->due_date,
                'notes' => $this->nullable($data['notes'] ?? null),
                'created_by' => $actor->getKey(),
                'updated_by' => $actor->getKey(),
                'metadata' => [
                    'source' => $data['source'] ?? ($actor->hasRole(UserRole::Asesi->value) ? 'applicant' : 'admin'),
                ],
            ]);

            if ($proof instanceof UploadedFile) {
                $this->attachProof($payment, $proof, $actor);
            }

            $this->recordHistory(
                $payment,
                'created',
                null,
                PaymentRecordStatus::Pending,
                'Pembayaran dicatat.',
                $actor,
            );

            if ($status === PaymentRecordStatus::Submitted) {
                $this->recordHistory(
                    $payment,
                    'submitted',
                    PaymentRecordStatus::Pending,
                    PaymentRecordStatus::Submitted,
                    $method === PaymentMethod::Cash ? 'Pembayaran tunai dicatat.' : 'Bukti pembayaran diunggah.',
                    $actor,
                );
            }

            $this->audit->record(
                $actor,
                'payment.created',
                $payment,
                null,
                $this->auditValues($payment),
                'Mencatat pembayaran '.$payment->payment_number.'.',
                $request,
            );

            if ($status === PaymentRecordStatus::Submitted) {
                $this->notifications->paymentSubmitted($payment->refresh());
            }

            return $payment->refresh();
        });
    }

    public function submit(Payment $payment, User $actor, ?Request $request = null): Payment
    {
        return DB::transaction(function () use ($payment, $actor, $request): Payment {
            /** @var Payment $locked */
            $locked = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->payment_status, [PaymentRecordStatus::Pending, PaymentRecordStatus::Rejected], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pembayaran dengan status '.($locked->payment_status?->label() ?? '-').' tidak dapat diajukan.',
                ]);
            }

            if ($locked->payment_method !== PaymentMethod::Cash && ! $locked->proofs()->exists()) {
                throw ValidationException::withMessages([
                    'proof' => 'Unggah bukti pembayaran sebelum mengajukan verifikasi.',
                ]);
            }

            $previous = $locked->payment_status;
            $locked->forceFill([
                'payment_status' => PaymentRecordStatus::Submitted,
                'rejection_reason' => null,
                'status' => PaymentStatus::Pending,
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->recordHistory($locked, 'submitted', $previous, PaymentRecordStatus::Submitted, 'Pembayaran diajukan untuk verifikasi.', $actor);
            $this->audit->record(
                $actor,
                'payment.submitted',
                $locked,
                ['payment_status' => $previous?->value],
                ['payment_status' => PaymentRecordStatus::Submitted->value],
                'Mengajukan pembayaran '.$locked->payment_number.' untuk verifikasi.',
                $request,
            );

            $this->notifications->paymentSubmitted($locked->refresh());

            return $locked->refresh();
        });
    }

    public function submitProof(Payment $payment, UploadedFile $file, User $actor, ?Request $request = null): Payment
    {
        return DB::transaction(function () use ($payment, $file, $actor, $request): Payment {
            /** @var Payment $locked */
            $locked = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->payment_method === PaymentMethod::PaymentGateway) {
                throw ValidationException::withMessages(['proof' => 'Pembayaran gateway tidak menggunakan unggahan bukti manual.']);
            }

            if (! in_array($locked->payment_status, [
                PaymentRecordStatus::Pending,
                PaymentRecordStatus::Rejected,
                PaymentRecordStatus::Submitted,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Bukti tidak dapat diunggah pada status '.($locked->payment_status?->label() ?? '-').'.',
                ]);
            }

            $previous = $locked->payment_status;

            $this->attachProof($locked, $file, $actor);

            $locked->forceFill([
                'payment_status' => PaymentRecordStatus::Submitted,
                'rejection_reason' => null,
                'status' => PaymentStatus::Pending,
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->recordHistory($locked, 'proof_uploaded', $previous, PaymentRecordStatus::Submitted, 'Bukti pembayaran diunggah.', $actor);
            $this->audit->record(
                $actor,
                'payment.proof_uploaded',
                $locked,
                null,
                ['payment_status' => PaymentRecordStatus::Submitted->value, 'file_name' => $file->getClientOriginalName()],
                'Mengunggah bukti pembayaran '.$locked->payment_number.'.',
                $request,
            );

            $this->notifications->paymentSubmitted($locked->refresh());

            return $locked->refresh();
        });
    }

    public function cancel(Payment $payment, string $reason, User $actor, ?Request $request = null): Payment
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 5) {
            throw ValidationException::withMessages(['reason' => 'Alasan pembatalan minimal 5 karakter.']);
        }

        return DB::transaction(function () use ($payment, $reason, $actor, $request): Payment {
            /** @var Payment $locked */
            $locked = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($locked->payment_status, [
                PaymentRecordStatus::Pending,
                PaymentRecordStatus::Submitted,
                PaymentRecordStatus::UnderReview,
                PaymentRecordStatus::Rejected,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pembayaran terverifikasi harus diproses melalui pengembalian dana, bukan pembatalan.',
                ]);
            }

            $previous = $locked->payment_status;
            $locked->forceFill([
                'payment_status' => PaymentRecordStatus::Cancelled,
                'status' => PaymentStatus::Cancelled,
                'rejection_reason' => $reason,
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->recordHistory($locked, 'cancelled', $previous, PaymentRecordStatus::Cancelled, $reason, $actor);
            $this->audit->record(
                $actor,
                'payment.cancelled',
                $locked,
                ['payment_status' => $previous?->value],
                ['payment_status' => PaymentRecordStatus::Cancelled->value, 'reason' => $reason],
                'Membatalkan pembayaran '.$locked->payment_number.'.',
                $request,
            );

            if ($locked->invoice) {
                $this->invoices->recalculateStatus($locked->invoice, $actor, 'Pembayaran dibatalkan.');
            }

            return $locked->refresh();
        });
    }

    public function refund(Payment $payment, string $reason, User $actor, ?Request $request = null): Payment
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 5) {
            throw ValidationException::withMessages(['reason' => 'Alasan pengembalian dana minimal 5 karakter.']);
        }

        return DB::transaction(function () use ($payment, $reason, $actor, $request): Payment {
            /** @var Payment $locked */
            $locked = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->payment_status !== PaymentRecordStatus::Verified) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya pembayaran terverifikasi yang dapat dikembalikan.',
                ]);
            }

            $locked->forceFill([
                'payment_status' => PaymentRecordStatus::Refunded,
                'status' => PaymentStatus::Refunded,
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->recordHistory($locked, 'refunded', PaymentRecordStatus::Verified, PaymentRecordStatus::Refunded, $reason, $actor);
            $this->audit->record(
                $actor,
                'payment.refunded',
                $locked,
                ['payment_status' => PaymentRecordStatus::Verified->value],
                ['payment_status' => PaymentRecordStatus::Refunded->value, 'reason' => $reason],
                'Mencatat pengembalian dana pembayaran '.$locked->payment_number.'.',
                $request,
            );

            if ($locked->invoice) {
                $this->invoices->recalculateStatus($locked->invoice, $actor, 'Pembayaran dikembalikan.');
            }

            return $locked->refresh();
        });
    }

    /**
     * @return array{0: float, 1: float}
     */
    public function amounts(Invoice $invoice): array
    {
        $sums = $invoice->payments()
            ->selectRaw('COALESCE(SUM(CASE WHEN payment_status = ? THEN amount ELSE 0 END), 0) AS verified', [PaymentRecordStatus::Verified->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN payment_status IN (?, ?, ?) THEN amount ELSE 0 END), 0) AS reserved', [
                PaymentRecordStatus::Pending->value,
                PaymentRecordStatus::Submitted->value,
                PaymentRecordStatus::UnderReview->value,
            ])
            ->first();

        return [round((float) ($sums->verified ?? 0), 2), round((float) ($sums->reserved ?? 0), 2)];
    }

    private function attachProof(Payment $payment, UploadedFile $file, User $actor): PaymentProof
    {
        $this->validateProof($file);

        $extension = strtolower($file->extension() ?: $file->getClientOriginalExtension() ?: 'bin');
        $allowed = array_map('trim', explode(',', (string) config('sim_serti.payment_proof_mimes', 'jpg,jpeg,png,pdf')));

        if (! in_array($extension, $allowed, true)) {
            throw ValidationException::withMessages(['proof' => 'Ekstensi bukti pembayaran tidak diizinkan.']);
        }

        $path = $file->storeAs(
            'payment-proofs/'.now('Asia/Jakarta')->format('Y/m'),
            Str::uuid()->toString().'.'.$extension,
            'local',
        );

        if (! is_string($path)) {
            throw ValidationException::withMessages(['proof' => 'Bukti pembayaran gagal disimpan.']);
        }

        $checksum = hash_file('sha256', $file->getRealPath() ?: $file->getPathname());

        $attachment = FileAttachment::create([
            'attachable_type' => $payment->getMorphClass(),
            'attachable_id' => $payment->getKey(),
            'category' => 'payment_proof',
            'disk' => 'local',
            'path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize() ?: 0,
            'checksum' => $checksum ?: null,
            'is_private' => true,
            'uploaded_by' => $actor->getKey(),
        ]);

        $proof = PaymentProof::create([
            'payment_id' => $payment->getKey(),
            'attachment_id' => $attachment->getKey(),
            'storage_path' => $path,
            'original_filename' => Str::limit($file->getClientOriginalName(), 250, ''),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'file_size' => $file->getSize() ?: 0,
            'checksum' => $checksum ?: null,
            'uploaded_by' => $actor->getKey(),
            'uploaded_at' => now(),
        ]);

        if (blank($payment->proof_path)) {
            $payment->forceFill(['proof_path' => $path])->save();
        }

        return $proof;
    }

    private function validateProof(UploadedFile $file): void
    {
        $rules = [
            'proof' => [
                'required',
                'file',
                'max:'.(int) config('sim_serti.payment_proof_max_kb', 5120),
                'mimes:'.(string) config('sim_serti.payment_proof_mimes', 'jpg,jpeg,png,pdf'),
            ],
        ];

        $validator = Validator::make(['proof' => $file], $rules);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }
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

    /**
     * @return array<string, mixed>
     */
    private function auditValues(Payment $payment): array
    {
        return [
            'payment_number' => $payment->payment_number,
            'invoice_id' => $payment->invoice_id,
            'amount' => (float) $payment->amount,
            'payment_method' => $payment->payment_method?->value,
            'payment_status' => $payment->payment_status?->value,
        ];
    }

    private function nullable(mixed $value): ?string
    {
        $value = $value === null ? null : trim((string) $value);

        return $value === '' ? null : $value;
    }
}
