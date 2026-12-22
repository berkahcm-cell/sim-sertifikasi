<?php

namespace App\Modules\Reports\Queries;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentRecordStatus;
use App\Models\User;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Reports\Filters\ReportFilter;
use App\Modules\Reports\Queries\Concerns\InteractsWithFinanceFilters;
use App\Modules\Reports\Support\ReportFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Laporan invoice: total tagihan, pembayaran terverifikasi, dan sisa tagihan.
 *
 * Invoice berstatus dibatalkan tidak dihitung dalam total tagihan, pembayaran
 * terverifikasi, maupun piutang. Nilai per baris tetap menampilkan nominal
 * invoice agar dapat direkonsiliasi.
 */
final class FinanceInvoiceReportQuery extends AbstractReportQuery
{
    use InteractsWithFinanceFilters;

    protected function query(User $user, ReportFilter $filter): Builder
    {
        $query = $this->financeInvoiceQuery($user, $filter)
            ->with([
                'applicant:id,name',
                'registration:id,registration_number,applicant_id,scheme_id',
                'registration.applicant:id,name',
                'scheme:id,name,code',
            ])
            ->select([
                'invoices.id',
                'invoices.invoice_number',
                'invoices.registration_id',
                'invoices.applicant_id',
                'invoices.scheme_id',
                'invoices.total_amount',
                'invoices.invoice_date',
                'invoices.due_date',
                'invoices.invoice_status',
            ])
            ->withSum([
                'payments as verified_amount' => fn (Builder $payment): Builder => $payment->where('payment_status', PaymentRecordStatus::Verified->value),
            ], 'amount');

        $sort = match ($filter->sort) {
            'invoice_number' => 'invoices.invoice_number',
            'invoice_status' => 'invoices.invoice_status',
            default => 'invoices.invoice_date',
        };

        return $this->applyOrder($query, $sort, $filter, 'invoices.id');
    }

    protected function present(Model $row, User $user, ReportFilter $filter): array
    {
        /** @var Invoice $row */
        $status = $this->statusCell($row->invoice_status);
        $total = round((float) $row->total_amount, 2);
        $paid = round((float) ($row->verified_amount ?? 0), 2);
        $cancelled = $row->invoice_status === InvoiceStatus::Cancelled;
        $outstanding = $cancelled ? 0.0 : round(max(0, $total - $paid), 2);
        $applicantName = $row->applicant?->name ?? $row->registration?->applicant?->name;

        $display = [
            'invoice_number' => $this->nullableLabel($row->invoice_number),
            'applicant_name' => $this->nullableLabel($applicantName),
            'registration_number' => $this->nullableLabel($row->registration?->registration_number),
            'scheme_name' => $this->nullableLabel($row->scheme?->name),
            'invoice_date' => ReportFormatter::date($row->invoice_date),
            'due_date' => ReportFormatter::date($row->due_date),
            'total_amount' => ReportFormatter::money($total),
            'paid_amount' => ReportFormatter::money($paid),
            'outstanding_amount' => ReportFormatter::money($outstanding),
            'invoice_status' => $status['display'],
        ];

        $raw = [
            'invoice_number' => $row->invoice_number,
            'applicant_name' => $applicantName,
            'registration_number' => $row->registration?->registration_number,
            'scheme_name' => $row->scheme?->name,
            'invoice_date' => $row->invoice_date?->toDateString(),
            'due_date' => $row->due_date?->toDateString(),
            'total_amount' => $total,
            'paid_amount' => $paid,
            'outstanding_amount' => $outstanding,
            'invoice_status' => $status['raw'],
        ];

        return ReportFormatter::row($display, $raw, ['invoice_status' => $status['tone']]);
    }

    protected function statCards(User $user, ReportFilter $filter): array
    {
        $base = $this->financeInvoiceQuery($user, $filter)->reorder();
        $active = (clone $base)->where('invoices.invoice_status', '!=', InvoiceStatus::Cancelled->value);

        return [
            $this->card('Total Invoice', ReportFormatter::number((clone $base)->count()), 'bi-receipt', 'primary'),
            $this->moneyCard('Total Tagihan', (float) (clone $active)->sum('invoices.total_amount'), 'bi-cash-coin', 'info'),
            $this->moneyCard('Dibayar Terverifikasi', $this->financeVerifiedPaymentTotal($base), 'bi-patch-check', 'success'),
            $this->moneyCard('Sisa Tagihan', $this->financeOutstandingTotal($base), 'bi-exclamation-circle', 'danger'),
        ];
    }

    /**
     * @param  Collection<int, array{display: array<string, string>, raw: array<string, mixed>, tone: array<string, string>}>  $rows
     * @param  array<string, mixed>  $catalog
     * @return array<string, float>
     */
    public function totals(Collection $rows, array $catalog): array
    {
        $totals = [
            'total_amount' => 0.0,
            'paid_amount' => 0.0,
            'outstanding_amount' => 0.0,
        ];

        foreach ($rows as $row) {
            if (($row['raw']['invoice_status'] ?? null) === InvoiceStatus::Cancelled->value) {
                continue;
            }

            foreach (array_keys($totals) as $column) {
                if (! ($catalog['columns'][$column]['total'] ?? false)) {
                    continue;
                }
                $totals[$column] += (float) ($row['raw'][$column] ?? 0);
            }
        }

        foreach ($totals as $column => $total) {
            if (! ($catalog['columns'][$column]['total'] ?? false)) {
                unset($totals[$column]);

                continue;
            }
            $totals[$column] = round($total, 2);
        }

        return $totals;
    }
}
