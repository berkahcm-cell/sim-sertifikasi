<?php

namespace App\Modules\Reports\Queries;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentRecordStatus;
use App\Models\User;
use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Reports\Filters\ReportFilter;
use App\Modules\Reports\Queries\Concerns\InteractsWithFinanceFilters;
use App\Modules\Reports\Support\ReportFormatter;
use App\Support\Rbac\DataScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Rekapitulasi keuangan lintas status invoice dan pembayaran.
 *
 * Rekap dibangun dari agregasi PostgreSQL nyata. Definisi mengikuti laporan
 * keuangan lama: tagihan tidak termasuk invoice dibatalkan, penerimaan hanya
 * pembayaran terverifikasi, dan piutang dihitung dari invoice tidak
 * dibatalkan dikurangi pembayaran terverifikasi.
 */
final class FinanceRecapReportQuery implements ReportQueryContract
{
    use InteractsWithFinanceFilters;

    public function __construct(private readonly DataScope $scope) {}

    /**
     * @return LengthAwarePaginator<int, array{display: array<string, string>, raw: array<string, mixed>, tone: array<string, string>}>
     */
    public function paginate(User $user, ReportFilter $filter): LengthAwarePaginator
    {
        $rows = $this->buildRows($user, $filter);

        return new LengthAwarePaginator(
            $rows->forPage($filter->page, $filter->perPage)->values(),
            $rows->count(),
            $filter->perPage,
            $filter->page,
            ['path' => request()->url(), 'query' => request()->query()],
        );
    }

    /**
     * @return Collection<int, array{display: array<string, string>, raw: array<string, mixed>, tone: array<string, string>}>
     */
    public function exportRows(User $user, ReportFilter $filter, int $limit): Collection
    {
        return new Collection(
            $this->buildRows($user, $filter)->take(max(1, $limit))->values()->all(),
        );
    }

    /**
     * @return list<array{label: string, value: string, icon: string, tone: string}>
     */
    public function stats(User $user, ReportFilter $filter): array
    {
        $invoiceBase = $this->financeInvoiceQuery($user, $filter, false);
        $paymentBase = $this->financePaymentQuery($user, $filter, false);

        $invoiceGroups = $this->invoiceGroups($invoiceBase);
        $paymentGroups = $this->paymentGroups($paymentBase);

        $billed = 0.0;
        $nonCancelledCount = 0;
        foreach (InvoiceStatus::cases() as $case) {
            if ($case === InvoiceStatus::Cancelled) {
                continue;
            }
            $group = $invoiceGroups->get($case->value);
            $billed += (float) ($group->total_amount ?? 0);
            $nonCancelledCount += (int) ($group->total_count ?? 0);
        }

        $collected = (float) ($paymentGroups->get(PaymentRecordStatus::Verified->value)->total_amount ?? 0);
        $pending = 0.0;
        foreach ([PaymentRecordStatus::Pending, PaymentRecordStatus::Submitted, PaymentRecordStatus::UnderReview] as $status) {
            $pending += (float) ($paymentGroups->get($status->value)->total_amount ?? 0);
        }
        $refunded = (float) ($paymentGroups->get(PaymentRecordStatus::Refunded->value)->total_amount ?? 0);
        $overdueCount = (int) ($invoiceGroups->get(InvoiceStatus::Overdue->value)->total_count ?? 0);
        $outstanding = $this->financeOutstandingTotal($invoiceBase);

        return [
            $this->card('Total Tagihan', ReportFormatter::money($billed), 'bi-receipt', 'primary', $nonCancelledCount.' invoice aktif'),
            $this->card('Penerimaan Terverifikasi', ReportFormatter::money($collected), 'bi-cash-stack', 'success', 'Hanya pembayaran verified'),
            $this->card('Menunggu Verifikasi', ReportFormatter::money($pending), 'bi-hourglass-split', 'warning', 'Pending, diajukan, sedang diverifikasi'),
            $this->card('Dikembalikan (Refund)', ReportFormatter::money($refunded), 'bi-arrow-counterclockwise', 'secondary', 'Pembayaran refunded'),
            $this->card('Sisa Tagihan', ReportFormatter::money($outstanding), 'bi-exclamation-circle', 'danger', 'Invoice aktif dikurangi pembayaran terverifikasi'),
            $this->card('Invoice Jatuh Tempo', ReportFormatter::number($overdueCount), 'bi-calendar-event', 'info', 'Status invoice overdue'),
        ];
    }

