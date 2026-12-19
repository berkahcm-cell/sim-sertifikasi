<?php

namespace App\Modules\Payments\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentRecordStatus;
use App\Models\User;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Models\InvoiceHistory;
use App\Modules\Payments\Models\InvoiceItem;
use App\Modules\Registration\Models\Registration;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Service invoice sertifikasi.
 *
 * Invoice menyimpan snapshot item dan nominal saat dibuat. Tarif yang berubah
 * setelah invoice terbit tidak mengubah tagihan. Nomor invoice dibuat dengan
 * advisory lock PostgreSQL dan unique index sebagai pengaman terakhir.
 */
class InvoiceService
{
    public function __construct(
        private readonly InvoiceNumberGenerator $numbers,
        private readonly CertificationFeeService $fees,
        private readonly PaymentSettingService $settings,
        private readonly NotificationService $notifications,
        private readonly AuditLogService $audit,
    ) {}

    /**
     * Membuat invoice draf secara otomatis bila tarif efektif tersedia.
     * Idempoten: invoice aktif yang sudah ada dikembalikan apa adanya.
     */
    public function autoCreateForRegistration(
        Registration $registration,
        ?User $actor = null,
        ?Request $request = null,
    ): ?Invoice {
        $existing = Invoice::query()
            ->where('registration_id', $registration->getKey())
            ->whereNot('invoice_status', InvoiceStatus::Cancelled->value)
            ->first();

        if ($existing) {
            return $existing;
        }

        $fee = $this->fees->resolveFor(
            (int) $registration->scheme_id,
            $registration->mitra_id ? (int) $registration->mitra_id : null,
        );

        if (! $fee) {
            return null;
        }

        return $this->createDraft($registration, [], $actor, $request);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createDraft(
        Registration $registration,
        array $data,
        ?User $actor = null,
        ?Request $request = null,
    ): Invoice {
        $attempts = max((int) config('sim_serti.invoice_number_max_retries', 5), 1);

        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($registration, $data, $actor, $request): Invoice {
                    /** @var Registration $locked */
                    $locked = Registration::query()->whereKey($registration->getKey())->lockForUpdate()->firstOrFail();
                    $locked->loadMissing(['applicant', 'scheme']);

                    $invoiceDate = (string) ($data['invoice_date'] ?? now('Asia/Jakarta')->toDateString());
                    $dueDays = $this->settings->dueDays();
                    $dueDate = (string) ($data['due_date'] ?? date('Y-m-d', strtotime($invoiceDate.' +'.$dueDays.' days')));

                    if ($dueDate < $invoiceDate) {
                        throw ValidationException::withMessages([
                            'due_date' => 'Jatuh tempo tidak boleh sebelum tanggal invoice.',
                        ]);
                    }

                    $items = $this->resolveItems($locked, $data);
                    $subtotal = round(array_sum(array_column($items, 'subtotal')), 2);
                    $discount = round((float) ($data['discount_amount'] ?? 0), 2);
                    $additional = round((float) ($data['additional_fee'] ?? 0), 2);

                    if ($discount < 0 || $additional < 0) {
                        throw ValidationException::withMessages([
                            'total_amount' => 'Diskon dan biaya tambahan tidak boleh negatif.',
                        ]);
                    }

                    if ($discount > $subtotal) {
                        throw ValidationException::withMessages([
                            'discount_amount' => 'Diskon tidak boleh melebihi subtotal.',
                        ]);
                    }

                    $invoice = Invoice::create([
                        'invoice_number' => $this->numbers->generate($invoiceDate),
                        'registration_id' => $locked->getKey(),
                        'applicant_id' => $locked->applicant_id,
                        'scheme_id' => $locked->scheme_id,
                        'mitra_id' => $locked->mitra_id,
                        'tuk_id' => $locked->tuk_id,
                        'subtotal' => $subtotal,
                        'discount_amount' => $discount,
                        'additional_fee' => $additional,
                        'total_amount' => round(max(0, $subtotal - $discount + $additional), 2),
                        'currency' => 'IDR',
                        'invoice_date' => $invoiceDate,
                        'due_date' => $dueDate,
                        'invoice_status' => InvoiceStatus::Draft,
                        'notes' => $this->nullable($data['notes'] ?? null),
                        'created_by' => $actor?->getKey(),
                        'metadata' => [
                            'source' => $data['source'] ?? 'manual',
                            'scheme_name' => $locked->scheme?->name,
                        ],
                    ]);

                    foreach ($items as $item) {
                        InvoiceItem::create([...$item, 'invoice_id' => $invoice->getKey()]);
                    }

                    $this->recordHistory(
                        $invoice,
                        'created',
                        null,
                        InvoiceStatus::Draft,
                        'Invoice draf dibuat.',
                        $actor,
                        ['total_amount' => (float) $invoice->total_amount],
                    );

                    $this->audit->record(
                        $actor,
                        'invoice.created',
                        $invoice,
                        null,
                        $this->auditValues($invoice),
                        'Membuat invoice '.$invoice->invoice_number.'.',
                        $request,
                    );

                    return $invoice->refresh();
                });
            } catch (QueryException $exception) {
                if ($attempt < $attempts && $this->isUniqueViolation($exception)) {
                    continue;
                }

                throw $exception;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateDraft(Invoice $invoice, array $data, User $actor, ?Request $request = null): Invoice
    {
        return DB::transaction(function () use ($invoice, $data, $actor, $request): Invoice {
            /** @var Invoice $locked */
            $locked = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->invoice_status !== InvoiceStatus::Draft) {
                throw ValidationException::withMessages([
                    'invoice' => 'Hanya invoice draf yang dapat diubah.',
                ]);
            }

            $old = $this->auditValues($locked);
            $invoiceDate = (string) ($data['invoice_date'] ?? $locked->invoice_date?->toDateString());
            $dueDate = (string) ($data['due_date'] ?? $locked->due_date?->toDateString());

            if ($dueDate < $invoiceDate) {
                throw ValidationException::withMessages([
                    'due_date' => 'Jatuh tempo tidak boleh sebelum tanggal invoice.',
                ]);
            }

            if (array_key_exists('items', $data) && is_array($data['items'])) {
                $registration = $locked->registration()->firstOrFail();
                $items = $this->resolveItems($registration, $data);
                $subtotal = round(array_sum(array_column($items, 'subtotal')), 2);
                $discount = round((float) ($data['discount_amount'] ?? $locked->discount_amount), 2);
                $additional = round((float) ($data['additional_fee'] ?? $locked->additional_fee), 2);

                if ($discount < 0 || $additional < 0 || $discount > $subtotal) {
                    throw ValidationException::withMessages(['discount_amount' => 'Nominal diskon atau biaya tambahan tidak valid.']);
                }

                $locked->items()->delete();

                foreach ($items as $item) {
                    InvoiceItem::create([...$item, 'invoice_id' => $locked->getKey()]);
                }

                $locked->forceFill([
                    'subtotal' => $subtotal,
                    'discount_amount' => $discount,
                    'additional_fee' => $additional,
                    'total_amount' => round(max(0, $subtotal - $discount + $additional), 2),
                ]);
            }

            $locked->fill([
                'invoice_date' => $invoiceDate,
                'due_date' => $dueDate,
                'notes' => $data['notes'] ?? $locked->notes,
            ])->save();

            $this->recordHistory(
                $locked,
                'updated',
                InvoiceStatus::Draft,
                InvoiceStatus::Draft,
                'Invoice draf diperbarui.',
                $actor,
                ['total_amount' => (float) $locked->total_amount],
            );

            $this->audit->record(
                $actor,
                'invoice.updated',
                $locked,
                $old,
                $this->auditValues($locked->refresh()),
                'Memperbarui invoice draf '.$locked->invoice_number.'.',
                $request,
            );

            return $locked->refresh();
        });
    }

