<?php

namespace App\Modules\Payments\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentRecordStatus;
use App\Models\User;
use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\Payments\Models\Invoice;
use App\Support\Rbac\DataScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Laporan keuangan berbasis data PostgreSQL nyata.
 *
 * Semua angka dihitung dari invoice dan pembayaran yang sudah tersimpan.
 * Pembayaran pending/submitted/under_review tidak pernah dihitung sebagai
 * penerimaan terverifikasi.
 */
class PaymentReportService
{
    public function __construct(private readonly DataScope $scope) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function dashboard(User $user, array $filters = []): array
    {
        $invoiceQuery = $this->invoiceQuery($user, $filters);
        $paymentQuery = $this->paymentQuery($user, $filters);

        $invoiced = (float) (clone $invoiceQuery)
            ->where('invoice_status', '!=', InvoiceStatus::Cancelled->value)
            ->sum('total_amount');

        $collected = (float) (clone $paymentQuery)
            ->where('payment_status', PaymentRecordStatus::Verified->value)
            ->sum('amount');

        $pending = (float) (clone $paymentQuery)
            ->whereIn('payment_status', [
                PaymentRecordStatus::Pending->value,
                PaymentRecordStatus::Submitted->value,
                PaymentRecordStatus::UnderReview->value,
            ])
            ->sum('amount');

        $refunded = (float) (clone $paymentQuery)
            ->where('payment_status', PaymentRecordStatus::Refunded->value)
            ->sum('amount');

        $outstandingInvoices = (clone $invoiceQuery)
            ->where('invoice_status', '!=', InvoiceStatus::Cancelled->value)
            ->withSum(['payments as verified_amount' => fn (Builder $query) => $query->where('payment_status', PaymentRecordStatus::Verified->value)], 'amount')
            ->get();

        $outstanding = round($outstandingInvoices->sum(
            fn (Invoice $invoice): float => max(0, (float) $invoice->total_amount - (float) ($invoice->verified_amount ?? 0)),
        ), 2);

        $invoiceStatusCounts = (clone $invoiceQuery)
            ->selectRaw('invoice_status, COUNT(*) AS total')
            ->groupBy('invoice_status')
            ->pluck('total', 'invoice_status')
            ->all();

        $paymentStatusCounts = (clone $paymentQuery)
            ->selectRaw('payment_status, COUNT(*) AS total')
            ->groupBy('payment_status')
            ->pluck('total', 'payment_status')
            ->all();

        $methodCounts = (clone $paymentQuery)
            ->selectRaw("COALESCE(payment_method, method, 'other') AS payment_method, COUNT(*) AS total")
            ->groupByRaw("COALESCE(payment_method, method, 'other')")
            ->pluck('total', 'payment_method')
            ->all();

        $monthly = (clone $paymentQuery)
            ->where('payment_status', PaymentRecordStatus::Verified->value)
            ->selectRaw("to_char(COALESCE(payment_date, created_at::date), 'YYYY-MM') AS period, COALESCE(SUM(amount), 0) AS total")
            ->groupByRaw("to_char(COALESCE(payment_date, created_at::date), 'YYYY-MM')")
            ->orderBy('period')
            ->get()
            ->map(fn ($row): array => ['period' => (string) $row->period, 'total' => (float) $row->total])
            ->all();

        $dueSoon = (clone $invoiceQuery)
            ->whereIn('invoice_status', [InvoiceStatus::Issued->value, InvoiceStatus::PartiallyPaid->value, InvoiceStatus::Overdue->value])
            ->whereDate('due_date', '>=', now('Asia/Jakarta')->toDateString())
            ->whereDate('due_date', '<=', now('Asia/Jakarta')->addDays(7)->toDateString())
            ->count();

        $overdue = (clone $invoiceQuery)
            ->where('invoice_status', InvoiceStatus::Overdue->value)
            ->count();

        $recentPayments = (clone $paymentQuery)
            ->with(['invoice:id,invoice_number,registration_id', 'applicant:id,name', 'verifier:id,name'])
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return [
            'invoiced' => round($invoiced, 2),
            'collected' => round($collected, 2),
            'pending' => round($pending, 2),
            'refunded' => round($refunded, 2),
            'outstanding' => $outstanding,
            'due_soon' => $dueSoon,
            'overdue' => $overdue,
            'total_invoices' => (int) (clone $invoiceQuery)->count(),
            'total_payments' => (int) (clone $paymentQuery)->count(),
            'verified_payments' => (int) (clone $paymentQuery)->where('payment_status', PaymentRecordStatus::Verified->value)->count(),
            'invoice_status_counts' => $invoiceStatusCounts,
            'payment_status_counts' => $paymentStatusCounts,
            'payment_method_counts' => $methodCounts,
            'monthly_collected' => $monthly,
            'recent_payments' => $recentPayments,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Payment>
     */
    public function paymentRows(User $user, array $filters = [])
    {
        return $this->paymentQuery($user, $filters)
            ->with([
                'invoice:id,invoice_number,registration_id,mitra_id,tuk_id,invoice_status,total_amount',
                'invoice.scheme:id,name,code',
                'invoice.mitra:id,name',
                'invoice.tuk:id,name',
                'applicant:id,name,email',
                'verifier:id,name',
            ])
            ->orderByDesc('id')
            ->limit(10000)
            ->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Invoice>
     */
    public function invoiceRows(User $user, array $filters = [])
    {
        return $this->invoiceQuery($user, $filters)
            ->with(['applicant:id,name', 'scheme:id,name,code', 'mitra:id,name', 'tuk:id,name'])
            ->withSum(['payments as verified_amount' => fn (Builder $query) => $query->where('payment_status', PaymentRecordStatus::Verified->value)], 'amount')
            ->orderByDesc('id')
            ->limit(10000)
            ->get();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function invoiceQuery(User $user, array $filters = []): Builder
    {
        return $this->scope->invoices($user)
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('invoice_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('invoice_date', '<=', $date))
            ->when($filters['scheme_id'] ?? null, fn (Builder $query, $value) => $query->where('scheme_id', (int) $value))
            ->when($filters['mitra_id'] ?? null, fn (Builder $query, $value) => $query->where('mitra_id', (int) $value))
            ->when($filters['tuk_id'] ?? null, fn (Builder $query, $value) => $query->where('tuk_id', (int) $value))
            ->when($filters['status'] ?? null, fn (Builder $query, string $value) => $query->where('invoice_status', $value));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paymentQuery(User $user, array $filters = []): Builder
    {
        return $this->scope->payments($user)
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereRaw('COALESCE(payment_date, created_at::date) >= ?', [$date]))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereRaw('COALESCE(payment_date, created_at::date) <= ?', [$date]))
            ->when($filters['scheme_id'] ?? null, fn (Builder $query, $value) => $query->whereHas('invoice', fn (Builder $invoice) => $invoice->where('scheme_id', (int) $value)))
            ->when($filters['mitra_id'] ?? null, fn (Builder $query, $value) => $query->where(function (Builder $inner) use ($value): void {
                $inner->whereHas('invoice', fn (Builder $invoice) => $invoice->where('mitra_id', (int) $value))
                    ->orWhereHas('registration', fn (Builder $registration) => $registration->where('mitra_id', (int) $value));
            }))
            ->when($filters['tuk_id'] ?? null, fn (Builder $query, $value) => $query->where(function (Builder $inner) use ($value): void {
                $inner->whereHas('invoice', fn (Builder $invoice) => $invoice->where('tuk_id', (int) $value))
                    ->orWhereHas('registration', fn (Builder $registration) => $registration->where('tuk_id', (int) $value));
            }))
            ->when($filters['payment_status'] ?? null, fn (Builder $query, string $value) => $query->where('payment_status', $value))
            ->when($filters['payment_method'] ?? null, fn (Builder $query, string $value) => $query->where('payment_method', $value))
            ->when($filters['search'] ?? null, function (Builder $query, string $term): void {
                $query->where(function (Builder $inner) use ($term): void {
                    $inner->where('payment_number', 'ilike', '%'.$term.'%')
                        ->orWhere('transaction_reference', 'ilike', '%'.$term.'%')
                        ->orWhereHas('invoice', fn (Builder $invoice) => $invoice->where('invoice_number', 'ilike', '%'.$term.'%'))
                        ->orWhereHas('applicant', fn (Builder $applicant) => $applicant->where('name', 'ilike', '%'.$term.'%'));
                });
            });
    }
}