    /**
     * Rekap campuran tidak menjumlahkan kolom lintas kategori karena setiap
     * baris sudah merupakan agregat; total resmi tersedia pada kartu ringkasan.
     *
     * @param  Collection<int, array{display: array<string, string>, raw: array<string, mixed>, tone: array<string, string>}>  $rows
     * @param  array<string, mixed>  $catalog
     * @return array<string, float>
     */
    public function totals(Collection $rows, array $catalog): array
    {
        return [];
    }

    /**
     * @return Collection<int, array{display: array<string, string>, raw: array<string, mixed>, tone: array<string, string>}>
     */
    private function buildRows(User $user, ReportFilter $filter): Collection
    {
        $invoiceBase = $this->financeInvoiceQuery($user, $filter, false);
        $paymentBase = $this->financePaymentQuery($user, $filter, false);
        $invoiceGroups = $this->invoiceGroups($invoiceBase);
        $paymentGroups = $this->paymentGroups($paymentBase);

        $rows = new Collection;

        $billed = 0.0;
        $nonCancelledCount = 0;
        foreach (InvoiceStatus::cases() as $case) {
            if ($case === InvoiceStatus::Cancelled) {
                continue;
            }
            $group = $invoiceGroups->get($case->value);
            $billed += (float) ($group->total_amount ?? 0);
            $nonCancelledCount += (int) ($group->total_count ?? 0);
        }

        $rows->push($this->recapRow(
            'Ringkasan',
            'Total Tagihan (Tanpa Invoice Dibatalkan)',
            $nonCancelledCount,
            $billed,
        ));
        $rows->push($this->recapRow(
            'Ringkasan',
            'Sisa Tagihan / Piutang',
            $this->financeOutstandingInvoiceCount($invoiceBase),
            $this->financeOutstandingTotal($invoiceBase),
        ));

        foreach (InvoiceStatus::cases() as $case) {
            $group = $invoiceGroups->get($case->value);
            $rows->push($this->recapRow(
                'Invoice',
                'Invoice '.$case->label().($case === InvoiceStatus::Cancelled ? ' (tidak dihitung tagihan)' : ''),
                (int) ($group->total_count ?? 0),
                (float) ($group->total_amount ?? 0),
            ));
        }

        $verified = $paymentGroups->get(PaymentRecordStatus::Verified->value);
        $rows->push($this->recapRow(
            'Ringkasan',
            'Penerimaan Terverifikasi (Hanya Status Verified)',
            (int) ($verified->total_count ?? 0),
            (float) ($verified->total_amount ?? 0),
        ));

        foreach (PaymentRecordStatus::cases() as $case) {
            $group = $paymentGroups->get($case->value);
            $rows->push($this->recapRow(
                'Pembayaran',
                'Pembayaran '.$case->label().($case === PaymentRecordStatus::Verified ? ' (penerimaan)' : ' (bukan penerimaan)'),
                (int) ($group->total_count ?? 0),
                (float) ($group->total_amount ?? 0),
            ));
        }

        return $rows;
    }

    /**
     * @param  Builder<int, Invoice>  $invoiceBase
     * @return Collection<string, object>
     */
    private function invoiceGroups(Builder $invoiceBase): Collection
    {
        return (clone $invoiceBase)->toBase()
            ->selectRaw('invoices.invoice_status AS group_status, COUNT(*) AS total_count, COALESCE(SUM(invoices.total_amount), 0) AS total_amount')
            ->groupBy('invoices.invoice_status')
            ->get()
            ->keyBy('group_status');
    }

    /**
     * @param  Builder<int, Payment>  $paymentBase
     * @return Collection<string, object>
     */
    private function paymentGroups(Builder $paymentBase): Collection
    {
        return (clone $paymentBase)->toBase()
            ->selectRaw('payments.payment_status AS group_status, COUNT(*) AS total_count, COALESCE(SUM(payments.amount), 0) AS total_amount')
            ->groupBy('payments.payment_status')
            ->get()
            ->keyBy('group_status');
    }

    /**
     * @return array{display: array<string, string>, raw: array<string, mixed>, tone: array<string, string>}
     */
    private function recapRow(string $category, string $label, int $count, float $amount): array
    {
        return ReportFormatter::row(
            [
                'category' => $category,
                'status_label' => $label,
                'count' => ReportFormatter::number($count),
                'amount' => ReportFormatter::money($amount),
            ],
            [
                'category' => $category,
                'status_label' => $label,
                'count' => $count,
                'amount' => round($amount, 2),
            ],
            [],
        );
    }

    /**
     * @return array{label: string, value: string, icon: string, tone: string, sub: string}
     */
    private function card(string $label, string $value, string $icon, string $tone, string $sub): array
    {
        return compact('label', 'value', 'icon', 'tone', 'sub');
    }
}
