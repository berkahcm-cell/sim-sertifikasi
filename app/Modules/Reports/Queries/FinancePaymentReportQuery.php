<?php

namespace App\Modules\Reports\Queries;

use App\Enums\PaymentRecordStatus;
use App\Models\User;
use App\Modules\PaymentManagement\Models\Payment;
use App\Modules\Reports\Filters\ReportFilter;
use App\Modules\Reports\Queries\Concerns\InteractsWithFinanceFilters;
use App\Modules\Reports\Support\ReportFormatter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Laporan pembayaran. Hanya baris berstatus verified yang dihitung sebagai
 * penerimaan; pembayaran pending, diajukan, dalam verifikasi, ditolak,
 * dibatalkan, atau dikembalikan tidak pernah masuk total penerimaan.
 */
final class FinancePaymentReportQuery extends AbstractReportQuery
{
    use InteractsWithFinanceFilters;

    protected function query(User $user, ReportFilter $filter): Builder
    {
        $query = $this->financePaymentQuery($user, $filter)
            ->with([
                'invoice:id,invoice_number,registration_id,applicant_id,mitra_id,tuk_id',
                'registration:id,registration_number,applicant_id',
                'applicant:id,name',
                'registration.applicant:id,name',
                'verifier:id,name',
            ])
            ->select([
                'payments.id',
                'payments.payment_number',
                'payments.registration_id',
                'payments.invoice_id',
                'payments.applicant_id',
                'payments.invoice_number',
                'payments.amount',
                'payments.method',
                'payments.payment_method',
                'payments.payment_date',
                'payments.verified_by',
                'payments.payment_status',
                'payments.created_at',
            ]);

        $sort = match ($filter->sort) {
            'payment_number' => 'payments.payment_number',
            'payment_status' => 'payments.payment_status',
            default => 'COALESCE(payments.payment_date, payments.created_at::date)',
        };

        return $this->applyOrder($query, $sort, $filter, 'payments.id');
    }

    protected function present(Model $row, User $user, ReportFilter $filter): array
    {
        /** @var Payment $row */
        $status = $this->statusCell($row->payment_status);
        $method = $row->payment_method?->label() ?? ($row->method ?: null);
        $applicantName = $row->applicant?->name ?? $row->registration?->applicant?->name;
        $paymentDate = $row->payment_date ?? $row->created_at;
        $amount = round((float) $row->amount, 2);

        $display = [
            'payment_number' => $this->nullableLabel($row->payment_number),
            'invoice_number' => $this->nullableLabel($row->invoice?->invoice_number ?? $row->invoice_number),
            'applicant_name' => $this->nullableLabel($applicantName),
            'payment_method' => $this->nullableLabel($method),
            'payment_date' => ReportFormatter::date($paymentDate),
            'amount' => ReportFormatter::money($amount),
            'payment_status' => $status['display'],
            'verifier_name' => $this->nullableLabel($row->verifier?->name),
        ];

        $raw = [
            'payment_number' => $row->payment_number,
            'invoice_number' => $row->invoice?->invoice_number ?? $row->invoice_number,
            'applicant_name' => $applicantName,
            'payment_method' => $method,
            'payment_date' => $paymentDate?->toDateString(),
            'amount' => $amount,
            'payment_status' => $status['raw'],
            'verifier_name' => $row->verifier?->name,
        ];

        return ReportFormatter::row($display, $raw, ['payment_status' => $status['tone']]);
    }

    protected function statCards(User $user, ReportFilter $filter): array
    {
        $base = $this->financePaymentQuery($user, $filter)->reorder();

        $verified = (float) (clone $base)->where('payments.payment_status', PaymentRecordStatus::Verified->value)->sum('payments.amount');
        $pending = (float) (clone $base)->whereIn('payments.payment_status', [
            PaymentRecordStatus::Pending->value,
            PaymentRecordStatus::Submitted->value,
            PaymentRecordStatus::UnderReview->value,
        ])->sum('payments.amount');
        $excluded = (float) (clone $base)->whereIn('payments.payment_status', [
            PaymentRecordStatus::Rejected->value,
            PaymentRecordStatus::Cancelled->value,
            PaymentRecordStatus::Refunded->value,
        ])->sum('payments.amount');

        return [
            $this->card('Total Pembayaran', ReportFormatter::number((clone $base)->count()), 'bi-credit-card', 'primary'),
            $this->moneyCard('Penerimaan Terverifikasi', $verified, 'bi-cash-stack', 'success'),
            $this->moneyCard('Menunggu Verifikasi', $pending, 'bi-hourglass-split', 'warning'),
            $this->moneyCard('Tidak Menjadi Penerimaan', $excluded, 'bi-x-octagon', 'danger'),
        ];
    }

    /**
     * Total nominal hanya menjumlahkan baris terverifikasi agar ekspor tidak
     * pernah menyajikan pembayaran pending/ditolak sebagai penerimaan.
     *
     * @param  Collection<int, array{display: array<string, string>, raw: array<string, mixed>, tone: array<string, string>}>  $rows
     * @param  array<string, mixed>  $catalog
     * @return array<string, float>
     */
    public function totals(Collection $rows, array $catalog): array
    {
        if (! ($catalog['columns']['amount']['total'] ?? false)) {
            return [];
        }

        $verified = 0.0;
        foreach ($rows as $row) {
            if (($row['raw']['payment_status'] ?? null) === PaymentRecordStatus::Verified->value) {
                $verified += (float) ($row['raw']['amount'] ?? 0);
            }
        }

        return ['amount' => round($verified, 2)];
    }
}