    public function issue(Invoice $invoice, User $actor, ?Request $request = null): Invoice
    {
        return DB::transaction(function () use ($invoice, $actor, $request): Invoice {
            /** @var Invoice $locked */
            $locked = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->invoice_status !== InvoiceStatus::Draft) {
                throw ValidationException::withMessages([
                    'invoice' => 'Hanya invoice draf yang dapat diterbitkan.',
                ]);
            }

            if (! $locked->items()->exists()) {
                throw ValidationException::withMessages([
                    'invoice' => 'Invoice harus memiliki minimal satu item sebelum diterbitkan.',
                ]);
            }

            $old = $locked->invoice_status;
            $locked->forceFill([
                'invoice_status' => InvoiceStatus::Issued,
                'issued_at' => now(),
            ])->save();

            $this->recordHistory($locked, 'issued', $old, InvoiceStatus::Issued, 'Invoice diterbitkan.', $actor);
            $this->audit->record(
                $actor,
                'invoice.issued',
                $locked,
                ['invoice_status' => $old->value],
                ['invoice_status' => InvoiceStatus::Issued->value, 'issued_at' => $locked->issued_at?->toIso8601String()],
                'Menerbitkan invoice '.$locked->invoice_number.'.',
                $request,
            );

            $this->notifications->invoiceIssued($locked->refresh(), $actor);

            return $locked->refresh();
        });
    }

    public function cancel(Invoice $invoice, string $reason, User $actor, ?Request $request = null): Invoice
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 5) {
            throw ValidationException::withMessages([
                'cancel_reason' => 'Alasan pembatalan minimal 5 karakter.',
            ]);
        }

        return DB::transaction(function () use ($invoice, $reason, $actor, $request): Invoice {
            /** @var Invoice $locked */
            $locked = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if (in_array($locked->invoice_status, [InvoiceStatus::Cancelled, InvoiceStatus::Paid], true)) {
                throw ValidationException::withMessages([
                    'invoice' => 'Invoice yang sudah lunas atau dibatalkan tidak dapat dibatalkan.',
                ]);
            }

            if ($locked->verifiedAmount() > 0) {
                throw ValidationException::withMessages([
                    'invoice' => 'Invoice dengan pembayaran terverifikasi tidak dapat dibatalkan. Catat pengembalian dana terlebih dahulu.',
                ]);
            }

            $old = $locked->invoice_status;
            $locked->forceFill([
                'invoice_status' => InvoiceStatus::Cancelled,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ])->save();

            $this->recordHistory($locked, 'cancelled', $old, InvoiceStatus::Cancelled, $reason, $actor);
            $this->audit->record(
                $actor,
                'invoice.cancelled',
                $locked,
                ['invoice_status' => $old->value],
                ['invoice_status' => InvoiceStatus::Cancelled->value, 'reason' => $reason],
                'Membatalkan invoice '.$locked->invoice_number.'.',
                $request,
            );

            return $locked->refresh();
        });
    }

    /**
     * Sinkronkan status invoice berdasarkan total pembayaran terverifikasi.
     * Pembayaran pending tidak pernah dihitung sebagai lunas.
     */
    public function recalculateStatus(Invoice $invoice, ?User $actor = null, ?string $reason = null): Invoice
    {
        return DB::transaction(function () use ($invoice, $actor, $reason): Invoice {
            /** @var Invoice $locked */
            $locked = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->invoice_status === InvoiceStatus::Cancelled) {
                return $locked;
            }

            $verified = round((float) $locked->payments()
                ->where('payment_status', PaymentRecordStatus::Verified->value)
                ->sum('amount'), 2);
            $total = round((float) $locked->total_amount, 2);
            $previous = $locked->invoice_status;

            $target = match (true) {
                $total > 0 && $verified >= $total => InvoiceStatus::Paid,
                $verified > 0 => $locked->isPastDue() ? InvoiceStatus::Overdue : InvoiceStatus::PartiallyPaid,
                $previous === InvoiceStatus::Draft => InvoiceStatus::Draft,
                $locked->isPastDue() => InvoiceStatus::Overdue,
                default => InvoiceStatus::Issued,
            };

            if ($target !== $previous) {
                $locked->forceFill(['invoice_status' => $target])->save();
                $this->recordHistory(
                    $locked,
                    'status_synced',
                    $previous,
                    $target,
                    $reason ?? 'Status invoice disinkronkan dengan pembayaran terverifikasi.',
                    $actor,
                    ['verified_amount' => $verified, 'total_amount' => $total],
                );
            }

            return $locked->refresh();
        });
    }

    /**
     * Tandai invoice yang melewati jatuh tempo. Aman dipanggil berulang.
     */
    public function markOverdue(?User $actor = null): int
    {
        $ids = Invoice::query()
            ->whereIn('invoice_status', [InvoiceStatus::Issued->value, InvoiceStatus::PartiallyPaid->value])
            ->whereDate('due_date', '<', now('Asia/Jakarta')->toDateString())
            ->pluck('id');

        $count = 0;

        foreach ($ids as $id) {
            DB::transaction(function () use ($id, $actor, &$count): void {
                $invoice = Invoice::query()->whereKey($id)->lockForUpdate()->first();

                if (! $invoice) {
                    return;
                }

                $previous = $invoice->invoice_status;
                $invoice->forceFill(['invoice_status' => InvoiceStatus::Overdue])->save();
                $this->recordHistory(
                    $invoice,
                    'overdue',
                    $previous,
                    InvoiceStatus::Overdue,
                    'Invoice melewati jatuh tempo.',
                    $actor,
                );
                $count++;
            });
        }

        return $count;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array<string, mixed>>
     */
    private function resolveItems(Registration $registration, array $data): array
    {
        $rawItems = $data['items'] ?? null;

        if (is_array($rawItems) && $rawItems !== []) {
            $items = [];

            foreach ($rawItems as $index => $row) {
                if (! is_array($row)) {
                    throw ValidationException::withMessages(["items.{$index}" => 'Format item invoice tidak valid.']);
                }

                $quantity = round((float) ($row['quantity'] ?? 1), 2);
                $unitPrice = round((float) ($row['unit_price'] ?? 0), 2);

                if ($quantity <= 0 || $unitPrice < 0) {
                    throw ValidationException::withMessages(["items.{$index}" => 'Jumlah harus lebih dari nol dan harga tidak boleh negatif.']);
                }

                $items[] = [
                    'fee_id' => filled($row['fee_id'] ?? null) ? (int) $row['fee_id'] : null,
                    'description' => trim((string) ($row['description'] ?? 'Biaya sertifikasi')),
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => round($quantity * $unitPrice, 2),
                    'metadata' => $row['metadata'] ?? null,
                ];
            }

            return $items;
        }

        $fee = $this->fees->resolveFor(
            (int) $registration->scheme_id,
            $registration->mitra_id ? (int) $registration->mitra_id : null,
            (string) ($data['invoice_date'] ?? now('Asia/Jakarta')->toDateString()),
        );

        if (! $fee) {
            throw ValidationException::withMessages([
                'items' => 'Tarif sertifikasi efektif belum tersedia untuk skema dan Mitra ini.',
            ]);
        }

        return [[
            'fee_id' => $fee->getKey(),
            'description' => $fee->fee_name,
            'quantity' => 1,
            'unit_price' => round((float) $fee->amount, 2),
            'subtotal' => round((float) $fee->amount, 2),
            'metadata' => [
                'snapshot_fee_name' => $fee->fee_name,
                'snapshot_amount' => (float) $fee->amount,
                'snapshot_effective_from' => $fee->effective_from?->toDateString(),
                'snapshot_effective_until' => $fee->effective_until?->toDateString(),
            ],
        ]];
    }

    private function recordHistory(
        Invoice $invoice,
        string $action,
        ?InvoiceStatus $previous,
        ?InvoiceStatus $new,
        ?string $notes,
        ?User $actor,
        array $metadata = [],
    ): InvoiceHistory {
        return InvoiceHistory::create([
            'invoice_id' => $invoice->getKey(),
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
    private function auditValues(Invoice $invoice): array
    {
        return [
            'invoice_number' => $invoice->invoice_number,
            'registration_id' => $invoice->registration_id,
            'total_amount' => (float) $invoice->total_amount,
            'invoice_status' => $invoice->invoice_status?->value,
            'due_date' => $invoice->due_date?->toDateString(),
        ];
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        return (string) $exception->getCode() === '23505'
            || str_contains(strtolower($exception->getMessage()), 'duplicate key');
    }

    private function nullable(mixed $value): ?string
    {
        $value = $value === null ? null : trim((string) $value);

        return $value === '' ? null : $value;
    }
}
