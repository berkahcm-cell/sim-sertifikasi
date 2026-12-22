<?php

namespace App\Modules\Reports\Queries\Concerns;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentRecordStatus;
use App\Models\User;
use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Reports\Filters\ReportFilter;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filter bersama laporan keuangan agar seluruh tab (rekap, invoice,
 * pembayaran) memakai definisi periode, scope, dan status yang sama.
 */
trait InteractsWithFinanceFilters
{
    /**
     * @return Builder<int, Invoice>
     */
    protected function financeInvoiceQuery(User $user, ReportFilter $filter, bool $applyStatus = true): Builder
    {
        $query = $this->scope->invoices($user)
            ->whereRaw('invoices.invoice_date BETWEEN ? AND ?', [$filter->fromDate(), $filter->toDate()]);

        if ($filter->schemeId !== null) {
            $query->where('invoices.scheme_id', $filter->schemeId);
        }

        if ($filter->mitraId !== null) {
            $query->where('invoices.mitra_id', $filter->mitraId);
        }

        if ($filter->tukId !== null) {
            $query->where('invoices.tuk_id', $filter->tukId);
        }

        if ($filter->assessorId !== null) {
            $assessorId = $filter->assessorId;
            $query->whereHas('registration', function (Builder $registration) use ($assessorId): void {
                $registration->whereHas('assessments', function (Builder $assessment) use ($assessorId): void {
                    $assessment->where('assessor_id', $assessorId)->orWhere('lead_assessor_id', $assessorId);
                })->orWhereHas('scheduleApplicants.schedule.scheduleAssessors', fn (Builder $assignment): Builder => $assignment->where('assessor_id', $assessorId));
            });
        }

        if ($applyStatus && $filter->status !== null) {
            $query->where('invoices.invoice_status', $filter->status);
        }

        if ($filter->search !== null) {
            $term = '%'.$filter->search.'%';
            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('invoices.invoice_number', 'ilike', $term)
                    ->orWhereHas('registration', fn (Builder $registration): Builder => $registration->where('registration_number', 'ilike', $term))
                    ->orWhereHas('applicant', fn (Builder $applicant): Builder => $applicant->where('name', 'ilike', $term))
                    ->orWhereHas('registration.applicant', fn (Builder $applicant): Builder => $applicant->where('name', 'ilike', $term));
            });
        }

        return $query;
    }

    /**
     * @return Builder<int, Payment>
     */
    protected function financePaymentQuery(User $user, ReportFilter $filter, bool $applyStatus = true): Builder
    {
        $query = $this->scope->payments($user)
            ->whereRaw(
                'COALESCE(payments.payment_date, payments.created_at::date) BETWEEN ? AND ?',
                [$filter->fromDate(), $filter->toDate()],
            );

        if ($filter->schemeId !== null) {
            $query->whereHas('invoice', fn (Builder $invoice): Builder => $invoice->where('scheme_id', $filter->schemeId));
        }

        if ($filter->mitraId !== null) {
            $mitraId = $filter->mitraId;
            $query->where(function (Builder $inner) use ($mitraId): void {
                $inner->whereHas('invoice', fn (Builder $invoice): Builder => $invoice->where('mitra_id', $mitraId))
                    ->orWhereHas('registration', fn (Builder $registration): Builder => $registration->where('mitra_id', $mitraId));
            });
        }

        if ($filter->tukId !== null) {
            $tukId = $filter->tukId;
            $query->where(function (Builder $inner) use ($tukId): void {
                $inner->whereHas('invoice', fn (Builder $invoice): Builder => $invoice->where('tuk_id', $tukId))
                    ->orWhereHas('registration', fn (Builder $registration): Builder => $registration->where('tuk_id', $tukId));
            });
        }

        if ($filter->assessorId !== null) {
            $assessorId = $filter->assessorId;
            $query->whereHas('registration', function (Builder $registration) use ($assessorId): void {
                $registration->whereHas('assessments', function (Builder $assessment) use ($assessorId): void {
                    $assessment->where('assessor_id', $assessorId)->orWhere('lead_assessor_id', $assessorId);
                })->orWhereHas('scheduleApplicants.schedule.scheduleAssessors', fn (Builder $assignment): Builder => $assignment->where('assessor_id', $assessorId));
            });
        }

        if ($applyStatus && $filter->status !== null) {
            $query->where('payments.payment_status', $filter->status);
        }

        if ($filter->search !== null) {
            $term = '%'.$filter->search.'%';
            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('payments.payment_number', 'ilike', $term)
                    ->orWhere('payments.transaction_reference', 'ilike', $term)
                    ->orWhere('payments.invoice_number', 'ilike', $term)
                    ->orWhereHas('invoice', fn (Builder $invoice): Builder => $invoice->where('invoice_number', 'ilike', $term))
                    ->orWhereHas('registration', fn (Builder $registration): Builder => $registration->where('registration_number', 'ilike', $term))
                    ->orWhereHas('applicant', fn (Builder $applicant): Builder => $applicant->where('name', 'ilike', $term))
                    ->orWhereHas('registration.applicant', fn (Builder $applicant): Builder => $applicant->where('name', 'ilike', $term));
            });
        }

        return $query;
    }

    protected function financeOutstandingTotal(Builder $invoiceQuery): float
    {
        $sql = 'COALESCE(SUM(GREATEST(invoices.total_amount - COALESCE(('
            .'SELECT SUM(payments.amount) FROM payments '
            .'WHERE payments.invoice_id = invoices.id AND payments.payment_status = ?'
            .'), 0), 0)), 0) AS outstanding_total';

        $row = (clone $invoiceQuery)
            ->where('invoices.invoice_status', '!=', InvoiceStatus::Cancelled->value)
            ->selectRaw($sql, [PaymentRecordStatus::Verified->value])
            ->first();

        return round((float) ($row?->outstanding_total ?? 0), 2);
    }

    protected function financeOutstandingInvoiceCount(Builder $invoiceQuery): int
    {
        $sql = 'GREATEST(invoices.total_amount - COALESCE(('
            .'SELECT SUM(payments.amount) FROM payments '
            .'WHERE payments.invoice_id = invoices.id AND payments.payment_status = ?'
            .'), 0), 0) > 0';

        return (int) (clone $invoiceQuery)
            ->where('invoices.invoice_status', '!=', InvoiceStatus::Cancelled->value)
            ->whereRaw($sql, [PaymentRecordStatus::Verified->value])
            ->count();
    }

    protected function financeVerifiedPaymentTotal(Builder $invoiceQuery): float
    {
        $subquery = (clone $invoiceQuery)
            ->where('invoices.invoice_status', '!=', InvoiceStatus::Cancelled->value)
            ->select('invoices.id');

        return round((float) Payment::query()
            ->whereIn('invoice_id', $subquery)
            ->where('payment_status', PaymentRecordStatus::Verified->value)
            ->sum('amount'), 2);
    }
}
